<?php
/**
 * FILE    : includes/rewards_helper.php
 * OWNER   : Member 4
 * PURPOSE : Maintain citizen reward balances, points history and badge awards.
 * TABLES  : trashtalk_main.rewards, trashtalk_engage.points_ledger, badges, user_badges
 * USES    : database.php, functions.php, notification_helper.php
 * TODO    :
 *   1. Keep trashtalk_main.rewards as the only writable balance table.
 *   2. Record every earning or refund in points_ledger through add_points().
 *   3. Deduct points only through deduct_points().
 *   4. Award point badges and event-attendance badges without duplicate rows.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/notification_helper.php';

/** Ensure that a citizen has a source reward row in trashtalk_main. */
function ensure_reward_row(int $userId): void
{
    if ($userId <= 0) {
        return;
    }

    db_main()->prepare(
        'INSERT IGNORE INTO rewards (user_id, reward_points) VALUES (?, 0)'
    )->execute([$userId]);
}

/** Return the current balance from the source table, never the mirror. */
function get_balance(int $userId): int
{
    if ($userId <= 0) {
        return 0;
    }

    $statement = db_main()->prepare(
        'SELECT reward_points FROM rewards WHERE user_id = ?'
    );
    $statement->execute([$userId]);
    $balance = $statement->fetchColumn();

    return $balance === false ? 0 : (int) $balance;
}

/**
 * Add earned or refunded points and write the matching ledger entry.
 * The database trigger mirrors the balance into trashtalk_engage.rewards.
 */
function add_points(
    int $userId,
    int $points,
    string $sourceType,
    ?int $sourceId = null
): bool {
    $allowedSources = ['report', 'event', 'redemption', 'bonus'];

    if ($userId <= 0 || $points <= 0 || !in_array($sourceType, $allowedSources, true)) {
        return false;
    }

    $pdo = db_main();
    $ownsTransaction = !$pdo->inTransaction();

    if ($ownsTransaction) {
        $pdo->beginTransaction();
    }

    try {
        ensure_reward_row($userId);

        $pdo->prepare(
            'UPDATE rewards SET reward_points = reward_points + ? WHERE user_id = ?'
        )->execute([$points, $userId]);

        $statement = $pdo->prepare(
            'SELECT reward_id FROM rewards WHERE user_id = ?'
        );
        $statement->execute([$userId]);
        $rewardId = (int) $statement->fetchColumn();

        if ($rewardId <= 0) {
            throw new RuntimeException('Could not find the citizen reward account.');
        }

        $pdo->prepare(
            'INSERT INTO trashtalk_engage.points_ledger
                (user_id, reward_id, source_type, source_id, points)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$userId, $rewardId, $sourceType, $sourceId, $points]);

        if ($ownsTransaction) {
            $pdo->commit();
        }
    } catch (Throwable $exception) {
        if ($ownsTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    // Badge awards are a secondary action. Do not report a points failure after
    // the balance and ledger have already committed successfully.
    if ($ownsTransaction) {
        try {
            check_and_award_badges($userId);
        } catch (Throwable $exception) {
            error_log('TrashTalk badge award failed for user ' . $userId . ': ' . $exception->getMessage());
        }
    }

    return true;
}

/** Deduct points safely; callers may include this in a larger transaction. */
function deduct_points(int $userId, int $points, ?int $redemptionId = null): bool
{
    if ($userId <= 0 || $points <= 0) {
        return false;
    }

    $pdo = db_main();
    $ownsTransaction = !$pdo->inTransaction();

    if ($ownsTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $statement = $pdo->prepare(
            'SELECT reward_id, reward_points FROM rewards WHERE user_id = ? FOR UPDATE'
        );
        $statement->execute([$userId]);
        $reward = $statement->fetch();

        if (!$reward || (int) $reward['reward_points'] < $points) {
            if ($ownsTransaction) {
                $pdo->rollBack();
            }
            return false;
        }

        $pdo->prepare(
            'UPDATE rewards SET reward_points = reward_points - ? WHERE user_id = ?'
        )->execute([$points, $userId]);

        $pdo->prepare(
            "INSERT INTO trashtalk_engage.points_ledger
                (user_id, reward_id, source_type, source_id, points)
             VALUES (?, ?, 'redemption', ?, ?)"
        )->execute([$userId, (int) $reward['reward_id'], $redemptionId, -$points]);

        if ($ownsTransaction) {
            $pdo->commit();
        }

        return true;
    } catch (Throwable $exception) {
        if ($ownsTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

/**
 * Award all reached point badges. Badges with zero points_required are treated
 * as event-based and are awarded only after confirmed event attendance.
 */
function check_and_award_badges(int $userId, bool $eventVolunteer = false): void
{
    if ($userId <= 0) {
        return;
    }

    $balance = get_balance($userId);
    $pdo = db_engage();
    $statement = $pdo->prepare(
        'SELECT badge_id, badge_name
           FROM badges
          WHERE (points_required > 0 AND points_required <= ?)
             OR (points_required = 0 AND ? = 1)'
    );
    $statement->execute([$balance, $eventVolunteer ? 1 : 0]);

    $insert = $pdo->prepare(
        'INSERT IGNORE INTO user_badges (user_id, badge_id) VALUES (?, ?)'
    );

    foreach ($statement->fetchAll() as $badge) {
        $insert->execute([$userId, (int) $badge['badge_id']]);

        if ($insert->rowCount() > 0) {
            try {
                notify(
                    $userId,
                    'user',
                    'Congratulations! You earned the ' . $badge['badge_name'] . ' badge.'
                );
            } catch (Throwable $exception) {
                error_log('TrashTalk badge notification failed for user ' . $userId . ': ' . $exception->getMessage());
            }
        }
    }
}
