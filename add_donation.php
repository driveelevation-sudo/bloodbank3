<?php
// add_donation.php - Record a Blood Donation
require_once 'db.php';
$conn = getDBConnection();

$success = $error = '';
$donors = [];
$res = $conn->query("SELECT id, name, blood_type FROM donors WHERE is_eligible=1 ORDER BY name");
while ($row = $res->fetch_assoc()) { $donors[] = $row; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $donor_id  = (int)($_POST['donor_id'] ?? 0);
    $blood     = $_POST['blood_type'] ?? '';
    $units     = floatval($_POST['units_donated'] ?? 1.0);
    $date      = $_POST['donation_date'] ?? date('Y-m-d');
    $location  = trim($_POST['location'] ?? '');
    $hemo      = floatval($_POST['hemoglobin_level'] ?? 0);
    $notes     = trim($_POST['notes'] ?? '');

    if (!$blood || !$date) {
        $error = 'Blood type and donation date are required.';
    } else {
        $stmt = $conn->prepare("INSERT INTO donations (donor_id,blood_type,units_donated,donation_date,location,hemoglobin_level,notes) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param('isdssd s', $donor_id, $blood, $units, $date, $location, $hemo, $notes);
        if ($stmt->execute()) {
            // Update donor last donation
            if ($donor_id) {
                $conn->query("UPDATE donors SET last_donation='$date', total_donations=total_donations+1 WHERE id=$donor_id");
                // Set ineligible for 56 days (standard wait)
                $conn->query("UPDATE donors SET is_eligible=0 WHERE id=$donor_id");
            }
            // Add to inventory
            $expiry = date('Y-m-d', strtotime('+42 days'));
            $conn->query("INSERT INTO blood_inventory (blood_type, units_available, expiry_date, location) VALUES ('$blood', $units, '$expiry', '$location')");
            $success = 'Donation recorded and inventory updated.';
        } else {
            $error = $conn->error;
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BBMS — Record Donation</title>
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Syne:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root{--dark:#0d0d0d;--panel:#161616;--border:#2a2a2a;--muted:#555;--text:#e8e8e8;--accent:#ff4757;--green:#2ecc71;--mono:'Space Mono',monospace;--sans:'Syne',sans-serif;}
        *{box-sizing:border-box;margin:0;padding:0;}
        body{background:var(--dark);color:var(--text);font-family:var(--sans);min-height:100vh;}
        nav{background:var(--panel);border-bottom:1px solid var(--border);display:flex;align-items:center;gap:2rem;padding:0 2rem;height:56px;position:sticky;top:0;z-index:100;}
        .nav-brand{font-size:1.1rem;font-weight:800;color:var(--accent);letter-spacing:2px;}.nav-brand span{color:var(--text);}
        nav a{color:var(--muted);text-decoration:none;font-size:.85rem;font-weight:600;letter-spacing:1px;}.nav-spacer{flex:1;}
        main{max-width:640px;margin:0 auto;padding:2rem;}
        .page-title{font-size:2rem;font-weight:800;margin-bottom:.25rem;}
        .page-sub{color:var(--muted);font-family:var(--mono);font-size:.78rem;margin-bottom:2rem;}
        .form-card{background:var(--panel);border:1px solid var(--border);border-radius:8px;padding:2rem;}
        .form-group{margin-bottom:1.25rem;}
        label{display:block;font-size:.78rem;letter-spacing:1.5px;color:var(--muted);font-family:var(--mono);text-transform:uppercase;margin-bottom:.4rem;}
        input,select,textarea{width:100%;background:#111;border:1px solid var(--border);color:var(--text);padding:.625rem .875rem;border-radius:6px;font-family:var(--sans);font-size:.9rem;outline:none;transition:border-color .2s;}
        input:focus,select:focus{border-color:var(--accent);}
        .form-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem;}
        .btn-primary{background:var(--accent);color:#fff;border:none;padding:.75rem 2rem;border-radius:6px;font-weight:800;font-size:.9rem;letter-spacing:1px;cursor:pointer;width:100%;}
        .alert-success{background:#2ecc7115;border:1px solid #2ecc7144;color:var(--green);padding:.875rem 1rem;border-radius:6px;margin-bottom:1.5rem;font-size:.85rem;}
        .alert-error{background:#e74c3c15;border:1px solid #e74c3c44;color:var(--accent);padding:.875rem 1rem;border-radius:6px;margin-bottom:1.5rem;font-size:.85rem;}
        .back-link{display:inline-block;margin-bottom:1.5rem;color:var(--muted);text-decoration:none;font-family:var(--mono);font-size:.78rem;}.back-link:hover{color:var(--accent);}
    </style>
</head>
<body>
<nav>
    <div class="nav-brand">BB<span>MS</span></div>
    <a href="index.php">Dashboard</a><a href="donors.php">Donors</a><a href="inventory.php">Inventory</a>
    <a href="requests.php">Requests</a><a href="hospitals.php">Hospitals</a><a href="alerts.php">Alerts</a>
    <div class="nav-spacer"></div>
</nav>
<main>
    <a href="index.php" class="back-link">← Back to Dashboard</a>
    <div class="page-title">Record Donation</div>
    <div class="page-sub">LOG A NEW BLOOD DONATION — INVENTORY AUTO-UPDATED</div>
    <?php if ($success): ?><div class="alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <div class="form-card">
        <form method="POST">
            <div class="form-group">
                <label>Donor</label>
                <select name="donor_id" id="donor_select" onchange="autofillBlood(this)">
                    <option value="">Walk-in / Anonymous</option>
                    <?php foreach ($donors as $d): ?>
                    <option value="<?= $d['id'] ?>" data-blood="<?= $d['blood_type'] ?>"><?= htmlspecialchars($d['name']) ?> (<?= $d['blood_type'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Blood Type *</label>
                    <select name="blood_type" id="blood_type_field" required>
                        <option value="">Select...</option>
                        <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bt): ?>
                        <option value="<?= $bt ?>"><?= $bt ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Units Donated</label>
                    <input type="number" name="units_donated" step="0.1" min="0.1" value="1.0">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Donation Date *</label>
                    <input type="date" name="donation_date" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label>Hemoglobin (g/dL)</label>
                    <input type="number" name="hemoglobin_level" step="0.1" placeholder="12.5">
                </div>
            </div>
            <div class="form-group">
                <label>Location / Collection Site</label>
                <input type="text" name="location" placeholder="Main Blood Bank" value="Main Blood Bank">
            </div>
            <button type="submit" class="btn-primary">Record Donation</button>
        </form>
    </div>
</main>
<script>
function autofillBlood(sel) {
    const opt = sel.options[sel.selectedIndex];
    const blood = opt.getAttribute('data-blood');
    if (blood) {
        const bf = document.getElementById('blood_type_field');
        for (let i=0; i<bf.options.length; i++) {
            if (bf.options[i].value === blood) { bf.selectedIndex = i; break; }
        }
    }
}
</script>
</body>
</html>
