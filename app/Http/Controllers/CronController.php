<?php

namespace App\Http\Controllers;

use App\Services\CountService;
use App\Services\WeeklyReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class CronController extends Controller
{
    public function __invoke(Request $request, CountService $counts, WeeklyReportService $weekly): JsonResponse
    {
        $expected = (string) config('app.cron_token');
        $provided = (string) ($request->query('token') ?? $request->header('X-Cron-Token', ''));

        abort_if($expected === '' || ! hash_equals($expected, $provided), 403);

        Artisan::call('schedule:run');

        $closed = $counts->catchUp();
        $weeklyChanged = $weekly->generateDue();

        return response()->json([
            'ok' => true,
            'schedule' => trim(Artisan::output()),
            'closed' => $closed,
            'weekly_changed' => $weeklyChanged,
        ]);
    }
}
