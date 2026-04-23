<?php
// hospitals.php - Hospital / Facility Management
require_once 'db.php';
$conn = getDBConnection();

$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $contact = trim($_POST['contact_person'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $region  = trim($_POST['region'] ?? '');

    if (!$name) {
        $error = 'Hospital name is required.';
    } else {
        $stmt = $conn->prepare("INSERT INTO hospitals (name,contact_person,email,phone,address,region) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param('ssssss', $name, $contact, $email, $phone, $address, $region);
        $stmt->execute() ? $success = "Hospital '$name' added." : $error = $conn->error;
    }
}

$hospitals = [];
$res = $conn->query("
    SELECT h.*, COUNT(br.id) AS total_requests
    FROM hospitals h
    LEFT JOIN blood_requests br ON br.hospital_id = h.id
    GROUP BY h.id
    ORDER BY h.name
");
while ($row = $res->fetch_assoc()) { $hospitals[] = $row; }
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BBMS — Hospitals</title>
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Syne:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root{--dark:#0d0d0d;--panel:#161616;--border:#2a2a2a;--muted:#555;--text:#e8e8e8;--accent:#ff4757;--green:#2ecc71;--mono:'Space Mono',monospace;--sans:'Syne',sans-serif;}
        *{box-sizing:border-box;margin:0;padding:0;}
        body{background:var(--dark);color:var(--text);font-family:var(--sans);min-height:100vh;}
        nav{background:var(--panel);border-bottom:1px solid var(--border);display:flex;align-items:center;gap:2rem;padding:0 2rem;height:56px;position:sticky;top:0;z-index:100;}
        .nav-brand{font-size:1.1rem;font-weight:800;color:var(--accent);letter-spacing:2px;}.nav-brand span{color:var(--text);}
        nav a{color:var(--muted);text-decoration:none;font-size:.85rem;font-weight:600;letter-spacing:1px;}.nav a:hover,nav a.active{color:var(--text);}.nav-spacer{flex:1;}
        main{max-width:1280px;margin:0 auto;padding:2rem;}
        .page-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:2rem;}
        .page-title{font-size:2rem;font-weight:800;}
        .two-col{display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;}
        .panel{background:var(--panel);border:1px solid var(--border);border-radius:8px;overflow:hidden;}
        .panel-header{display:flex;align-items:center;padding:.875rem 1.25rem;border-bottom:1px solid var(--border);}
        .panel-title{font-weight:800;font-size:.9rem;letter-spacing:1px;}
        .panel-body{padding:1.5rem;}
        table{width:100%;border-collapse:collapse;font-size:.83rem;}
        th{text-align:left;padding:.5rem .75rem;font-family:var(--mono);font-size:.68rem;letter-spacing:1.5px;color:var(--muted);border-bottom:1px solid var(--border);text-transform:uppercase;background:#111;}
        td{padding:.65rem .75rem;border-bottom:1px solid #1e1e1e;}
        tr:last-child td{border-bottom:none;}tr:hover td{background:#1a1a1a;}
        .form-group{margin-bottom:1.1rem;}
        label{display:block;font-size:.75rem;letter-spacing:1.5px;color:var(--muted);font-family:var(--mono);text-transform:uppercase;margin-bottom:.35rem;}
        input,select{width:100%;background:#111;border:1px solid var(--border);color:var(--text);padding:.6rem .875rem;border-radius:6px;font-family:var(--sans);font-size:.88rem;outline:none;transition:border-color .2s;}
        input:focus{border-color:var(--accent);}
        .btn-primary{background:var(--accent);color:#fff;border:none;padding:.7rem;border-radius:6px;font-weight:800;font-size:.85rem;cursor:pointer;width:100%;}
        .alert-success{background:#2ecc7115;border:1px solid #2ecc7144;color:var(--green);padding:.75rem 1rem;border-radius:6px;margin-bottom:1rem;font-size:.83rem;}
        .alert-error{background:#e74c3c15;border:1px solid #e74c3c44;color:var(--accent);padding:.75rem 1rem;border-radius:6px;margin-bottom:1rem;font-size:.83rem;}
    </style>
</head>
<body>
<nav>
    <div class="nav-brand">BB<span>MS</span></div>
    <a href="index.php">Dashboard</a><a href="donors.php">Donors</a><a href="inventory.php">Inventory</a>
    <a href="requests.php">Requests</a><a href="hospitals.php" class="active">Hospitals</a><a href="alerts.php">Alerts</a>
    <div class="nav-spacer"></div>
</nav>
<main>
    <div class="page-header"><div class="page-title">Hospitals & Facilities</div></div>
    <div class="two-col">
        <div class="panel">
            <div class="panel-header"><div class="panel-title">REGISTERED FACILITIES</div></div>
            <table>
                <thead>
                    <tr><th>Name</th><th>Contact</th><th>Region</th><th>Phone</th><th>Requests</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($hospitals as $h): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($h['name']) ?></strong><br>
                            <span style="font-size:.72rem;color:var(--muted)"><?= htmlspecialchars($h['email'] ?? '') ?></span>
                        </td>
                        <td><?= htmlspecialchars($h['contact_person'] ?? '—') ?></td>
                        <td style="font-family:var(--mono);font-size:.78rem"><?= htmlspecialchars($h['region'] ?? '—') ?></td>
                        <td style="font-family:var(--mono);font-size:.78rem"><?= htmlspecialchars($h['phone'] ?? '—') ?></td>
                        <td style="text-align:center"><?= $h['total_requests'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="panel">
            <div class="panel-header"><div class="panel-title">ADD FACILITY</div></div>
            <div class="panel-body">
                <?php if ($success): ?><div class="alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
                <?php if ($error): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
                <form method="POST">
                    <div class="form-group"><label>Hospital Name *</label><input type="text" name="name" required placeholder="Hospital Name"></div>
                    <div class="form-group"><label>Contact Person</label><input type="text" name="contact_person" placeholder="Dr. / Nurse Name"></div>
                    <div class="form-group"><label>Email</label><input type="email" name="email" placeholder="blood@hospital.org"></div>
                    <div class="form-group"><label>Phone</label><input type="tel" name="phone" placeholder="202-555-0000"></div>
                    <div class="form-group"><label>Region</label><input type="text" name="region" placeholder="DC Metro, Baltimore, etc."></div>
                    <div class="form-group"><label>Address</label><input type="text" name="address" placeholder="123 Hospital Dr."></div>
                    <button type="submit" class="btn-primary">Add Facility</button>
                </form>
            </div>
        </div>
    </div>
</main>
</body>
</html>
