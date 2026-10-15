<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserInvitation;
use App\Notifications\StaffInvitationNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthenticationAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private array $roles = [];
    private User $admin;
    private User $receptionist;
    private User $pharmacist;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        foreach (['super_admin', 'doctor', 'receptionist', 'pharmacist', 'pending'] as $name) {
            $this->roles[$name] = Role::create(['name' => $name, 'label' => ucwords(str_replace('_', ' ', $name))]);
        }
        $permission = Permission::create(['name' => 'patients.view', 'label' => 'View patients']);
        $this->roles['receptionist']->permissions()->attach($permission);
        $this->roles['doctor']->permissions()->attach($permission);
        $this->admin = User::factory()->create(['role_id' => $this->roles['super_admin']->id]);
        $this->receptionist = User::factory()->create(['role_id' => $this->roles['receptionist']->id]);
        $this->pharmacist = User::factory()->create(['role_id' => $this->roles['pharmacist']->id]);
    }

    public function test_login_rejects_bad_password_and_accepts_valid_active_staff_then_logout_invalidates_session(): void
    {
        $this->from(route('login'))->post(route('login.store'), ['email' => $this->receptionist->email, 'password' => 'wrong-password'])->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->post(route('login.store'), ['email' => $this->receptionist->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->receptionist);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_database_seeder_syncs_permissions_using_the_existing_role_permissions_pivot(): void
    {
        Artisan::call('db:seed', ['--class' => \Database\Seeders\DatabaseSeeder::class]);

        $this->assertDatabaseHas('roles', ['name' => 'pending']);
        $this->assertNotNull(User::where('email', 'admin@medicore.test')->firstOrFail()->email_verified_at);
        $this->assertTrue(Hash::check('MediCoreAdmin!2026', User::where('email', 'admin@medicore.test')->firstOrFail()->password));
        $this->assertDatabaseHas('role_permissions', [
            'role_id' => $this->roles['doctor']->id,
            'permission_id' => Permission::where('name', 'consultations.manage')->value('id'),
        ]);
    }

    public function test_suspended_account_is_rejected_with_a_specific_message(): void
    {
        $suspended = User::factory()->create(['role_id' => $this->roles['receptionist']->id, 'is_active' => false]);
        $this->from(route('login'))->post(route('login.store'), ['email' => $suspended->email, 'password' => 'password'])
            ->assertRedirect(route('login'))->assertSessionHasErrors(['email' => 'This account is suspended or inactive. Contact your clinic administrator.']);
        $this->assertDatabaseHas('login_activities', ['user_id' => $suspended->id, 'action' => 'login', 'succeeded' => false]);
    }

    public function test_registration_is_disabled_by_default_and_enabled_registration_is_restricted_pending_and_verified_by_signed_link(): void
    {
        Config::set('medicore.public_registration', false);
        $this->get(route('register'))->assertNotFound();

        Config::set('medicore.public_registration', true);
        $this->post(route('register.store'), [
            'name' => 'Pending User', 'email' => 'pending@example.test', 'phone' => '9800000000',
            'password' => 'Strong-password-123!', 'password_confirmation' => 'Strong-password-123!', 'terms' => '1', 'role' => 'super_admin',
        ])->assertRedirect(route('verification.notice'));
        $user = User::where('email', 'pending@example.test')->firstOrFail();
        $this->assertTrue($user->hasRole('pending'));
        $this->assertFalse($user->is_active);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->assertAuthenticatedAs($user);
        Notification::assertSentTo($user, VerifyEmailNotification::class);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(20), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->get($url)->assertRedirect(route('verification.notice'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertFalse($user->fresh()->is_active, 'Verification must not bypass admin approval.');
        $this->actingAs($this->admin)->put(route('admin.users.update', $user), [
            'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone,
            'role' => 'doctor', 'is_active' => '1',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertTrue($user->fresh()->hasRole('doctor'));
        $this->assertTrue($user->fresh()->is_active);
        $this->assertDatabaseHas('doctors', ['user_id' => $user->id, 'is_active' => true]);
    }

    public function test_registration_validation_rejects_duplicate_email_and_mismatched_password(): void
    {
        Config::set('medicore.public_registration', true);
        $data = ['name' => 'Duplicate', 'email' => $this->receptionist->email, 'phone' => '9800000000', 'password' => 'Strong-password-123!', 'password_confirmation' => 'not-matching', 'terms' => '1'];
        $this->from(route('register'))->post(route('register.store'), $data)->assertRedirect(route('register'))->assertSessionHasErrors(['email', 'password']);
    }

    public function test_expired_verification_link_returns_a_resend_message(): void
    {
        $user = User::factory()->create(['role_id' => $this->roles['receptionist']->id, 'email_verified_at' => null]);
        $this->actingAs($user);
        $url = URL::temporarySignedRoute('verification.verify', now()->subMinute(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->get($url)->assertRedirect(route('verification.notice'))->assertSessionHas('status', 'That verification link is invalid or expired. Request a new one below.');
        $this->post(route('verification.send'))->assertRedirect()->assertSessionHas('status');
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_unverified_staff_cannot_enter_clinic_modules_or_use_api_tokens(): void
    {
        $user = User::factory()->create(['role_id' => $this->roles['receptionist']->id, 'email_verified_at' => null]);
        $this->actingAs($user)->get(route('patients.index'))->assertRedirect(route('verification.notice'));
        $token = $user->createToken('test-client')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/auth/me')->assertForbidden();
    }

    public function test_forgot_password_sends_a_secure_reset_notification_and_reset_token_is_one_time(): void
    {
        $this->post(route('password.email'), ['email' => $this->receptionist->email])->assertRedirect()->assertSessionHas('status');
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $this->receptionist->email]);

        $token = Password::createToken($this->receptionist);
        $this->post(route('password.store'), [
            'email' => $this->receptionist->email, 'token' => $token,
            'password' => 'Another-strong-password-123!', 'password_confirmation' => 'Another-strong-password-123!',
        ])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('Another-strong-password-123!', $this->receptionist->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $this->receptionist->email]);
    }

    public function test_expired_password_reset_token_is_rejected(): void
    {
        $token = Password::createToken($this->receptionist);
        \Illuminate\Support\Facades\DB::table('password_reset_tokens')->where('email', $this->receptionist->email)->update(['created_at' => now()->subHours(2)]);
        $this->from(route('password.reset', ['token' => $token]))->post(route('password.store'), [
            'email' => $this->receptionist->email, 'token' => $token,
            'password' => 'Another-strong-password-123!', 'password_confirmation' => 'Another-strong-password-123!',
        ])->assertRedirect()->assertSessionHasErrors('email');
    }

    public function test_role_permission_middleware_and_admin_routes_block_unauthorized_users(): void
    {
        $this->actingAs($this->pharmacist)->get(route('patients.index'))->assertForbidden();
        $this->actingAs($this->receptionist)->get(route('patients.index'))->assertOk();
        $this->actingAs($this->receptionist)->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_admin_user_management_requires_authentication(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
    }

    public function test_admin_can_invite_staff_but_cannot_assign_super_admin_through_staff_form(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Invited Doctor', 'email' => 'invite@example.test', 'phone' => '9800000011', 'role' => 'doctor',
        ])->assertRedirect(route('admin.users.index'));
        $invited = User::where('email', 'invite@example.test')->firstOrFail();
        $this->assertTrue($invited->hasRole('doctor'));
        $this->assertFalse($invited->is_active);
        $this->assertDatabaseHas('user_invitations', ['user_id' => $invited->id, 'email' => $invited->email]);
        $this->assertNotSame('password', $invited->password);
        Notification::assertSentTo($invited, StaffInvitationNotification::class);
        $this->get(route('admin.users.index'))->assertOk();
        $this->get(route('admin.permissions.index'))->assertOk();

        $this->post(route('admin.users.store'), ['name' => 'Escalation', 'email' => 'escalate@example.test', 'role' => 'super_admin'])
            ->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'escalate@example.test']);
        $this->put(route('admin.users.update', $this->receptionist), [
            'name' => $this->receptionist->name, 'email' => $this->receptionist->email,
            'role' => 'super_admin', 'is_active' => '1',
        ])->assertSessionHasErrors('role');
        $this->assertTrue($this->receptionist->fresh()->hasRole('receptionist'));
    }

    public function test_invitation_token_is_hashed_one_time_and_acceptance_activates_the_invited_user(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Invited Reception', 'email' => 'invite2@example.test', 'role' => 'receptionist',
        ])->assertRedirect();
        $user = User::where('email', 'invite2@example.test')->firstOrFail();
        $notification = Notification::sent($user, StaffInvitationNotification::class)->first();
        $property = new \ReflectionProperty(StaffInvitationNotification::class, 'token');
        $token = $property->getValue($notification);
        $invitation = UserInvitation::where('user_id', $user->id)->firstOrFail();
        $this->assertNotSame($token, $invitation->token_hash);

        Auth::guard('web')->logout();
        $this->post(route('invitations.accept.store', ['token' => $token]), ['password' => 'Invited-password-123!', 'password_confirmation' => 'Invited-password-123!'])
            ->assertRedirect(route('dashboard'));
        $this->assertTrue($user->fresh()->is_active);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertNotNull($invitation->fresh()->accepted_at);
        $this->assertAuthenticatedAs($user->fresh());
        Auth::guard('web')->logout();
        $this->post(route('invitations.accept.store', ['token' => $token]), ['password' => 'Replay-password-123!', 'password_confirmation' => 'Replay-password-123!'])
            ->assertSessionHasErrors('token');
    }

    public function test_profile_email_change_requires_verification_and_password_change_sends_a_notice(): void
    {
        $this->actingAs($this->receptionist)->put(route('profile.password'), [
            'current_password' => 'password', 'password' => 'Changed-password-123!', 'password_confirmation' => 'Changed-password-123!',
        ])->assertRedirect();
        Notification::assertSentTo($this->receptionist->fresh(), \App\Notifications\PasswordChangedNotification::class);

        $this->put(route('profile.update'), [
            'name' => $this->receptionist->name, 'email' => 'updated@example.test', 'phone' => $this->receptionist->phone,
        ])->assertRedirect();
        $this->assertNull($this->receptionist->fresh()->email_verified_at);
        Notification::assertSentTo($this->receptionist->fresh(), VerifyEmailNotification::class);
    }
}
