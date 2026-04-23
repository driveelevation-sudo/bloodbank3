<?php
// index.php - BBMS Dashboard
require_once 'db.php';
$conn = getDBConnection();

// Summary stats
$stats = [];

$res = $conn->query("SELECT SUM(units_available) as total FROM blood_inventory WHERE status != 'expired'");
$stats['total_units'] = $res->fetch_assoc()['total'] ?? 0;

$res = $conn->query("SELECT COUNT(*) as cnt FROM donors WHERE is_eligible = 1");
$stats['active_donors'] = $res->fetch_assoc()['cnt'] ?? 0;

$res = $conn->query("SELECT COUNT(*) as cnt FROM blood_requests WHERE status = 'pending'");
$stats['pending_requests'] = $res->fetch_assoc()['cnt'] ?? 0;

$res = $conn->query("SELECT COUNT(*) as cnt FROM alerts WHERE is_read = 0 AND severity IN ('warning','critical')");
$stats['active_alerts'] = $res->fetch_assoc()['cnt'] ?? 0;

// Inventory by blood type
$inventory = [];
$res = $conn->query("SELECT blood_type, units_available, status FROM blood_inventory WHERE expiry_date >= CURDATE() ORDER BY blood_type");
while ($row = $res->fetch_assoc()) {
    $inventory[] = $row;
}

// Recent requests
$requests = [];
$res = $conn->query("
    SELECT br.id, br.blood_type, br.units_requested, br.urgency, br.status, br.request_date,
           h.name AS hospital_name
    FROM blood_requests br
    LEFT JOIN hospitals h ON br.hospital_id = h.id
    ORDER BY br.request_date DESC
    LIMIT 8
");
while ($row = $res->fetch_assoc()) {
    $requests[] = $row;
}

// Alerts
$alerts = [];
$res = $conn->query("SELECT * FROM alerts WHERE is_read = 0 ORDER BY severity DESC, created_at DESC LIMIT 5");
while ($row = $res->fetch_assoc()) {
    $alerts[] = $row;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BBMS — Blood Bank Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Syne:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --red:    #c0392b;
            --red-lt: #e74c3c;
            --dark:   #0d0d0d;
            --panel:  #161616;
            --border: #2a2a2a;
            --muted:  #555;
            --text:   #e8e8e8;
            --accent: #ff4757;
            --green:  #2ecc71;
            --yellow: #f39c12;
            --mono: 'Space Mono', monospace;
            --sans: 'Syne', sans-serif;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: var(--dark); color: var(--text); font-family: var(--sans); min-height: 100vh; }

        /* NAV */
        nav {
            background: var(--panel);
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; gap: 2rem;
            padding: 0 2rem; height: 56px;
            position: sticky; top: 0; z-index: 100;
        }
        .nav-brand { font-size: 1.1rem; font-weight: 800; color: var(--accent); letter-spacing: 2px; }
        .nav-brand span { color: var(--text); }
        nav a { color: var(--muted); text-decoration: none; font-size: .85rem; font-weight: 600; letter-spacing: 1px; transition: color .2s; }
        nav a:hover, nav a.active { color: var(--text); }
        .nav-spacer { flex: 1; }
        .nav-alert-badge {
            background: var(--accent); color: #fff;
            font-family: var(--mono); font-size: .7rem;
            padding: 2px 8px; border-radius: 99px;
        }

        /* LAYOUT */
        main { max-width: 1280px; margin: 0 auto; padding: 2rem; }
        .page-title { font-size: 2rem; font-weight: 800; margin-bottom: .25rem; }
        .page-sub { color: var(--muted); font-family: var(--mono); font-size: .8rem; margin-bottom: 2rem; }

        /* STAT CARDS */
        .stats-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 1rem; margin-bottom: 2rem; }
        .stat-card {
            background: var(--panel); border: 1px solid var(--border);
            border-radius: 8px; padding: 1.25rem 1.5rem;
        }
        .stat-label { font-size: .7rem; letter-spacing: 2px; color: var(--muted); text-transform: uppercase; font-family: var(--mono); margin-bottom: .5rem; }
        .stat-value { font-size: 2.4rem; font-weight: 800; line-height: 1; }
        .stat-value.red { color: var(--accent); }
        .stat-value.green { color: var(--green); }
        .stat-value.yellow { color: var(--yellow); }

        /* GRID 2-COL */
        .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem; }
        .three-col { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem; }
        .span-2 { grid-column: span 2; }

        /* PANELS */
        .panel { background: var(--panel); border: 1px solid var(--border); border-radius: 8px; overflow: hidden; }
        .panel-header {
            display: flex; align-items: center; justify-content: space-between;
            padding: .875rem 1.25rem; border-bottom: 1px solid var(--border);
        }
        .panel-title { font-weight: 800; font-size: .9rem; letter-spacing: 1px; }
        .panel-action { font-family: var(--mono); font-size: .72rem; color: var(--accent); text-decoration: none; }
        .panel-body { padding: 1.25rem; }

        /* BLOOD TYPE GRID */
        .blood-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: .75rem; }
        .blood-card {
            border-radius: 6px; padding: .875rem;
            border: 1px solid var(--border); text-align: center;
        }
        .blood-card .btype { font-family: var(--mono); font-size: 1.3rem; font-weight: 700; margin-bottom: .3rem; }
        .blood-card .bunits { font-size: .78rem; color: var(--muted); font-family: var(--mono); }
        .blood-card.available { border-color: #2ecc7155; background: #2ecc7108; }
        .blood-card.available .btype { color: var(--green); }
        .blood-card.low { border-color: #f39c1255; background: #f39c1208; }
        .blood-card.low .btype { color: var(--yellow); }
        .blood-card.critical { border-color: #e74c3c55; background: #e74c3c10; }
        .blood-card.critical .btype { color: var(--accent); }

        /* TABLE */
        table { width: 100%; border-collapse: collapse; font-size: .83rem; }
        th { text-align: left; padding: .5rem .75rem; font-family: var(--mono); font-size: .68rem; letter-spacing: 1.5px; color: var(--muted); border-bottom: 1px solid var(--border); text-transform: uppercase; }
        td { padding: .6rem .75rem; border-bottom: 1px solid #1e1e1e; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #1a1a1a; }

        /* BADGES */
        .badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-family: var(--mono); font-size: .68rem; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; }
        .badge-pending  { background: #f39c1222; color: var(--yellow); border: 1px solid #f39c1244; }
        .badge-approved { background: #2ecc7122; color: var(--green);  border: 1px solid #2ecc7144; }
        .badge-fulfilled{ background: #3498db22; color: #3498db;       border: 1px solid #3498db44; }
        .badge-cancelled{ background: #ffffff11; color: var(--muted);  border: 1px solid #333; }
        .badge-urgent   { background: #e74c3c22; color: var(--accent); border: 1px solid #e74c3c44; }
        .badge-emergency{ background: var(--accent); color: #fff; }
        .badge-routine  { background: #ffffff11; color: var(--muted); border: 1px solid #333; }

        /* ALERTS */
        .alert-item { display: flex; gap: .75rem; align-items: flex-start; padding: .75rem 0; border-bottom: 1px solid #1e1e1e; }
        .alert-item:last-child { border-bottom: none; }
        .alert-dot { width: 8px; height: 8px; border-radius: 50%; margin-top: 5px; flex-shrink: 0; }
        .alert-dot.critical { background: var(--accent); box-shadow: 0 0 6px var(--accent); }
        .alert-dot.warning  { background: var(--yellow); }
        .alert-dot.info     { background: #3498db; }
        .alert-msg { font-size: .82rem; line-height: 1.5; }
        .alert-time { font-family: var(--mono); font-size: .68rem; color: var(--muted); margin-top: 2px; }

        /* QUICK ACTIONS */
        .action-btn {
            display: block; width: 100%; padding: .875rem 1rem;
            border-radius: 6px; text-align: center; text-decoration: none;
            font-weight: 700; font-size: .82rem; letter-spacing: 1px;
            transition: all .2s; margin-bottom: .5rem; border: 1px solid transparent;
        }
        .action-btn:last-child { margin-bottom: 0; }
        .action-btn-primary   { background: var(--accent); color: #fff; }
        .action-btn-primary:hover { background: var(--red); }
        .action-btn-secondary { background: transparent; border-color: var(--border); color: var(--text); }
        .action-btn-secondary:hover { border-color: var(--accent); color: var(--accent); }

        @media (max-width: 900px) {
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .two-col, .three-col { grid-template-columns: 1fr; }
            .blood-grid { grid-template-columns: repeat(4,1fr); }
        }
    </style>
</head>
<body>

<nav>
    <div class="nav-brand">BB<span>MS</span></div>
    <a href="index.php" class="active">Dashboard</a>
    <a href="donors.php">Donors</a>
    <a href="inventory.php">Inventory</a>
    <a href="requests.php">Requests</a>
    <a href="hospitals.php">Hospitals</a>
    <a href="alerts.php">Alerts</a>
    <div class="nav-spacer"></div>
    <?php if ($stats['active_alerts'] > 0): ?>
    <a href="alerts.php"><span class="nav-alert-badge"><?= $stats['active_alerts'] ?> ALERTS</span></a>
    <?php endif; ?>
</nav>

<main>
    <div class="page-title">Dashboard</div>
    <div class="page-sub">AWS CLOUD-BASED DYNAMIC BLOOD BANK MANAGEMENT SYSTEM // REAL-TIME OVERVIEW</div>

    <!-- STAT CARDS -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Total Units</div>
            <div class="stat-value"><?= number_format($stats['total_units']) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Active Donors</div>
            <div class="stat-value green"><?= number_format($stats['active_donors']) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Pending Requests</div>
            <div class="stat-value yellow"><?= $stats['pending_requests'] ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Active Alerts</div>
            <div class="stat-value red"><?= $stats['active_alerts'] ?></div>
        </div>
    </div>

    <div class="two-col">

        <!-- BLOOD INVENTORY -->
        <div class="panel">
            <div class="panel-header">
                <div class="panel-title">BLOOD INVENTORY</div>
                <a href="inventory.php" class="panel-action">MANAGE →</a>
            </div>
            <div class="panel-body">
                <div class="blood-grid">
                    <?php foreach ($inventory as $inv): ?>
                    <div class="blood-card <?= htmlspecialchars($inv['status']) ?>">
                        <div class="btype"><?= htmlspecialchars($inv['blood_type']) ?></div>
                        <div class="bunits"><?= $inv['units_available'] ?> units</div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- QUICK ACTIONS + ALERTS -->
        <div style="display: flex; flex-direction: column; gap: 1.5rem;">
            <div class="panel">
                <div class="panel-header"><div class="panel-title">QUICK ACTIONS</div></div>
                <div class="panel-body">
                    <a href="add_donor.php" class="action-btn action-btn-primary">+ Register New Donor</a>
                    <a href="add_request.php" class="action-btn action-btn-secondary">+ New Blood Request</a>
                    <a href="add_donation.php" class="action-btn action-btn-secondary">+ Record Donation</a>
                    <a href="alerts.php" class="action-btn action-btn-secondary">View All Alerts</a>
                </div>
            </div>

            <div class="panel">
                <div class="panel-header">
                    <div class="panel-title">ACTIVE ALERTS</div>
                    <a href="alerts.php" class="panel-action">ALL →</a>
                </div>
                <div class="panel-body">
                    <?php if (empty($alerts)): ?>
                        <p style="color: var(--muted); font-size: .82rem;">No active alerts.</p>
                    <?php else: ?>
                        <?php foreach ($alerts as $a): ?>
                        <div class="alert-item">
                            <div class="alert-dot <?= htmlspecialchars($a['severity']) ?>"></div>
                            <div>
                                <div class="alert-msg"><?= htmlspecialchars($a['message']) ?></div>
                                <div class="alert-time"><?= date('M j, g:ia', strtotime($a['created_at'])) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>

    <!-- RECENT REQUESTS -->
    <div class="panel">
        <div class="panel-header">
            <div class="panel-title">RECENT BLOOD REQUESTS</div>
            <a href="requests.php" class="panel-action">ALL REQUESTS →</a>
        </div>
        <table>
            <thead>
                <tr>
                    <th>#</th><th>Hospital</th><th>Blood Type</th>
                    <th>Units</th><th>Urgency</th><th>Status</th><th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $r): ?>
                <tr>
                    <td style="font-family:var(--mono);color:var(--muted)"><?= $r['id'] ?></td>
                    <td><?= htmlspecialchars($r['hospital_name'] ?? 'N/A') ?></td>
                    <td><strong style="font-family:var(--mono)"><?= htmlspecialchars($r['blood_type']) ?></strong></td>
                    <td><?= $r['units_requested'] ?></td>
                    <td><span class="badge badge-<?= $r['urgency'] ?>"><?= $r['urgency'] ?></span></td>
                    <td><span class="badge badge-<?= $r['status'] ?>"><?= $r['status'] ?></span></td>
                    <td style="font-family:var(--mono);font-size:.72rem;color:var(--muted)"><?= date('M j Y', strtotime($r['request_date'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</main>
</body>
</html>
