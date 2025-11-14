<?php
session_start();
include '../config.php'; // must define $pdo = new PDO(...);

/**
 * Check if the user session is valid
 */
function checkUserSession()
{
    if (!isset($_SESSION['member_id']) || !isset($_SESSION['member_no'])) {
        header("Location: login.php");
        exit();
    }
}

/**
 * Get logged-in user info
 */
function getUserInfo($pdo)
{
    if (!isset($_SESSION['member_id'])) {
        return null;
    }

    $stmt = $pdo->prepare("SELECT id, member_no, first_name, second_name, last_name, email 
                           FROM members WHERE id = ?");
    $stmt->execute([$_SESSION['member_id']]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// ============================
// API Mode: Only when action= is set
// ============================
if (isset($_GET['action'])) {
    header('Content-Type: application/json');

    switch ($_GET['action']) {
        case 'check':
            if (!isset($_SESSION['member_id'])) {
                http_response_code(401);
                echo json_encode(["status" => "error", "message" => "Unauthorized"]);
            } else {
                echo json_encode([
                    "status" => "success",
                    "message" => "Session valid",
                    "member_id" => $_SESSION['member_id'],
                    "member_no" => $_SESSION['member_no']
                ]);
            }
            break;

        case 'userinfo':
            if (!isset($_SESSION['member_id'])) {
                http_response_code(401);
                echo json_encode(["status" => "error", "message" => "Unauthorized"]);
            } else {
                $user = getUserInfo($pdo);
                echo json_encode(["status" => "success", "user" => $user]);
            }
            break;

        case 'logout':
            session_unset();
            session_destroy();
            echo json_encode(["status" => "success", "message" => "Logged out successfully"]);
            break;

        default:
            echo json_encode(["status" => "error", "message" => "Invalid action"]);
            break;
    }

    exit(); // stop normal HTML output
}
?>
