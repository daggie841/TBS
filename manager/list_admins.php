<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require '../admin/session_init.php';
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}
include 'sidebar.php';

if (empty($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = time();
}

// --- Load DB config and validate connection ---
$config_file = __DIR__ . '/../admin/config.php';
if (!file_exists($config_file)) {
    http_response_code(500);
    echo "Configuration file not found: " . htmlspecialchars($config_file);
    exit;
}
require_once $config_file;

// Expect $pdo (PDO) to be provided by config.php
if (!isset($pdo) || !($pdo instanceof PDO)) {
    http_response_code(500);
    echo "Database connection (\$pdo) not found or invalid. Check config.php.";
    exit;
}

// --- Query admins joined with role names ---
try {
    $stmt = $pdo->query("
        SELECT a.id, a.username, a.email, r.role_name AS role_name, a.status, a.created_at, a.last_login
        FROM admins a
        LEFT JOIN admin_roles r ON a.role = r.id
        ORDER BY a.id ASC
    ");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    http_response_code(500);
    echo "DB query error: " . htmlspecialchars($e->getMessage());
    exit;
}

// Handle AJAX status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'], $_POST['admin_id'], $_POST['status'])) {
    header('Content-Type: application/json');
    $admin_id = intval($_POST['admin_id']);
    $status = $_POST['status'];
    if (!in_array($status, ['active', 'inactive', 'suspended'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
        exit;
    }
    try {
        $update = $pdo->prepare("UPDATE admins SET status = :status WHERE id = :id");
        $update->execute(['status' => $status, 'id' => $admin_id]);
        echo json_encode(['success' => true, 'message' => 'Status updated']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
    }
    exit;
}
?>

<body class="bg-gray-100">
<div class="container mx-auto py-4">
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-bold text-gray-800">Admin Records</h1>
    </div>

    <div class="bg-white shadow-md rounded-lg overflow-x-auto">
        <table class="min-w-full text-sm table-auto">
            <thead class="bg-green-500 text-white text-left">
                <tr>
                    <th class="py-2 px-3">ID</th>
                    <th class="py-2 px-3">Username</th>
                    <th class="py-2 px-3">Email</th>
                    <th class="py-2 px-3">Role Name</th>
                    <th class="py-2 px-3">Status</th>
                    <th class="py-2 px-3">Created At</th>
                    <th class="py-2 px-3">Last Login</th>
                </tr>
            </thead>
            <tbody class="text-gray-700">
                <?php if ($admins): ?>
                    <?php foreach ($admins as $row): ?>
                        <tr class="border-b hover:bg-green-50">
                            <td class="py-1 px-3"><?= htmlspecialchars($row['id']) ?></td>
                            <td class="py-1 px-3"><?= htmlspecialchars($row['username']) ?></td>
                            <td class="py-1 px-3"><?= htmlspecialchars($row['email']) ?></td>
                            <td class="py-1 px-3"><?= htmlspecialchars($row['role_name'] ?? 'N/A') ?></td>
                            <td class="py-1 px-3"><?= htmlspecialchars($row['status']) ?></td>
                            <td class="py-1 px-3"><?= htmlspecialchars($row['created_at']) ?></td>
                            <td class="py-1 px-3"><?= htmlspecialchars($row['last_login']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td class="py-4 px-3 text-center" colspan="7">No records found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
/* Prevent horizontal and vertical scroll movement */
body, html {
    overflow-x: hidden;
    overflow-y: auto;
}

/* Ensure table stays within viewport */
.container {
    max-width: 100%;
    overflow: hidden;
}

/* Ensure responsive table fits small screens */
table {
    width: 100%;
    border-collapse: collapse;
}
th, td {
    white-space: nowrap;
}
@media (max-width: 768px) {
    .container {
        margin-left: 0;
        padding: 0 1rem;
    }
    th, td {
        white-space: normal;
        font-size: 0.85rem;
    }
}
</style>
</body>
