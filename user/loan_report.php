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
$today = date("Y-m-d");

// ✅ Update overdue loans to defaulted
$conn->query("
    UPDATE loans 
    SET status = 'defaulted' 
    WHERE due_date < '$today' 
    AND status != 'cleared'
");

// --- Filtering ---
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Base SQL
$sql = "
    SELECT l.id, CONCAT(m.first_name,' ',m.second_name,' ',m.last_name) AS member_name,
           l.principal, l.interest_rate, l.interest_amount, l.total_amount,
           l.issue_date, l.due_date, l.status
    FROM loans l
    JOIN members m ON l.member_id = m.id
    WHERE m.member_no = ?
";

// Add filter if set
if (!empty($status_filter) && $status_filter != 'all') {
    $sql .= " AND l.status = ? ";
}

$sql .= " ORDER BY l.issue_date DESC";

$stmt = $conn->prepare($sql);

if (!empty($status_filter) && $status_filter != 'all') {
    $stmt->bind_param("ss", $member_no, $status_filter);
} else {
    $stmt->bind_param("s", $member_no);
}

$stmt->execute();
$result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// --- Calculate totals ---
$totals = [
    'principal' => 0,
    'interest_amount' => 0,
    'total_amount' => 0,
];

foreach ($result as $loan) {
    $totals['principal'] += $loan['principal'];
    $totals['interest_amount'] += $loan['interest_amount'];
    $totals['total_amount'] += $loan['total_amount'];
}

$current_date = date("Y-m-d H:i:s");
include 'user_sidebar.php';
?>
<div class="p-4">
    <h2 class="text-xl text-center font-bold mb-4">My Loans</h2>

    <!-- Filter Form -->
    <form method="get" class="mb-4 text-center">
        <label for="status" class="mr-2 font-semibold">Filter by Status:</label>
        <select name="status" id="status" class="border p-1 rounded">
            <option value="all" <?= $status_filter == 'all' ? 'selected' : '' ?>>All</option>
            <option value="active" <?= $status_filter == 'active' ? 'selected' : '' ?>>Active</option>
            <option value="cleared" <?= $status_filter == 'cleared' ? 'selected' : '' ?>>Cleared</option>
            <option value="defaulted" <?= $status_filter == 'defaulted' ? 'selected' : '' ?>>Defaulted</option>
        </select>
        <button type="submit" class="bg-blue-700 text-white px-3 py-1 rounded">Apply</button>
    </form>

    <div class="overflow-x-auto bg-white shadow rounded-lg">
    <table class="min-w-full border border-gray-200 text-sm">
        <thead class="bg-blue-700 text-white">
            <tr>
                <th class="px-4 py-2 border">No</th>
                <th class="px-4 py-2 border text-right">Principal</th>
                <th class="px-4 py-2 border text-center">Interest Rate (%)</th>
                <th class="px-4 py-2 border text-right">Interest Amount</th>
                <th class="px-4 py-2 border text-right">Total Loan</th>
                <th class="px-4 py-2 border text-center">Issue Date</th>
                <th class="px-4 py-2 border text-center">Due Date</th>
                <th class="px-4 py-2 border text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($result) > 0): ?>
                <?php foreach($result as $index => $loan): ?>
                    <tr class="<?= $index % 2 == 0 ? 'bg-gray-50' : '' ?> hover:bg-gray-100">
                        <td class="px-4 py-2 border text-center"><?= $index+1 ?></td>
                        <td class="px-4 py-2 border text-right"><?= number_format($loan['principal'],2) ?></td>
                        <td class="px-4 py-2 border text-center"><?= $loan['interest_rate'] ?>%</td>
                        <td class="px-4 py-2 border text-right"><?= number_format($loan['interest_amount'],2) ?></td>
                        <td class="px-4 py-2 border text-right font-semibold text-blue-700"><?= number_format($loan['total_amount'],2) ?></td>
                        <td class="px-4 py-2 border text-center"><?= $loan['issue_date'] ?></td>
                        <td class="px-4 py-2 border text-center"><?= $loan['due_date'] ?></td>
                        <td class="px-4 py-2 border text-center">
                            <?php 
                                if ($loan['status'] == 'cleared') {
                                    echo "<span class='text-blue-700 font-semibold'>Cleared</span>";
                                } elseif ($loan['status'] == 'defaulted') {
                                    echo "<span class='text-red-700 font-semibold'>Defaulted</span>";
                                } elseif ($loan['status'] == 'active') {
                                    echo "<span class='text-blue-700 font-semibold'>Active</span>";
                                } else {
                                    echo "<span class='text-gray-600'>Pending</span>";
                                }
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <!-- Totals Row -->
                <tr class="bg-yellow-100 font-bold">
                    <td colspan="1" class="px-4 py-2 border text-center">Totals</td>
                    <td class="px-4 py-2 border text-right"><?= number_format($totals['principal'],2) ?></td>
                    <td class="px-4 py-2 border text-center">-</td>
                    <td class="px-4 py-2 border text-right"><?= number_format($totals['interest_amount'],2) ?></td>
                    <td class="px-4 py-2 border text-right text-blue-700"><?= number_format($totals['total_amount'],2) ?></td>
                    <td colspan="3" class="px-4 py-2 border text-right text-sm text-gray-600">
                        Calculated on: <?= $current_date ?>
                    </td>
                </tr>
            <?php else: ?>
                <tr>
                    <td colspan="8" class="px-4 py-3 text-center text-gray-500">No loans found</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
