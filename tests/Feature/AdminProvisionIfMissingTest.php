<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class AdminProvisionIfMissingTest extends TestCase
{
    use DatabaseMigrations;

    public function test_non_interactive_if_missing_creates_first_admin_with_generated_password(): void
    {
        $process = $this->provisioningProcess('boot-admin', 'boot-admin@example.test');
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        $this->assertStringContainsString('Administrator account provisioned successfully.', $process->getOutput());
        $this->assertStringContainsString('Generated Password:', $process->getOutput());

        $admin = Admin::withTrashed()->sole();
        $this->assertSame('boot-admin', $admin->username);
        $this->assertTrue((bool) $admin->force_password_change);
    }

    public function test_if_missing_exits_successfully_without_changes_when_admin_exists(): void
    {
        $existing = Admin::factory()->create(['username' => 'existing-admin']);

        $process = $this->provisioningProcess('boot-admin', 'boot-admin@example.test');
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        $this->assertStringContainsString('Skipping provisioning.', $process->getOutput());
        $this->assertStringNotContainsString('Generated Password:', $process->getOutput());
        $this->assertSame($existing->id, Admin::withTrashed()->sole()->id);
    }

    public function test_if_missing_still_fails_closed_on_anomalous_multi_admin_state(): void
    {
        foreach (['anomaly-one', 'anomaly-two'] as $username) {
            DB::table('admins')->insert([
                'id' => (string) Str::uuid(),
                'name' => $username,
                'username' => $username,
                'email' => "{$username}@example.test",
                'password' => 'test-only-hash',
                'force_password_change' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $process = $this->provisioningProcess('boot-admin', 'boot-admin@example.test');
        $process->run();

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringContainsString('Administrator data is anomalous', $process->getOutput().$process->getErrorOutput());
        $this->assertSame(2, Admin::withTrashed()->count());
    }

    private function provisioningProcess(string $username, string $email): Process
    {
        $process = new Process([
            PHP_BINARY,
            'artisan',
            'admin:provision',
            '--name=Boot Administrator',
            "--username={$username}",
            "--email={$email}",
            '--if-missing',
            '--no-interaction',
        ], base_path(), ['APP_ENV' => 'testing']);
        $process->setTimeout(20);

        return $process;
    }
}
