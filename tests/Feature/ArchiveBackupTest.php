<?php

namespace Tests\Feature;

use App\Services\ArchiveBackup;
use App\Services\ArchiveSnapshot;
use App\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Support\Facades\File;
use Mockery;
use Tests\TestCase;

class ArchiveBackupTest extends TestCase
{
    private string $directory;

    public function createApplication()
    {
        $this->directory = sys_get_temp_dir().'/archive-test-'.bin2hex(random_bytes(10));
        mkdir($this->directory, 0700);
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, function ($app) {
            $app['config']->set([
                'database.default' => 'sqlite',
                'database.connections' => ['sqlite' => ['driver' => 'sqlite', 'database' => ':memory:']],
                'filesystems.default' => 'local',
                'filesystems.disks' => ['local' => ['driver' => 'local', 'root' => $this->directory]],
                'queue.default' => 'sync', 'mail.default' => 'array', 'mail.driver' => 'array',
                'mail.mailers' => ['array' => ['transport' => 'array']],
                'cache.default' => 'array', 'session.driver' => 'array', 'activitylog.enabled' => false,
                'archive_backup.directory' => $this->directory, 'archive_backup.operators' => ['11', '13'],
                'archive_backup.approvers' => ['11', '12'], 'backup.backup.password' => bin2hex(random_bytes(20)),
            ]);
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);
        parent::tearDown();
    }

    public function test_data_backup_excludes_application_and_framework_files(): void
    {
        $root = $this->directory;
        $sources = config('archive_backup.sources');
        $this->assertSame(array_map('base_path', array_values(array_filter($sources, fn ($path) => ! is_link(base_path($path))))), config('backup.backup.source.files.include'));
        $data = ['public/archivefiles/book.pdf', 'public/uploads/photo.jpg', 'storage/app/attachments/document'];
        $code = ['artisan', 'app/User.php', 'public/index.php', 'public/js/app.js', 'vendor/autoload.php', '.env', 'storage/framework/views/cache.php'];
        foreach (array_merge($data, $code, ['dump.sql']) as $path) {
            File::ensureDirectoryExists(dirname($root.'/'.$path));
            File::put($root.'/'.$path, 'fixture');
        }
        $snapshot = new ArchiveSnapshot($root, config('backup.backup.password'));
        $this->assertSame(3, $snapshot->create($root, $sources, $root.'/dump.sql', 1));
        $snapshot->restore(1, $root.'/out');
        foreach (array_merge($data, ['database.sql']) as $path) {
            $this->assertFileExists($root.'/out/'.$path);
        }
        foreach ($code as $path) {
            $this->assertFileDoesNotExist($root.'/out/'.$path);
        }
    }

    public function test_only_a_second_authorized_user_can_approve(): void
    {
        $this->get('/backup')->assertRedirect('/login');
        $this->actingAs($this->account(99))->post('/backup')->assertForbidden();
        $this->actingAs($this->account(13, true))->get('/backup')->assertForbidden();
        $this->actingAs($this->account(11))->post('/backup')->assertRedirect('/backup');
        $backup = app(ArchiveBackup::class);
        $id = $backup->state()['id'];
        $this->post("/backup/$id/approve")->assertForbidden();
        $this->get('/backup/archive-data-000001.zip/download')->assertForbidden();
        $this->actingAs($this->account(12))->post("/backup/$id/approve")->assertRedirect('/backup');
        $this->assertSame('approved', $backup->state()['status']);
        $backup->run();
        $this->post("/backup/direct/$id")->assertForbidden();
        $this->actingAs($this->account(11))->post('/backup/direct')->assertForbidden();
        $this->actingAs($this->account(12));
        $this->post("/backup/$id/approve")->assertStatus(409);
        $this->get('/backup/archive-data-000001.zip/download')->assertForbidden();
    }

    public function test_direct_download_is_unencrypted_and_leaves_no_server_copy(): void
    {
        config(['archive_backup.sources' => [], 'backup.backup.password' => null]);
        $this->app->instance(ArchiveBackup::class, new class extends ArchiveBackup
        {
            protected function dumpDatabase(string $sql): void
            {
                File::put($sql, 'SELECT 1;');
            }
        });
        $this->post('/backup/direct')->assertRedirect('/login');
        foreach (['system-developer', 'super-admin'] as $role) {
            $this->actingAs($this->account(91, true, $role))->post('/backup/direct')->assertForbidden();
            $response = $this->actingAs($this->account(92, false, $role))->post('/backup/direct');
            $response->assertOk()->assertDownload('archive-data-000001.zip');
            $contents = $response->streamedContent();
            $path = $this->directory.'/archive-data-000001.zip';
            File::put($path, $contents);
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($path));
            $this->assertSame('SELECT 1;', $zip->getFromName('database.sql'));
            $this->assertSame("Backup complete.\n", $zip->getFromIndex($zip->numFiles - 1));
            $this->assertSame('BACKUP-COMPLETE.txt', $zip->getNameIndex($zip->numFiles - 1));
            $zip->close();
            $target = $this->directory.'/restored';
            (new ArchiveSnapshot($this->directory, null))->restore(1, $target);
            $this->assertSame('SELECT 1;', File::get($target.'/database.sql'));
            File::deleteDirectory($target);
            File::delete($path);
            $this->assertSame([], File::directories($this->directory));
            $this->assertSame([], app(ArchiveBackup::class)->parts());
        }
    }

    public function test_only_requester_can_download_the_completed_zip(): void
    {
        $this->actingAs($this->account(92, false, 'super-admin'));
        $state = ['id' => 'fixture', 'operator' => 92, 'direct' => true, 'status' => 'complete'];
        $state['number'] = 1;
        $root = $this->directory;
        File::put($root.'/dump.sql', 'SELECT 1;');
        (new ArchiveSnapshot($root, config('backup.backup.password')))->create($root, [], $root.'/dump.sql', 1);
        File::put($root.'/data-request.json', json_encode($state, JSON_THROW_ON_ERROR));
        $url = '/backup/archive-data-000001.zip/download';
        $this->get($url)->assertOk()->assertDownload('archive-data-000001.zip');
        $this->actingAs($this->account(93, false, 'system-developer'))->get($url)->assertForbidden();
    }

    private function account(int $id, bool $scoped = false, ?string $role = null): User
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->setRawAttributes(['id' => $id, 'active' => 1, 'university_id' => -1]);
        $user->shouldReceive('getMorphClass')->andReturn(User::class);
        $user->shouldReceive('hasAnyRole')->andReturnUsing(fn (array $roles) => in_array($role, $roles, true));
        $user->shouldReceive('checkPermissionTo', 'hasRole')->andReturn(false);
        $user->shouldReceive('universities->exists')->andReturn($scoped);

        return $user;
    }
}
