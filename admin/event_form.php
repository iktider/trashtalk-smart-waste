<?php
/**
 * FILE    : admin/event_form.php
 * OWNER   : Member 4
 * WHO     : Administrator (logged in)
 * KIND    : page
 * PURPOSE : Create or edit a clean-up event.
 * TABLES  : cleanup_events
 * USES    : -
 * TODO    :
 *   1. Fields: title, description, area (from trashtalk_main.areas), date and time, max volunteers
 *   2. created_by = current_id()
 */
require_once __DIR__ . '/../includes/auth.php';
require_login(ROLE_ADMIN);

$pageTitle = 'Add / Edit Event';
require_once __DIR__ . '/../includes/header.php';
?>
<h1>Add / Edit Event</h1>
<div class="card todo">
  <strong>TODO (Member 4):</strong> build this page. See the TODO list at the top of <code>admin/event_form.php</code>.
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
