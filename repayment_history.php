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

// --- Handle Search ---
$where = "1=1"; 
$search_member = $_GET['member'] ?? '';
$search_loan   = $_GET['loan_id'] ?? '';
$from_date     = $_GET['from_date'] ?? '';
$to_date       = $_GET['to_date'] ?? '';

if (!empty($search_member)) {
    $where .= " AND (m.first_name LIKE '%$search_member%' 
                 OR m.second_name LIKE '%$search_member%' 
                 OR m.last_name LIKE '%$search_member%')";
}
if (!empty($search_loan)) {
    $where .= " AND r.loan_id = " . intval($search_loan);
}
if (!empty($from_date) && !empty($to_date)) {
    $where .= " AND r.payment_date BETWEEN '$from_date' AND '$to_date'";
}

// --- Query repayments ---
$query = "
    SELECT r.id, r.amount, r.payment_date,
           l.id AS loan_id, l.total_amount,
           CONCAT(m.first_name,' ',m.second_name,' ',m.last_name) AS member_name
    FROM loan_repayments r
    JOIN loans l ON r.loan_id = l.id
    JOIN members m ON r.member_id = m.id
    WHERE $where
    ORDER BY r.payment_date DESC
";

$result = $conn->query($query)->fetch_all(MYSQLI_ASSOC);
?>

<div class="p-4 md:ml-50">
    <h2 class="text-xl font-bold mb-4">Repayment History & Fines</h2>
    <form method="GET" class="mb-4 flex flex-wrap items-center gap-2 text-sm">
        <input type="text" name="member" placeholder="Member" 
               value="<?= htmlspecialchars($search_member) ?>"
               class="px-2 py-1 border rounded w-32">
        <input type="number" name="loan_id" placeholder="Loan ID" 
               value="<?= htmlspecialchars($search_loan) ?>"
               class="px-2 py-1 border rounded w-24">
        <input type="date" name="from_date" value="<?= htmlspecialchars($from_date) ?>"
               class="px-2 py-1 border rounded w-36">
        <span>-</span>
        <input type="date" name="to_date" value="<?= htmlspecialchars($to_date) ?>"
               class="px-2 py-1 border rounded w-36">

        <button type="submit" class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700">
            🔍
        </button>
        <a href="repayment_history.php" class="bg-gray-500 text-white px-3 py-1 rounded hover:bg-gray-600">
            Reset
        </a>
    </form>
</div>

<div class="overflow-x-auto bg-white shadow rounded-lg">
    <table class="min-w-full border border-gray-200 text-sm">
        <thead class="bg-gray-100">
            <tr>
                <th class="px-4 py-2 border">#</th>
                <th class="px-4 py-2 border">Repayment ID</th>
                <th class="px-4 py-2 border">Member</th>
                <th class="px-4 py-2 border">Loan ID</th>
                <th class="px-4 py-2 border">Loan Amount</th>
                <th class="px-4 py-2 border">Amount Paid</th>
                <th class="px-4 py-2 border">Fines</th>
                <th class="px-4 py-2 border">Balance</th>
                <th class="px-4 py-2 border">Payment Date</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($result) > 0): ?>
                <?php foreach ($result as $index => $row): 
                    // --- Calculate fines for this loan ---
                    $fines_query = $conn->query("
                        SELECT SUM(payment_amount) AS total_fines
                        FROM fine_payments
                        WHERE fine_id IN (
                            SELECT id FROM fines WHERE loan_id = " . intval($row['loan_id']) . "
                        )
                    ")->fetch_assoc();

                    $total_fines = $fines_query['total_fines'] ?? 0;

                    // --- Compute balance including fines ---
                    $balance = ($row['total_amount'] + $total_fines) - $row['amount'];
                ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2 border"><?= $index+1 ?></td>
                    <td class="px-4 py-2 border"><?= $row['id'] ?></td>
                    <td class="px-4 py-2 border"><?= htmlspecialchars($row['member_name']) ?></td>
                    <td class="px-4 py-2 border"><?= $row['loan_id'] ?></td>
                    <td class="px-4 py-2 border"><?= number_format($row['total_amount'],2) ?></td>
                    <td class="px-4 py-2 border"><?= number_format($row['amount'],2) ?></td>
                    <td class="px-4 py-2 border text-red-600"><?= number_format($total_fines,2) ?></td>
                    <td class="px-4 py-2 border font-bold <?= $balance > 0 ? 'text-red-600' : 'text-green-600' ?>">
                        <?= number_format($balance,2) ?>
                    </td>
                    <td class="px-4 py-2 border"><?= $row['payment_date'] ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="9" class="px-4 py-3 text-center text-gray-500">No repayments found</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
