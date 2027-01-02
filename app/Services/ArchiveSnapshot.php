<?php

namespace App\Services;

use Generator;
use RuntimeException;
use ZipArchive;

class ArchiveSnapshot
{
    public function __construct(private string $directory, private ?string $password)
    {
        if ($password !== null && (strlen($password) < 16 || ! ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256))) {
            throw new RuntimeException('Encryption unavailable');
        }
    }

    public function create(string $root, array $sources, string $sql, int $number): int
    {
        self::check($this->password !== null && $number > 0 && $number <= 999999);
        $part = sprintf('archive-data-%06d.zip', $number);
        $temporary = $this->directory.'/'.bin2hex(random_bytes(12));
        $manifest = fopen($temporary, 'xb');
        $zip = new ZipArchive;
        $count = 0;
        try {
            self::check($zip->open($temporary.'.zip', ZipArchive::CREATE | ZipArchive::EXCL) === true);
            $previous = $this->records($number - 1);
            self::check(filesize($sql) > 0);
            $this->add($zip, $sql, 'database.sql');
            $this->write($manifest, ['database.sql', $part, hash_file('sha256', $sql)]);
            if ($previous->valid()) {
                $previous->next();
            }
            sort($sources, SORT_STRING);
            foreach ($sources as $source) {
                if (! file_exists($root.'/'.$source)) {
                    continue;
                }
                foreach (self::files($root, $source) as $path) {
                    while ($previous->valid() && strcmp($previous->current()[0], $path) < 0) {
                        $previous->next();
                    }
                    $hash = hash_file('sha256', $root.'/'.$path);
                    self::check(is_string($hash));
                    $old = $previous->current();
                    if ($old && $old[0] === $path && $old[2] === $hash) {
                        $this->write($manifest, $old);
                    } else {
                        $this->add($zip, $root.'/'.$path, $path);
                        $this->write($manifest, [$path, $part, $hash]);
                        $count++;
                    }
                }
            }
            while ($previous->valid()) {
                $previous->next();
            }
            self::check(fclose($manifest));
            $this->add($zip, $temporary, 'manifest.jsonl');
            self::check($zip->close());
            $zip = $this->open($temporary.'.zip');
            foreach ($this->read($zip) as [$path, $origin, $hash]) {
                if ($origin === $part) {
                    $this->copyVerified($zip, $path, $hash);
                }
            }
            $zip->close();
            self::check(! file_exists($this->directory.'/'.$part) && rename($temporary.'.zip', $this->directory.'/'.$part));

            return $count;
        } finally {
            unset($zip);
            if (is_resource($manifest)) {
                fclose($manifest);
            }
            foreach ([$temporary, $temporary.'.zip'] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
    }

    public function restore(int $number, string $target): void
    {
        self::check($this->password !== null || $number === 1);
        self::check($number > 0 && ! file_exists($target) && mkdir($target, 0700));
        $archives = [];
        foreach ($this->records($number) as [$path, $origin, $hash]) {
            self::check(! preg_match('~(^/|[:\\\\\x00]|(?:^|/)\.{1,2}(?:/|$))~', $path));
            self::check((bool) preg_match('/^archive-data-[0-9]{6}\.zip$/D', $origin));
            self::check($this->password !== null || $origin === 'archive-data-000001.zip');
            $file = $target.'/'.$path;
            if (! is_dir(dirname($file))) {
                self::check(mkdir(dirname($file), 0700, true));
            }
            if (count($archives) >= 12 && ! isset($archives[$origin])) {
                array_shift($archives)->close();
            }
            $archives[$origin] ??= $this->open($this->directory.'/'.$origin);
            $this->copyVerified($archives[$origin], $path, $hash, $file);
        }
    }

    public static function files(string $root, string $path): Generator
    {
        $file = $root.'/'.$path;
        if (is_link($file)) {
            self::check($path === 'public/storage' && realpath($file) === realpath($root.'/storage/app/public'));

            return;
        }
        if (is_dir($file)) {
            $entries = [];
            foreach (new \FilesystemIterator($file) as $entry) {
                $name = $entry->getFilename();
                if (in_array($name, ['.git', '.gitignore', '.htaccess', '.env'], true) || str_starts_with($name, '.env.')) {
                    continue;
                }
                $entries[] = $name.($entry->isDir() ? '/' : '');
            }
            sort($entries, SORT_STRING);
            foreach ($entries as $entry) {
                yield from self::files($root, $path.'/'.rtrim($entry, '/'));
            }
        } else {
            self::check(is_file($file) && str_starts_with(str_replace('\\', '/', realpath($file)), str_replace('\\', '/', realpath($root)).'/'));
            yield $path;
        }
    }

    private function add(ZipArchive $zip, string $file, string $path): void
    {
        self::check($zip->addFile($file, $path)
            && $zip->setCompressionName($path, ZipArchive::CM_DEFLATE, 6)
            && $zip->setEncryptionName($path, ZipArchive::EM_AES_256, $this->password));
    }

    private function open(string $file): ZipArchive
    {
        $zip = new ZipArchive;
        self::check(! is_link($file) && $zip->open($file, ZipArchive::RDONLY) === true);
        if ($this->password === null) {
            self::check($zip->getFromIndex($zip->numFiles - 1) === "Backup complete.\n"
                && $zip->getNameIndex($zip->numFiles - 1) === 'BACKUP-COMPLETE.txt');
        } else {
            self::check($zip->setPassword($this->password));
        }

        return $zip;
    }

    private function records(int $number): Generator
    {
        if ($number > 0) {
            yield from $this->read($this->open(sprintf('%s/archive-data-%06d.zip', $this->directory, $number)));
        }
    }

    private function read(ZipArchive $zip): Generator
    {
        $stream = $zip->getStream('manifest.jsonl');
        self::check(is_resource($stream));
        $size = 0;
        while (($line = fgets($stream)) !== false) {
            $record = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            self::check($size > 0 || $record[0] === 'database.sql');
            $size += strlen($line);
            yield $record;
        }
        self::check($size > 0 && $size === $zip->statName('manifest.jsonl')['size']);
        fclose($stream);
    }

    private function write($stream, array $record): void
    {
        $line = json_encode($record, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n";
        self::check(fwrite($stream, $line) === strlen($line));
    }

    private function copyVerified(ZipArchive $zip, string $path, string $expected, ?string $file = null): void
    {
        $input = $zip->getStream($path);
        self::check(is_resource($input));
        $hash = hash_init('sha256');
        $output = $file === null ? null : fopen($file, 'xb');
        try {
            while (! feof($input)) {
                $chunk = fread($input, 1048576);
                self::check($chunk !== false && ($chunk !== '' || feof($input)));
                hash_update($hash, $chunk);
                if ($file !== null) {
                    self::check(fwrite($output, $chunk) === strlen($chunk));
                }
            }
            self::check(hash_equals($expected, hash_final($hash)));
        } finally {
            fclose($input);
            if (is_resource($output)) {
                self::check(fclose($output));
            }
        }
    }

    private static function check(bool $success): void
    {
        if (! $success) {
            throw new RuntimeException('Archive integrity or filesystem check failed');
        }
    }
}
