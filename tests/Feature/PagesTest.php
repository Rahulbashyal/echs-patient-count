<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WeeklyReport;
use App\Services\CountService;
use App\Services\Workday;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    private User $staffB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-03-10 10:00:00', Workday::TIMEZONE));

        $this->admin = User::factory()->admin()->create(['name' => 'Clinic Admin']);
        $this->staff = User::factory()->create([
            'name' => 'Medical Officer One',
            'department' => 'medical',
            'sort_order' => 1,
        ]);
        $this->staffB = User::factory()->create([
            'name' => 'Dental Officer One',
            'department' => 'dental',
            'sort_order' => 2,
        ]);
    }

    public function test_login_page_renders_for_guests(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign in')
            ->assertSee('ECHS Polyclinic');
    }

    public function test_admin_pages_render(): void
    {
        $counts = app(CountService::class);
        $counts->addDelta($this->staff, 3);
        $counts->submit($this->staff);
        $counts->addDelta($this->staffB, 4);

        $this->actingAs($this->admin);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Daily report')
            ->assertSee('Medical Officer One');

        $this->get(route('admin.dashboard', ['date' => '2026-03-09']))->assertOk();

        $this->get(route('admin.reports.daily'))
            ->assertOk()
            ->assertSee('Total patients treated')
            ->assertSee('Medical Officer One');

        $this->get(route('admin.reports.daily', ['date' => '2026-03-09']))->assertOk();

        $this->get(route('admin.reports.weekly.index'))
            ->assertOk()
            ->assertSee('Weekly reports');

        $this->post(route('admin.reports.weekly.generate'))
            ->assertRedirect(route('admin.reports.weekly.show', WeeklyReport::query()->firstOrFail()));

        $weekly = WeeklyReport::query()->firstOrFail();

        $this->get(route('admin.reports.weekly.show', $weekly))
            ->assertOk()
            ->assertSee('Medical Officer One')
            ->assertSee('Dental Officer One')
            ->assertSee('Total patients treated');

        $this->get(route('admin.reports.weekly.csv', $weekly))
            ->assertOk()
            ->assertDownload('echs-weekly-2026-03-05.csv');

        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Add user')
            ->assertSee('Medical Officer One');

        $this->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('Full name')
            ->assertSee('Create user');

        $this->get(route('admin.users.edit', $this->staff))
            ->assertOk()
            ->assertSee('Edit Medical Officer One');

        $this->get(route('admin.calendar.index'))
            ->assertOk()
            ->assertSee('Mark as holiday');

        $this->get(route('account.edit'))
            ->assertOk()
            ->assertSee('Change password');

        $this->get(route('panel'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_staff_pages_render(): void
    {
        $this->actingAs($this->staff);

        $this->get(route('panel'))
            ->assertOk()
            ->assertSee('Patients treated today')
            ->assertSee('Medical Officer One');

        $this->get(route('account.edit'))
            ->assertOk()
            ->assertSee('Change password');

        $this->get(route('admin.dashboard'))->assertRedirect(route('panel'));
        $this->get(route('admin.users.index'))->assertRedirect(route('panel'));
    }

    public function test_weekend_and_holiday_dashboards_render(): void
    {
        $this->actingAs($this->admin);

        $this->travelTo(CarbonImmutable::parse('2026-03-14 10:00:00', Workday::TIMEZONE)); // Saturday

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Weekend');

        $this->get(route('admin.reports.daily'))->assertOk();
        $this->get(route('admin.reports.daily', ['date' => '2026-03-14']))->assertOk();
    }
}
