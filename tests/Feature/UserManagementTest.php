<?php

namespace Tests\Feature;

use App\Models\DailyReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create([
            'name' => 'Clinic Admin',
            'username' => 'admin',
            'password' => 'admin-password',
        ]);
    }

    public function test_admin_can_create_a_staff_user(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'New Nurse',
                'username' => 'nurse1',
                'role' => User::ROLE_STAFF,
                'department' => 'dental',
                'designation' => 'Dental Officer',
                'active' => '1',
                'sort_order' => 9,
                'password' => 'secret-password',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status', 'User nurse1 created.');

        $user = User::query()->where('username', 'nurse1')->firstOrFail();

        $this->assertSame(User::ROLE_STAFF, $user->role);
        $this->assertSame('dental', $user->department);
        $this->assertSame('Dental Officer', $user->designation);
        $this->assertSame(9, $user->sort_order);
        $this->assertTrue($user->active);
        $this->assertTrue(password_verify('secret-password', $user->password));
    }

    public function test_admin_role_ignores_department(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Second Admin',
                'username' => 'admin2',
                'role' => User::ROLE_ADMIN,
                'department' => 'dental',
                'active' => '1',
                'password' => 'secret-password',
            ])
            ->assertRedirect(route('admin.users.index'));

        $user = User::query()->where('username', 'admin2')->firstOrFail();

        $this->assertSame(User::ROLE_ADMIN, $user->role);
        $this->assertNull($user->department);
    }

    public function test_staff_creation_requires_a_department(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'No Department',
                'username' => 'nodepartment',
                'role' => User::ROLE_STAFF,
                'department' => '',
                'active' => '1',
                'password' => 'secret-password',
            ])
            ->assertSessionHasErrors('department');

        $this->assertDatabaseMissing('users', ['username' => 'nodepartment']);
    }

    public function test_username_must_be_unique_and_valid(): void
    {
        User::factory()->create(['username' => 'nurse1']);

        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Duplicate',
                'username' => 'nurse1',
                'role' => User::ROLE_STAFF,
                'department' => 'medical',
                'active' => '1',
                'password' => 'secret-password',
            ])
            ->assertSessionHasErrors('username');

        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Bad Name',
                'username' => 'bad name!',
                'role' => User::ROLE_STAFF,
                'department' => 'medical',
                'active' => '1',
                'password' => 'secret-password',
            ])
            ->assertSessionHasErrors('username');
    }

    public function test_password_must_be_at_least_eight_characters(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'name' => 'Short Password',
                'username' => 'shortpass',
                'role' => User::ROLE_STAFF,
                'department' => 'medical',
                'active' => '1',
                'password' => 'short',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_admin_can_update_a_user_without_changing_the_password(): void
    {
        $staff = User::factory()->create([
            'name' => 'Old Name',
            'username' => 'medical1',
            'department' => 'medical',
            'password' => 'secret-password',
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $staff), [
                'name' => 'New Name',
                'username' => 'medical1',
                'role' => User::ROLE_STAFF,
                'department' => 'lab',
                'designation' => 'Lab Technician',
                'active' => '1',
                'sort_order' => 3,
                'password' => '',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status', 'User medical1 updated.');

        $staff->refresh();

        $this->assertSame('New Name', $staff->name);
        $this->assertSame('lab', $staff->department);
        $this->assertSame('Lab Technician', $staff->designation);
        $this->assertSame(3, $staff->sort_order);
        $this->assertTrue(password_verify('secret-password', $staff->password));
    }

    public function test_password_is_changed_only_when_provided_on_update(): void
    {
        $staff = User::factory()->create([
            'username' => 'medical1',
            'password' => 'secret-password',
        ]);

        $payload = [
            'name' => $staff->name,
            'username' => 'medical1',
            'role' => User::ROLE_STAFF,
            'department' => 'medical',
            'active' => '1',
            'password' => 'another-secret',
        ];

        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $staff), $payload)
            ->assertSessionHasNoErrors();

        $this->assertTrue(password_verify('another-secret', $staff->fresh()->password));
        $this->assertFalse(password_verify('secret-password', $staff->fresh()->password));
    }

    public function test_admin_cannot_demote_or_deactivate_themselves(): void
    {
        $this->actingAs($this->admin);

        $this->put(route('admin.users.update', $this->admin), [
            'name' => $this->admin->name,
            'username' => $this->admin->username,
            'role' => User::ROLE_STAFF,
            'department' => 'medical',
            'active' => '1',
            'password' => '',
        ])->assertSessionHas('error', 'You cannot remove your own admin role.');

        $this->assertSame(User::ROLE_ADMIN, $this->admin->fresh()->role);

        $this->put(route('admin.users.update', $this->admin), [
            'name' => $this->admin->name,
            'username' => $this->admin->username,
            'role' => User::ROLE_ADMIN,
            'active' => '0',
            'password' => '',
        ])->assertSessionHas('error', 'You cannot deactivate your own account.');

        $this->assertTrue($this->admin->fresh()->active);
    }

    public function test_admin_cannot_toggle_or_delete_themselves(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.users.toggle', $this->admin))
            ->assertSessionHas('error', 'You cannot deactivate your own account.');
        $this->assertTrue($this->admin->fresh()->active);

        $this->delete(route('admin.users.destroy', $this->admin))
            ->assertSessionHas('error', 'You cannot delete your own account.');
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_admin_can_toggle_a_user_active_state(): void
    {
        $staff = User::factory()->create(['name' => 'Medical Officer One']);

        $this->actingAs($this->admin);

        $this->post(route('admin.users.toggle', $staff))
            ->assertRedirect()
            ->assertSessionHas('status', 'Medical Officer One deactivated. Their history is kept.');
        $this->assertFalse($staff->fresh()->active);

        $this->post(route('admin.users.toggle', $staff))
            ->assertRedirect()
            ->assertSessionHas('status', 'Medical Officer One reactivated.');
        $this->assertTrue($staff->fresh()->active);
    }

    public function test_admin_can_reset_a_users_password_to_a_temporary_one(): void
    {
        $staff = User::factory()->create([
            'username' => 'medical1',
            'password' => 'secret-password',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.users.reset-password', $staff));

        $response->assertRedirect()->assertSessionHas('status');

        $status = (string) session('status');

        $this->assertMatchesRegularExpression('/^Temporary password for medical1: /', $status);
        $this->assertSame(1, preg_match('/^Temporary password for medical1: (\S+)/', $status, $matches));

        $temporary = $matches[1];

        $this->assertTrue(Hash::check($temporary, $staff->fresh()->password));
        $this->assertFalse(Hash::check('secret-password', $staff->fresh()->password));
    }

    public function test_users_with_history_cannot_be_deleted(): void
    {
        $staff = User::factory()->create();

        DailyReport::create([
            'user_id' => $staff->id,
            'work_date' => '2026-03-09',
            'total' => 1,
            'status' => DailyReport::STATUS_SUBMITTED,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $staff))
            ->assertSessionHas('error', 'This user has count history and cannot be deleted. Deactivate them instead.');

        $this->assertDatabaseHas('users', ['id' => $staff->id]);
    }

    public function test_users_without_history_can_be_deleted(): void
    {
        $staff = User::factory()->create(['username' => 'temporary1']);

        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $staff))
            ->assertSessionHas('status', 'User temporary1 deleted.');

        $this->assertDatabaseMissing('users', ['id' => $staff->id]);
    }

    public function test_user_pages_render(): void
    {
        $staff = User::factory()->create([
            'name' => 'Medical Officer One',
            'username' => 'medical1',
        ]);

        $this->actingAs($this->admin);

        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Add user')
            ->assertSee('Medical Officer One')
            ->assertSee('@medical1');

        $this->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('Full name')
            ->assertSee('Create user');

        $this->get(route('admin.users.edit', $staff))
            ->assertOk()
            ->assertSee('Edit Medical Officer One')
            ->assertSee('Save changes');
    }
}
