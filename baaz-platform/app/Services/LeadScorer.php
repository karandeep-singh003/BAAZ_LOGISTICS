<?php

namespace App\Services;

/**
 * Scores an inbound enquiry 0-100 so sales knows which lead to call first.
 * Grade: hot ≥ 65, warm ≥ 40, otherwise cold. Every point is explained in `reasons`.
 */
class LeadScorer
{
    private const FREE_MAIL = ['gmail.com', 'yahoo.com', 'yahoo.co.in', 'hotmail.com', 'outlook.com', 'rediffmail.com', 'icloud.com', 'live.com', 'proton.me', 'protonmail.com'];

    private const VOLUME = ['<5' => 4, '5-20' => 10, '20-100' => 18, '100-500' => 24, '500+' => 28];

    private const FREQUENCY = ['one-time' => 2, 'monthly' => 8, 'weekly' => 12, 'daily' => 16];

    private const TIMELINE = ['exploring' => 2, '3-months' => 6, '1-month' => 10, 'immediate' => 14];

    private const FOCUS_INDUSTRIES = ['pharma-healthcare', 'fmcg', 'e-commerce', 'automotive'];

    /** @return array{score:int, grade:string, reasons:array<int,string>} */
    public function score(array $lead): array
    {
        $score = 0;
        $why = [];

        $add = function (int $points, string $reason) use (&$score, &$why) {
            if ($points > 0) {
                $score += $points;
                $why[] = "+$points $reason";
            }
        };

        $add(self::VOLUME[$lead['monthly_volume'] ?? ''] ?? 0, 'monthly volume '.($lead['monthly_volume'] ?? '-'));
        $add(self::FREQUENCY[$lead['frequency'] ?? ''] ?? 0, 'frequency '.($lead['frequency'] ?? '-'));
        $add(self::TIMELINE[$lead['timeline'] ?? ''] ?? 0, 'timeline '.($lead['timeline'] ?? '-'));

        $domain = strtolower(substr(strrchr((string) ($lead['email'] ?? ''), '@') ?: '', 1));
        if ($domain && ! in_array($domain, self::FREE_MAIL, true)) {
            $add(12, 'company email domain');
        }
        if (! empty($lead['company'])) {
            $add(4, 'company named');
        }
        if (! empty($lead['designation']) && preg_match('/head|director|manager|vp|chief|lead|owner|founder|gm|procurement|supply/i', $lead['designation'])) {
            $add(6, 'decision-maker title');
        }
        if (in_array($lead['industry'] ?? '', self::FOCUS_INDUSTRIES, true)) {
            $add(6, 'focus industry');
        }
        $lanes = array_filter((array) ($lead['lanes'] ?? []));
        if (count($lanes) >= 2) {
            $add(min(8, 3 * count($lanes)), count($lanes).' lanes');
        }
        if (! empty($lead['needs_temperature_control'])) {
            $add(4, 'cold chain (higher value)');
        }

        $score = min(100, $score);
        $grade = $score >= 65 ? 'hot' : ($score >= 40 ? 'warm' : 'cold');

        return ['score' => $score, 'grade' => $grade, 'reasons' => $why];
    }
}
