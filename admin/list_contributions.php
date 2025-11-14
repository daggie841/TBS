<?php
require 'session_init.php';
require 'helpers.php';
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

require 'config.php'; // $pdo
include 'sidebar.php';

// Pagination
$limit = 25;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Filters
$filter_from = $_GET['from_date'] ?? '';
$filter_to   = $_GET['to_date'] ?? '';
$filter_status = $_GET['status'] ?? '';
$search_member_no = $_GET['member_no'] ?? '';

if (empty($filter_from) && empty($filter_to)) {
    $filter_to = date("Y-m-d");
    $filter_from = date("Y-m-d", strtotime("-30 days"));
}

// Build WHERE clause
$where = [];
$params = [];
if (!empty($filter_from) && !empty($filter_to)) {
    $where[] = "c.contribution_date BETWEEN :from AND :to";
    $params[':from'] = $filter_from;
    $params[':to'] = $filter_to;
} elseif (!empty($filter_from)) {
    $where[] = "c.contribution_date >= :from";
    $params[':from'] = $filter_from;
} elseif (!empty($filter_to)) {
    $where[] = "c.contribution_date <= :to";
    $params[':to'] = $filter_to;
}
if (!empty($filter_status)) {
    $where[] = "c.type = :status";
    $params[':status'] = $filter_status;
}
if (!empty($search_member_no)) {
    $where[] = "m.member_no LIKE :member_no";
    $params[':member_no'] = "%$search_member_no%";
}
$whereSQL = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Count total
$countStmt = $pdo->prepare("SELECT COUNT(*) AS total
                            FROM contributions c
                            JOIN members m ON c.member_id = m.id
                            $whereSQL");
$countStmt->execute($params);
$total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
$totalPages = ceil($total / $limit);

// Fetch contributions
$sql = "SELECT c.id, c.amount, c.contribution_date, c.type, 
               m.first_name, m.second_name, m.last_name, m.member_no
        FROM contributions c
        JOIN members m ON c.member_id = m.id
        $whereSQL
        ORDER BY c.contribution_date DESC
        LIMIT :start, :limit";
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':start', $start, PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total sum
$sumStmt = $pdo->prepare("SELECT SUM(c.amount) AS total_amount
                          FROM contributions c
                          JOIN members m ON c.member_id = m.id
                          $whereSQL");
$sumStmt->execute($params);
$total_amount = $sumStmt->fetch(PDO::FETCH_ASSOC)['total_amount'] ?? 0;

// Unique types
$typeStmt = $pdo->query("SELECT DISTINCT type FROM contributions");
$types = $typeStmt->fetchAll(PDO::FETCH_COLUMN);

$current_date = date("Y-m-d");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Contributions Audit</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-4">
<div class="max-w-7xl mx-auto bg-white p-4 rounded-xl shadow-lg">
    <h1 class="text-2xl font-bold mb-2">Contributions Audit</h1>
    <p class="mb-4 text-sm">Date: <?= $current_date ?></p>

    <!-- Filters -->
    <form method="GET" class="mb-2 flex flex-wrap gap-2 items-center text-sm">
        <label>From:</label>
        <input type="date" name="from_date" value="<?= htmlspecialchars($filter_from) ?>" class="border px-1 py-1 rounded text-sm">
        
        <label>To:</label>
        <input type="date" name="to_date" value="<?= htmlspecialchars($filter_to) ?>" class="border px-1 py-1 rounded text-sm">
        
        <select name="status" class="border px-1 py-1 rounded text-sm">
            <option value="">All Types</option>
            <?php foreach($types as $type): ?>
                <option value="<?= htmlspecialchars($type) ?>" <?= ($filter_status == $type) ? 'selected' : '' ?>><?= htmlspecialchars($type) ?></option>
            <?php endforeach; ?>
        </select>

        <input type="text" name="member_no" placeholder="Member No" value="<?= htmlspecialchars($search_member_no) ?>" class="border px-1 py-1 rounded text-sm">

        <button type="submit" class="bg-blue-600 text-white px-2 py-1 rounded text-sm">Filter</button>
    </form>

    <!-- Table -->
    <div class="overflow-x-auto">
        <table class="min-w-full text-xs border border-gray-300">
            <thead class="bg-gray-200">
                <tr>
                    <th class="border px-2 py-1">No</th>
                    <th class="border px-2 py-1">Member Name</th>
                    <th class="border px-2 py-1">ID Number</th>
                    <th class="border px-2 py-1">Amount</th>
                    <th class="border px-2 py-1">Date</th>
                    <th class="border px-2 py-1">Type</th>
                </tr>
            </thead>
            <tbody>
                <?php $serial = $start + 1; ?>
                <?php foreach($rows as $row): ?>
                <tr class="hover:bg-gray-50">
                    <td class="border px-2 py-1 text-center"><?= $serial++ ?></td>
                    <td class="border px-2 py-1"><?= htmlspecialchars($row['first_name'].' '.$row['second_name'].' '.$row['last_name']) ?></td>
                    <td class="border px-2 py-1"><?= htmlspecialchars($row['member_no']) ?></td>
                    <td class="border px-2 py-1"><?= number_format($row['amount'],2) ?></td>
                    <td class="border px-2 py-1"><?= $row['contribution_date'] ?></td>
                    <td class="border px-2 py-1"><?= htmlspecialchars($row['type']) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="bg-gray-100 font-bold">
                    <td class="border px-2 py-1" colspan="3">Total</td>
                    <td class="border px-2 py-1"><?= number_format($total_amount,2) ?></td>
                    <td class="border px-2 py-1" colspan="2"></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-2 flex justify-center gap-1 flex-wrap text-xs">
        <?php for($i=1; $i<=$totalPages; $i++): ?>
            <a href="?page=<?= $i ?>&from_date=<?= urlencode($filter_from) ?>&to_date=<?= urlencode($filter_to) ?>&status=<?= urlencode($filter_status) ?>&member_no=<?= urlencode($search_member_no) ?>"
               class="px-2 py-1 border rounded <?= ($i==$page)?'bg-blue-600 text-white':'bg-white text-blue-600' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>

    <a href="report_contributions.php?from_date=<?= urlencode($filter_from) ?>&to_date=<?= urlencode($filter_to) ?>&status=<?= urlencode($filter_status) ?>&member_no=<?= urlencode($search_member_no) ?>" 
       class="bg-green-600 text-white px-3 py-1 rounded mt-2 inline-block text-sm">Generate Report</a>
</div>
</body>
</html>
