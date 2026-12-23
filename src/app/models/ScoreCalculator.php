<?php

declare(strict_types=1);

final class ScoreCalculator
{
    public static function calculate(array $fields): ?float
    {
        $total = null;

        foreach ($fields as $field) {
            $maxScore = $field['max_score'] ?? null;

            if ($maxScore === null) {
                continue;
            }

            $status = $field['final_verification'] ?? null;

            if ($status !== 'verified' && $status !== 'rejected') {
                return null;
            }

            $total = ($total ?? 0.0)
                + ($status === 'verified' ? (float) $maxScore : 0.0);
        }

        return $total === null ? null : round($total, 2);
    }
}