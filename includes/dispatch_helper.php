<?php
/**
 * includes/dispatch_helper.php  -  WASTE-TYPE-BASED COLLECTOR DISPATCH (owner: Member 3)
 *
 * Called by Member 2 right after a citizen submits a report:
 *      dispatch_report($reportId, 'auto');
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

/**
 * Find the best collector for a report.
 * Rules (implement in this order):
 *   1. collector is active and availability = 'available'
 *   2. collector handles the report's waste type   (collector_waste_types)
 *   3. collector covers the report's area          (collectors.area_id)
 *   4. among the matches, pick the one with the FEWEST open dispatches
 *      (dispatch_status 'Assigned' or 'In Progress')
 * @return int|null collector_id, or null when nobody matches
 * TODO (Member 3): write the SQL.
 */
function find_best_collector(int $reportId): ?int
{
    return null;
}

/**
 * Send a collector to a report.
 *  - $mode 'auto'   : pick with find_best_collector(); returns false when nobody matches (report stays Pending)
 *  - $mode 'manual' : use $collectorId chosen by the admin
 * Must: insert into collector_dispatch, set waste_reports.collector_id,
 *       call change_report_status(..., 'Assigned', ...) and notify() the collector and the citizen.
 * TODO (Member 3)
 */
function dispatch_report(int $reportId, string $mode = 'auto', ?int $collectorId = null): bool
{
    return false;
}
