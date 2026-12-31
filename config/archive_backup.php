<?php

return [
    'directory' => env('ARCHIVE_BACKUP_PATH'),
    'operators' => array_filter(array_map('trim', explode(',', (string) env('ARCHIVE_BACKUP_USERS')))),
    'approvers' => array_filter(array_map('trim', explode(',', (string) env('ARCHIVE_BACKUP_APPROVERS')))),
    'sources' => [
        'public/archivefiles', 'public/archivedocfiles', 'public/uploads', 'public/storage',
        'storage/app/public', 'storage/app/attachments', 'storage/app/uploadscsv',
        'storage/app/private', 'storage/app/archive-previews',
    ],
];
