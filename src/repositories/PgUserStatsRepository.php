<?php

declare(strict_types=1);

namespace App\Repository;

final class PgUserStatsRepository extends BaseRepository implements UserStatsRepositoryInterface
{
    public function getStatsForUser(int $userId): ?array
    {
        return $this->fetchOne('SELECT * FROM v_user_stats WHERE user_id = :user_id', [
            'user_id' => $userId,
        ]);
    }

    public function getActivitySummaryForUser(int $userId, ?string $todayDate = null): array
    {
        $today = $todayDate ?? date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime($today . ' -1 day'));

        $maxRow = $this->fetchOne(
            'SELECT COALESCE(MAX(streak_days), 0) AS best_streak FROM daily_activity WHERE user_id = :user_id',
            ['user_id' => $userId]
        );
        $bestStreak = isset($maxRow['best_streak']) ? (int) $maxRow['best_streak'] : 0;

        $recentRows = $this->fetchAll(
            'SELECT activity_date, reviews_count, streak_days
             FROM daily_activity
             WHERE user_id = :user_id
             ORDER BY activity_date DESC
             LIMIT 2',
            ['user_id' => $userId]
        );

        $todayReviews = 0;
        $activeStreak = 0;

        foreach ($recentRows as $idx => $row) {
            $dateStr = substr((string) ($row['activity_date'] ?? ''), 0, 10);
            if ($dateStr === $today) {
                $todayReviews = (int) ($row['reviews_count'] ?? 0);
                $activeStreak = (int) ($row['streak_days'] ?? 0);
                break;
            }
            if ($idx === 0 && $dateStr === $yesterday) {
                $activeStreak = (int) ($row['streak_days'] ?? 0);
            }
        }

        return [
            'active_streak' => $activeStreak,
            'best_streak' => max($bestStreak, $activeStreak),
            'today_reviews' => $todayReviews,
        ];
    }
}
