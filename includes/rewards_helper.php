<?php
/**
 * includes/rewards_helper.php  -  POINTS ENGINE (owner: Member 4)
 *
 * HOW THE TWO DATABASES STAY CONNECTED
 *   1. PHP changes trashtalk_main.rewards (the SOURCE table).
 *   2. The triggers in database/03_triggers.sql copy the change to trashtalk_engage.rewards.
 *   3. PHP writes the matching row in trashtalk_engage.points_ledger.
 * Steps 1 and 3 run in ONE transaction on the db_main() connection. When the caller already opened a transaction
 * (redeem.php, redemptions.php, event_attendance.php), add_points() and deduct_points() join it. After its commit
 * the caller of add_points() then calls check_and_award_badges() itself.
 *
 * Other members only call add_points() / get_balance(). Nobody else touches rewards tables.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/notification_helper.php';

/** The one badge that is earned by attending a clean-up event instead of by points. */
const EVENT_BADGE = 'Event Volunteer';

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
    $own = !$pdo->inTransaction();
    if ($own) $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE rewards SET reward_points = reward_points + ? WHERE user_id = ?')
            ->execute([$points, $userId]);                                   // trigger copies this to engage
        $rid = $pdo->prepare('SELECT reward_id FROM rewards WHERE user_id = ?');
        $rid->execute([$userId]);
        $rewardId = (int)$rid->fetchColumn();
        $pdo->prepare('INSERT INTO trashtalk_engage.points_ledger (user_id, reward_id, source_type, source_id, points)
                       VALUES (?, ?, ?, ?, ?)')
            ->execute([$userId, $rewardId, $sourceType, $sourceId, $points]);
        if ($own) $pdo->commit();
    } catch (Throwable $ex) {
        if ($own) $pdo->rollBack();
        throw $ex;
    }
    if ($own) check_and_award_badges($userId);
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
    $own = !$pdo->inTransaction();
    if ($own) $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT reward_id, reward_points FROM rewards WHERE user_id = ? FOR UPDATE');
        $st->execute([$userId]);
        $row = $st->fetch();
        if (!$row || (int)$row['reward_points'] < $points) { if ($own) $pdo->rollBack(); return false; }

        $pdo->prepare('UPDATE rewards SET reward_points = reward_points - ? WHERE user_id = ?')
            ->execute([$points, $userId]);
        $pdo->prepare('INSERT INTO trashtalk_engage.points_ledger (user_id, reward_id, source_type, source_id, points)
                       VALUES (?, ?, ?, ?, ?)')
            ->execute([$userId, $row['reward_id'], 'redemption', $redemptionId, -$points]);
        if ($own) $pdo->commit();
        return true;
    } catch (Throwable $ex) {
        if ($own) $pdo->rollBack();
        throw $ex;
    }
}

/**
 * Give every badge the citizen has reached: points badges by balance, and 'Event Volunteer' after the first
 * attended clean-up event. A notification is sent for each new badge. Badges are never taken away.
 */
function check_and_award_badges(int $userId): void
{
    $pdo = db_main();
    $st  = $pdo->prepare('SELECT b.badge_id, b.badge_name FROM trashtalk_engage.badges b
                          WHERE ((b.points_required > 0 AND b.points_required <= ?)
                             OR (b.badge_name = ? AND EXISTS (SELECT 1 FROM trashtalk_engage.event_participants p WHERE p.user_id = ? AND p.attended = 1)))
                            AND NOT EXISTS (SELECT 1 FROM trashtalk_engage.user_badges ub WHERE ub.badge_id = b.badge_id AND ub.user_id = ?)');
    $st->execute([get_balance($userId), EVENT_BADGE, $userId, $userId]);
    $add = $pdo->prepare('INSERT IGNORE INTO trashtalk_engage.user_badges (user_id, badge_id) VALUES (?, ?)');
    foreach ($st->fetchAll() as $badge) {
        $add->execute([$userId, $badge['badge_id']]);
        if ($add->rowCount() === 1) notify($userId, ROLE_USER, 'You earned the badge "' . $badge['badge_name'] . '".');
    }
}
