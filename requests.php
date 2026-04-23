<?php
// requests.php - Blood Request Management
require_once 'db.php';
$conn = getDBConnection();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $id     = (int)$_POST['request_id'];
    $status = $_POST['status'];
    $allowed = ['pending','approved','fulfilled','cancelled'];
    if (in_array($status, $allowed)) {
        $stmt = $conn->prepare("UPDATE blood_requests SET status=? WHERE id=?");
        $stmt->bind_param('si', $status, $id);
        $stmt->execute();
    }
}

$status_filter = $_GET['status'] ?? '';
$where = $status_filter ? "WHERE br.status = '$status_filter'" : '';

$requests = [];
$res = $conn->query("
    SELECT br.*, h.name AS hospital_name
    FROM blood_requests br
    LEFT JOIN hospitals h ON br.hospital_id = h.id
    $where
    ORDER BY
        CASE br.urgency WHEN 'emergency' THEN 1 WHEN 'urgent' THEN 2 ELSE 3 END,
        br.request_date DESC
");
while ($row = $res->fetch_assoc()) {
    $requests[] = $row;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BBMS — Blood Requests</title>
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Syne:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root{--dark:#0d0d0d;--panel:#161616;--border:#2a2a2a;--muted:#555;--text:#e8e8e8;--accent:#ff4757;--green:#2ecc71;--yellow:#f39c12;--mono:'Space Mono',monospace;--sans:'Syne',sans-serif;}
        *{box-sizing:border-box;margin:0;padding:0;}
        body{background:var(--dark);color:var(--text);font-family:var(--sans);min-height:100vh;}
        nav{background:var(--panel);border-bottom:1px solid var(--border);display:flex;align-items:center;gap:2rem;padding:0 2rem;height:56px;position:sticky;top:0;z-index:100;}
        .nav-brand{font-size:1.1rem;font-weight:800;color:var(--accent);letter-spacing:2px;}
        .nav-brand span{color:var(--text);}
        nav a{color:var(--muted);text-decoration:none;font-size:.85rem;font-weight:600;letter-spacing:1px;}
        nav a:hover,nav a.active{color:var(--text);}
        .nav-spacer{flex:1;}
        main{max-width:1280px;margin:0 auto;padding:2rem;}
        .page-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:2rem;flex-wrap:wrap;gap:1rem;}
        .page-title{font-size:2rem;font-weight:800;}
        .filter-tabs{display:flex;gap:.5rem;flex-wrap:wrap;}
        .tab{padding:.4rem .875rem;border-radius:4px;text-decoration:none;font-family:var(--mono);font-size:.72rem;letter-spacing:1px;font-weight:700;border:1px solid var(--border);color:var(--muted);transition:all .2s;}
        .tab:hover,.tab.active{border-color:var(--accent);color:var(--accent);}
        .btn-primary{background:var(--accent);color:#fff;border:none;padding:.6rem 1.25rem;border-radius:6px;font-weight:700;font-size:.82rem;letter-spacing:1px;text-decoration:none;cursor:pointer;}
        table{width:100%;border-collapse:collapse;font-size:.83rem;background:var(--panel);border:1px solid var(--border);border-radius:8px;overflow:hidden;}
        th{text-align:left;padding:.65rem .875rem;font-family:var(--mono);font-size:.68rem;letter-spacing:1.5px;color:var(--muted);border-bottom:1px solid var(--border);text-transform:uppercase;background:#111;}
        td{padding:.65rem .875rem;border-bottom:1px solid #1e1e1e;vertical-align:middle;}
        tr:last-child td{border-bottom:none;}
        tr:hover td{background:#1a1a1a;}
        .badge{display:inline-block;padding:2px 8px;border-radius:4px;font-family:var(--mono);font-size:.68rem;font-weight:700;letter-spacing:1px;text-transform:uppercase;}
        .badge-pending{background:#f39c1222;color:var(--yellow);border:1px solid #f39c1244;}
        .badge-approved{background:#2ecc7122;color:var(--green);border:1px solid #2ecc7144;}
        .badge-fulfilled{background:#3498db22;color:#3498db;border:1px solid #3498db44;}
        .badge-cancelled{background:#ffffff11;color:var(--muted);border:1px solid #333;}
        .badge-urgent{background:#e74c3c22;color:var(--accent);border:1px solid #e74c3c44;}
        .badge-emergency{background:var(--accent);color:#fff;}
        .badge-routine{background:#ffffff11;color:var(--muted);border:1px solid #333;}
        select{background:#1a1a1a;border:1px solid var(--border);color:var(--text);padding:.3rem .5rem;border-radius:4px;font-family:var(--mono);font-size:.72rem;cursor:pointer;}
        .emergency-row td{background:#e74c3c08 !important;}
        .empty-state{text-align:center;padding:3rem;color:var(--muted);font-family:var(--mono);}
    </style>
</head>
<body>
<nav>
    <div class="nav-brand">BB<span>MS</span></div>
    <a href="index.php">Dashboard</a>
    <a href="donors.php">Donors</a>
    <a href="inventory.php">Inventory</a>
    <a href="requests.php" class="active">Requests</a>
    <a href="hospitals.php">Hospitals</a>
    <a href="alerts.php">Alerts</a>
    <div class="nav-spacer"></div>
</nav>
<main>
    <div class="page-header">
        <div class="page-title">Blood Requests</div>
        <div style="display:flex;gap:.75rem;align-items:center;flex-wrap:wrap;">
            <div class="filter-tabs">
                <a href="requests.php" class="tab <?= !$status_filter ? 'active' : '' ?>">ALL</a>
                <a href="?status=pending" class="tab <?= $status_filter==='pending' ? 'active' : '' ?>">PENDING</a>
                <a href="?status=approved" class="tab <?= $status_filter==='approved' ? 'active' : '' ?>">APPROVED</a>
                <a href="?status=fulfilled" class="tab <?= $status_filter==='fulfilled' ? 'active' : '' ?>">FULFILLED</a>
            </div>
            <a href="add_request.php" class="btn-primary">+ New Request</a>
        </div>
    </div>

    <?php if (empty($requests)): ?>
    <div class="empty-state">NO REQUESTS FOUND.</div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>#</th><th>Hospital</th><th>Blood Type</th><th>Units</th>
                <th>Urgency</th><th>Status</th><th>Requested</th><th>Update Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($requests as $r): ?>
            <tr class="<?= $r['urgency']==='emergency' ? 'emergency-row' : '' ?>">
                <td style="font-family:var(--mono);color:var(--muted)"><?= $r['id'] ?></td>
                <td>
                    <?= htmlspecialchars($r['hospital_name'] ?? 'Unknown') ?>
                    <?php if ($r['requested_by']): ?>
                    <br><span style="font-size:.72rem;color:var(--muted)"><?= htmlspecialchars($r['requested_by']) ?></span>
                    <?php endif; ?>
                </td>
                <td><strong style="font-family:var(--mono);color:var(--accent)"><?= htmlspecialchars($r['blood_type']) ?></strong></td>
                <td><?= $r['units_requested'] ?></td>
                <td><span class="badge badge-<?= $r['urgency'] ?>"><?= $r['urgency'] ?></span></td>
                <td><span class="badge badge-<?= $r['status'] ?>"><?= $r['status'] ?></span></td>
                <td style="font-family:var(--mono);font-size:.72rem;color:var(--muted)"><?= date('M j Y', strtotime($r['request_date'])) ?></td>
                <td>
                    <form method="POST" style="display:flex;gap:.5rem;align-items:center;">
                        <input type="hidden" name="request_id" value="<?= $r['id'] ?>">
                        <input type="hidden" name="update_status" value="1">
                        <select name="status">
                            <?php foreach (['pending','approved','fulfilled','cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= $r['status']===$s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" style="background:var(--accent);color:#fff;border:none;padding:.3rem .6rem;border-radius:4px;font-size:.72rem;cursor:pointer;font-family:var(--mono);">OK</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</main>
</body>
</html>
