<?php
// alerts.php - System Alerts
require_once 'db.php';
$conn = getDBConnection();

// Auto-generate alerts for low/critical inventory
$conn->query("
    INSERT INTO alerts (alert_type, blood_type, message, severity)
    SELECT 'low_stock', blood_type,
        CONCAT('Low stock: ', blood_type, ' has only ', units_available, ' units remaining.'),
        CASE WHEN units_available <= 5 THEN 'critical' ELSE 'warning' END
    FROM blood_inventory
    WHERE units_available <= 10 AND expiry_date >= CURDATE()
    AND NOT EXISTS (
        SELECT 1 FROM alerts a2
        WHERE a2.blood_type = blood_inventory.blood_type
        AND a2.alert_type = 'low_stock'
        AND a2.is_read = 0
        AND DATE(a2.created_at) = CURDATE()
    )
");

// Mark all as read if requested
if (isset($_POST['mark_all_read'])) {
    $conn->query("UPDATE alerts SET is_read = 1");
}
if (isset($_GET['read'])) {
    $id = (int)$_GET['read'];
    $conn->query("UPDATE alerts SET is_read=1 WHERE id=$id");
}

$alerts = [];
$filter = $_GET['filter'] ?? 'unread';
$where = $filter === 'all' ? '' : 'WHERE is_read = 0';
$res = $conn->query("SELECT * FROM alerts $where ORDER BY severity DESC, created_at DESC");
while ($row = $res->fetch_assoc()) { $alerts[] = $row; }

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BBMS — Alerts</title>
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Syne:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root{--dark:#0d0d0d;--panel:#161616;--border:#2a2a2a;--muted:#555;--text:#e8e8e8;--accent:#ff4757;--green:#2ecc71;--yellow:#f39c12;--mono:'Space Mono',monospace;--sans:'Syne',sans-serif;}
        *{box-sizing:border-box;margin:0;padding:0;}
        body{background:var(--dark);color:var(--text);font-family:var(--sans);min-height:100vh;}
        nav{background:var(--panel);border-bottom:1px solid var(--border);display:flex;align-items:center;gap:2rem;padding:0 2rem;height:56px;position:sticky;top:0;z-index:100;}
        .nav-brand{font-size:1.1rem;font-weight:800;color:var(--accent);letter-spacing:2px;}.nav-brand span{color:var(--text);}
        nav a{color:var(--muted);text-decoration:none;font-size:.85rem;font-weight:600;letter-spacing:1px;}.nav a:hover,nav a.active{color:var(--text);}.nav-spacer{flex:1;}
        main{max-width:900px;margin:0 auto;padding:2rem;}
        .page-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:2rem;flex-wrap:wrap;gap:1rem;}
        .page-title{font-size:2rem;font-weight:800;}
        .controls{display:flex;gap:.75rem;align-items:center;}
        .tab{padding:.4rem .875rem;border-radius:4px;text-decoration:none;font-family:var(--mono);font-size:.72rem;letter-spacing:1px;font-weight:700;border:1px solid var(--border);color:var(--muted);transition:all .2s;}
        .tab:hover,.tab.active{border-color:var(--accent);color:var(--accent);}
        .btn{padding:.5rem 1rem;border-radius:6px;font-weight:700;font-size:.78rem;letter-spacing:1px;cursor:pointer;border:1px solid var(--border);background:transparent;color:var(--muted);transition:all .2s;}
        .btn:hover{border-color:var(--accent);color:var(--accent);}
        .alert-card{background:var(--panel);border:1px solid var(--border);border-radius:8px;padding:1.25rem 1.5rem;margin-bottom:.75rem;display:flex;align-items:flex-start;gap:1rem;transition:border-color .2s;}
        .alert-card:hover{border-color:#333;}
        .alert-card.critical{border-left:3px solid var(--accent);}
        .alert-card.warning{border-left:3px solid var(--yellow);}
        .alert-card.info{border-left:3px solid #3498db;}
        .alert-dot{width:10px;height:10px;border-radius:50%;margin-top:4px;flex-shrink:0;}
        .dot-critical{background:var(--accent);box-shadow:0 0 8px var(--accent);}
        .dot-warning{background:var(--yellow);}
        .dot-info{background:#3498db;}
        .alert-body{flex:1;}
        .alert-type{font-family:var(--mono);font-size:.68rem;letter-spacing:2px;text-transform:uppercase;color:var(--muted);margin-bottom:.3rem;}
        .alert-msg{font-size:.9rem;line-height:1.5;margin-bottom:.3rem;}
        .alert-meta{font-family:var(--mono);font-size:.7rem;color:var(--muted);}
        .alert-actions{display:flex;gap:.5rem;align-items:center;}
        .dismiss-btn{color:var(--muted);text-decoration:none;font-family:var(--mono);font-size:.7rem;transition:color .2s;}.dismiss-btn:hover{color:var(--accent);}
        .badge{display:inline-block;padding:1px 7px;border-radius:4px;font-family:var(--mono);font-size:.65rem;font-weight:700;text-transform:uppercase;}
        .badge-critical{background:#e74c3c22;color:var(--accent);border:1px solid #e74c3c44;}
        .badge-warning{background:#f39c1222;color:var(--yellow);border:1px solid #f39c1244;}
        .badge-info{background:#3498db22;color:#3498db;border:1px solid #3498db44;}
        .empty-state{text-align:center;padding:4rem;color:var(--muted);font-family:var(--mono);}
    </style>
</head>
<body>
<nav>
    <div class="nav-brand">BB<span>MS</span></div>
    <a href="index.php">Dashboard</a><a href="donors.php">Donors</a><a href="inventory.php">Inventory</a>
    <a href="requests.php">Requests</a><a href="hospitals.php">Hospitals</a><a href="alerts.php" class="active">Alerts</a>
    <div class="nav-spacer"></div>
</nav>
<main>
    <div class="page-header">
        <div class="page-title">Alerts</div>
        <div class="controls">
            <a href="?filter=unread" class="tab <?= $filter==='unread'?'active':'' ?>">UNREAD</a>
            <a href="?filter=all" class="tab <?= $filter==='all'?'active':'' ?>">ALL</a>
            <form method="POST" style="display:inline;">
                <button type="submit" name="mark_all_read" class="btn">Mark All Read</button>
            </form>
        </div>
    </div>

    <?php if (empty($alerts)): ?>
    <div class="empty-state">✓ NO ACTIVE ALERTS</div>
    <?php else: ?>
    <?php foreach ($alerts as $a): ?>
    <div class="alert-card <?= htmlspecialchars($a['severity']) ?>">
        <div class="alert-dot dot-<?= htmlspecialchars($a['severity']) ?>"></div>
        <div class="alert-body">
            <div class="alert-type">
                <?= htmlspecialchars(str_replace('_',' ',$a['alert_type'])) ?>
                <?php if ($a['blood_type']): ?> · <?= htmlspecialchars($a['blood_type']) ?><?php endif; ?>
                &nbsp;<span class="badge badge-<?= $a['severity'] ?>"><?= $a['severity'] ?></span>
            </div>
            <div class="alert-msg"><?= htmlspecialchars($a['message']) ?></div>
            <div class="alert-meta"><?= date('M j Y, g:ia', strtotime($a['created_at'])) ?></div>
        </div>
        <div class="alert-actions">
            <?php if (!$a['is_read']): ?>
            <a href="?read=<?= $a['id'] ?>&filter=<?= $filter ?>" class="dismiss-btn">Dismiss</a>
            <?php else: ?>
            <span style="font-family:var(--mono);font-size:.68rem;color:#333">READ</span>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</main>
</body>
</html>
