<?php

use App\Services\ArchiveSnapshot;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require is_file(__DIR__.'/ArchiveSnapshot.php') ? __DIR__.'/ArchiveSnapshot.php' : dirname(__DIR__).'/app/Services/ArchiveSnapshot.php';

$unencrypted = $argc === 5 && $argv[4] === '--unencrypted';
if ((! $unencrypted && $argc !== 4) || ! preg_match('/^[1-9][0-9]{0,5}$/D', $argv[2]) || ! is_dir($argv[1]) || file_exists($argv[3])) {
    fwrite(STDERR, "Usage: php RestoreArchive.php <zip-directory> <part-number> <new-private-directory> [--unencrypted]\n");
    exit(1);
}

set_error_handler(static function () {
    throw new RuntimeException('Read or write error');
});

try {
    $snapshot = new ArchiveSnapshot(realpath($argv[1]), $unencrypted ? null : (string) getenv('BACKUP_ARCHIVE_PASSWORD'));
    $snapshot->restore((int) $argv[2], $argv[3]);
    echo "Verified. Import database.sql into an empty database before starting the application.\n";
} catch (Throwable) {
    fwrite(STDERR, "Restore failed. Do not use partial output. Check ZIP files, completion marker, free space and backup mode.\n");
    exit(1);
}
