<?php

$backup = require base_path('vendor/spatie/laravel-backup/config/backup.php');
$keyFile = env('ARCHIVE_BACKUP_KEY_FILE');
if ($keyFile && is_readable($keyFile)) {
    $backup['backup']['password'] = trim(file_get_contents($keyFile));
}
$sources = (require __DIR__.'/archive_backup.php')['sources'];
$backup['backup']['source']['files']['include'] = array_map(
    static fn (string $path) => base_path($path),
    array_values(array_filter($sources, static fn (string $path) => ! is_link(base_path($path))))
);
$backup['backup']['source']['files']['relative_path'] = base_path();
$sender = env('MAIL_FROM_ADDRESS');

// Archives without configured mail can still boot and create local backups.
if (! is_string($sender) || ! filter_var($sender, FILTER_VALIDATE_EMAIL)) {
    $backup['notifications']['notifications'] = [];
    $backup['notifications']['mail']['from']['address'] = 'archive@example.test';
}

return $backup;
