<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: appointments.php");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM appointments WHERE id = ?");
$stmt->execute([$id]);
$appointment = $stmt->fetch();

if (!$appointment) {
    header("Location: appointments.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_name  = trim($_POST['patient_name'] ?? '');
    $patient_email = trim($_POST['patient_email'] ?? '');
    $patient_phone = trim($_POST['patient_phone'] ?? '');
    $doctor_name   = trim($_POST['doctor_name'] ?? '');
    $appt_date     = $_POST['appointment_date'] ?? '';
    $appt_time     = $_POST['appointment_time'] ?? '';
    $reason        = trim($_POST['reason'] ?? '');
    $status        = $_POST['status'] ?? 'Pending';
    $notes         = trim($_POST['notes'] ?? '');

    if (empty($patient_name) || empty($patient_email) || empty($patient_phone) ||
        empty($doctor_name) || empty($appt_date) || empty($appt_time) || empty($reason)) {
        $error = "Lahat ng required fields (*) ay kailangan punan!";
    } elseif (!filter_var($patient_email, FILTER_VALIDATE_EMAIL)) {
        $error = "Hindi valid ang format ng email!";
    } elseif (!preg_match('/^[0-9]{10,11}$/', $patient_phone)) {
        $error = "Hindi valid ang phone number! (10-11 digits lang)";
    } else {
        $stmt = $pdo->prepare("
            UPDATE appointments SET
                patient_name = ?, patient_email = ?, patient_phone = ?,
                doctor_name = ?, appointment_date = ?, appointment_time = ?,
                reason = ?, status = ?, notes = ?
            WHERE id = ?
        ");
        $stmt->execute([$patient_name, $patient_email, $patient_phone, $doctor_name, $appt_date, $appt_time, $reason, $status, $notes ?: null, $id]);

        $_SESSION['success_msg'] = "Matagumpay na na-update ang appointment ni {$patient_name}!";
        header("Location: appointments.php");
        exit();
    }

    $appointment = array_merge($appointment, $_POST);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Appointment - Clinic System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #ECFDF5; }
        .navbar { background: linear-gradient(135deg, #10B981, #3B82F6); color: white; padding: 0 30px; display: flex; align-items: center; justify-content: space-between; height: 65px; }
        .navbar .brand { font-size: 20px; font-weight: 700; }
        .nav-links a { color: white; text-decoration: none; padding: 8px 16px; border-radius: 6px; font-size: 14px; margin-left: 5px; }
        .nav-links a:hover { background: rgba(255,255,255,0.2); }
        .main { padding: 30px; max-width: 800px; margin: 0 auto; }
        .page-header { margin-bottom: 20px; }
        .page-header h2 { color: #1F2937; font-size: 24px; }
        .page-header p { color: #718096; margin-top: 5px; font-size: 14px; }
        .card { background: white; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); padding: 30px; }
        .section-title { font-size: 13px; font-weight: 700; color: #10B981; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 15px; padding-bottom: 8px; border-bottom: 2px solid #e2e8f0; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group.full-width { grid-column: 1 / -1; }
        label { display: block; margin-bottom: 6px; color: #4a5568; font-weight: 600; font-size: 14px; }
        label .required { color: #e53e3e; }
        input, select, textarea { width: 100%; padding: 11px 14px; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 14px; transition: border-color 0.3s; font-family: inherit; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: #10B981; }
        textarea { resize: vertical; min-height: 80px; }
        .btn-row { display: flex; gap: 15px; margin-top: 10px; }
        .btn-submit { background: linear-gradient(135deg, #10B981, #3B82F6); color: white; padding: 13px 30px; border: none; border-radius: 8px; font-size: 15px; font-weight: 600; cursor: pointer; flex: 1; }
        .btn-submit:hover { opacity: 0.9; }
        .btn-cancel { background: #e2e8f0; color: #4a5568; padding: 13px 30px; border-radius: 8px; text-decoration: none; font-size: 15px; font-weight: 600; text-align: center; }
        .alert-error { background: #fed7d7; color: #9b2c2c; border-left: 4px solid #fc8181; padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
        .edit-badge { background: #fef3c7; color: #92400e; padding: 8px 15px; border-radius: 8px; font-size: 13px; margin-bottom: 20px; }
        .helper-text { font-size: 12px; color: #a0aec0; margin-top: 4px; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="brand">🏥 Clinic Appointment System</div>
        <div class="nav-links">
            <a href="dashboard.php">🏠 Dashboard</a>
            <a href="appointments.php">📋 Appointments</a>
            <a href="add_appointment.php">➕ Add New</a>
            <a href="logout.php">🚪 Logout</a>
        </div>
        <div style="font-size:13px; opacity:0.9;">👤 <?= sanitize($_SESSION['user_name']) ?></div>
    </nav>

    <div class="main">
        <div class="page-header">
            <h2>✏️ Edit Appointment</h2>
            <p>I-update ang impormasyon ng appointment</p>
        </div>

        <div class="edit-badge">✏️ Editing appointment ni: <strong><?= sanitize($appointment['patient_name']) ?></strong> (ID #<?= $appointment['id'] ?>)</div>

        <?php if ($error): ?>
            <div class="alert-error">⚠️ <?= sanitize($error) ?></div>
        <?php endif; ?>

        <div class="card">
            <form method="POST" action="">
                <div class="section-title">👤 Patient Information</div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Patient Name <span class="required">*</span></label>
                        <input type="text" name="patient_name" value="<?= sanitize($appointment['patient_name']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Email Address <span class="required">*</span></label>
                        <input type="email" name="patient_email" value="<?= sanitize($appointment['patient_email']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Phone Number <span class="required">*</span></label>
                        <input type="text" name="patient_phone" value="<?= sanitize($appointment['patient_phone']) ?>">
                        <div class="helper-text">10-11 digits, numbers only</div>
                    </div>
                </div>

                <div class="section-title">🗓️ Appointment Details</div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Doctor Name <span class="required">*</span></label>
                        <input type="text" name="doctor_name" value="<?= sanitize($appointment['doctor_name']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <?php foreach (['Pending', 'Confirmed', 'Completed', 'Cancelled'] as $s): ?>
                                <option value="<?= $s ?>" <?= $appointment['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Appointment Date <span class="required">*</span></label>
                        <input type="date" name="appointment_date" value="<?= $appointment['appointment_date'] ?>">
                    </div>
                    <div class="form-group">
                        <label>Appointment Time <span class="required">*</span></label>
                        <input type="time" name="appointment_time" value="<?= $appointment['appointment_time'] ?>">
                    </div>
                    <div class="form-group full-width">
                        <label>Reason for Visit <span class="required">*</span></label>
                        <input type="text" name="reason" value="<?= sanitize($appointment['reason']) ?>">
                    </div>
                    <div class="form-group full-width">
                        <label>Additional Notes <small style="color:#a0aec0;">(Optional)</small></label>
                        <textarea name="notes"><?= sanitize($appointment['notes'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="btn-row">
                    <button type="submit" class="btn-submit">✅ Update Appointment</button>
                    <a href="appointments.php" class="btn-cancel">✖ Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>