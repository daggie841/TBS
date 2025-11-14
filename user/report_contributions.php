<?php
require_once 'session.php';
include '../admin/config.php';

// Redirect if not logged in
if (!isset($_SESSION['member_no'])) {
    header("Location: login.php");
    exit();
}

$member_no = $_SESSION['member_no'];

// Get member info
$stmt = $pdo->prepare("SELECT id, member_no, CONCAT(first_name, ' ', second_name, ' ', last_name) AS full_name FROM members WHERE member_no = ?");
$stmt->execute([$member_no]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    die("<div class='p-6 text-red-600 font-semibold'>Member record not found.</div>");
}

$member_id = $member['id'];
$member_name = $member['full_name'];

// Filters (optional)
$filter_from = $_GET['from_date'] ?? '';
$filter_to   = $_GET['to_date'] ?? '';
$filter_status = $_GET['status'] ?? '';

// Default to last 30 days if empty
if (empty($filter_from) && empty($filter_to)) {
    $filter_to = date("Y-m-d");
    $filter_from = date("Y-m-d", strtotime("-30 days"));
}

// Build query
$where = ["member_id = :member_id"];
$params = [":member_id" => $member_id];

if (!empty($filter_from) && !empty($filter_to)) {
    $where[] = "contribution_date BETWEEN :from_date AND :to_date";
    $params[":from_date"] = $filter_from;
    $params[":to_date"] = $filter_to;
}
if (!empty($filter_status)) {
    $where[] = "type = :type";
    $params[":type"] = $filter_status;
}

$whereSQL = "WHERE " . implode(" AND ", $where);

// Fetch contributions
$stmt = $pdo->prepare("SELECT id, amount, contribution_date, type, remarks 
                       FROM contributions 
                       $whereSQL 
                       ORDER BY contribution_date DESC");
$stmt->execute($params);
$contributions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total sum
$stmtSum = $pdo->prepare("SELECT SUM(amount) FROM contributions $whereSQL");
$stmtSum->execute($params);
$total_amount = $stmtSum->fetchColumn() ?? 0;

// Current date & time
$current_datetime = date("Y-m-d H:i:s");
include 'user_sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Contribution Report</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
@media print {
    body * { visibility: hidden; }
    #printArea, #printArea * { visibility: visible; }
    #printArea { position: absolute; left: 0; top: 0; width: 100%; }
    .no-print { display: none !important; }
}
</style>
<script>
function printDiv() {
    window.print();
}
</script>
</head>
<body class="bg-gray-50 p-6">
    <div class="max-w-6xl mx-auto bg-white rounded-lg shadow p-6">
        <!-- Header -->
        <div class="flex justify-between items-center mb-6 no-print">
            <h1 class="text-xl font-bold text-gray-800">📊 My Contribution Report</h1>
            <button onclick="printDiv()" class="bg-green-700 text-white px-4 py-2 rounded hover:bg-green-800">Print</button>
        </div>

        <div id="printArea">
            <!-- Centered Header -->
            <div class="text-center mb-6">
                <img src="images/logo.png" alt="Logo" class="mx-auto h-20 w-auto mb-2">
                <h2 class="text-lg font-bold uppercase">My Contribution Report</h2>
                <p class="text-sm text-gray-600">Generated on <?= htmlspecialchars($current_datetime) ?></p>
            </div>

            <!-- Member Info -->
            <div class="mb-4 p-4 border rounded bg-gray-50">
                <h3 class="font-semibold mb-2 text-gray-700">Member Details</h3>
                <p><strong>Name:</strong> <?= htmlspecialchars($member_name) ?></p>
                <p><strong>Member No:</strong> <?= htmlspecialchars($member_no) ?></p>
                <p><strong>Report Range:</strong> <?= htmlspecialchars($filter_from) ?> to <?= htmlspecialchars($filter_to) ?></p>
                <?php if (!empty($filter_status)): ?>
                    <p><strong>Type:</strong> <?= htmlspecialchars($filter_status) ?></p>
                <?php endif; ?>
            </div>

            <!-- Table -->
            <table class="min-w-full border border-gray-300 text-sm">
                <thead class="bg-gray-200 text-gray-800">
                    <tr>
                        <th class="border px-3 py-2 text-left">No</th>
                        <th class="border px-3 py-2 text-left">Amount</th>
                        <th class="border px-3 py-2 text-left">Date</th>
                        <th class="border px-3 py-2 text-left">Type</th>
                        <th class="border px-3 py-2 text-left">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($contributions)): ?>
                        <tr><td colspan="5" class="text-center text-gray-500 py-4">No records found.</td></tr>
                    <?php else: ?>
                        <?php $i = 1; foreach ($contributions as $row): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="border px-3 py-2"><?= $i++ ?></td>
                                <td class="border px-3 py-2"><?= number_format($row['amount'], 2) ?></td>
                                <td class="border px-3 py-2"><?= htmlspecialchars($row['contribution_date']) ?></td>
                                <td class="border px-3 py-2"><?= htmlspecialchars($row['type']) ?></td>
                                <td class="border px-3 py-2"><?= htmlspecialchars($row['remarks']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="bg-gray-100 font-bold">
                            <td class="border px-3 py-2" colspan="1">Total</td>
                            <td class="border px-3 py-2"><?= number_format($total_amount, 2) ?></td>
                            <td colspan="3" class="border px-3 py-2"></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Footer -->
            <div class="text-center mt-8">
                <img src="images/logo.png" alt="Logo" class="mx-auto h-12 w-auto mb-1">
                <p class="text-xs text-gray-500">© <?= date("Y") ?> Mpeketoni SACCO System</p>
            </div>
        </div>
    </div>
</body>
</html>
