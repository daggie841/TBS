<?php
// --- Debug mode: remove this block in production ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// ----------------------------------------------------

require 'admin/session_init.php';
require 'admin/helpers.php';
require 'admin/config.php';
include 'sidebar.php';
require 'admin/role_check.php';

// Only Super Admin allowed
allow_roles(['super_admin']);

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin/login.php");
    exit;
}

if (empty($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = time();
}

$super_id = $_SESSION['admin_id'];
$success = $error = "";

// --- Handle Approve / Reject ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'], $_POST['action'])) {
    $id = intval($_POST['id']);
    $action = $_POST['action'];

    try {
        $stmt = $pdo->prepare("SELECT * FROM interest_rates WHERE id = ?");
        $stmt->execute([$id]);
        $rate = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($rate) {
            if ($action === 'approve') {
                if ($rate['action_type'] === 'delete') {
                    $pdo->prepare("DELETE FROM interest_rates WHERE id = ?")->execute([$id]);
                } elseif (in_array($rate['action_type'], ['edit', 'add'])) {
                    $pdo->prepare("
                        UPDATE interest_rates
                        SET approval_status = 'approved', approved_by = ?, approved_at = NOW()
                        WHERE id = ?
                    ")->execute([$super_id, $id]);
                }
                $success = "Interest rate request approved successfully.";
            } elseif ($action === 'reject') {
                $pdo->prepare("
                    UPDATE interest_rates
                    SET approval_status = 'rejected', approved_by = ?, approved_at = NOW()
                    WHERE id = ?
                ")->execute([$super_id, $id]);
                $success = "Interest rate request rejected successfully.";
            }
        } else {
            $error = "Interest rate not found.";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// --- Fetch All Requests (with creator & approver emails) ---
try {
    $stmt = $pdo->query("
        SELECT 
            ir.*, 
            creator.email AS creator_email, 
            approver.email AS approver_email
        FROM interest_rates ir
        LEFT JOIN admins creator ON ir.created_by = creator.id
        LEFT JOIN admins approver ON ir.approved_by = approver.id
        ORDER BY ir.created_at DESC
    ");
    $allRates = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die('Query Error: ' . $e->getMessage());
}
?>

<div class="p-4 md:ml-50 max-w-6xl">
    <h2 class="text-xl font-bold mb-4 text-center text-green-700">
        Interest Rate Management (Super Admin)
    </h2>

    <?php if ($success): ?>
        <div class="mb-2 p-2 bg-green-600 text-white rounded text-sm"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="mb-2 p-2 bg-red-600 text-white rounded text-sm"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <table class="w-full border-collapse border text-xs">
        <thead>
            <tr class="bg-green-700 text-white">
                <th class="border px-2 py-1">#</th>
                <th class="border px-2 py-1">Name</th>
                <th class="border px-2 py-1">Rate (%)</th>
                <th class="border px-2 py-1">Requested By (Email)</th>
                <th class="border px-2 py-1">Action Type</th>
                <th class="border px-2 py-1">Status</th>
                <th class="border px-2 py-1">Requested At</th>
                <th class="border px-2 py-1">Approved At</th>
                <th class="border px-2 py-1">Approved By (Email)</th>
                <th class="border px-2 py-1">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($allRates): $count = 1; foreach ($allRates as $row): ?>
                <tr class="hover:bg-gray-50 
                    <?= $row['approval_status'] === 'rejected' ? 'bg-red-50' : 
                        ($row['approval_status'] === 'approved' ? 'bg-green-50' : '') ?>">
                    <td class="border px-2 py-1"><?= $count++ ?></td>
                    <td class="border px-2 py-1"><?= htmlspecialchars($row['name'] ?? '-') ?></td>
                    <td class="border px-2 py-1"><?= htmlspecialchars(number_format($row['rate'], 2)) ?></td>
                    <td class="border px-2 py-1"><?= htmlspecialchars($row['creator_email'] ?? '-') ?></td>
                    <td class="border px-2 py-1"><?= ucfirst($row['action_type']) ?></td>
                    <td class="border px-2 py-1 text-center font-semibold">
                        <?php
                            if ($row['approval_status'] === 'approved') echo "<span class='text-green-700'>Approved</span>";
                            elseif ($row['approval_status'] === 'rejected') echo "<span class='text-red-700'>Rejected</span>";
                            else echo "<span class='text-yellow-700'>Pending</span>";
                        ?>
                    </td>
                    <td class="border px-2 py-1"><?= htmlspecialchars($row['created_at'] ?? '-') ?></td>
                    <td class="border px-2 py-1"><?= htmlspecialchars($row['approved_at'] ?? '-') ?></td>
                    <td class="border px-2 py-1"><?= htmlspecialchars($row['approver_email'] ?? '-') ?></td>
                    <td class="border px-2 py-1 text-center">
                        <?php if ($row['approval_status'] === 'pending'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button type="submit" name="action" value="approve" class="bg-green-600 text-white px-2 py-0.5 rounded hover:bg-green-700 text-xs">Approve</button>
                            </form>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Reject this request?');">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button type="submit" name="action" value="reject" class="bg-red-600 text-white px-2 py-0.5 rounded hover:bg-red-700 text-xs">Reject</button>
                            </form>
                        <?php else: ?>
                            <span class="text-gray-500 text-xs">No actions</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="10" class="text-center py-2 text-gray-500">No records found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
