<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$search = trim($_GET['search'] ?? '');
$filter_status = $_GET['status'] ?? '';

$sql = "SELECT * FROM appointments WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (patient_name LIKE ? OR doctor_name LIKE ? OR reason LIKE ?)";
    $search_param = "%{$search}%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if (!empty($filter_status)) {
    $sql .= " AND status = ?";
    $params[] = $filter_status;
}

$sql .= " ORDER BY appointment_date DESC, appointment_time ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

$success_msg = $_SESSION['success_msg'] ?? '';
unset($_SESSION['success_msg']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments - Clinic System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #ECFDF5; }
        .navbar { background: linear-gradient(135deg, #10B981, #3B82F6); color: white; padding: 0 30px; display: flex; align-items: center; justify-content: space-between; height: 65px; box-shadow: 0 2px 10px rgba(0,0,0,0.2); }
        .navbar .brand { font-size: 20px; font-weight: 700; }
        .nav-links a { color: white; text-decoration: none; padding: 8px 16px; border-radius: 6px; font-size: 14px; margin-left: 5px; }
        .nav-links a:hover { background: rgba(255,255,255,0.2); }
        .main { padding: 30px; max-width: 1200px; margin: 0 auto; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .page-header h2 { color: #1F2937; font-size: 24px; }
        .btn-add { background: #10B981; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; }
        .btn-add:hover { background: #059669; }
        .filter-bar { background: white; padding: 20px; border-radius: 12px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); display: flex; gap: 15px; align-items: flex-end; }
        .filter-group { flex: 1; }
        .filter-group label { display: block; margin-bottom: 6px; font-size: 13px; color: #4a5568; font-weight: 600; }
        .filter-group input, .filter-group select { width: 100%; padding: 10px 14px; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 14px; }
        .filter-group input:focus, .filter-group select:focus { outline: none; border-color: #10B981; }
        .btn-search { background: #10B981; color: white; padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; }
        .btn-clear { background: #e2e8f0; color: #4a5568; padding: 10px 15px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600; }
        .card { background: white; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); overflow: hidden; }
        .table-header { padding: 15px 20px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        .table-header h3 { color: #2d3748; font-size: 16px; }
        .record-count { color: #718096; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #F0FDF4; padding: 12px 15px; text-align: left; font-size: 13px; color: #1F2937; font-weight: 600; border-bottom: 2px solid #e2e8f0; }
        td { padding: 13px 15px; border-bottom: 1px solid #f0f4f8; font-size: 14px; color: #4a5568; }
        tr:hover td { background: #f8f9ff; }
        tr:last-child td { border: none; }
        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status-Pending { background: #fef3c7; color: #92400e; }
        .status-Confirmed { background: #d1fae5; color: #065f46; }
        .status-Completed { background: #dbeafe; color: #1e40af; }
        .status-Cancelled { background: #fee2e2; color: #991b1b; }
        .action-btns { display: flex; gap: 6px; }
        .btn-edit { background: #ecc94b; color: #744210; padding: 5px 12px; border-radius: 5px; text-decoration: none; font-size: 12px; font-weight: 600; }
        .btn-delete { background: #fc8181; color: #742a2a; padding: 5px 12px; border-radius: 5px; text-decoration: none; font-size: 12px; font-weight: 600; cursor: pointer; border: none; }
        .btn-edit:hover { background: #d69e2e; }
        .btn-delete:hover { background: #f56565; }
        .alert-success { background: #c6f6d5; color: #276749; border-left: 4px solid #68d391; padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
        .empty-state { text-align: center; padding: 50px; color: #a0aec0; }
        .empty-state .icon { font-size: 50px; margin-bottom: 15px; }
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
            <h2>📋 All Appointments</h2>
            <a href="add_appointment.php" class="btn-add">➕ Add New Appointment</a>
        </div>

        <?php if ($success_msg): ?>
            <div class="alert-success">✅ <?= sanitize($success_msg) ?></div>
        <?php endif; ?>

        <form method="GET" action="">
            <div class="filter-bar">
                <div class="filter-group" style="flex:2;">
                    <label>🔍 Search Patient, Doctor, or Reason</label>
                    <input type="text" name="search" value="<?= sanitize($search) ?>" placeholder="Halimbawa: Juan, Dr. Santos, Check-up...">
                </div>
                <div class="filter-group">
                    <label>📊 Filter by Status</label>
                    <select name="status">
                        <option value="">-- All Status --</option>
                        <option value="Pending" <?= $filter_status === 'Pending' ? 'selected' : '' ?>>⏳ Pending</option>
                        <option value="Confirmed" <?= $filter_status === 'Confirmed' ? 'selected' : '' ?>>✅ Confirmed</option>
                        <option value="Completed" <?= $filter_status === 'Completed' ? 'selected' : '' ?>>🏁 Completed</option>
                        <option value="Cancelled" <?= $filter_status === 'Cancelled' ? 'selected' : '' ?>>❌ Cancelled</option>
                    </select>
                </div>
                <button type="submit" class="btn-search">🔍 Search</button>
                <a href="appointments.php" class="btn-clear">✖ Clear</a>
            </div>
        </form>

        <div class="card">
            <div class="table-header">
                <h3>Appointment Records</h3>
                <span class="record-count"><?= count($appointments) ?> record(s) found <?= !empty($search) || !empty($filter_status) ? '(filtered)' : '' ?></span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Patient Name</th>
                        <th>Contact</th>
                        <th>Doctor</th>
                        <th>Date & Time</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($appointments)): ?>
                        <tr><td colspan="8"><div class="empty-state"><div class="icon">📭</div><p>Walang appointments na nahanap.</p></div></td></tr>
                    <?php else: ?>
                        <?php foreach ($appointments as $index => $row): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><strong><?= sanitize($row['patient_name']) ?></strong></td>
                                <td>
                                    <small style="color:#718096;"><?= sanitize($row['patient_email']) ?></small><br>
                                    <small><?= sanitize($row['patient_phone']) ?></small>
                                </td>
                                <td><?= sanitize($row['doctor_name']) ?></td>
                                <td>
                                    <strong><?= date('M d, Y', strtotime($row['appointment_date'])) ?></strong><br>
                                    <small style="color:#718096;"><?= date('h:i A', strtotime($row['appointment_time'])) ?></small>
                                </td>
                                <td><?= sanitize($row['reason']) ?></td>
                                <td><span class="status-badge status-<?= $row['status'] ?>"><?= $row['status'] ?></span></td>
                                <td>
                                    <div class="action-btns">
                                        <a href="edit_appointment.php?id=<?= $row['id'] ?>" class="btn-edit">✏️ Edit</a>
                                        <a href="delete_appointment.php?id=<?= $row['id'] ?>" class="btn-delete" onclick="return confirm('Sigurado ka bang gusto mong i-delete ang appointment ni <?= sanitize($row['patient_name']) ?>?')">🗑️ Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>