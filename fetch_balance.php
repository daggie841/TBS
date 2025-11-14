<?php
require 'admin/session_init.php';
require 'admin/role_check.php';


allow_roles(['super_admin']);
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin/login.php");
    exit;
}

if (empty($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = time();
}
include 'config.php';

$member_id = intval($_GET['member_id']);
$type = strtolower($_GET['type']);
$balance = 0;

switch($type){
    case 'fines':
        $stmt = $conn->prepare("SELECT COALESCE(SUM(balance),0) AS balance FROM member_fines_summary WHERE member_id=?");
        break;
    case 'loans':
        $stmt = $conn->prepare("SELECT COALESCE(SUM(remaining_loan),0) AS balance FROM loan_summary WHERE member_id=?");
        break;
    case 'savings':
        $stmt = $conn->prepare("SELECT COALESCE(SUM(savings),0) AS balance FROM member_balances WHERE member_id=?");
        break;
    case 'others':
        $stmt = $conn->prepare("SELECT COALESCE(SUM(others),0) AS balance FROM member_balances WHERE member_id=?");
        break;
    default:
        $stmt = false;
}

if($stmt){
    $stmt->bind_param("i", $member_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if($result->num_rows > 0){
        $balance = floatval($result->fetch_assoc()['balance']);
    }
    $stmt->close();
}

// Return JSON
header('Content-Type: application/json');
echo json_encode(['balance' => $balance]);
