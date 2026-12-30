<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('panel'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('account.edit'))->assertRedirect(route('login'));
    }

    public function test_admin_can_log_in_and_lands_on_dashboard(): void
    {
        $admin = User::factory()->admin()->create([
            'username' => 'admin',
            'password' => 'secret-password',
        ]);

        $this->post(route('login.store'), [
            'username' => 'admin',
            'password' => 'secret-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_staff_can_log_in_and_lands_on_panel(): void
    {
        $staff = User::factory()->create([
            'username' => 'medical1',
            'password' => 'secret-password',
        ]);

        $this->post(route('login.store'), [
            'username' => 'medical1',
            'password' => 'secret-password',
        ])->assertRedirect(route('panel'));

        $this->assertAuthenticatedAs($staff);
    }

    public function test_inactive_users_cannot_log_in(): void
    {
        User::factory()->inactive()->create([
            'username' => 'gone',
            'password' => 'secret-password',
        ]);

        $this->post(route('login.store'), [
            'username' => 'gone',
            'password' => 'secret-password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create([
            'username' => 'medical1',
            'password' => 'secret-password',
        ]);

        $this->post(route('login.store'), [
            'username' => 'medical1',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_role_middleware_keeps_roles_apart(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();

        $this->actingAs($staff)->get(route('admin.dashboard'))->assertRedirect(route('panel'));
        $this->actingAs($admin)->get(route('panel'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_a_deactivated_user_is_logged_out_on_the_next_request(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff);
        $staff->update(['active' => false]);

        $this->get(route('panel'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_users_can_log_out(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_users_can_change_their_password(): void
    {
        $staff = User::factory()->create(['password' => 'secret-password']);

        $this->actingAs($staff)->put(route('account.password'), [
            'current_password' => 'secret-password',
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(password_verify('new-secret-password', $staff->fresh()->password));
    }

    public function test_password_change_requires_the_correct_current_password(): void
    {
        $staff = User::factory()->create(['password' => 'secret-password']);

        $this->actingAs($staff)->put(route('account.password'), [
            'current_password' => 'wrong-password',
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(password_verify('secret-password', $staff->fresh()->password));
    }
}
