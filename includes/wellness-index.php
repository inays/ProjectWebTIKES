<?php

declare(strict_types=1);

function calculate_wellness_index(PDO $pdo, int $userId): array
{
    $profileQuery = $pdo->prepare(
        'SELECT daily_sleep_target_minutes,weekly_activity_target_minutes,daily_screen_target_minutes,weekly_meal_logging_target
         FROM student_profiles WHERE user_id=?'
    );
    $profileQuery->execute([$userId]);
    $targets = $profileQuery->fetch() ?: [
        'daily_sleep_target_minutes' => 480,
        'weekly_activity_target_minutes' => 150,
        'daily_screen_target_minutes' => 240,
        'weekly_meal_logging_target' => 14,
    ];

    $indicators = [];
    $sleep = $pdo->prepare(
        'SELECT COUNT(*) AS entries,AVG(duration_minutes) AS average_minutes
         FROM sleep_records WHERE user_id=? AND sleep_date BETWEEN DATE_SUB(CURDATE(),INTERVAL 6 DAY) AND CURDATE()'
    );
    $sleep->execute([$userId]);
    $sleep = $sleep->fetch();
    $indicators['Sleep Balance'] = (int)$sleep['entries'] >= 4
        ? min(100, round((float)$sleep['average_minutes'] / max(1,(int)$targets['daily_sleep_target_minutes']) * 100))
        : null;

    $activity = $pdo->prepare(
        'SELECT COUNT(DISTINCT activity_date) AS days,SUM(duration_minutes) AS minutes
         FROM activity_records WHERE user_id=? AND activity_date BETWEEN DATE_SUB(CURDATE(),INTERVAL 6 DAY) AND CURDATE()'
    );
    $activity->execute([$userId]);
    $activity = $activity->fetch();
    $indicators['Physical Activity'] = (int)$activity['days'] >= 3
        ? min(100, round((float)$activity['minutes'] / max(1,(int)$targets['weekly_activity_target_minutes']) * 100))
        : null;

    $meals = $pdo->prepare(
        'SELECT COUNT(*) AS entries,COUNT(DISTINCT meal_date) AS days
         FROM meal_records WHERE user_id=? AND meal_date BETWEEN DATE_SUB(CURDATE(),INTERVAL 6 DAY) AND CURDATE()'
    );
    $meals->execute([$userId]);
    $meals = $meals->fetch();
    $indicators['Nutrition Habit'] = (int)$meals['days'] >= 5
        ? min(100, round((int)$meals['entries'] / max(1,(int)$targets['weekly_meal_logging_target']) * 100))
        : null;

    $digital = $pdo->prepare(
        'SELECT COUNT(*) AS entries,AVG(screen_minutes) AS average_minutes
         FROM digital_records WHERE user_id=? AND record_date BETWEEN DATE_SUB(CURDATE(),INTERVAL 6 DAY) AND CURDATE()'
    );
    $digital->execute([$userId]);
    $digital = $digital->fetch();
    $averageScreen = (float)($digital['average_minutes'] ?? 0);
    $indicators['Digital Balance'] = (int)$digital['entries'] >= 4
        ? ($averageScreen <= 0 ? 100 : min(100, round((int)$targets['daily_screen_target_minutes'] / $averageScreen * 100)))
        : null;

    $mood = $pdo->prepare(
        'SELECT COUNT(*) AS entries,AVG(mood_score) AS average_mood
         FROM mood_records WHERE user_id=? AND mood_date BETWEEN DATE_SUB(CURDATE(),INTERVAL 6 DAY) AND CURDATE()'
    );
    $mood->execute([$userId]);
    $mood = $mood->fetch();
    $indicators['Emotional Wellness'] = (int)$mood['entries'] >= 4
        ? min(100, round((float)$mood['average_mood'] / 5 * 100))
        : null;

    $completeIndicators = array_filter($indicators, static fn (int|null $value): bool => $value !== null);
    $totalScore = count($completeIndicators) === count($indicators)
        ? round(array_sum($completeIndicators) / count($indicators), 1)
        : null;

    $periodStart = date('Y-m-d', strtotime('-6 days'));
    $periodEnd = date('Y-m-d');
    $calculationNote = $totalScore !== null
        ? 'Equal mean of five non-clinical habit indicators; personal targets set by user.'
        : 'Incomplete: all five indicators require minimum recent records before total score is available.';
    $statement = $pdo->prepare(
        'INSERT INTO wellness_scores
        (user_id,period_start,period_end,sleep_balance,physical_activity,nutrition_habit,digital_balance,emotional_wellness,total_score,calculation_note)
        VALUES (?,?,?,?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE sleep_balance=VALUES(sleep_balance),physical_activity=VALUES(physical_activity),
        nutrition_habit=VALUES(nutrition_habit),digital_balance=VALUES(digital_balance),
        emotional_wellness=VALUES(emotional_wellness),total_score=VALUES(total_score),
        calculation_note=VALUES(calculation_note)'
    );
    $statement->execute([
        $userId,$periodStart,$periodEnd,$indicators['Sleep Balance'],$indicators['Physical Activity'],
        $indicators['Nutrition Habit'],$indicators['Digital Balance'],$indicators['Emotional Wellness'],
        $totalScore,$calculationNote,
    ]);

    return [
        'indicators' => $indicators,
        'total' => $totalScore,
        'available' => count($completeIndicators),
        'required' => count($indicators),
        'targets' => $targets,
        'window_start' => date('Y-m-d', strtotime('-6 days')),
        'window_end' => date('Y-m-d'),
    ];
}
