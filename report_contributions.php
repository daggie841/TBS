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

// Filters
$filter_from = $_GET['from_date'] ?? '';
$filter_to   = $_GET['to_date'] ?? '';
$filter_status = $_GET['status'] ?? '';
$search_member_no = $_GET['member_no'] ?? '';

// Default last 30 days if no dates selected
if (empty($filter_from) && empty($filter_to)) {
    $filter_to = date("Y-m-d");
    $filter_from = date("Y-m-d", strtotime("-30 days"));
}

// Build WHERE clause
$where = [];
if (!empty($filter_from) && !empty($filter_to)) {
    $where[] = "c.contribution_date BETWEEN '" . $conn->real_escape_string($filter_from) . "' AND '" . $conn->real_escape_string($filter_to) . "'";
}
if (!empty($filter_status)) {
    $where[] = "c.type = '" . $conn->real_escape_string($filter_status) . "'";
}
if (!empty($search_member_no)) {
    $where[] = "m.member_no LIKE '%" . $conn->real_escape_string($search_member_no) . "%'";
}

$whereSQL = (count($where) > 0) ? 'WHERE ' . implode(' AND ', $where) : '';

// Fetch contributions
$sql = "SELECT c.id, c.amount, c.contribution_date, c.type, c.remarks, 
               m.first_name, m.second_name, m.last_name, m.member_no
        FROM contributions c
        JOIN members m ON c.member_id = m.id
        $whereSQL
        ORDER BY c.contribution_date DESC";
$result = $conn->query($sql);

// Total sum
$sumResult = $conn->query("SELECT SUM(c.amount) AS total_amount 
                           FROM contributions c 
                           JOIN members m ON c.member_id = m.id 
                           $whereSQL");
$sumRow = $sumResult->fetch_assoc();
$total_amount = $sumRow['total_amount'] ?? 0;

// Current date & time
$current_datetime = date("Y-m-d H:i:s");

// Fetch full member name if filtered
$member_name_display = '';
if (!empty($search_member_no)) {
    $memberQuery = $conn->query("SELECT CONCAT(first_name, ' ', second_name, ' ', last_name) AS full_name, member_no 
                                 FROM members 
                                 WHERE member_no LIKE '%" . $conn->real_escape_string($search_member_no) . "%' LIMIT 1");
    if ($memberQuery && $memberRow = $memberQuery->fetch_assoc()) {
        $member_name_display = $memberRow['full_name'] . " (" . $memberRow['member_no'] . ")";
    }
}
include 'sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Contributions Report</title>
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
<body class="p-6 bg-white">
    <div class="max-w-7xl mx-auto">
        <!-- Header (screen only) -->
        <div class="flex justify-between items-center mb-6 no-print">
            <button onclick="printDiv()" class="bg-green-800 text-white px-4 py-2 rounded">Print</button>
        </div>

        <!-- Report Content -->
        <div id="printArea">
            <!-- Centered Logo and Title -->
            <div class="text-center mb-6">
                <img src="images/logo.png" alt="Logo" class="mx-auto h-20 w-auto mb-2">
                <h1 class="text-xl font-bold uppercase">Contributions Report</h1>

            </div>

            <!-- Criteria Summary -->
            <div class="mb-4 p-4 border rounded bg-gray-50">
                <h2 class="font-semibold mb-2">Report Criteria</h2>
                <p><strong>Date Range:</strong> <?= htmlspecialchars($filter_from) ?> to <?= htmlspecialchars($filter_to) ?></p>
                <?php if (!empty($filter_status)): ?>
                    <p><strong>Contribution Type:</strong> <?= htmlspecialchars($filter_status) ?></p>
                <?php endif; ?>
                <?php if (!empty($member_name_display)): ?>
                    <p><strong>Member Name:</strong> <?= htmlspecialchars($member_name_display) ?></p>
                <?php endif; ?>
            </div>

            <!-- Results Table -->
            <table class="min-w-full border border-gray-300 text-sm">
                <thead class="bg-gray-200">
                    <tr>
                        <th class="border px-4 py-2">No</th>
                        <?php if (empty($search_member_no)): ?>
                            <th class="border px-4 py-2">Member Name</th>
                        <?php endif; ?>
                        <th class="border px-4 py-2">Amount</th>
                        <th class="border px-4 py-2">Date</th>
                        <th class="border px-4 py-2">Type</th>
                        <th class="border px-4 py-2">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $serial = 1; ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="border px-4 py-2"><?= $serial++ ?></td>
                        <?php if (empty($search_member_no)): ?>
                            <td class="border px-4 py-2"><?= htmlspecialchars($row['first_name'] . ' ' . $row['second_name'] . ' ' . $row['last_name']) ?></td>
                        <?php endif; ?>
                        <td class="border px-4 py-2"><?= number_format($row['amount'], 2) ?></td>
                        <td class="border px-4 py-2"><?= $row['contribution_date'] ?></td>
                        <td class="border px-4 py-2"><?= htmlspecialchars($row['type']) ?></td>
                        <td class="border px-4 py-2"><?= htmlspecialchars($row['remarks']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <tr class="bg-gray-100 font-bold">
                        <td colspan="<?= empty($search_member_no) ? 2 : 1 ?>" class="border px-4 py-2">Total</td>
                        <td class="border px-4 py-2"><?= number_format($total_amount, 2) ?></td>
                        <td colspan="3" class="border px-4 py-2"></td>
                    </tr>
                </tbody>
            </table>
            <div class="print-footer" style="margin-top:18px;">
            <img src="images/logo.png" alt="Logo" style="height:50px; width:auto; display:block; margin: 0 auto 6px;">
        </div>
        </div>
    </div>
</body>
</html>
