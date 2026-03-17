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

$stmt = $pdo->prepare("SELECT patient_name FROM appointments WHERE id = ?");
$stmt->execute([$id]);
$appointment = $stmt->fetch();

if (!$appointment) {
    $_SESSION['success_msg'] = "Appointment not found.";
    header("Location: appointments.php");
    exit();
}

$stmt = $pdo->prepare("DELETE FROM appointments WHERE id = ?");
$stmt->execute([$id]);

$_SESSION['success_msg'] = "Matagumpay na na-delete ang appointment ni {$appointment['patient_name']}!";
header("Location: appointments.php");
exit();
?>