<?php
// add_donor.php - Register a New Donor
require_once 'db.php';

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getDBConnection();
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $blood    = $_POST['blood_type'] ?? '';
    $dob      = $_POST['date_of_birth'] ?? null;
    $address  = trim($_POST['address'] ?? '');

    if (!$name || !$email || !$blood) {
        $error = 'Name, email, and blood type are required.';
    } else {
        $stmt = $conn->prepare("INSERT INTO donors (name, email, phone, blood_type, date_of_birth, address) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param('ssssss', $name, $email, $phone, $blood, $dob, $address);
        if ($stmt->execute()) {
            $success = "Donor $name registered successfully!";
        } else {
            $error = 'Error: ' . $conn->error;
        }
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BBMS — Register Donor</title>
    <link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Syne:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root{--dark:#0d0d0d;--panel:#161616;--border:#2a2a2a;--muted:#555;--text:#e8e8e8;--accent:#ff4757;--green:#2ecc71;--mono:'Space Mono',monospace;--sans:'Syne',sans-serif;}
        *{box-sizing:border-box;margin:0;padding:0;}
        body{background:var(--dark);color:var(--text);font-family:var(--sans);min-height:100vh;}
        nav{background:var(--panel);border-bottom:1px solid var(--border);display:flex;align-items:center;gap:2rem;padding:0 2rem;height:56px;position:sticky;top:0;z-index:100;}
        .nav-brand{font-size:1.1rem;font-weight:800;color:var(--accent);letter-spacing:2px;}
        .nav-brand span{color:var(--text);}
        nav a{color:var(--muted);text-decoration:none;font-size:.85rem;font-weight:600;letter-spacing:1px;}
        nav a:hover{color:var(--text);}
        .nav-spacer{flex:1;}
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
        .btn-primary{background:var(--accent);color:#fff;border:none;padding:.75rem 2rem;border-radius:6px;font-weight:800;font-size:.9rem;letter-spacing:1px;cursor:pointer;transition:background .2s;width:100%;}
        .btn-primary:hover{background:#c0392b;}
        .alert-success{background:#2ecc7115;border:1px solid #2ecc7144;color:var(--green);padding:.875rem 1rem;border-radius:6px;margin-bottom:1.5rem;font-size:.85rem;}
        .alert-error{background:#e74c3c15;border:1px solid #e74c3c44;color:var(--accent);padding:.875rem 1rem;border-radius:6px;margin-bottom:1.5rem;font-size:.85rem;}
        .back-link{display:inline-block;margin-bottom:1.5rem;color:var(--muted);text-decoration:none;font-family:var(--mono);font-size:.78rem;}
        .back-link:hover{color:var(--accent);}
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
    <a href="donors.php" class="back-link">← Back to Donors</a>
    <div class="page-title">Register Donor</div>
    <div class="page-sub">ADD A NEW BLOOD DONOR TO THE SYSTEM</div>

    <?php if ($success): ?><div class="alert-success"><?= htmlspecialchars($success) ?> <a href="donors.php" style="color:inherit">View all donors →</a></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="form-card">
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" required placeholder="Jane Smith" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Blood Type *</label>
                    <select name="blood_type" required>
                        <option value="">Select...</option>
                        <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bt): ?>
                        <option value="<?= $bt ?>" <?= ($_POST['blood_type'] ?? '') === $bt ? 'selected' : '' ?>><?= $bt ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" required placeholder="jane@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" placeholder="202-555-0000" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Date of Birth</label>
                <input type="date" name="date_of_birth" value="<?= htmlspecialchars($_POST['date_of_birth'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Address</label>
                <textarea name="address" placeholder="123 Main St, City, State"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn-primary">Register Donor</button>
        </form>
    </div>
</main>
</body>
</html>
