<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BusinessTime
{
    public const ZONE = 'Asia/Jakarta';

    public static function now(): Carbon
    {
        return Carbon::now(self::ZONE);
    }

    public static function display(mixed $timestamp): string
    {
        if (!$timestamp) return '—';
        $date = $timestamp instanceof CarbonInterface ? $timestamp->copy() : Carbon::parse($timestamp, 'UTC');
        return $date->setTimezone(self::ZONE)->locale('id')->translatedFormat('d M Y, H:i') . ' WIB';
    }

    public static function utcStart(string $date): Carbon
    {
        return Carbon::parse($date, self::ZONE)->startOfDay()->utc();
    }

    public static function period(Request $request): array
    {
        $validated = $request->validate([
            'period' => ['nullable', Rule::in(['today', 'week', 'month', 'year', 'custom'])],
            'start_date' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d'],
            'end_date' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);
        $key = $validated['period'] ?? ($request->filled('start_date') && $request->filled('end_date') ? 'custom' : 'month');
        $now = self::now();
        [$start, $end] = match ($key) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'week' => [$now->copy()->startOfWeek(Carbon::MONDAY), $now->copy()->endOfWeek(Carbon::SUNDAY)],
            'year' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            'custom' => [Carbon::parse($validated['start_date'], self::ZONE)->startOfDay(), Carbon::parse($validated['end_date'], self::ZONE)->endOfDay()],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };
        return ['key' => $key, 'start' => $start, 'end' => $end,
            'utc_start' => $start->copy()->utc(), 'utc_end' => $end->copy()->addDay()->startOfDay()->utc(),
            'label' => $start->locale('id')->translatedFormat('d M Y') . ' — ' . $end->locale('id')->translatedFormat('d M Y')];
    }
}
