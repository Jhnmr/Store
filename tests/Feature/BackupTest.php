<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class BackupTest extends TestCase
{
    private string $dir;

    private string $database;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = storage_path('app/backups');
        $this->database = sys_get_temp_dir().'/backup-test-'.uniqid().'.sqlite';
        file_put_contents($this->database, 'SQLite format 3 (prueba)');
        config(['database.default' => 'backup_test', 'database.connections.backup_test' => ['driver' => 'sqlite', 'database' => $this->database]]);
        File::ensureDirectoryExists(storage_path('app/private/payment-proofs'));
        file_put_contents(storage_path('app/private/payment-proofs/prueba-respaldo.webp'), 'imagen');
    }

    protected function tearDown(): void
    {
        foreach (File::glob($this->dir.'/respaldo-*.zip') as $file) {
            unlink($file);
        }
        unlink(storage_path('app/private/payment-proofs/prueba-respaldo.webp'));
        unlink($this->database);
        parent::tearDown();
    }

    public function test_backup_zips_database_and_private_files_and_prunes_old_copies(): void
    {
        File::ensureDirectoryExists($this->dir);
        foreach (['2020-01-01-000000', '2020-01-02-000000'] as $stamp) {
            file_put_contents($this->dir."/respaldo-{$stamp}.zip", 'vieja');
        }

        $this->artisan('store:backup', ['--keep' => 1])->assertSuccessful();

        $files = File::glob($this->dir.'/respaldo-*.zip');
        $this->assertCount(1, $files);
        $this->assertSame('0600', substr(sprintf('%o', fileperms($files[0])), -4));

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($files[0]) === true);
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $zip->close();

        $this->assertNotEmpty(preg_grep('#^database/respaldo-.*\.sql$#', $names));
        $this->assertContains('files/private/payment-proofs/prueba-respaldo.webp', $names);
        $this->assertEmpty(preg_grep('#\.gitignore$#', $names));
    }
}
