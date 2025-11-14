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

// --- Handle Approve/Reject actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loan_id = intval($_POST['loan_id']);
    
    if (isset($_POST['approve'])) {
        $conn->query("UPDATE loans SET status='active' WHERE id=$loan_id");
    }

    if (isset($_POST['reject'])) {
        $conn->query("UPDATE loans SET status='rejected' WHERE id=$loan_id");
    }
}

// ===================== PAGINATION =====================
$limit = 20; // records per page
$page = isset($_GET['page']) && $_GET['page'] > 0 ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// ===================== FETCH PENDING LOANS ONLY =====================
$sql_total = "SELECT COUNT(*) AS total FROM loans WHERE status='pending'";
$total_result = $conn->query($sql_total);
$total_rows = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

$result = $conn->query("
    SELECT l.id, l.loan_ref, l.member_id, l.principal, l.interest_rate, 
           l.interest_amount, l.total_amount, l.issue_date, l.due_date, l.status,
           CONCAT(m.first_name, ' ', m.second_name, ' ', m.last_name) AS full_name,
           m.member_no
    FROM loans l
    JOIN members m ON l.member_id = m.id
    WHERE l.status = 'pending'
    ORDER BY l.issue_date DESC
    LIMIT $limit OFFSET $offset
");

include 'sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pending Loans</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 p-6">
    <h1 class="text-2xl font-bold mb-4">Pending Loan Approvals</h1>

    <?php if ($result->num_rows === 0): ?>
        <div class="bg-yellow-100 text-yellow-700 p-3 rounded">No pending loans found.</div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full bg-white rounded shadow text-sm">
                <thead>
                    <tr class="bg-gray-200 text-left">
                        <th class="p-2">Loan Ref</th>
                        <th class="p-2">Member</th>
                        <th class="p-2">Principal</th>
                        <th class="p-2">Interest</th>
                        <th class="p-2">Total</th>
                        <th class="p-2">Issue Date</th>
                        <th class="p-2">Due Date</th>
                        <th class="p-2">Status</th>
                        <th class="p-2">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr class="border-b hover:bg-gray-50">
                        <td class="p-2"><?php echo htmlspecialchars($row['loan_ref']); ?></td>
                        <td class="p-2">
                            <?php echo htmlspecialchars($row['full_name']); ?>
                            <span class="text-gray-500 text-xs">(<?php echo htmlspecialchars($row['member_no']); ?>)</span>
                        </td>
                        <td class="p-2"><?php echo number_format($row['principal'], 2); ?></td>
                        <td class="p-2"><?php echo number_format($row['interest_amount'], 2); ?> (<?php echo $row['interest_rate']; ?>%)</td>
                        <td class="p-2"><?php echo number_format($row['total_amount'], 2); ?></td>
                        <td class="p-2"><?php echo htmlspecialchars($row['issue_date']); ?></td>
                        <td class="p-2"><?php echo htmlspecialchars($row['due_date']); ?></td>
                        <td class="p-2 text-yellow-600 font-semibold">Pending</td>
                        <td class="p-2">
                            <form method="post" class="flex gap-1">
                                <input type="hidden" name="loan_id" value="<?php echo $row['id']; ?>">
                                <button type="submit" name="approve" class="px-2 py-1 bg-green-500 text-white text-xs rounded hover:bg-green-600">Approve</button>
                                <button type="submit" name="reject" class="px-2 py-1 bg-red-500 text-white text-xs rounded hover:bg-red-600">Reject</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="flex justify-center mt-4 space-x-1">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?>" 
                   class="px-3 py-1 border rounded <?php echo $i == $page ? 'bg-green-500 text-white' : 'bg-white hover:bg-gray-200'; ?>">
                   <?php echo $i; ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</body>
</html>
