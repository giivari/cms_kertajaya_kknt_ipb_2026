<?php

namespace Tests\Feature;

use App\Filament\Livewire\SecureDatabaseNotifications;
use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\MyProfile;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Admin;
use App\Services\TurnstileVerifier;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AdminMfaGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_pre_mfa_admin_is_restricted_to_enrollment_and_logout_controls(): void
    {
        $admin = $this->adminWithoutMfa();
        $this->actingAs($admin, 'web');

        $setUpUrl = $this->setUpUrl();

        $this->get($setUpUrl)->assertOk();
        $this->get('/'.config('village.admin_path', 'desa-dashboard'))->assertRedirect($setUpUrl);
        $this->get(MyProfile::getUrl())->assertRedirect($setUpUrl);
        $this->get(EditProfile::getUrl())->assertRedirect($setUpUrl);
        $this->get(PageResource::getUrl('index'))->assertRedirect($setUpUrl);

        $menuItems = Filament::getCurrentPanel()->getUserMenuItems();
        $this->assertArrayNotHasKey('profile', $menuItems);
        $this->assertArrayHasKey('logout', $menuItems);
        $this->assertFalse(Filament::getCurrentPanel()->hasDatabaseNotifications());

        Livewire::actingAs($admin, 'web')
            ->test(SecureDatabaseNotifications::class)
            ->assertForbidden();
    }

    public function test_post_mfa_admin_can_use_panel_profile_notifications_and_resources(): void
    {
        $admin = Admin::factory()->create([
            'app_authentication_secret' => AppAuthentication::make()->generateSecret(),
            'force_password_change' => false,
        ]);
        $this->actingAs($admin, 'web');

        $this->get('/'.config('village.admin_path', 'desa-dashboard'))->assertOk();
        $this->get(MyProfile::getUrl())->assertOk();
        $this->get(EditProfile::getUrl())->assertOk();
        $this->get(PageResource::getUrl('index'))->assertOk();

        $menuItems = Filament::getCurrentPanel()->getUserMenuItems();
        $this->assertArrayHasKey('profile', $menuItems);
        $this->assertArrayHasKey('logout', $menuItems);
        $this->assertTrue(Filament::getCurrentPanel()->hasDatabaseNotifications());

        $notificationId = (string) Str::uuid();
        DB::table('notifications')->insert([
            'id' => $notificationId,
            'type' => 'mfa-gate-test',
            'notifiable_type' => Admin::class,
            'notifiable_id' => $admin->id,
            'data' => json_encode(['format' => 'filament']),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Livewire::actingAs($admin, 'web')
            ->test(SecureDatabaseNotifications::class)
            ->call('markAllNotificationsAsRead')
            ->assertHasNoErrors();

        $this->assertNotNull(DB::table('notifications')->where('id', $notificationId)->value('read_at'));
    }

    public function test_mfa_login_does_not_revalidate_single_use_turnstile_on_otp_step(): void
    {
        $secret = AppAuthentication::make()->generateSecret();
        $admin = Admin::factory()->create([
            'username' => 'admin_mfa_turnstile',
            'password' => 'StrongPass!2026',
            'app_authentication_secret' => $secret,
            'force_password_change' => false,
        ]);

        // Simulate Cloudflare Turnstile single-use token semantics:
        // first verify succeeds, any reuse of the same token fails.
        $verifyCalls = 0;
        $this->app->instance(TurnstileVerifier::class, new class($verifyCalls) extends TurnstileVerifier
        {
            public function __construct(private int &$calls) {}

            public function verify(?string $token, ?string $ip = null): bool
            {
                $this->calls++;

                return $this->calls === 1 && $token === 'single-use-turnstile-token';
            }
        });

        $otpCode = (new Google2FA())->getCurrentOtp($secret);

        Livewire::test(Login::class)
            ->fillForm([
                'username' => $admin->username,
                'password' => 'StrongPass!2026',
                'captcha' => 'single-use-turnstile-token',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertSet('userUndertakingMultiFactorAuthentication', fn ($value) => filled($value))
            ->set('data.multiFactor.app.code', $otpCode)
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect();

        $this->assertSame(1, $verifyCalls);
        $this->assertAuthenticatedAs($admin, 'web');
    }

    private function adminWithoutMfa(): Admin
    {
        return Admin::factory()->create([
            'app_authentication_secret' => null,
            'force_password_change' => false,
        ]);
    }

    private function setUpUrl(): string
    {
        return '/'.config('village.admin_path', 'desa-dashboard').'/multi-factor-authentication/set-up';
    }
}
