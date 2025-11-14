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
include 'sidebar.php';

// Set timezone
date_default_timezone_set("Africa/Nairobi");

// Pagination settings
$limit = 25; // 25 records per page
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Search filter
$search = $_GET['search'] ?? '';
$where = "";
if (!empty($search)) {
    $search_escaped = $conn->real_escape_string($search);
    $where = "WHERE m.first_name LIKE '%$search_escaped%'
              OR m.last_name LIKE '%$search_escaped%'
              OR l.id LIKE '%$search_escaped%'";
}

// Count total fine for pagination
$count_query = "SELECT COUNT(*) AS total 
                FROM fines f
                JOIN members m ON f.member_id = m.id
                JOIN loans l ON f.loan_id = l.id
                $where";
$total_fine = $conn->query($count_query)->fetch_assoc()['total'];
$total_pages = ceil($total_fine / $limit);

// Fetch fine
$sql = "SELECT f.id, m.first_name, m.last_name, l.id AS loan_id,
               f.fine_amount, f.paid_amount, f.balance,
               f.reason, f.fine_date, f.status
        FROM fines f
        JOIN members m ON f.member_id = m.id
        JOIN loans l ON f.loan_id = l.id
        $where
        ORDER BY f.fine_date DESC
        LIMIT $limit OFFSET $offset";
$result = $conn->query($sql);
?>

<div class="p-6">
    <h2 class="text-xl font-bold mb-4">fine History</h2>

    <!-- Search form -->
    <form method="GET" class="mb-4 flex gap-2">
        <input type="text" name="search" placeholder="Search by member or loan" 
               class="border rounded px-2 py-1" value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="bg-green-600 text-white px-4 py-1 rounded hover:bg-green-700">Search</button>
    </form>

    <div class="overflow-x-auto">
        <table class="min-w-full bg-white rounded-lg shadow">
            <thead class="bg-gray-200 text-gray-700">
                <tr>
                    <th class="py-2 px-3">#</th>
                    <th class="py-2 px-3">Member</th>
                    <th class="py-2 px-3">Loan ID</th>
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
                    <td class="py-2 px-3"><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                    <td class="py-2 px-3"><?= $row['loan_id'] ?></td>
                    <td class="py-2 px-3">Ksh <?= number_format($row['fine_amount'],2) ?></td>
                    <td class="py-2 px-3">Ksh <?= number_format($row['paid_amount'],2) ?></td>
                    <td class="py-2 px-3">Ksh <?= number_format($row['balance'],2) ?></td>
                    <td class="py-2 px-3"><?= htmlspecialchars($row['reason']) ?></td>
                    <td class="py-2 px-3"><?= date("d-M-Y", strtotime($row['fine_date'])) ?></td>
                    <td class="py-2 px-3">
                        <?php 
                            if($row['status'] == 'paid') echo '<span class="text-green-600 font-semibold">Paid</span>';
                            elseif($row['status'] == 'partial') echo '<span class="text-yellow-600 font-semibold">Partial</span>';
                            else echo '<span class="text-red-600 font-semibold">Unpaid</span>';
                        ?>
                    </td>
                </tr>
            <?php endwhile; else: ?>
                <tr>
                    <td colspan="9" class="text-center py-4 text-gray-500">No fine found.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-4 flex justify-center gap-2">
        <?php for($p=1; $p<=$total_pages; $p++): ?>
            <a href="?page=<?= $p ?>&search=<?= urlencode($search) ?>" 
               class="px-3 py-1 rounded <?= $p==$page?'bg-green-600 text-white':'bg-gray-200 text-gray-700' ?> hover:bg-green-500 hover:text-white">
               <?= $p ?>
            </a>
        <?php endfor; ?>
    </div>
</div>
