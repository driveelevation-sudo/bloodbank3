<?php
// inventory.php - Blood Inventory Management
require_once 'db.php';
$conn = getDBConnection();

// Auto-flag expiring or low inventory
$conn->query("UPDATE blood_inventory SET status = 'expired' WHERE expiry_date < CURDATE()");
$conn->query("UPDATE blood_inventory SET status = 'critical' WHERE units_available <= 5 AND expiry_date >= CURDATE()");
$conn->query("UPDATE blood_inventory SET status = 'low' WHERE units_available BETWEEN 6 AND 15 AND expiry_date >= CURDATE()");
$conn->query("UPDATE blood_inventory SET status = 'available' WHERE units_available > 15 AND expiry_date >= CURDATE()");

// Handle add/update form
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $blood   = $_POST['blood_type'] ?? '';
    $units   = (int)($_POST['units_available'] ?? 0);
    $expiry  = $_POST['expiry_date'] ?? '';
    $location = trim($_POST['location'] ?? 'Main Storage');

    if (!$blood || !$expiry) {
        $error = 'Blood type and expiry date are required.';
    } else {
        $stmt = $conn->prepare("INSERT INTO blood_inventory (blood_type, units_available, expiry_date, location) VALUES (?,?,?,?)");
        $stmt->bind_param('siis', $blood, $units, $expiry, $location);
        if ($stmt->execute()) {
            $success = 'Inventory record added.';
        } else {
            $error = $conn->error;
        }
    }
}

$inventory = [];
$res = $conn->query("SELECT * FROM blood_inventory ORDER BY blood_type, expiry_date ASC");
while ($row = $res->fetch_assoc()) {
    $inventory[] = $row;
}

// Aggregate summary by blood type
$summary = [];
$res = $conn->query("SELECT blood_type, SUM(units_available) as total, MIN(status) as status FROM blood_inventory WHERE expiry_date >= CURDATE() GROUP BY blood_type ORDER BY blood_type");
while ($row = $res->fetch_assoc()) {
    $summary[$row['blood_type']] = $row;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BBMS — Inventory</title>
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
        .page-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:2rem;}
        .page-title{font-size:2rem;font-weight:800;}
        .two-col{display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;}
        .panel{background:var(--panel);border:1px solid var(--border);border-radius:8px;overflow:hidden;margin-bottom:1.5rem;}
        .panel-header{display:flex;align-items:center;justify-content:space-between;padding:.875rem 1.25rem;border-bottom:1px solid var(--border);}
        .panel-title{font-weight:800;font-size:.9rem;letter-spacing:1px;}
        .panel-body{padding:1.25rem;}
        table{width:100%;border-collapse:collapse;font-size:.83rem;}
        th{text-align:left;padding:.5rem .75rem;font-family:var(--mono);font-size:.68rem;letter-spacing:1.5px;color:var(--muted);border-bottom:1px solid var(--border);text-transform:uppercase;}
        td{padding:.6rem .75rem;border-bottom:1px solid #1e1e1e;}
        tr:last-child td{border-bottom:none;}
        tr:hover td{background:#1a1a1a;}
        .badge{display:inline-block;padding:2px 8px;border-radius:4px;font-family:var(--mono);font-size:.68rem;font-weight:700;letter-spacing:1px;text-transform:uppercase;}
        .badge-available{background:#2ecc7122;color:var(--green);border:1px solid #2ecc7144;}
        .badge-low{background:#f39c1222;color:var(--yellow);border:1px solid #f39c1244;}
        .badge-critical{background:#e74c3c22;color:var(--accent);border:1px solid #e74c3c44;}
        .badge-expired{background:#ffffff11;color:var(--muted);border:1px solid #333;}
        label{display:block;font-size:.78rem;letter-spacing:1.5px;color:var(--muted);font-family:var(--mono);text-transform:uppercase;margin-bottom:.4rem;}
        input,select{width:100%;background:#111;border:1px solid var(--border);color:var(--text);padding:.6rem .875rem;border-radius:6px;font-family:var(--sans);font-size:.9rem;outline:none;transition:border-color .2s;}
        input:focus,select:focus{border-color:var(--accent);}
        .form-group{margin-bottom:1rem;}
        .btn-primary{background:var(--accent);color:#fff;border:none;padding:.7rem 1rem;border-radius:6px;font-weight:800;font-size:.82rem;letter-spacing:1px;cursor:pointer;width:100%;}
        .alert-success{background:#2ecc7115;border:1px solid #2ecc7144;color:var(--green);padding:.75rem 1rem;border-radius:6px;margin-bottom:1rem;font-size:.83rem;}
        .alert-error{background:#e74c3c15;border:1px solid #e74c3c44;color:var(--accent);padding:.75rem 1rem;border-radius:6px;margin-bottom:1rem;font-size:.83rem;}
        .blood-summary{display:grid;grid-template-columns:repeat(4,1fr);gap:.75rem;margin-bottom:1.5rem;}
        .blood-card{border-radius:6px;padding:.875rem;border:1px solid var(--border);text-align:center;}
        .blood-card .btype{font-family:var(--mono);font-size:1.2rem;font-weight:700;margin-bottom:.25rem;}
        .blood-card .bunits{font-size:.75rem;color:var(--muted);font-family:var(--mono);}
        .blood-card.available{border-color:#2ecc7155;background:#2ecc7108;}.blood-card.available .btype{color:var(--green);}
        .blood-card.low{border-color:#f39c1255;background:#f39c1208;}.blood-card.low .btype{color:var(--yellow);}
        .blood-card.critical,.blood-card.expired{border-color:#e74c3c55;background:#e74c3c10;}.blood-card.critical .btype,.blood-card.expired .btype{color:var(--accent);}
    </style>
</head>
<body>
<nav>
    <div class="nav-brand">BB<span>MS</span></div>
    <a href="index.php">Dashboard</a>
    <a href="donors.php">Donors</a>
    <a href="inventory.php" class="active">Inventory</a>
    <a href="requests.php">Requests</a>
    <a href="hospitals.php">Hospitals</a>
    <a href="alerts.php">Alerts</a>
    <div class="nav-spacer"></div>
</nav>
<main>
    <div class="page-header">
        <div class="page-title">Blood Inventory</div>
    </div>

    <!-- Summary cards -->
    <div class="blood-summary">
        <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bt):
            $s = $summary[$bt] ?? ['total'=>0,'status'=>'critical'];
            $cls = $s['status'] ?? 'critical';
        ?>
        <div class="blood-card <?= $cls ?>">
            <div class="btype"><?= $bt ?></div>
            <div class="bunits"><?= $s['total'] ?? 0 ?> units</div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="two-col">
        <!-- INVENTORY TABLE -->
        <div>
            <div class="panel">
                <div class="panel-header"><div class="panel-title">ALL INVENTORY RECORDS</div></div>
                <table>
                    <thead>
                        <tr>
                            <th>Blood Type</th><th>Units</th><th>Location</th>
                            <th>Expiry</th><th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inventory as $inv): ?>
                        <tr>
                            <td><strong style="font-family:var(--mono)"><?= htmlspecialchars($inv['blood_type']) ?></strong></td>
                            <td><?= $inv['units_available'] ?></td>
                            <td><?= htmlspecialchars($inv['location']) ?></td>
                            <td style="font-family:var(--mono);font-size:.75rem"><?= date('M j Y', strtotime($inv['expiry_date'])) ?></td>
                            <td><span class="badge badge-<?= $inv['status'] ?>"><?= $inv['status'] ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ADD INVENTORY FORM -->
        <div>
            <div class="panel">
                <div class="panel-header"><div class="panel-title">ADD INVENTORY</div></div>
                <div class="panel-body">
                    <?php if ($success): ?><div class="alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
                    <form method="POST">
                        <div class="form-group">
                            <label>Blood Type *</label>
                            <select name="blood_type" required>
                                <option value="">Select...</option>
                                <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bt): ?>
                                <option value="<?= $bt ?>"><?= $bt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Units Available</label>
                            <input type="number" name="units_available" min="0" value="0">
                        </div>
                        <div class="form-group">
                            <label>Expiry Date *</label>
                            <input type="date" name="expiry_date" required>
                        </div>
                        <div class="form-group">
                            <label>Storage Location</label>
                            <input type="text" name="location" value="Main Storage">
                        </div>
                        <button type="submit" class="btn-primary">Add Inventory Record</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
</body>
</html>
