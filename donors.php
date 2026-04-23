<?php
// donors.php - Donor Management
require_once 'db.php';
$conn = getDBConnection();

$search = $_GET['search'] ?? '';
$blood_filter = $_GET['blood_type'] ?? '';

$where = ['1=1'];
$params = [];
$types = '';

if ($search) {
    $where[] = "(name LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $like = "%$search%";
    $params = array_merge($params, [$like, $like, $like]);
    $types .= 'sss';
}
if ($blood_filter) {
    $where[] = "blood_type = ?";
    $params[] = $blood_filter;
    $types .= 's';
}

$sql = "SELECT * FROM donors WHERE " . implode(' AND ', $where) . " ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$donors = $result->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BBMS — Donors</title>
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Syne:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root{--red:#c0392b;--dark:#0d0d0d;--panel:#161616;--border:#2a2a2a;--muted:#555;--text:#e8e8e8;--accent:#ff4757;--green:#2ecc71;--yellow:#f39c12;--mono:'Space Mono',monospace;--sans:'Syne',sans-serif;}
        *{box-sizing:border-box;margin:0;padding:0;}
        body{background:var(--dark);color:var(--text);font-family:var(--sans);min-height:100vh;}
        nav{background:var(--panel);border-bottom:1px solid var(--border);display:flex;align-items:center;gap:2rem;padding:0 2rem;height:56px;position:sticky;top:0;z-index:100;}
        .nav-brand{font-size:1.1rem;font-weight:800;color:var(--accent);letter-spacing:2px;}
        .nav-brand span{color:var(--text);}
        nav a{color:var(--muted);text-decoration:none;font-size:.85rem;font-weight:600;letter-spacing:1px;transition:color .2s;}
        nav a:hover,nav a.active{color:var(--text);}
        .nav-spacer{flex:1;}
        main{max-width:1280px;margin:0 auto;padding:2rem;}
        .page-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:2rem;}
        .page-title{font-size:2rem;font-weight:800;}
        .btn{display:inline-block;padding:.6rem 1.25rem;border-radius:6px;font-weight:700;font-size:.82rem;letter-spacing:1px;text-decoration:none;cursor:pointer;transition:all .2s;border:none;}
        .btn-primary{background:var(--accent);color:#fff;}
        .btn-primary:hover{background:var(--red);}
        .filter-bar{display:flex;gap:.75rem;margin-bottom:1.5rem;flex-wrap:wrap;}
        .filter-bar input,.filter-bar select{background:var(--panel);border:1px solid var(--border);color:var(--text);padding:.5rem .875rem;border-radius:6px;font-family:var(--sans);font-size:.83rem;outline:none;}
        .filter-bar input:focus,.filter-bar select:focus{border-color:var(--accent);}
        .filter-bar input{flex:1;min-width:200px;}
        .filter-bar button{background:var(--accent);color:#fff;border:none;padding:.5rem 1rem;border-radius:6px;font-weight:700;cursor:pointer;font-size:.82rem;}
        table{width:100%;border-collapse:collapse;font-size:.83rem;background:var(--panel);border:1px solid var(--border);border-radius:8px;overflow:hidden;}
        th{text-align:left;padding:.65rem .875rem;font-family:var(--mono);font-size:.68rem;letter-spacing:1.5px;color:var(--muted);border-bottom:1px solid var(--border);text-transform:uppercase;background:#111;}
        td{padding:.65rem .875rem;border-bottom:1px solid #1e1e1e;}
        tr:last-child td{border-bottom:none;}
        tr:hover td{background:#1a1a1a;}
        .badge{display:inline-block;padding:2px 8px;border-radius:4px;font-family:var(--mono);font-size:.68rem;font-weight:700;letter-spacing:1px;text-transform:uppercase;}
        .badge-eligible{background:#2ecc7122;color:var(--green);border:1px solid #2ecc7144;}
        .badge-ineligible{background:#ffffff11;color:var(--muted);border:1px solid #333;}
        .action-link{color:var(--accent);text-decoration:none;font-size:.78rem;font-family:var(--mono);}
        .action-link:hover{text-decoration:underline;}
        .empty-state{text-align:center;padding:3rem;color:var(--muted);font-family:var(--mono);}
    </style>
</head>
<body>
<nav>
    <div class="nav-brand">BB<span>MS</span></div>
    <a href="index.php">Dashboard</a>
    <a href="donors.php" class="active">Donors</a>
    <a href="inventory.php">Inventory</a>
    <a href="requests.php">Requests</a>
    <a href="hospitals.php">Hospitals</a>
    <a href="alerts.php">Alerts</a>
    <div class="nav-spacer"></div>
</nav>
<main>
    <div class="page-header">
        <div class="page-title">Donors</div>
        <a href="add_donor.php" class="btn btn-primary">+ Register Donor</a>
    </div>

    <form class="filter-bar" method="GET">
        <input type="text" name="search" placeholder="Search name, email, phone..." value="<?= htmlspecialchars($search) ?>">
        <select name="blood_type">
            <option value="">All Blood Types</option>
            <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bt): ?>
            <option value="<?= $bt ?>" <?= $blood_filter === $bt ? 'selected' : '' ?>><?= $bt ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Filter</button>
        <a href="donors.php" class="btn" style="background:transparent;border:1px solid var(--border);color:var(--muted);">Clear</a>
    </form>

    <?php if (empty($donors)): ?>
    <div class="empty-state">NO DONORS FOUND. <a href="add_donor.php" class="action-link">Register one →</a></div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>ID</th><th>Name</th><th>Blood Type</th><th>Phone</th>
                <th>Last Donation</th><th>Total Donations</th><th>Status</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($donors as $d): ?>
            <tr>
                <td style="font-family:var(--mono);color:var(--muted)"><?= $d['id'] ?></td>
                <td>
                    <strong><?= htmlspecialchars($d['name']) ?></strong><br>
                    <span style="font-size:.72rem;color:var(--muted)"><?= htmlspecialchars($d['email']) ?></span>
                </td>
                <td><strong style="font-family:var(--mono);color:var(--accent)"><?= htmlspecialchars($d['blood_type']) ?></strong></td>
                <td style="font-family:var(--mono);font-size:.78rem"><?= htmlspecialchars($d['phone'] ?? '—') ?></td>
                <td style="font-family:var(--mono);font-size:.78rem"><?= $d['last_donation'] ? date('M j Y', strtotime($d['last_donation'])) : '—' ?></td>
                <td style="text-align:center"><?= $d['total_donations'] ?></td>
                <td>
                    <span class="badge <?= $d['is_eligible'] ? 'badge-eligible' : 'badge-ineligible' ?>">
                        <?= $d['is_eligible'] ? 'Eligible' : 'Ineligible' ?>
                    </span>
                </td>
                <td>
                    <a href="edit_donor.php?id=<?= $d['id'] ?>" class="action-link">Edit</a> &nbsp;
                    <a href="api/delete_donor.php?id=<?= $d['id'] ?>" class="action-link" style="color:var(--muted)" onclick="return confirm('Delete this donor?')">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</main>
</body>
</html>
