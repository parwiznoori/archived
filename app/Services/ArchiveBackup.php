<?php

namespace App\Services;

use App\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Backup\Tasks\Backup\DbDumperFactory;
use Throwable;
use ZipStream\ZipStream;

class ArchiveBackup
{
    public function directory(): ?string
    {
        $path = config('archive_backup.directory');
        $directory = $path ? realpath($path) : false;
        if (! $directory || ! is_dir($directory) || ! is_writable($directory)) {
            return null;
        }
        foreach ([base_path(), $_SERVER['DOCUMENT_ROOT'] ?? '', 'C:/xampp/htdocs'] as $root) {
            if ($root && realpath($root) && str_starts_with(strtolower($directory.DIRECTORY_SEPARATOR), strtolower(realpath($root).DIRECTORY_SEPARATOR))) {
                return null;
            }
        }

        return $directory;
    }

    public function state(): array
    {
        $directory = $this->directory();
        if (! $directory || ! is_file($directory.'/data-request.json')) {
            return ['status' => 'idle'];
        }

        return json_decode(File::get($directory.'/data-request.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    public function parts(): array
    {
        $directory = $this->directory();
        $parts = [];
        if ($directory) {
            foreach (new \FilesystemIterator($directory) as $file) {
                if (preg_match('/^archive-data-\d{6}\.zip$/D', $file->getFilename()) && ! $file->isLink() && $file->isFile()) {
                    $parts[$file->getFilename()] = ['size' => $file->getSize(), 'time' => $file->getMTime()];
                }
            }
        }
        ksort($parts);

        return $parts;
    }

    public static function direct(User $user): bool
    {
        return $user->hasAnyRole(['system-developer', 'super-admin']);
    }

    public function allowed(User $user, string $group): bool
    {
        return (($group === 'operators' && self::direct($user))
            || in_array((string) $user->getKey(), config('archive_backup.'.$group), true))
            && Gate::forUser($user)->allows('viewLaravelBackupPanel');
    }

    public function request(User $user): void
    {
        abort_unless($this->allowed($user, 'operators'), 403);
        $this->locked(function (array $state) use ($user) {
            abort_if(in_array($state['status'], ['pending', 'approved', 'queued'], true), 409);
            abort_if(self::direct($user), 409);
            $this->save([
                'id' => (string) Str::uuid(), 'operator' => $user->getKey(),
                'direct' => false, 'status' => 'pending',
            ], $user);
        });
    }

    public function decide(User $user, string $id, bool $approved): void
    {
        abort_unless($this->allowed($user, 'approvers'), 403);
        $this->locked(function (array $state) use ($user, $id, $approved) {
            abort_unless($state['status'] === 'pending' && $state['id'] === $id, 409);
            abort_if($state['operator'] === $user->getKey(), 403);
            $state['approver'] = $user->getKey();
            $state['status'] = $approved ? 'approved' : 'rejected';
            $this->save($state, $user);
        });
    }

    protected function dumpDatabase(string $sql): void
    {
        $dumper = DbDumperFactory::createFromConnection('mysql');
        if (! config('database.connections.mysql.dump.dump_binary_path') && is_file('C:/xampp/mysql/bin/mysqldump.exe')) {
            $dumper->setDumpBinaryPath('C:/xampp/mysql/bin');
        }
        $dumper->useSingleTransaction()->useQuick()->setDefaultCharacterSet('utf8mb4')
            ->includeRoutines()->addExtraOption('--events')->addExtraOption('--hex-blob')->setTimeout(86400)->dumpToFile($sql);
    }

    public function prepareDownload(User $user, ?string $id): callable
    {
        abort_unless($this->allowed($user, 'operators'), 403);

        return $this->locked(function (array $state) use ($user, $id) {
            if ($id === null) {
                abort_unless(self::direct($user), 403);
                abort_if(in_array($state['status'], ['pending', 'approved', 'queued'], true), 409);
                $state = ['id' => (string) Str::uuid(), 'operator' => $user->getKey(), 'direct' => true];
            } else {
                abort_unless($state['status'] === 'approved' && $state['id'] === $id
                    && $state['operator'] === $user->getKey(), 403);
                $approver = User::find($state['approver']);
                abort_unless($approver && ! $user->is($approver) && $this->allowed($approver, 'approvers'), 403);
            }

            $work = $this->directory().'/download-'.Str::uuid();
            $state['status'] = 'running';
            $this->save($state, $user);
            try {
                File::makeDirectory($work, 0700);
                $filesystem = File::getFacadeRoot();
                register_shutdown_function(static function () use ($filesystem, $work) {
                    if (is_dir($work)) {
                        $filesystem->deleteDirectory($work);
                    }
                });
                $this->dumpDatabase($work.'/database.sql');
                throw_unless(filesize($work.'/database.sql') > 0, RuntimeException::class);
                $state['status'] = 'download-authorized';
                $this->save($state, $user);

                return function () use ($work, $state, $user): void {
                    try {
                        $this->streamZip($work);
                        $this->audit($state, $user, 'stream-finished');
                    } catch (Throwable) {
                        // Leave the ZIP unfinished so the client can detect an incomplete backup.
                        $this->audit($state, $user, 'stream-failed');
                    } finally {
                        File::deleteDirectory($work);
                    }
                };
            } catch (Throwable) {
                File::deleteDirectory($work);
                $state['status'] = 'failed';
                $this->save($state, $user);
                abort(503, 'Backup unavailable');
            }
        });
    }

    private function streamZip(string $work): void
    {
        $zip = new ZipStream(sendHttpHeaders: false, flushOutput: true);
        $root = base_path();
        $part = 'archive-data-000001.zip';
        $manifest = fopen($work.'/manifest.jsonl', 'xb');
        $add = static function (string $name, string $path) use ($zip, $manifest, $part): void {
            $hash = hash_file('sha256', $path);
            throw_unless(is_string($hash), RuntimeException::class);
            $zip->addFileFromPath($name, $path);
            throw_unless(hash_file('sha256', $path) === $hash, RuntimeException::class);
            $line = json_encode([$name, $part, $hash], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)."\n";
            throw_unless(fwrite($manifest, $line) === strlen($line), RuntimeException::class);
        };

        try {
            $add('database.sql', $work.'/database.sql');
            $sources = config('archive_backup.sources');
            sort($sources, SORT_STRING);
            foreach ($sources as $source) {
                if (! file_exists($root.'/'.$source)) {
                    continue;
                }
                foreach (ArchiveSnapshot::files($root, $source) as $path) {
                    $add($path, $root.'/'.$path);
                }
            }
        } finally {
            fclose($manifest);
        }

        $zip->addFileFromPath('manifest.jsonl', $work.'/manifest.jsonl');
        $zip->addFile('BACKUP-COMPLETE.txt', "Backup complete.\n");
        $zip->finish();
    }

    public function run(): void
    {
        if ($this->state()['status'] !== 'queued') {
            return;
        }
        $this->locked(function (array $state) {
            if ($state['status'] !== 'queued') {
                return;
            }
            $directory = $this->directory();
            $sql = $directory.'/'.Str::uuid().'.sql';
            $operator = User::find($state['operator']);
            try {
                abort_unless($operator && $this->allowed($operator, 'operators'), 403);
                if ($state['direct'] ?? false) {
                    abort_unless(self::direct($operator), 403);
                } else {
                    $approver = User::find($state['approver']);
                    abort_unless($approver && ! $operator->is($approver) && $this->allowed($approver, 'approvers'), 403);
                }
                $state['status'] = 'running';
                $this->save($state, $operator);
                $parts = $this->parts();
                $number = 1;
                foreach ($parts as $name => $part) {
                    throw_unless($name === sprintf('archive-data-%06d.zip', $number++) && $part['size'] > 0, RuntimeException::class);
                }
                $this->dumpDatabase($sql);
                $snapshot = new ArchiveSnapshot($directory, config('backup.backup.password'));
                $state['changed'] = $snapshot->create(base_path(), config('archive_backup.sources'), $sql, $number);
                $state['number'] = $number;
                $state['status'] = 'complete';
            } catch (Throwable) {
                $state['status'] = 'failed';
            } finally {
                if (is_file($sql)) {
                    unlink($sql);
                }
            }
            $this->save($state, $operator);
        });
    }

    public function download(User $user, string $file): string
    {
        $state = $this->state();
        abort_unless($this->allowed($user, 'operators') && $state['status'] === 'complete'
            && $state['operator'] === $user->getKey() && (empty($state['direct']) || self::direct($user)), 403);
        abort_unless(isset($this->parts()[$file]) && $file <= sprintf('archive-data-%06d.zip', $state['number']), 404);
        $this->audit($state, $user, 'download-authorized', $file);

        return $this->directory().'/'.$file;
    }

    private function locked(callable $action): mixed
    {
        $directory = $this->directory();
        abort_unless($directory, 503);
        $lock = fopen($directory.'/backup.lock', 'c');
        try {
            abort_unless(flock($lock, LOCK_EX | LOCK_NB), 409);

            return $action($this->state());
        } finally {
            fclose($lock);
        }
    }

    private function save(array $state, ?User $actor): void
    {
        $this->audit($state, $actor, $state['status']);
        File::replace($this->directory().'/data-request.json', json_encode($state, JSON_THROW_ON_ERROR), 0600);
    }

    private function audit(array $state, ?User $actor, string $event, ?string $file = null): void
    {
        $log = activity('archive-backup')->withProperties([
            'scope' => 'all-universities', 'request' => $state['id'], 'operator' => $state['operator'],
            'direct' => $state['direct'] ?? false,
            'approver' => $state['approver'] ?? null, 'part' => $file ?? ($state['number'] ?? null), 'outcome' => $event,
        ]);
        if ($actor) {
            $log->causedBy($actor);
        }
        $log->log('archive-backup.'.$event);
    }
}
