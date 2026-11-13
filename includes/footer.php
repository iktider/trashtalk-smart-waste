<?php
/** includes/footer.php  -  PAGE BOTTOM (owner: Member 1). Closes what header.php opened. */
$extraJs = $extraJs ?? [];
?>
</main>
<footer class="site-footer">
  <div class="container">TrashTalk &copy; <?= date('Y') ?> &middot; CSE311 Database System project</div>
</footer>
<script>window.TRASHTALK = { baseUrl: <?= json_encode(BASE_URL) ?>, loggedIn: <?= json_encode(is_logged_in()) ?>, role: <?= json_encode(current_role()) ?> };</script>
<script src="<?= e(url('assets/js/main.js')) ?>"></script>
<?php foreach ($extraJs as $js): ?>
  <script src="<?= e(url('assets/js/' . $js)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
