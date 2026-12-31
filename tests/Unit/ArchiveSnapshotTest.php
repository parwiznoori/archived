<?php

namespace Tests\Unit;

use App\Services\ArchiveSnapshot;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;
use ZipArchive;

class ArchiveSnapshotTest extends TestCase
{
    public function test_incremental_restore_preserves_original_bytes_and_omits_removed_files(): void
    {
        $root = sys_get_temp_dir().'/snapshot-'.bin2hex(random_bytes(8));
        mkdir($root.'/public', 0700, true);
        try {
            $password = bin2hex(random_bytes(24));
            $snapshot = new ArchiveSnapshot($root, $password);
            $bytes = random_bytes(1500000);
            file_put_contents($root.'/public/عکس-123.jpg', $bytes);
            file_put_contents($root.'/public/book.pdf', 'before');
            file_put_contents($root.'/public/old', 'removed');
            file_put_contents($root.'/dump', 'SELECT 1;');
            $this->assertSame(3, $snapshot->create($root, ['public'], $root.'/dump', 1));
            unlink($root.'/public/old');
            file_put_contents($root.'/public/book.pdf', 'edited');
            file_put_contents($root.'/public/new', 'new');
            file_put_contents($root.'/dump', 'SELECT 2;');
            $this->assertSame(2, $snapshot->create($root, ['public'], $root.'/dump', 2));
            $zip = new ZipArchive;
            $zip->open($root.'/archive-data-000002.zip');
            $this->assertFalse($zip->locateName('public/عکس-123.jpg'));
            $this->assertFalse($zip->getFromName('database.sql'));
            $zip->close();
            $restore = new Process([PHP_BINARY, dirname(__DIR__, 2).'/Scripts/RestoreArchive.php', $root, '2', $root.'/out']);
            $restore->run(null, ['BACKUP_ARCHIVE_PASSWORD' => $password]);
            $this->assertTrue($restore->isSuccessful(), $restore->getErrorOutput());
            $this->assertFileDoesNotExist($root.'/out/public/old');
            $this->assertSame('edited', file_get_contents($root.'/out/public/book.pdf'));
            $this->assertSame('new', file_get_contents($root.'/out/public/new'));
            $this->assertSame($bytes, file_get_contents($root.'/out/public/عکس-123.jpg'));
            $this->assertSame('SELECT 2;', file_get_contents($root.'/out/database.sql'));
            $this->expectException(\RuntimeException::class);
            $snapshot->restore(1, $root.'/out');
        } finally {
            (new Filesystem)->deleteDirectory($root);
        }
    }
}
