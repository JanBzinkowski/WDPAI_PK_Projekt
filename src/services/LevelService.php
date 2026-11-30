<?php

declare(strict_types=1);

namespace App\Service;

final class LevelService implements ServiceInterface
{
    public const XP_PER_REVIEW = 15;
    public const XP_PER_LEARNED_CARD = 10;
    public const XP_PER_MASTERED_CARD = 25;

    public function calculateTotalXp(int $totalReviewsDone, int $totalCardsLearned = 0, int $masteredCards = 0): int
    {
        return max(0, ($totalReviewsDone * self::XP_PER_REVIEW)
            + ($totalCardsLearned * self::XP_PER_LEARNED_CARD)
            + ($masteredCards * self::XP_PER_MASTERED_CARD));
    }

    /**
     * Wylicza poziom, pasek postępu EXP, tytuł rangi oraz obramówkę poziomu zgodną z Figma.
     *
     * @return array{
     *     level: int,
     *     total_xp: int,
     *     current_level_xp: int,
     *     next_level_xp: int,
     *     xp_in_level: int,
     *     xp_needed_for_next: int,
     *     xp_remaining: int,
     *     progress_percent: int,
     *     rank_title: string,
     *     frame_name: string,
     *     frame_tier_desc: string,
     *     next_frame_name: string,
     *     levels_to_next_frame: int
     * }
     */
    public function getProgression(int $totalXp): array
    {
        $xp = max(0, $totalXp);
        $level = 1;
        $levelStartXp = 0;
        $stepXp = 100;

        while ($xp >= ($levelStartXp + $stepXp)) {
            $levelStartXp += $stepXp;
            $level++;
            $stepXp = 100 + (($level - 1) * 50);
        }

        $nextLevelXp = $levelStartXp + $stepXp;
        $xpInLevel = $xp - $levelStartXp;
        $xpRemaining = max(0, $nextLevelXp - $xp);
        $progressPercent = $stepXp > 0
            ? (int) min(100, max(0, round(($xpInLevel / $stepXp) * 100)))
            : 0;

        $meta = $this->resolveRankAndFrame($level);

        return [
            'level' => $level,
            'total_xp' => $xp,
            'current_level_xp' => $xp,
            'next_level_xp' => $nextLevelXp,
            'xp_in_level' => $xpInLevel,
            'xp_needed_for_next' => $stepXp,
            'xp_remaining' => $xpRemaining,
            'progress_percent' => $progressPercent,
            'rank_title' => $meta['rank_title'],
            'frame_name' => $meta['frame_name'],
            'frame_tier_desc' => $meta['frame_tier_desc'],
            'next_frame_name' => $meta['next_frame_name'],
            'levels_to_next_frame' => $meta['levels_to_next_frame'],
        ];
    }

    /**
     * @return array{
     *     rank_title: string,
     *     frame_name: string,
     *     frame_tier_desc: string,
     *     next_frame_name: string,
     *     levels_to_next_frame: int
     * }
     */
    private function resolveRankAndFrame(int $level): array
    {
        if ($level < 5) {
            return [
                'rank_title' => 'Adept Fiszki',
                'frame_name' => 'Brązowy Laur Ucznia',
                'frame_tier_desc' => 'Odblokowana dla Poziomów 1–4 • Pierwsze kroki w metodzie Leitnera',
                'next_frame_name' => 'Srebrny Laur Systematyczności',
                'levels_to_next_frame' => 5 - $level,
            ];
        }

        if ($level < 10) {
            return [
                'rank_title' => 'Strażnik Pamięci',
                'frame_name' => 'Srebrny Laur Systematyczności',
                'frame_tier_desc' => 'Odblokowana dla Poziomów 5–9 • Srebrne liście wytrwałości',
                'next_frame_name' => 'Złoty Laur Epicki',
                'levels_to_next_frame' => 10 - $level,
            ];
        }

        if ($level < 20) {
            return [
                'rank_title' => 'Mistrz Skupienia',
                'frame_name' => 'Złoty Laur Epicki',
                'frame_tier_desc' => 'Odblokowana dla Poziomów 10–19 • Złote gałązki laurowe symbolizujące regularną naukę',
                'next_frame_name' => 'Cesarski Szmaragdowy Laur',
                'levels_to_next_frame' => 20 - $level,
            ];
        }

        return [
            'rank_title' => 'Cesarski Erudyta',
            'frame_name' => 'Cesarski Szmaragdowy Laur',
            'frame_tier_desc' => 'Odblokowana dla Poziomów 20+ • Najwyższe mistrzostwo pamięci długotrwałej',
            'next_frame_name' => 'Diamentowy Laur Legendy',
            'levels_to_next_frame' => max(1, 30 - $level),
        ];
    }
}
