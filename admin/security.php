<?php
$activeNav = 'security';
$pageTitle = 'Security log';
require __DIR__ . '/../includes/admin_header.php';

$rows = db()->query(
    'SELECT s.*, u.full_name FROM security_log s LEFT JOIN users u ON u.id = s.user_id
     ORDER BY s.created_at DESC LIMIT 300'
)->fetchAll();
?>
<div class="card-head"><h2>Security &amp; anti-cheat log</h2></div>
<div class="card">
    <?php if (!$rows): ?>
        <p class="muted">No events logged yet.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Time</th><th>User</th><th>Event</th><th>Detail</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r):
                $isCheat = in_array($r['event_type'], ['tab_switch','window_blur','fullscreen_exit','copy_attempt','paste_attempt','context_menu','login_failed'], true); ?>
                <tr class="<?= $isCheat ? 'row-warn' : '' ?>">
                    <td><?= e($r['created_at']) ?></td>
                    <td><?= e($r['full_name'] ?? '—') ?></td>
                    <td><code><?= e($r['event_type']) ?></code></td>
                    <td><?= e($r['detail']) ?></td>
                    <td><?= e($r['ip_address']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
