<?php
require 'config.php';
require 'session_init.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$admin_id = $_SESSION['admin_id'];

// Fetch admin details (email + role)
try {
    $stmt = $pdo->prepare("
        SELECT a.email, r.role_name 
        FROM admins a
        JOIN admin_roles r ON a.id = r.id
        WHERE a.id = ?
        LIMIT 1
    ");
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching admin details: " . $e->getMessage());
}
?>

<!-- Header Section -->
<header style="background-color: green; color: white; padding: 15px;">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Admin Dashboard</h2>
        <?php if ($admin): ?>
            <div>
                <strong>Email:</strong> <?= htmlspecialchars($admin['email']) ?> |
                <strong>Role:</strong> <?= htmlspecialchars($admin['role_name']) ?>
            </div>
        <?php else: ?>
            <div><em>Admin details not found</em></div>
        <?php endif; ?>
    </div>
</header>
