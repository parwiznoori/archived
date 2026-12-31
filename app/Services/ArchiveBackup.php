<?php

namespace App\Services;

use App\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Spatie\Backup\Tasks\Backup\DbDumperFactory;
use Throwable;

class ArchiveBackup
{
    public function directory(): ?string
    {
        $path = config('archive_backup.directory');
        $directory = $path ? realpath($path) : false;
        if (! $directory || ! is_dir($directory) || ! is_writable($directory)
            || strlen((string) config('backup.backup.password')) < 16 || ! class_exists(\ZipArchive::class)) {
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
            abort_if(in_array($state['status'], ['pending', 'queued'], true), 409);
            $direct = self::direct($user);
            $this->save([
                'id' => (string) Str::uuid(), 'operator' => $user->getKey(),
                'direct' => $direct, 'status' => $direct ? 'queued' : 'pending',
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
            $state['status'] = $approved ? 'queued' : 'rejected';
            $this->save($state, $user);
        });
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
                    throw_unless($name === sprintf('archive-data-%06d.zip', $number++) && $part['size'] > 0, \RuntimeException::class);
                }
                $dumper = DbDumperFactory::createFromConnection('mysql');
                if (! config('database.connections.mysql.dump.dump_binary_path') && is_file('C:/xampp/mysql/bin/mysqldump.exe')) {
                    $dumper->setDumpBinaryPath('C:/xampp/mysql/bin');
                }
                $dumper->useSingleTransaction()->useQuick()->setDefaultCharacterSet('utf8mb4')
                    ->includeRoutines()->addExtraOption('--events')->addExtraOption('--hex-blob')->setTimeout(86400)->dumpToFile($sql);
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

    private function locked(callable $action): void
    {
        $directory = $this->directory();
        abort_unless($directory, 503);
        $lock = fopen($directory.'/backup.lock', 'c');
        try {
            abort_unless(flock($lock, LOCK_EX | LOCK_NB), 409);
            $action($this->state());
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
