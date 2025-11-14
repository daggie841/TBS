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
$today = date("Y-m-d");

// ✅ Update overdue loans to defaulted (exclude cleared/rejected)
$conn->query("
    UPDATE loans 
    SET status = 'defaulted' 
    WHERE due_date < '$today' 
    AND status NOT IN ('cleared', 'rejected')
");

// --- Pagination setup ---
$perPage = 20; // loans per page
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

// Count total loans
$totalResult = $conn->query("SELECT COUNT(*) AS total FROM loans");
$totalLoans = $totalResult->fetch_assoc()['total'];
$totalPages = ceil($totalLoans / $perPage);

// ✅ Fetch loans giving top priority to active/defaulted, latest first
$result = $conn->query("
    SELECT l.id, CONCAT(m.first_name,' ',m.second_name,' ',m.last_name) AS member_name,
           l.principal, l.interest_rate, l.interest_amount, l.total_amount,
           l.issue_date, l.due_date, l.status
    FROM loans l
    JOIN members m ON l.member_id = m.id
    ORDER BY 
        FIELD(l.status, 'active', 'defaulted', 'pending', 'cleared', 'rejected'),
        l.id DESC
    LIMIT $offset, $perPage
")->fetch_all(MYSQLI_ASSOC);

// --- Calculate totals for displayed loans ---
$totals = ['principal'=>0, 'interest_amount'=>0, 'total_amount'=>0];
foreach ($result as $loan) {
    $totals['principal'] += $loan['principal'];
    $totals['interest_amount'] += $loan['interest_amount'];
    $totals['total_amount'] += $loan['total_amount'];
}

$current_date = date("Y-m-d H:i:s");
?>

<div class="p-2 md:ml-4 max-w-full">
    <h2 class="text-lg text-center font-bold mb-2">Loans List</h2>

    <div class="overflow-x-auto bg-white shadow rounded-lg">
        <table class="min-w-full border border-gray-200 text-xs">
            <thead class="bg-green-700 text-white text-xs">
                <tr>
                    <th class="px-2 py-1 border">#</th>
                    <th class="px-2 py-1 border">Member</th>
                    <th class="px-2 py-1 border">Principal</th>
                    <th class="px-2 py-1 border">Interest Rate</th>
                    <th class="px-2 py-1 border">Interest</th>
                    <th class="px-2 py-1 border">Total</th>
                    <th class="px-2 py-1 border">Issue</th>
                    <th class="px-2 py-1 border">Due</th>
                    <th class="px-2 py-1 border">Status</th>
                    <th class="px-2 py-1 border">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($result) > 0): ?>
                    <?php foreach($result as $index => $loan): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-2 py-1 border"><?= $offset + $index + 1 ?></td>
                            <td class="px-2 py-1 border"><?= htmlspecialchars($loan['member_name']) ?></td>
                            <td class="px-2 py-1 border"><?= number_format($loan['principal'],2) ?></td>
                            <td class="px-2 py-1 border"><?= $loan['interest_rate'] ?>%</td>
                            <td class="px-2 py-1 border"><?= number_format($loan['interest_amount'],2) ?></td>
                            <td class="px-2 py-1 border font-semibold text-greens-700"><?= number_format($loan['total_amount'],2) ?></td>
                            <td class="px-2 py-1 border"><?= $loan['issue_date'] ?></td>
                            <td class="px-2 py-1 border"><?= $loan['due_date'] ?></td>
                            <td class="px-2 py-1 border">
                                <?php 
                                switch($loan['status']) {
                                    case 'cleared': 
                                        echo "<span class='text-green-700 font-semibold'>Cleared</span>"; 
                                        break;
                                    case 'defaulted': 
                                        echo "<span class='text-red-700 font-semibold'>Defaulted</span>"; 
                                        break;
                                    case 'active': 
                                        echo "<span class='text-greens-700 font-semibold'>Active</span>"; 
                                        break;
                                    case 'rejected': 
                                        echo "<span class='text-red-500 font-semibold'>Rejected</span>"; 
                                        break;
                                    default: 
                                        echo "<span class='text-gray-600'>Pending</span>";
                                }
                                ?>
                            </td>
                            <td class="px-2 py-1 border text-center">
                                <?php if (in_array($loan['status'], ['active', 'defaulted'])): ?>
                                    <a href="edit_loan.php?id=<?= $loan['id'] ?>" class="text-green-700 hover:underline">Edit</a>
                                <?php else: ?>
                                    <span class="text-gray-400">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <!-- Totals Row -->
                    <tr class="bg-gray-200 font-bold text-xs">
                        <td colspan="2" class="px-2 py-1 border text-right">Totals:</td>
                        <td class="px-2 py-1 border"><?= number_format($totals['principal'],2) ?></td>
                        <td class="px-2 py-1 border">-</td>
                        <td class="px-2 py-1 border"><?= number_format($totals['interest_amount'],2) ?></td>
                        <td class="px-2 py-1 border text-greens-700"><?= number_format($totals['total_amount'],2) ?></td>
                        <td colspan="4" class="px-2 py-1 border text-right">
                            Calculated on: <?= $current_date ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="10" class="px-2 py-1 text-center text-gray-500">No loans found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if($totalPages > 1): ?>
        <div class="mt-2 flex justify-center space-x-1 text-sm">
            <?php for($i=1; $i<=$totalPages; $i++): ?>
                <a href="?page=<?= $i ?>" 
                   class="px-2 py-1 border rounded <?= $i==$page?'bg-green-700 text-white':'bg-white text-gray-700' ?>">
                   <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>
