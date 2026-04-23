<?php
// add_request.php - Submit a New Blood Request
require_once 'db.php';

$success = $error = '';
$hospitals = [];
$conn = getDBConnection();
$res = $conn->query("SELECT id, name FROM hospitals ORDER BY name");
while ($row = $res->fetch_assoc()) { $hospitals[] = $row; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hospital_id = (int)($_POST['hospital_id'] ?? 0);
    $blood       = $_POST['blood_type'] ?? '';
    $units       = (int)($_POST['units_requested'] ?? 0);
    $urgency     = $_POST['urgency'] ?? 'routine';
    $req_by      = trim($_POST['requested_by'] ?? '');
    $notes       = trim($_POST['notes'] ?? '');

    if (!$blood || $units < 1) {
        $error = 'Blood type and units are required.';
    } else {
        $stmt = $conn->prepare("INSERT INTO blood_requests (hospital_id,blood_type,units_requested,urgency,requested_by,notes) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param('isisss', $hospital_id, $blood, $units, $urgency, $req_by, $notes);
        if ($stmt->execute()) {
            $success = 'Blood request submitted successfully.';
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
    <title>BBMS — New Blood Request</title>
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Syne:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root{--dark:#0d0d0d;--panel:#161616;--border:#2a2a2a;--muted:#555;--text:#e8e8e8;--accent:#ff4757;--green:#2ecc71;--mono:'Space Mono',monospace;--sans:'Syne',sans-serif;}
        *{box-sizing:border-box;margin:0;padding:0;}
        body{background:var(--dark);color:var(--text);font-family:var(--sans);min-height:100vh;}
        nav{background:var(--panel);border-bottom:1px solid var(--border);display:flex;align-items:center;gap:2rem;padding:0 2rem;height:56px;position:sticky;top:0;z-index:100;}
        .nav-brand{font-size:1.1rem;font-weight:800;color:var(--accent);letter-spacing:2px;}.nav-brand span{color:var(--text);}
        nav a{color:var(--muted);text-decoration:none;font-size:.85rem;font-weight:600;letter-spacing:1px;}.nav a:hover{color:var(--text);}.nav-spacer{flex:1;}
        main{max-width:640px;margin:0 auto;padding:2rem;}
        .page-title{font-size:2rem;font-weight:800;margin-bottom:.25rem;}
        .page-sub{color:var(--muted);font-family:var(--mono);font-size:.78rem;margin-bottom:2rem;}
        .form-card{background:var(--panel);border:1px solid var(--border);border-radius:8px;padding:2rem;}
        .form-group{margin-bottom:1.25rem;}
        label{display:block;font-size:.78rem;letter-spacing:1.5px;color:var(--muted);font-family:var(--mono);text-transform:uppercase;margin-bottom:.4rem;}
        input,select,textarea{width:100%;background:#111;border:1px solid var(--border);color:var(--text);padding:.625rem .875rem;border-radius:6px;font-family:var(--sans);font-size:.9rem;outline:none;transition:border-color .2s;}
        input:focus,select:focus,textarea:focus{border-color:var(--accent);}
        textarea{resize:vertical;min-height:80px;}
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
    <a href="requests.php" class="active">Requests</a><a href="hospitals.php">Hospitals</a><a href="alerts.php">Alerts</a>
    <div class="nav-spacer"></div>
</nav>
<main>
    <a href="requests.php" class="back-link">← Back to Requests</a>
    <div class="page-title">New Blood Request</div>
    <div class="page-sub">SUBMIT A BLOOD REQUEST FROM A HOSPITAL OR FACILITY</div>
    <?php if ($success): ?><div class="alert-success"><?= htmlspecialchars($success) ?> <a href="requests.php" style="color:inherit">View all →</a></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <div class="form-card">
        <form method="POST">
            <div class="form-group">
                <label>Hospital / Facility</label>
                <select name="hospital_id">
                    <option value="">Select hospital...</option>
                    <?php foreach ($hospitals as $h): ?>
                    <option value="<?= $h['id'] ?>"><?= htmlspecialchars($h['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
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
                    <label>Units Needed *</label>
                    <input type="number" name="units_requested" min="1" value="1" required>
                </div>
            </div>
            <div class="form-group">
                <label>Urgency</label>
                <select name="urgency">
                    <option value="routine">Routine</option>
                    <option value="urgent">Urgent</option>
                    <option value="emergency">Emergency</option>
                </select>
            </div>
            <div class="form-group">
                <label>Requested By</label>
                <input type="text" name="requested_by" placeholder="Dr. Name or Nurse Name">
            </div>
            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" placeholder="Any additional details..."></textarea>
            </div>
            <button type="submit" class="btn-primary">Submit Request</button>
        </form>
    </div>
</main>
</body>
</html>
