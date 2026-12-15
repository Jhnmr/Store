<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Permissions;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Etapa 10: copias de seguridad desde el panel y copia fuera del servidor. */
class BackupsPanelTest extends TestCase
{
    use RefreshDatabase;

    private string $storage;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        // Una carpeta de storage aparte, para no tocar copias reales.
        $this->storage = sys_get_temp_dir().'/tienda-backups-'.uniqid();
        File::ensureDirectoryExists($this->storage.'/app/backups');
        $this->app->useStoragePath($this->storage);
        $this->admin = User::factory()->withRole(Permissions::ROLE_ADMIN)->create();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storage);
        parent::tearDown();
    }

    private function fakeBackup(string $date): string
    {
        $name = 'respaldo-'.$date.'.zip';
        file_put_contents($this->storage.'/app/backups/'.$name, 'zip');

        return $name;
    }

    public function test_only_people_with_the_backups_permission_see_them(): void
    {
        $name = $this->fakeBackup('2026-12-14-030000');

        $this->actingAs($this->admin)->get(route('admin.backups.index'))->assertOk()->assertSee($name)->assertSee('Sin configurar');

        $settingsOnly = User::factory()->create();
        $role = Role::findOrCreate('ajustes', 'web');
        $role->givePermissionTo([Permissions::ADMIN_ACCESS, Permissions::SETTINGS_MANAGE]);
        $settingsOnly->assignRole($role);
        $this->actingAs($settingsOnly)->get(route('admin.backups.index'))->assertForbidden();
        $this->get(route('admin.backups.download', $name))->assertForbidden();
    }

    public function test_download_and_delete_are_logged_and_names_are_checked(): void
    {
        $old = $this->fakeBackup('2026-12-13-030000');
        $new = $this->fakeBackup('2026-12-14-030000');
        $this->actingAs($this->admin);

        $this->get(route('admin.backups.download', $new))->assertOk()->assertDownload($new);
        $this->assertDatabaseHas('activity_logs', ['action' => 'backup.downloaded']);
        $this->get(route('admin.backups.download', '..%2F.env'))->assertNotFound();
        $this->get(route('admin.backups.download', 'respaldo-2026-01-01-000000.zip'))->assertNotFound();

        $this->delete(route('admin.backups.destroy', $old))->assertRedirect(route('admin.backups.index'));
        $this->assertFileDoesNotExist($this->storage.'/app/backups/'.$old);
        $this->assertDatabaseHas('activity_logs', ['action' => 'backup.deleted']);

        // La última copia no se puede borrar.
        $this->delete(route('admin.backups.destroy', $new))->assertSessionHasErrors('backup');
        $this->assertFileExists($this->storage.'/app/backups/'.$new);
    }

    public function test_create_now_runs_the_backup_command(): void
    {
        Artisan::shouldReceive('call')->once()->with('store:backup')->andReturn(0);
        $this->actingAs($this->admin)->post(route('admin.backups.store'))
            ->assertRedirect(route('admin.backups.index'))->assertSessionHas('status');
    }

    public function test_how_many_to_keep_is_set_in_the_panel_and_used_by_the_command(): void
    {
        $this->actingAs($this->admin)->put(route('admin.backups.settings'), ['keep' => 200])->assertSessionHasErrors('keep');
        $this->put(route('admin.backups.settings'), ['keep' => 2])->assertRedirect();
        $this->assertSame(2, app(Settings::class)->get('backups.keep'));

        // Una "base de datos" SQLite de archivo para que el comando tenga qué copiar.
        $database = $this->storage.'/db.sqlite';
        file_put_contents($database, 'datos');
        $default = config('database.default');
        config(['database.default' => 'archivo', 'database.connections.archivo' => ['driver' => 'sqlite', 'database' => $database]]);
        $external = $this->storage.'/externo';
        File::ensureDirectoryExists($external);
        config(['store.backups.copy_path' => $external]);

        $this->fakeBackup('2026-12-12-030000');
        $this->fakeBackup('2026-12-13-030000');
        file_put_contents($external.'/respaldo-2026-12-10-030000.zip', 'zip');
        file_put_contents($external.'/respaldo-2026-12-11-030000.zip', 'zip');
        file_put_contents($external.'/otra-cosa.txt', 'no se toca');

        $this->artisan('store:backup')->assertSuccessful();
        config(['database.default' => $default]);

        $local = glob($this->storage.'/app/backups/respaldo-*.zip');
        $this->assertCount(2, $local);
        $this->assertNotContains($this->storage.'/app/backups/respaldo-2026-12-12-030000.zip', $local);
        $copies = glob($external.'/respaldo-*.zip');
        $this->assertCount(2, $copies);
        $this->assertContains($external.'/'.basename(end($local)), $copies);
        $this->assertFileExists($external.'/otra-cosa.txt');

        $this->get(route('admin.backups.index'))->assertSee('Activa')->assertSee('✓', false);
    }

    public function test_a_missing_external_folder_is_reported(): void
    {
        config(['store.backups.copy_path' => $this->storage.'/no-existe']);
        $this->actingAs($this->admin)->get(route('admin.backups.index'))->assertOk()->assertSee('No funciona');
    }
}
