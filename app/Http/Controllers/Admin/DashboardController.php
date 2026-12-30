<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Services\CountService;
use App\Services\Workday;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, CountService $counts): View
    {
        $today = Workday::today();
        $date = $today;

        if ($request->filled('date')) {
            $parsed = Workday::parseDate((string) $request->query('date'));

            if ($parsed === null || $parsed->greaterThan($today)) {
                abort(404);
            }

            $date = $parsed;
        }

        $overview = $counts->dayOverview($date);

        $inbox = Notification::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->limit(30)
            ->get();

        $unreadIds = $inbox->whereNull('read_at')->pluck('id');

        if ($unreadIds->isNotEmpty()) {
            Notification::query()->whereIn('id', $unreadIds)->update(['read_at' => now()]);
        }

        return view('admin.dashboard', [
            'overview' => $overview,
            'inbox' => $inbox,
            'unreadIds' => $unreadIds,
            'date' => $date,
            'isToday' => $date->isSameDay($today),
            'today' => $today,
            'counter' => [
                'isWorkday' => Workday::isWorkday($today),
                'isWeekend' => Workday::isWeekend($today),
                'isHoliday' => ! Workday::isWeekend($today) && Workday::isHoliday($today),
                'isOpen' => Workday::isOpen($today),
                'override' => Workday::override($today),
            ],
        ]);
    }
}
