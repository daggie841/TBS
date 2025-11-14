<?php
// admin_withdraw_report.php
require 'admin/session_init.php';
require_once 'admin/config.php';
require 'sidebar.php';

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo "Unauthorized access.";
    exit;
}

// Validate search input (numbers only)
$search = $_GET['search'] ?? '';
if (!empty($search) && !preg_match('/^\d+$/', $search)) {
    $search = '';
}

$searchQuery = '';
$params = [];
if (!empty($search)) {
    $searchQuery = "WHERE m.member_no = :search";
    $params[':search'] = $search;
}

// Fetch all matching results
$sql = "
    SELECT 
        w.member_id, w.amount, w.withdraw_type, w.reason, w.withdrawn_by, w.withdraw_date,
        m.member_no, m.first_name, m.second_name, m.last_name
    FROM withdrawal w
    LEFT JOIN members m ON w.member_id = m.id
    $searchQuery
    ORDER BY w.withdraw_date DESC
";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Pagination for print pages
$perPage = 20;
$totalPages = ceil(count($rows) / $perPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Withdrawal Report</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
@media print {
    body * { visibility: hidden; }
    .report-page, .report-page * { visibility: visible; }
    .report-page { page-break-after: always; width: 100%; position: relative; }
}
</style>
</head>
<body class="bg-green-50 p-6">
<?php
for ($p = 0; $p < $totalPages; $p++):
    $start = $p * $perPage;
    $slice = array_slice($rows, $start, $perPage);
?>
<div class="max-w-6xl mx-auto bg-white shadow-lg rounded p-6 border-t-4 border-green-600 report-page">
    <h1 class="text-2xl font-bold text-green-700 mb-2">Withdrawal Report</h1>
    <?php if (!empty($search)): ?>
        <p class="mb-2 text-green-800">Filtered by Member No: <strong><?= htmlspecialchars($search) ?></strong></p>
    <?php endif; ?>
    <p class="text-gray-600 mb-4">Page <?= $p + 1 ?> of <?= $totalPages ?></p>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-green-200 text-sm">
            <thead class="bg-green-100">
            <tr>
                <th class="px-3 py-2 text-left font-semibold text-green-700 uppercase">#</th>
                <th class="px-3 py-2 text-left font-semibold text-green-700 uppercase">Member</th>
                <th class="px-3 py-2 text-left font-semibold text-green-700 uppercase">Amount</th>
                <th class="px-3 py-2 text-left font-semibold text-green-700 uppercase">Type</th>
                <th class="px-3 py-2 text-left font-semibold text-green-700 uppercase">By</th>
                <th class="px-3 py-2 text-left font-semibold text-green-700 uppercase">Reason</th>
                <th class="px-3 py-2 text-left font-semibold text-green-700 uppercase">Date</th>
            </tr>
            </thead>
            <tbody class="bg-white divide-y divide-green-50">
            <?php $i = $start + 1; foreach ($slice as $r): ?>
                <tr>
                    <td class="px-3 py-2"><?= $i++ ?></td>
                    <td class="px-3 py-2">
                        <?= htmlspecialchars($r['first_name']) ?> <?= htmlspecialchars($r['second_name']) ?> <?= htmlspecialchars($r['last_name']) ?>
                    </td>
                    <td class="px-3 py-2">KES <?= number_format($r['amount'], 2) ?></td>
                    <td class="px-3 py-2"><?= htmlspecialchars($r['withdraw_type']) ?></td>
                    <td class="px-3 py-2"><?= htmlspecialchars($r['withdrawn_by']) ?></td>
                    <td class="px-3 py-2"><?= htmlspecialchars($r['reason']) ?></td>
                    <td class="px-3 py-2 text-gray-500"><?= htmlspecialchars($r['withdraw_date']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endfor; ?>

<div class="mt-4">
    <button onclick="window.print()" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">Print Report</button>
    <a href="admin_withdraw_list.php" class="ml-2 bg-gray-200 text-gray-700 px-4 py-2 rounded hover:bg-gray-300">Back</a>
</div>
</body>
</html>
