<?php
/**
 * FILE    : index.php  (LANDING PAGE - public home page)
 * OWNER   : Member 1
 * WHO     : Anyone (logged in or not)
 * PURPOSE : Introduces TrashTalk, shows live numbers, how it works, features, roles,
 *           recycling tips, upcoming clean-up events and an FAQ.
 * TABLES  : users, waste_reports, rewards, areas (trashtalk_main); recycling_tips, cleanup_events (trashtalk_engage)
 * USES    : includes/auth.php, config/database.php
 * LANGUAGES: HTML, CSS (assets/css/landing.css), JavaScript (assets/js/landing.js), PHP, SQL only.
 * TODO (Member 1): replace the sample wording with your own, check it on a phone-size window,
 *                  and keep every database value wrapped in e().
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

/* ---------- live data (the page still works if the database is empty or down) ---------- */
$stats  = ['citizens' => 0, 'reports' => 0, 'completed' => 0, 'points' => 0];
$tips   = [];
$events = [];
try {
    $pdo = db_main();
    $stats['citizens']  = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $stats['reports']   = (int)$pdo->query('SELECT COUNT(*) FROM waste_reports')->fetchColumn();
    $stats['completed'] = (int)$pdo->query("SELECT COUNT(*) FROM waste_reports WHERE status = 'Completed'")->fetchColumn();
    $stats['points']    = (int)$pdo->query('SELECT COALESCE(SUM(reward_points), 0) FROM rewards')->fetchColumn();

    $tips = $pdo->query('SELECT category, title, content FROM trashtalk_engage.recycling_tips ORDER BY tip_id DESC LIMIT 3')->fetchAll();

    $events = $pdo->query('SELECT e.title, e.event_date, a.area_name
                           FROM trashtalk_engage.cleanup_events e
                           JOIN trashtalk_main.areas a ON a.area_id = e.area_id
                           WHERE e.event_date >= NOW()
                           ORDER BY e.event_date LIMIT 3')->fetchAll();
} catch (Throwable $ex) {
    // Keep the landing page visible even when the database is not ready yet.
}

$loggedIn = is_logged_in();
$ctaUrl   = $loggedIn ? url(dashboard_path(current_role())) : url('register.php');
$ctaText  = $loggedIn ? 'Go to my dashboard' : 'Create a free account';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TrashTalk | Smart Waste Management System</title>
  <meta name="description" content="Report waste, track cleanup, join community events and earn eco rewards with TrashTalk.">
  <link rel="stylesheet" href="<?= e(url('assets/css/landing.css')) ?>">
</head>
<body>

<!-- ============ TOP BAR ============ -->
<header class="lp-header" id="top">
  <div class="lp-wrap lp-header-row">
    <a class="lp-logo" href="#top">
      <svg width="30" height="30" viewBox="0 0 32 32" aria-hidden="true"><circle cx="16" cy="16" r="16" fill="#ffffff" opacity=".18"/><path d="M10 11h12l-1 14a2 2 0 0 1-2 2h-6a2 2 0 0 1-2-2L10 11zm2-3h8l1 2H11l1-2z" fill="#ffffff"/></svg>
      TrashTalk
    </a>
    <button class="lp-burger" id="lpBurger" aria-label="Open menu" aria-expanded="false" aria-controls="lpNav">&#9776;</button>
    <nav class="lp-nav" id="lpNav">
      <a href="#how">How it works</a>
      <a href="#features">Features</a>
      <a href="#roles">Who uses it</a>
      <a href="#tips">Recycling tips</a>
      <a href="#events">Events</a>
      <a href="#faq">FAQ</a>
      <?php if ($loggedIn): ?>
        <a class="lp-btn lp-btn-light" href="<?= e($ctaUrl) ?>">Dashboard</a>
      <?php else: ?>
        <a href="<?= e(url('login.php')) ?>">Login</a>
        <a class="lp-btn lp-btn-light" href="<?= e(url('register.php')) ?>">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<!-- ============ HERO ============ -->
<section class="lp-hero">
  <div class="lp-wrap lp-hero-row">
    <div class="lp-hero-text">
      <span class="lp-pill">Cleaner city. Smarter reports. Real rewards.</span>
      <h1>Report waste. Track the cleanup. <span>Earn eco rewards.</span></h1>
      <p>TrashTalk connects citizens, waste collectors and city authorities on one platform. Send a photo of the problem, watch it get fixed, and earn points for helping your community.</p>
      <div class="lp-cta-row">
        <a class="lp-btn lp-btn-primary" href="<?= e($ctaUrl) ?>"><?= e($ctaText) ?></a>
        <?php if (!$loggedIn): ?><a class="lp-btn lp-btn-ghost" href="<?= e(url('login.php')) ?>">Login</a><?php endif; ?>
      </div>
    </div>
    <div class="lp-hero-art" aria-hidden="true">
      <svg viewBox="0 0 320 300" width="100%" height="100%">
        <circle cx="160" cy="150" r="130" fill="#ffffff" opacity=".12"/>
        <circle cx="160" cy="150" r="95" fill="#ffffff" opacity=".12"/>
        <path d="M105 105h110l-9 120a14 14 0 0 1-14 13h-64a14 14 0 0 1-14-13L105 105z" fill="#ffffff"/>
        <rect x="95" y="84" width="130" height="16" rx="8" fill="#e9fffb"/>
        <rect x="140" y="68" width="40" height="14" rx="7" fill="#e9fffb"/>
        <path d="M135 140v70M160 140v70M185 140v70" stroke="#2a9d8f" stroke-width="9" stroke-linecap="round"/>
        <path d="M240 70c20 0 34 14 34 34-20 0-34-14-34-34z" fill="#a7f3d0"/>
        <path d="M76 214c-18 0-30-12-30-30 18 0 30 12 30 30z" fill="#a7f3d0"/>
      </svg>
    </div>
  </div>
</section>

<!-- ============ LIVE NUMBERS ============ -->
<section class="lp-stats">
  <div class="lp-wrap lp-stats-row">
    <div class="lp-stat"><span class="lp-num" data-count="<?= (int)$stats['citizens'] ?>">0</span><small>Citizens joined</small></div>
    <div class="lp-stat"><span class="lp-num" data-count="<?= (int)$stats['reports'] ?>">0</span><small>Reports submitted</small></div>
    <div class="lp-stat"><span class="lp-num" data-count="<?= (int)$stats['completed'] ?>">0</span><small>Problems solved</small></div>
    <div class="lp-stat"><span class="lp-num" data-count="<?= (int)$stats['points'] ?>">0</span><small>Eco points earned</small></div>
  </div>
</section>

<!-- ============ HOW IT WORKS ============ -->
<section class="lp-section" id="how">
  <div class="lp-wrap">
    <h2 class="lp-title">How it works</h2>
    <p class="lp-sub">Three simple steps from a pile of waste to a clean street.</p>
    <div class="lp-steps">
      <div class="lp-step lp-reveal"><span class="lp-step-no">1</span><h3>Report</h3><p>Choose the area and the waste type (plastic, degradable, recyclable and more), add the location and a photo, and send it.</p></div>
      <div class="lp-step lp-reveal"><span class="lp-step-no">2</span><h3>Track</h3><p>A collector who handles that waste type in your area is sent automatically. Follow every status change on a timeline.</p></div>
      <div class="lp-step lp-reveal"><span class="lp-step-no">3</span><h3>Earn</h3><p>When the cleanup is verified you earn eco points. Spend them on rewards, collect badges and climb the leaderboard.</p></div>
    </div>
  </div>
</section>

<!-- ============ FEATURES ============ -->
<section class="lp-section lp-alt" id="features">
  <div class="lp-wrap">
    <h2 class="lp-title">Everything in one platform</h2>
    <p class="lp-sub">Built for citizens, collectors and administrators.</p>
    <div class="lp-cards">
      <article class="lp-card lp-reveal"><div class="lp-ico">&#128247;</div><h3>Citizen reporting</h3><p>Report garbage, illegal dumping or missed pickups with a photo and the exact location.</p></article>
      <article class="lp-card lp-reveal"><div class="lp-ico">&#128269;</div><h3>Issue tracking</h3><p>Pending, Assigned, In Progress, Completed. Every step is saved on a clear timeline.</p></article>
      <article class="lp-card lp-reveal"><div class="lp-ico">&#128666;</div><h3>Waste-type dispatch</h3><p>The right collector is sent for plastic, degradable, recyclable, paper, glass, e-waste or hazardous waste.</p></article>
      <article class="lp-card lp-reveal"><div class="lp-ico">&#127942;</div><h3>Eco points and rewards</h3><p>Earn points for verified reports and events. Redeem coupons and rewards, and earn badges.</p></article>
      <article class="lp-card lp-reveal"><div class="lp-ico">&#128197;</div><h3>Collection schedule</h3><p>See which waste is picked up in your area, on which day and at what time.</p></article>
      <article class="lp-card lp-reveal"><div class="lp-ico">&#127807;</div><h3>Clean-up events</h3><p>Join neighbourhood clean-up events organised through the platform.</p></article>
      <article class="lp-card lp-reveal"><div class="lp-ico">&#128276;</div><h3>Notifications</h3><p>Get a message whenever your report changes, an event is near or a reward is approved.</p></article>
      <article class="lp-card lp-reveal"><div class="lp-ico">&#128202;</div><h3>Admin analytics</h3><p>Charts of reports by status, area and waste type help authorities plan better.</p></article>
    </div>
  </div>
</section>

<!-- ============ WHO USES IT ============ -->
<section class="lp-section" id="roles">
  <div class="lp-wrap">
    <h2 class="lp-title">Who uses TrashTalk</h2>
    <p class="lp-sub">Three kinds of accounts, one shared goal.</p>
    <div class="lp-roles">
      <div class="lp-role lp-reveal"><h3>Citizen</h3><ul><li>Report waste with a photo</li><li>Track progress and rate the result</li><li>Earn points, badges and rewards</li><li>Join clean-up events</li></ul></div>
      <div class="lp-role lp-reveal"><h3>Collector</h3><ul><li>Receive jobs for the waste types you handle</li><li>Update progress from the field</li><li>Upload a proof-of-cleanup photo</li></ul></div>
      <div class="lp-role lp-reveal"><h3>Administrator</h3><ul><li>Verify reports and award points</li><li>Manage collectors, schedules and rewards</li><li>Create events and read the analytics</li></ul></div>
    </div>
  </div>
</section>

<!-- ============ RECYCLING TIPS (from the database) ============ -->
<section class="lp-section lp-alt" id="tips">
  <div class="lp-wrap">
    <h2 class="lp-title">Recycling tips and ideas</h2>
    <p class="lp-sub">Small habits make a big difference.</p>
    <?php if ($tips): ?>
      <div class="lp-cards lp-cards-3">
        <?php foreach ($tips as $t): ?>
          <article class="lp-card lp-reveal">
            <span class="lp-tag"><?= e($t['category']) ?></span>
            <h3><?= e($t['title']) ?></h3>
            <p><?= e($t['content']) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="lp-empty">Recycling tips will appear here soon.</p>
    <?php endif; ?>
  </div>
</section>

<!-- ============ UPCOMING EVENTS (from the database) ============ -->
<section class="lp-section" id="events">
  <div class="lp-wrap">
    <h2 class="lp-title">Upcoming clean-up events</h2>
    <p class="lp-sub">Join your neighbours and earn eco points.</p>
    <?php if ($events): ?>
      <div class="lp-cards lp-cards-3">
        <?php foreach ($events as $ev): ?>
          <article class="lp-card lp-reveal">
            <span class="lp-tag"><?= e($ev['area_name']) ?></span>
            <h3><?= e($ev['title']) ?></h3>
            <p><?= e(fmt_date($ev['event_date'])) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="lp-empty">No events are planned right now. Check back soon.</p>
    <?php endif; ?>
  </div>
</section>

<!-- ============ FAQ ============ -->
<section class="lp-section lp-alt" id="faq">
  <div class="lp-wrap lp-narrow">
    <h2 class="lp-title">Frequently asked questions</h2>
    <div class="lp-faq">
      <div class="lp-faq-item">
        <button class="lp-faq-q" aria-expanded="false">What is TrashTalk?</button>
        <div class="lp-faq-a"><p>TrashTalk is a digital waste management platform that links citizens with collectors and city authorities. It helps report waste problems, follow their solution and encourages eco-friendly behaviour.</p></div>
      </div>
      <div class="lp-faq-item">
        <button class="lp-faq-q" aria-expanded="false">How does TrashTalk work?</button>
        <div class="lp-faq-a"><p>You report a problem, the system sends a collector who handles that waste type in your area, and you follow the progress. After the administrator verifies the cleanup you earn eco points.</p></div>
      </div>
      <div class="lp-faq-item">
        <button class="lp-faq-q" aria-expanded="false">How do I earn eco points?</button>
        <div class="lp-faq-a"><p>You earn points when a report you made is verified by the administrator and when you attend a clean-up event. Points can be redeemed for rewards.</p></div>
      </div>
      <div class="lp-faq-item">
        <button class="lp-faq-q" aria-expanded="false">Is it free to use?</button>
        <div class="lp-faq-a"><p>Yes. Creating a citizen account and reporting waste is free.</p></div>
      </div>
    </div>
  </div>
</section>

<!-- ============ FINAL CALL TO ACTION ============ -->
<section class="lp-final">
  <div class="lp-wrap">
    <h2>Ready to make your area cleaner?</h2>
    <p>Join TrashTalk today and turn small actions into a big change.</p>
    <a class="lp-btn lp-btn-primary" href="<?= e($ctaUrl) ?>"><?= e($ctaText) ?></a>
  </div>
</section>

<footer class="lp-footer">
  <div class="lp-wrap lp-footer-row">
    <span>&copy; <?= date('Y') ?> TrashTalk &middot; CSE311 Database System project</span>
    <span>
      <a href="<?= e(url('login.php')) ?>">Login</a> &middot;
      <a href="<?= e(url('register.php')) ?>">Register</a> &middot;
      <a href="<?= e(url('admin_register.php')) ?>">Admin registration</a>
    </span>
  </div>
</footer>

<script src="<?= e(url('assets/js/landing.js')) ?>"></script>
</body>
</html>
