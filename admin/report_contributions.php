<?php
require 'session_init.php';
require 'config.php';
require 'role_check.php';


allow_roles(['super_admin', 'auditor']);
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

if (empty($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = time();
}

// --- Filters ---
$filter_from = $_GET['from_date'] ?? '';
$filter_to   = $_GET['to_date'] ?? '';
$filter_status = $_GET['status'] ?? '';
$search_member_no = $_GET['member_no'] ?? '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 25;
$offset = ($page - 1) * $limit;

// Default: last 30 days
if (empty($filter_from) && empty($filter_to)) {
    $filter_to = date("Y-m-d");
    $filter_from = date("Y-m-d", strtotime("-30 days"));
}

// --- WHERE Clause ---
$where = [];
$params = [];

if (!empty($filter_from) && !empty($filter_to)) {
    $where[] = "c.contribution_date BETWEEN :from_date AND :to_date";
    $params[':from_date'] = $filter_from;
    $params[':to_date'] = $filter_to;
}
if (!empty($filter_status)) {
    $where[] = "c.type = :type";
    $params[':type'] = $filter_status;
}
if (!empty($search_member_no)) {
    $where[] = "m.member_no LIKE :member_no";
    $params[':member_no'] = "%$search_member_no%";
}

$whereSQL = (count($where) > 0) ? 'WHERE ' . implode(' AND ', $where) : '';

// --- Total count for pagination ---
$count_sql = "SELECT COUNT(*) FROM contributions c
              JOIN members m ON c.member_id = m.id
              $whereSQL";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_records = $stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

// --- Fetch Contributions ---
$sql = "SELECT c.id, c.amount, c.contribution_date, c.type, 
               m.first_name, m.second_name, m.last_name, m.member_no
        FROM contributions c
        JOIN members m ON c.member_id = m.id
        $whereSQL
        ORDER BY c.contribution_date DESC
        LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Total sum ---
$sum_sql = "SELECT SUM(c.amount) AS total_amount
            FROM contributions c
            JOIN members m ON c.member_id = m.id
            $whereSQL";
$sum_stmt = $pdo->prepare($sum_sql);
$sum_stmt->execute($params);
$total_amount = $sum_stmt->fetchColumn() ?? 0;

include 'sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Auditing Report</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
@media print {
    body * { visibility: hidden; }
    #printArea, #printArea * { visibility: visible; }
    #printArea { position: absolute; left: 0; top: 0; width: 100%; }
    .no-print { display: none !important; }
}
table td, table th { padding: 4px 6px !important; } /* compact rows */
</style>
<script>
function printDiv() {
    window.print();
}
</script>
</head>
<body class="bg-gray-100 p-6">
<div class="max-w-7xl mx-auto bg-white shadow rounded p-4">
    <div class="flex justify-between items-center mb-4 no-print">
        <h1 class="text-lg font-semibold">Auditing Report</h1>
        <button onclick="printDiv()" class="bg-green-700 text-white px-4 py-2 rounded">Print</button>
    </div>

    <div id="printArea">
        <div class="text-center mb-4">
            <img src="images/logo.png" alt="Logo" class="mx-auto h-16 w-auto mb-2">
            <h2 class="font-bold uppercase text-lg">Contributions Report</h2>
        </div>

        <div class="mb-3 p-3 border rounded bg-gray-50 text-sm">
            <strong>Date Range:</strong> <?= htmlspecialchars($filter_from) ?> to <?= htmlspecialchars($filter_to) ?><br>
            <?php if (!empty($filter_status)): ?>
                <strong>Contribution Type:</strong> <?= htmlspecialchars($filter_status) ?><br>
            <?php endif; ?>
            <?php if (!empty($search_member_no)): ?>
                <strong>Member No:</strong> <?= htmlspecialchars($search_member_no) ?><br>
            <?php endif; ?>
        </div>

        <table class="min-w-full border border-gray-300 text-xs">
            <thead class="bg-gray-200">
                <tr>
                    <th class="border">No</th>
                    <?php if (empty($search_member_no)): ?>
                        <th class="border">Member Name</th>
                    <?php endif; ?>
                    <th class="border">Amount</th>
                    <th class="border">Date</th>
                    <th class="border">Type</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($rows) > 0): ?>
                    <?php $i = $offset + 1; foreach ($rows as $row): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="border text-center"><?= $i++ ?></td>
                        <?php if (empty($search_member_no)): ?>
                            <td class="border"><?= htmlspecialchars($row['first_name'].' '.$row['second_name'].' '.$row['last_name']) ?></td>
                        <?php endif; ?>
                        <td class="border text-right"><?= number_format($row['amount'], 2) ?></td>
                        <td class="border text-center"><?= htmlspecialchars($row['contribution_date']) ?></td>
                        <td class="border text-center"><?= htmlspecialchars($row['type']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center border py-3">No records found</td></tr>
                <?php endif; ?>
                <tr class="bg-gray-100 font-bold">
                    <td colspan="<?= empty($search_member_no) ? 2 : 1 ?>" class="border text-right">Total</td>
                    <td class="border text-right"><?= number_format($total_amount, 2) ?></td>
                    <td colspan="2" class="border"></td>
                </tr>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="flex justify-center mt-4 space-x-1 text-sm no-print">
            <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>&from_date=<?= $filter_from ?>&to_date=<?= $filter_to ?>&status=<?= $filter_status ?>&member_no=<?= $search_member_no ?>" class="px-3 py-1 border rounded bg-gray-200 hover:bg-gray-300">Prev</a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?= $i ?>&from_date=<?= $filter_from ?>&to_date=<?= $filter_to ?>&status=<?= $filter_status ?>&member_no=<?= $search_member_no ?>" 
                   class="px-3 py-1 border rounded <?= $i == $page ? 'bg-green-700 text-white' : 'bg-gray-200 hover:bg-gray-300' ?>"><?= $i ?></a>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
                <a href="?page=<?= $page + 1 ?>&from_date=<?= $filter_from ?>&to_date=<?= $filter_to ?>&status=<?= $filter_status ?>&member_no=<?= $search_member_no ?>" class="px-3 py-1 border rounded bg-gray-200 hover:bg-gray-300">Next</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
