<?php

declare(strict_types=1);

/**
 * @return array{score:int, risk:string, recommendation:string}
 */
function compute_burnout_assessment(
    float $hours,
    string $workload,
    string $stress,
    float $rest
): array {
    $wMap = ['Low' => 10, 'Medium' => 22, 'High' => 34];
    $sMap = ['Low' => 8, 'Medium' => 20, 'High' => 36];

    $hoursScore = 0;
    if ($hours <= 7) {
        $hoursScore = 6;
    } elseif ($hours <= 8) {
        $hoursScore = 14;
    } elseif ($hours <= 9) {
        $hoursScore = 22;
    } elseif ($hours <= 10) {
        $hoursScore = 30;
    } else {
        $hoursScore = 38;
    }

    $restScore = 0;
    if ($rest >= 8) {
        $restScore = 4;
    } elseif ($rest >= 6) {
        $restScore = 10;
    } elseif ($rest >= 4) {
        $restScore = 18;
    } else {
        $restScore = 28;
    }

    $workloadScore = $wMap[$workload] ?? 22;
    $stressScore = $sMap[$stress] ?? 20;

    $raw = $hoursScore + $workloadScore + $stressScore + $restScore;
    $score = (int) min(100, max(0, round($raw * 100 / 120)));

    if ($score >= 70) {
        $risk = 'High';
    } elseif ($score >= 40) {
        $risk = 'Medium';
    } else {
        $risk = 'Low';
    }

    $parts = [];
    if ($hours >= 9) {
        $parts[] = 'Average working hours are elevated; consider boundaries and breaks.';
    }
    if ($stress === 'High') {
        $parts[] = 'Stress is high; prioritize recovery, delegate where possible, and speak with your manager about priorities.';
    }
    if ($workload === 'High') {
        $parts[] = 'Workload is high; clarify expectations and negotiate deadlines if needed.';
    }
    if ($rest < 6) {
        $parts[] = 'Rest is below a healthy range; protect sleep and offline time.';
    }

    if ($risk === 'High') {
        $parts[] = 'Overall risk is high: HR or your manager should be looped in for a concrete recovery plan.';
    } elseif ($risk === 'Medium') {
        $parts[] = 'Monitor trends weekly; small changes to schedule and recovery often prevent escalation.';
    } else {
        $parts[] = 'Keep current habits; re-check after major project changes.';
    }

    $recommendation = implode(' ', array_unique($parts));

    return [
        'score' => $score,
        'risk' => $risk,
        'recommendation' => $recommendation,
    ];
}
