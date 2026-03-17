<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$stmt = $pdo->query("SELECT COUNT(*) as total FROM appointments");
$total_appointments = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM appointments WHERE status = 'Pending'");
$stmt->execute();
$pending = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM appointments WHERE status = 'Confirmed'");
$stmt->execute();
$confirmed = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM appointments WHERE appointment_date = CURDATE()");
$stmt->execute();
$today = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT * FROM appointments ORDER BY created_at DESC LIMIT 5");
$recent = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT last_login FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user_data = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Clinic Appointment System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #ECFDF5; }
        .navbar { background: linear-gradient(135deg, #10B981, #3B82F6); color: white; padding: 0 30px; display: flex; align-items: center; justify-content: space-between; height: 65px; box-shadow: 0 2px 10px rgba(0,0,0,0.2); }
        .navbar .brand { font-size: 20px; font-weight: 700; }
        .nav-links a { color: white; text-decoration: none; padding: 8px 16px; border-radius: 6px; font-size: 14px; margin-left: 5px; }
        .nav-links a:hover { background: rgba(255,255,255,0.2); }
        .main { padding: 30px; max-width: 1200px; margin: 0 auto; }
        .welcome-banner { background: white; padding: 25px 30px; border-radius: 12px; margin-bottom: 25px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); display: flex; justify-content: space-between; align-items: center; }
        .welcome-banner h2 { color: #1F2937; font-size: 22px; }
        .welcome-banner p { color: #718096; margin-top: 4px; font-size: 14px; }
        .last-login { background: #DCFCE7; padding: 8px 15px; border-radius: 8px; font-size: 12px; color: #166534; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 25px; }
        .stat-card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); text-align: center; transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-3px); }
        .stat-card .icon { font-size: 40px; margin-bottom: 10px; }
        .stat-card .number { font-size: 36px; font-weight: 700; }
        .stat-card .label { color: #718096; font-size: 13px; margin-top: 5px; }
        .stat-card.blue .number { color: #3B82F6; }
        .stat-card.orange .number { color: #10B981; }
        .stat-card.green .number { color: #059669; }
        .stat-card.purple .number { color: #0891B2; }
        .section-title { font-size: 18px; font-weight: 700; color: #1F2937; margin-bottom: 15px; }
        .card { background: white; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f7fafc; padding: 12px 15px; text-align: left; font-size: 13px; color: #4a5568; font-weight: 600; border-bottom: 2px solid #e2e8f0; }
        td { padding: 12px 15px; border-bottom: 1px solid #f0f4f8; font-size: 14px; color: #4a5568; }
        tr:last-child td { border: none; }
        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status-Pending { background: #fef3c7; color: #92400e; }
        .status-Confirmed { background: #d1fae5; color: #065f46; }
        .status-Completed { background: #dbeafe; color: #1e40af; }
        .status-Cancelled { background: #fee2e2; color: #991b1b; }
        .quick-actions { display: flex; gap: 15px; margin-bottom: 25px; }
        .action-btn { padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; transition: opacity 0.2s; }
        .action-btn:hover { opacity: 0.85; }
        .btn-primary { background: #10B981; color: white; }
        .btn-secondary { background: white; color: #10B981; border: 2px solid #10B981; }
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
        <div style="font-size:13px; opacity:0.9;">👤 <?= sanitize($_SESSION['user_name']) ?> (<?= sanitize($_SESSION['user_role']) ?>)</div>
    </nav>

    <div class="main">
        <div class="welcome-banner">
            <div>
                <h2>Magandang araw, <?= sanitize($_SESSION['user_name']) ?>! 👋</h2>
                <p>Welcome sa Clinic Appointment Management System</p>
            </div>
            <?php if ($user_data['last_login']): ?>
                <div class="last-login">🕐 Last Login: <?= date('M d, Y h:i A', strtotime($user_data['last_login'])) ?></div>
            <?php endif; ?>
        </div>

        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="icon">📅</div>
                <div class="number"><?= $total_appointments ?></div>
                <div class="label">Total Appointments</div>
            </div>
            <div class="stat-card orange">
                <div class="icon">⏳</div>
                <div class="number"><?= $pending ?></div>
                <div class="label">Pending</div>
            </div>
            <div class="stat-card green">
                <div class="icon">✅</div>
                <div class="number"><?= $confirmed ?></div>
                <div class="label">Confirmed</div>
            </div>
            <div class="stat-card purple">
                <div class="icon">🗓️</div>
                <div class="number"><?= $today ?></div>
                <div class="label">Today's Appointments</div>
            </div>
        </div>

        <div class="quick-actions">
            <a href="add_appointment.php" class="action-btn btn-primary">➕ Add New Appointment</a>
            <a href="appointments.php" class="action-btn btn-secondary">📋 View All Appointments</a>
        </div>

        <h3 class="section-title">📋 Recent Appointments</h3>
        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>Patient Name</th>
                        <th>Doctor</th>
                        <th>Date & Time</th>
                        <th>Reason</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent)): ?>
                        <tr><td colspan="5" style="text-align:center; color:#a0aec0; padding:30px;">Walang appointments pa.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recent as $row): ?>
                            <tr>
                                <td><?= sanitize($row['patient_name']) ?></td>
                                <td><?= sanitize($row['doctor_name']) ?></td>
                                <td><?= date('M d, Y', strtotime($row['appointment_date'])) ?> <span style="color:#a0aec0">@</span> <?= date('h:i A', strtotime($row['appointment_time'])) ?></td>
                                <td><?= sanitize($row['reason']) ?></td>
                                <td><span class="status-badge status-<?= $row['status'] ?>"><?= $row['status'] ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>