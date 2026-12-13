<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $notes = $user->notes();

        $weekAgo = now()->subDays(7);
        $twoWeeksAgo = now()->subDays(14);

        $stat = function (?string $sourceType = null) use ($user, $weekAgo, $twoWeeksAgo) {
            $base = fn () => $user->notes()->when($sourceType, fn ($q) => $q->where('source_type', $sourceType));
            $thisWeek = $base()->where('created_at', '>=', $weekAgo)->count();
            $lastWeek = $base()->whereBetween('created_at', [$twoWeeksAgo, $weekAgo])->count();
            $diff = $thisWeek - $lastWeek;

            return ['count' => $base()->count(), 'growth' => ($diff >= 0 ? '+' : '').$diff.' this week'];
        };

        $totalSeconds = (float) $user->notes()->sum('duration');

        return view('dashboard.index', [
            'stats' => [
                'total' => $stat(),
                'audio' => $stat('audio'),
                'recording' => $stat('recording'),
                'quizzes' => $user->quizzes()->count(),
                'minutes' => round($totalSeconds / 60),
            ],
            'recentNotes' => $notes->latest()->take(6)->get(),
            'activity' => $this->activity($user),
        ]);
    }

    /** Notes created per day over the last 7 days, for the bar chart. */
    private function activity($user): array
    {
        $counts = $user->notes()
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->get(['created_at'])
            ->groupBy(fn ($n) => $n->created_at->toDateString())
            ->map->count();

        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $days[] = ['label' => $date->format('D'), 'count' => $counts[$date->toDateString()] ?? 0];
        }

        return $days;
    }
}
