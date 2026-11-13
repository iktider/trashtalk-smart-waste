<?php
/**
 * includes/rewards_helper.php  -  POINTS ENGINE (owner: Member 4)
 *
 * HOW THE TWO DATABASES STAY CONNECTED
 *   1. PHP changes trashtalk_main.rewards (the SOURCE table).
 *   2. The triggers in setup/schema.php (trashtalk_triggers) copy the change to trashtalk_engage.rewards.
 *   3. PHP writes the matching row in trashtalk_engage.points_ledger.
 * Steps 1 and 3 run in ONE transaction on the db_main() connection.
 *
 * Other members only call add_points() / get_balance(). Nobody else touches rewards tables.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

/** Make sure a citizen has a rewards row. Call this when a citizen registers. */
function ensure_reward_row(int $userId): void
{
    db_main()->prepare('INSERT IGNORE INTO rewards (user_id, reward_points) VALUES (?, 0)')->execute([$userId]);
}

function get_balance(int $userId): int
{
    $st = db_main()->prepare('SELECT reward_points FROM rewards WHERE user_id = ?');
    $st->execute([$userId]);
    return (int)$st->fetchColumn();
}

/**
 * Give points to a citizen.
 * @param string   $sourceType 'report' | 'event' | 'bonus'
 * @param int|null $sourceId   report_id / event_id the points are for
 */
function add_points(int $userId, int $points, string $sourceType, ?int $sourceId = null): bool
{
    if ($points <= 0) return false;
    ensure_reward_row($userId);
    $pdo = db_main();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE rewards SET reward_points = reward_points + ? WHERE user_id = ?')
            ->execute([$points, $userId]);                                   // trigger copies this to engage
        $rid = $pdo->prepare('SELECT reward_id FROM rewards WHERE user_id = ?');
        $rid->execute([$userId]);
        $rewardId = (int)$rid->fetchColumn();
        $pdo->prepare('INSERT INTO trashtalk_engage.points_ledger (user_id, reward_id, source_type, source_id, points)
                       VALUES (?, ?, ?, ?, ?)')
            ->execute([$userId, $rewardId, $sourceType, $sourceId, $points]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    check_and_award_badges($userId);
    return true;
}

/**
 * Spend points (reward redemption). Returns false when the balance is too low.
 * @param int|null $redemptionId id of the reward_redemptions row
 */
function deduct_points(int $userId, int $points, ?int $redemptionId = null): bool
{
    if ($points <= 0) return false;
    $pdo = db_main();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT reward_id, reward_points FROM rewards WHERE user_id = ? FOR UPDATE');
        $st->execute([$userId]);
        $row = $st->fetch();
        if (!$row || (int)$row['reward_points'] < $points) { $pdo->rollBack(); return false; }

        $pdo->prepare('UPDATE rewards SET reward_points = reward_points - ? WHERE user_id = ?')
            ->execute([$points, $userId]);
        $pdo->prepare('INSERT INTO trashtalk_engage.points_ledger (user_id, reward_id, source_type, source_id, points)
                       VALUES (?, ?, ?, ?, ?)')
            ->execute([$userId, $row['reward_id'], 'redemption', $redemptionId, -$points]);
        $pdo->commit();
        return true;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

/**
 * Give every badge whose points_required the citizen has reached.
 * TODO (Member 4): also award 'Event Volunteer' when the citizen attends an event,
 *                  and call notify() when a badge is earned.
 */
function check_and_award_badges(int $userId): void
{
    $pdo = db_main();
    $pdo->prepare('INSERT IGNORE INTO trashtalk_engage.user_badges (user_id, badge_id)
                   SELECT ?, b.badge_id FROM trashtalk_engage.badges b
                   WHERE b.points_required > 0 AND b.points_required <= ?')
        ->execute([$userId, get_balance($userId)]);
}
