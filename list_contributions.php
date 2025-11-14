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

// Pagination setup
$limit = 25;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $limit;

// Filters
$filter_from = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$filter_to   = isset($_GET['to_date']) ? $_GET['to_date'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$search_member_no = isset($_GET['member_no']) ? $_GET['member_no'] : '';

// Default last 30 days if no dates selected
if (empty($filter_from) && empty($filter_to)) {
    $filter_to = date("Y-m-d");
    $filter_from = date("Y-m-d", strtotime("-30 days"));
}

// Build WHERE clause safely
$where = [];
if (!empty($filter_from) && !empty($filter_to)) {
    $where[] = "c.contribution_date BETWEEN '" . $conn->real_escape_string($filter_from) . "' AND '" . $conn->real_escape_string($filter_to) . "'";
} elseif (!empty($filter_from)) {
    $where[] = "c.contribution_date >= '" . $conn->real_escape_string($filter_from) . "'";
} elseif (!empty($filter_to)) {
    $where[] = "c.contribution_date <= '" . $conn->real_escape_string($filter_to) . "'";
}

if (!empty($filter_status)) {
    $where[] = "c.type = '" . $conn->real_escape_string($filter_status) . "'";
}
if (!empty($search_member_no)) {
    $where[] = "m.member_no LIKE '%" . $conn->real_escape_string($search_member_no) . "%'";
}

$whereSQL = '';
if (count($where) > 0) {
    $whereSQL = 'WHERE ' . implode(' AND ', $where);
}

// Count total contributions
$totalResult = $conn->query("SELECT COUNT(*) AS total 
                             FROM contributions c 
                             JOIN members m ON c.member_id = m.id 
                             $whereSQL");
$totalRow = $totalResult->fetch_assoc();
$total = $totalRow['total'];
$totalPages = ceil($total / $limit);

// Fetch contributions with member details
$sql = "SELECT c.id, c.amount, c.contribution_date, c.type, c.remarks, 
               m.first_name, m.second_name, m.last_name, m.member_no
        FROM contributions c
        JOIN members m ON c.member_id = m.id
        $whereSQL
        ORDER BY c.contribution_date DESC
        LIMIT $start, $limit";
$result = $conn->query($sql);

// Total sum of displayed contributions
$sumResult = $conn->query("SELECT SUM(c.amount) AS total_amount 
                           FROM contributions c 
                           JOIN members m ON c.member_id = m.id 
                           $whereSQL");
$sumRow = $sumResult->fetch_assoc();
$total_amount = $sumRow['total_amount'];

// Fetch unique types for dynamic status filter
$typeResult = $conn->query("SELECT DISTINCT type FROM contributions");
$types = [];
while($typeRow = $typeResult->fetch_assoc()) {
    $types[] = $typeRow['type'];
}

$current_date = date("Y-m-d");
include 'sidebar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Contributions</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-6">
<div class="max-w-7xl mx-auto bg-white p-6 rounded-xl shadow-lg">
    <h1 class="text-2xl font-bold mb-2">Contributions</h1>
    <p class="mb-4">Date: <?= $current_date ?></p>

    <!-- Filters & Search -->
    <form method="GET" class="mb-4 flex space-x-2 flex-wrap items-center">
        <label>From:</label>
        <input type="date" name="from_date" value="<?= htmlspecialchars($filter_from) ?>" class="border px-2 py-1 rounded">
        
        <label>To:</label>
        <input type="date" name="to_date" value="<?= htmlspecialchars($filter_to) ?>" class="border px-2 py-1 rounded">
        
        <select name="status" class="border px-2 py-1 rounded">
            <option value="">All Types</option>
            <?php foreach($types as $type): ?>
                <option value="<?= htmlspecialchars($type) ?>" <?= ($filter_status == $type) ? 'selected' : '' ?>><?= htmlspecialchars($type) ?></option>
            <?php endforeach; ?>
        </select>

        <input type="text" name="member_no" placeholder="Search by Member No" value="<?= htmlspecialchars($search_member_no) ?>" class="border px-2 py-1 rounded">

        <button type="submit" class="bg-green-600 text-white px-3 py-1 rounded">Filter</button>
    </form>

    <table class="min-w-full border border-gray-300">
        <thead class="bg-gray-200">
            <tr>
                <th class="border px-4 py-2">No</th>
                <th class="border px-4 py-2">Member Name</th>
                <th class="border px-4 py-2">ID Number</th>
                <th class="border px-4 py-2">Amount</th>
                <th class="border px-4 py-2">Date</th>
                <th class="border px-4 py-2">Type</th>
                <th class="border px-4 py-2">Remarks</th>
                <th class="border px-4 py-2">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php $serial = $start + 1; ?>
            <?php while($row = $result->fetch_assoc()): ?>
            <tr class="hover:bg-gray-100">
                <td class="border px-4 py-2"><?= $serial++ ?></td>
                <td class="border px-4 py-2"><?= htmlspecialchars($row['first_name'] . ' ' . $row['second_name'] . ' ' . $row['last_name']) ?></td>
                <td class="border px-4 py-2"><?= htmlspecialchars($row['member_no']) ?></td>
                <td class="border px-4 py-2"><?= number_format($row['amount'], 2) ?></td>
                <td class="border px-4 py-2"><?= $row['contribution_date'] ?></td>
                <td class="border px-4 py-2"><?= htmlspecialchars($row['type']) ?></td>
                <td class="border px-4 py-2"><?= htmlspecialchars($row['remarks']) ?></td>
                <td class="border px-4 py-2">
                    <a href="edit_contribution.php?id=<?= $row['id'] ?>" class="text-green-600 hover:underline">Edit</a>
                </td>
            </tr>
            <?php endwhile; ?>
            <tr class="bg-gray-100 font-bold">
                <td class="border px-4 py-2" colspan="3">Total</td>
                <td class="border px-4 py-2"><?= number_format($total_amount, 2) ?></td>
                <td class="border px-4 py-2" colspan="4"></td>
            </tr>
        </tbody>
    </table>

    <!-- Pagination -->
    <div class="mt-4 flex justify-center space-x-2 flex-wrap">
        <?php for($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=<?= $i ?>&from_date=<?= urlencode($filter_from) ?>&to_date=<?= urlencode($filter_to) ?>&status=<?= urlencode($filter_status) ?>&member_no=<?= urlencode($search_member_no) ?>" class="px-3 py-1 border rounded <?= ($i == $page) ? 'bg-green-600 text-white' : 'bg-white text-green-600' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
  <a href="report_contributions.php?from_date=<?= urlencode($filter_from) ?>&to_date=<?= urlencode($filter_to) ?>&status=<?= urlencode($filter_status) ?>&member_no=<?= urlencode($search_member_no) ?>" 
   class="bg-green-600 text-white px-3 py-1 rounded">Generate Report</a>



</div>
</body>
</html>
