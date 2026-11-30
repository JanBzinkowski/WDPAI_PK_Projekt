<?php

declare(strict_types=1);

namespace App\Repository;

interface UserStatsRepositoryInterface extends RepositoryInterface
{
    /**
     * @return array<string, mixed>|null
     */
    public function getStatsForUser(int $userId): ?array;

    /**
     * @return array{active_streak: int, best_streak: int, today_reviews: int}
     */
    public function getActivitySummaryForUser(int $userId, ?string $todayDate = null): array;
}
