<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class BookingSummaryController extends Controller
{
    public function index(): View
    {
        $totalBookings = Booking::query()->count();

        $avgMinutes = null;
        $minMinutes = null;
        $maxMinutes = null;

        if ($totalBookings > 0) {
            $durationSql = DB::raw($this->durationMinutesExpression());

            $rawAvg = Booking::query()->avg($durationSql);
            $rawMin = Booking::query()->min($durationSql);
            $rawMax = Booking::query()->max($durationSql);

            $avgMinutes = $rawAvg !== null ? round((float) $rawAvg, 1) : null;
            $minMinutes = $rawMin !== null ? (int) round((float) $rawMin) : null;
            $maxMinutes = $rawMax !== null ? (int) round((float) $rawMax) : null;
        }

        $rooms = Room::query()
            ->withCount('bookings')
            ->orderBy('name')
            ->get();

        return view('admin.booking-summary', [
            'totalBookings' => $totalBookings,
            'avgMinutes' => $avgMinutes,
            'minMinutes' => $minMinutes,
            'maxMinutes' => $maxMinutes,
            'rooms' => $rooms,
        ]);
    }

    private function durationMinutesExpression(): string
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return "(strftime('%s', end_time) - strftime('%s', start_time)) / 60.0";
        }

        return '(TIME_TO_SEC(end_time) - TIME_TO_SEC(start_time)) / 60';
    }
}