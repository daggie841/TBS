<?php
session_start();

include '../config.php';

// Ensure member is logged in
if (!isset($_SESSION['member_no'])) {
    header("Location: login.php");
    exit();
}

$member_no = $_SESSION['member_no'];

// Set timezone
date_default_timezone_set("Africa/Nairobi");
$current_datetime = date("d-M-Y h:i A");

// Pagination settings
$limit = 25; // 25 records per page
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Search & filter
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? ''; // filter by status
$where = "WHERE f.member_id = m.id AND f.loan_id = l.id"; // ✅ initialize WHERE

if (!empty($search)) {
    $search_escaped = $conn->real_escape_string($search);
    $where .= " AND (f.reason LIKE '%$search_escaped%' OR l.id LIKE '%$search_escaped%')";
}

if (!empty($status_filter) && in_array($status_filter, ['paid','partial','unpaid'])) {
    $where .= " AND f.status = '$status_filter'";
}

// Count total fines for pagination
$count_query = "SELECT COUNT(*) AS total 
                FROM fines f
                JOIN members m ON f.member_id = m.id
                JOIN loans l ON f.loan_id = l.id
                $where";
$total_fine = $conn->query($count_query)->fetch_assoc()['total'];
$total_pages = ceil($total_fine / $limit);

// Fetch fines
$sql = "SELECT f.id, f.fine_amount, f.paid_amount, f.balance,
               f.reason, f.fine_date, f.status
        FROM fines f
        JOIN members m ON f.member_id = m.id
        JOIN loans l ON f.loan_id = l.id
        $where
        ORDER BY f.fine_date DESC
        LIMIT $limit OFFSET $offset";
$result = $conn->query($sql);

// ✅ Fetch totals
$totals_sql = "SELECT 
                  SUM(f.fine_amount) AS total_fine,
                  SUM(f.paid_amount) AS total_paid,
                  SUM(f.balance) AS total_balance
               FROM fines f
               JOIN members m ON f.member_id = m.id
               JOIN loans l ON f.loan_id = l.id
               $where";
$totals = $conn->query($totals_sql)->fetch_assoc();

include 'user_sidebar.php';
?>

<div class="p-6">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-bold">Fine History</h2>
        <span class="text-sm text-gray-600">Updated: <?= $current_datetime ?></span>
    </div>

    <!-- Search & Filter form -->
    <form method="GET" class="mb-4 flex gap-2 items-center">
        <select name="status" class="border rounded px-2 py-1">
            <option value="">All Status</option>
            <option value="paid" <?= $status_filter=='paid'?'selected':'' ?>>Paid</option>
            <option value="partial" <?= $status_filter=='partial'?'selected':'' ?>>Partial</option>
            <option value="unpaid" <?= $status_filter=='unpaid'?'selected':'' ?>>Unpaid</option>
        </select>

        <button type="submit" class="bg-blue-600 text-white px-4 py-1 rounded hover:bg-blue-700">Filter</button>
    </form>

    <div class="overflow-x-auto">
        <table class="min-w-full bg-white rounded-lg shadow">
            <thead class="bg-gray-200 text-gray-700">
                <tr>
                    <th class="py-2 px-3">No</th>
                    <th class="py-2 px-3">Fine Amount</th>
                    <th class="py-2 px-3">Paid Amount</th>
                    <th class="py-2 px-3">Balance</th>
                    <th class="py-2 px-3">Reason</th>
                    <th class="py-2 px-3">Fine Date</th>
                    <th class="py-2 px-3">Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result->num_rows > 0): 
                $count = $offset + 1;
                while ($row = $result->fetch_assoc()): ?>
                <tr class="border-b hover:bg-gray-50">
                    <td class="py-2 px-3"><?= $count++ ?></td>
                    <td class="py-2 px-3">Ksh <?= number_format($row['fine_amount'],2) ?></td>
                    <td class="py-2 px-3">Ksh <?= number_format($row['paid_amount'],2) ?></td>
                    <td class="py-2 px-3">Ksh <?= number_format($row['balance'],2) ?></td>
                    <td class="py-2 px-3"><?= htmlspecialchars($row['reason']) ?></td>
                    <td class="py-2 px-3"><?= date("d-M-Y", strtotime($row['fine_date'])) ?></td>
                    <td class="py-2 px-3">
                        <?php 
                            if($row['status'] == 'paid') echo '<span class="text-blue-600 font-semibold">Paid</span>';
                            elseif($row['status'] == 'partial') echo '<span class="text-blue-600 font-semibold">Partial</span>';
                            else echo '<span class="text-red-600 font-semibold">Unpaid</span>';
                        ?>
                    </td>
                </tr>
            <?php endwhile; else: ?>
                <tr>
                    <td colspan="7" class="text-center py-4 text-gray-500">No fine found.</td>
                </tr>
            <?php endif; ?>
            </tbody>

            <!-- ✅ Highlighted Totals row -->
            <?php if ($totals && ($totals['total_fine'] > 0)): ?>
            <tfoot class="bg-blue-100 font-bold text-blue-800">
                <tr>
                    <td class="py-2 px-3 text-right" colspan="1">Totals:</td>
                    <td class="py-2 px-3">Ksh <?= number_format($totals['total_fine'],2) ?></td>
                    <td class="py-2 px-3">Ksh <?= number_format($totals['total_paid'],2) ?></td>
                    <td class="py-2 px-3">Ksh <?= number_format($totals['total_balance'],2) ?></td>
                    <td colspan="3"></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-4 flex justify-center gap-2">
        <?php for($p=1; $p<=$total_pages; $p++): ?>
            <a href="?page=<?= $p ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>" 
               class="px-3 py-1 rounded <?= $p==$page?'bg-blue-600 text-white':'bg-gray-200 text-gray-700' ?> hover:bg-blue-500 hover:text-white">
               <?= $p ?>
            </a>
        <?php endfor; ?>
    </div>
</div>
