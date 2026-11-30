<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\NotFoundException;
use App\Repository\UserStatsRepositoryInterface;

final class UserStatsService implements ServiceInterface
{
    private UserStatsRepositoryInterface $statsRepository;
    private LevelService $levelService;

    public function __construct(
        UserStatsRepositoryInterface $statsRepository,
        ?LevelService $levelService = null
    ) {
        $this->statsRepository = $statsRepository;
        $this->levelService = $levelService ?? new LevelService();
    }

    /**
     * Pobiera zagregowane statystyki użytkownika z widoku v_user_stats wraz z poziomem i serią.
     *
     * @return array<string, mixed>
     * @throws NotFoundException
     */
    public function getUserStats(int $userId, ?string $todayDate = null): array
    {
        $row = $this->statsRepository->getStatsForUser($userId);
        if ($row === null) {
            throw new NotFoundException('Nie znaleziono statystyk użytkownika.');
        }

        $activity = $this->statsRepository->getActivitySummaryForUser($userId, $todayDate);

        $totalDecks = (int) ($row['total_decks'] ?? 0);
        $totalCardsLearned = (int) ($row['total_cards_learned'] ?? 0);
        $totalReviewsDone = (int) ($row['total_reviews_done'] ?? 0);
        $box1 = (int) ($row['box_1_count'] ?? 0);
        $box2 = (int) ($row['box_2_count'] ?? 0);
        $box3 = (int) ($row['box_3_count'] ?? 0);
        $box4 = (int) ($row['box_4_count'] ?? 0);
        $box5 = (int) ($row['box_5_count'] ?? 0);

        $viewMaxStreak = (int) ($row['current_streak'] ?? 0);
        $bestStreak = max($viewMaxStreak, $activity['best_streak']);
        $currentStreak = $activity['active_streak'] > 0 ? $activity['active_streak'] : $viewMaxStreak;
        $todayReviews = $activity['today_reviews'];

        $totalXp = $this->levelService->calculateTotalXp($totalReviewsDone, $totalCardsLearned, $box5);
        $todayXp = $todayReviews * LevelService::XP_PER_REVIEW;
        $progression = $this->levelService->getProgression($totalXp);

        return [
            'user_id' => (int) $row['user_id'],
            'username' => (string) ($row['username'] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
            'role' => (string) ($row['role'] ?? 'USER'),
            'avatar_path' => isset($row['avatar_path']) && $row['avatar_path'] !== '' ? (string) $row['avatar_path'] : null,
            'coins' => (int) ($row['coins'] ?? 0),
            'gems' => (int) ($row['gems'] ?? 0),
            'total_reviews_done' => $totalReviewsDone,
            'today_reviews' => $todayReviews,
            'today_xp' => $todayXp,
            'current_streak' => $currentStreak,
            'best_streak' => $bestStreak,
            'total_decks' => $totalDecks,
            'total_cards_learned' => $totalCardsLearned,
            'boxes' => [
                1 => $box1,
                2 => $box2,
                3 => $box3,
                4 => $box4,
                5 => $box5,
            ],
            'progression' => $progression,
        ];
    }
}
