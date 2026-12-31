<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DailyReport;
use App\Models\User;
use App\Models\WeeklyReport;
use App\Services\CountService;
use App\Services\WeeklyReportService;
use App\Services\Workday;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private CountService $counts,
        private WeeklyReportService $weekly,
    ) {}

    public function daily(?string $date = null): View
    {
        $day = $this->resolveDate($date);

        return view('admin.reports.daily', [
            'overview' => $this->counts->dayOverview($day),
            'date' => $day,
            'today' => Workday::today(),
        ]);
    }

    public function dailyCsv(?string $date = null): StreamedResponse
    {
        $day = $this->resolveDate($date);
        $overview = $this->counts->dayOverview($day);

        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, ['ECHS Polyclinic — Daily Patient Count Report']);
        fputcsv($handle, ['Date', $day->toDateString(), $day->format('l')]);
        fputcsv($handle, ['Day type', $overview['isWorkday'] ? 'Workday' : ($overview['isHoliday'] ? 'Holiday' : 'Weekend')]);
        fputcsv($handle, ['Total patients', $overview['total']]);
        fputcsv($handle, []);
        fputcsv($handle, ['Staff', 'Designation', 'Department', 'Patients', 'Status', 'Submitted at', 'Closed by', 'Note']);

        foreach ($overview['cards'] as $card) {
            $report = $card['report'];
            $counted = in_array($card['status'], [
                DailyReport::STATUS_SUBMITTED,
                DailyReport::STATUS_EXTENDED,
                DailyReport::STATUS_OPEN,
            ], true);

            fputcsv($handle, [
                $card['user']->name,
                $card['user']->designation ?? '',
                $card['user']->departmentLabel(),
                $counted ? $card['total'] : 0,
                DailyReport::statusMeta($card['status'])['label'],
                $report?->submitted_at?->format('Y-m-d H:i') ?? '',
                $report?->closedBy?->name ?? '',
                $report?->note ?? '',
            ]);
        }

        fputcsv($handle, []);
        fputcsv($handle, ['Department', 'Patients']);

        foreach ($overview['departments'] as $department => $total) {
            fputcsv($handle, [$department, $total]);
        }

        if (! empty($overview['breakdown']['diseases'])) {
            fputcsv($handle, []);
            fputcsv($handle, ['Disease', 'Patients']);

            foreach ($overview['breakdown']['diseases'] as $disease => $total) {
                fputcsv($handle, [$disease, $total]);
            }

            fputcsv($handle, ['Referred (counted as patients)', $overview['breakdown']['referred']]);
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return response()->streamDownload(
            function () use ($csv): void {
                echo $csv;
            },
            "echs-daily-{$day->toDateString()}.csv",
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    public function weeklyIndex(): View
    {
        $reports = WeeklyReport::query()
            ->withCount('items')
            ->orderByDesc('week_start')
            ->limit(60)
            ->get();

        [$currentStart, $currentEnd] = $this->weekly->weekFor(Workday::today());

        $currentReport = $reports->first(
            fn (WeeklyReport $report) => $report->week_start->toDateString() === $currentStart->toDateString()
        );

        return view('admin.reports.weekly.index', [
            'reports' => $reports,
            'currentStart' => $currentStart,
            'currentEnd' => $currentEnd,
            'currentReport' => $currentReport,
        ]);
    }

    public function weeklyGenerate(): RedirectResponse
    {
        [$report] = $this->weekly->generateForWeek(Workday::today());

        return redirect()
            ->route('admin.reports.weekly.show', $report)
            ->with('status', "Weekly report for {$report->label()} is up to date.");
    }

    public function weeklyShow(WeeklyReport $weeklyReport): View
    {
        $weeklyReport->load(['items' => fn ($query) => $query->orderByDesc('total')->orderBy('user_name')]);

        $departmentTotals = $weeklyReport->items
            ->groupBy('department')
            ->map(fn ($items) => (int) $items->sum('total'))
            ->sortDesc();

        return view('admin.reports.weekly.show', [
            'report' => $weeklyReport,
            'departmentTotals' => $departmentTotals,
        ]);
    }

    public function weeklyCsv(WeeklyReport $weeklyReport): StreamedResponse
    {
        $items = $weeklyReport->items()
            ->orderByDesc('total')
            ->orderBy('user_name')
            ->get();

        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, ['ECHS Polyclinic — Weekly Patient Count Report']);
        fputcsv($handle, ['Week', $weeklyReport->week_start->toDateString(), 'to', $weeklyReport->week_end->toDateString()]);
        fputcsv($handle, ['Generated at', $weeklyReport->generated_at->format('Y-m-d H:i')]);
        fputcsv($handle, ['Total patients', $weeklyReport->total]);
        fputcsv($handle, []);
        fputcsv($handle, ['Staff', 'Department', 'Days counted', 'Patients']);

        foreach ($items as $item) {
            fputcsv($handle, [$item->user_name, $item->department ?? '', $item->days_counted, $item->total]);
        }

        fputcsv($handle, []);
        fputcsv($handle, ['Department', 'Patients']);

        foreach ($items->groupBy('department') as $department => $group) {
            fputcsv($handle, [$department ?: 'General', (int) $group->sum('total')]);
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return response()->streamDownload(
            function () use ($csv): void {
                echo $csv;
            },
            "echs-weekly-{$weeklyReport->week_start->toDateString()}.csv",
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    public function closeDay(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'action' => ['required', 'in:submit,absent'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $date = Workday::parseDate($validated['date']);

        if ($date === null) {
            abort(404);
        }

        $user = User::query()->staff()->findOrFail($validated['user_id']);
        $report = $this->counts->ensureReport($user, $date);

        if ($report === null) {
            return back()->with('error', 'That date is not a working day.');
        }

        try {
            $updated = $this->counts->closeByAdmin(
                $report,
                $request->user(),
                $validated['action'],
                $validated['note'] ?? null,
            );
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $message = $validated['action'] === 'absent'
            ? "{$user->name} marked absent for {$date->toDateString()}."
            : "{$user->name}'s day closed at {$updated->total} patients.";

        return back()->with('status', $message);
    }

    private function resolveDate(?string $date): CarbonImmutable
    {
        if ($date === null) {
            return Workday::today();
        }

        $parsed = Workday::parseDate($date);

        if ($parsed === null || $parsed->greaterThan(Workday::today())) {
            abort(404);
        }

        return $parsed;
    }
}
