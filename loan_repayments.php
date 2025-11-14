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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loan_id = intval($_POST['loan_id']);
    $member_id = intval($_POST['member_id']);
    $amount = floatval($_POST['amount']);
    $payment_date = date("Y-m-d H:i:s");

    // 1️⃣ Insert repayment without reference
    $stmt = $conn->prepare("INSERT INTO loan_repayments (loan_id, member_id, amount, payment_date) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iids", $loan_id, $member_id, $amount, $payment_date);
    $stmt->execute();

    $repayment_id = $stmt->insert_id;

    // 2️⃣ Generate unique reference: YYYYMM-LOANID-XXXX
    $reference = date("Ym", strtotime($payment_date)) . "-" . $loan_id . "-" . str_pad($repayment_id, 4, '0', STR_PAD_LEFT);

    // 3️⃣ Update this repayment with the unique reference
    $update = $conn->prepare("UPDATE loan_repayments SET reference=? WHERE id=?");
    $update->bind_param("si", $reference, $repayment_id);
    $update->execute();

    // 4️⃣ Update loan's total paid amount (without touching existing references)
    $loan_update = $conn->prepare("UPDATE loans SET payment = payment + ? WHERE id=?");
    $loan_update->bind_param("di", $amount, $loan_id);
    $loan_update->execute();

    $stmt->close();
    $update->close();
    $loan_update->close();

    header("Location: repayment_history.php?success=1");
    exit;
}

include 'sidebar.php';

// Fetch repayments with updated totals
$result = $conn->query("
    SELECT r.id, r.reference, r.amount, r.payment_date,
           l.id AS loan_id, l.total_amount, l.payment AS total_paid,
           CONCAT(m.first_name,' ',m.second_name,' ',m.last_name) AS member_name
    FROM loan_repayments r
    JOIN loans l ON r.loan_id = l.id
    JOIN members m ON r.member_id = m.id
    ORDER BY r.payment_date DESC
");
?>

<div class="p-6">
    <h2 class="text-2xl font-bold mb-4">Loan Repayment History</h2>

    <div class="overflow-x-auto">
        <table class="min-w-full bg-white border border-gray-200 rounded-lg shadow-md">
            <thead class="bg-gray-100">
                <tr>
                    <th class="px-4 py-2 border">Ref No</th>
                    <th class="px-4 py-2 border">Member</th>
                    <th class="px-4 py-2 border">Loan ID</th>
                    <th class="px-4 py-2 border">Amount Paid</th>
                    <th class="px-4 py-2 border">Payment Date</th>
                    <th class="px-4 py-2 border">Total Paid</th>
                    <th class="px-4 py-2 border">Total Loan</th>
                    <th class="px-4 py-2 border">Balance</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()):
                        $balance = $row['total_amount'] - $row['total_paid'];
                    ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-2 border font-semibold"><?= htmlspecialchars($row['reference']) ?></td>
                            <td class="px-4 py-2 border"><?= htmlspecialchars($row['member_name']) ?></td>
                            <td class="px-4 py-2 border">Loan #<?= $row['loan_id'] ?></td>
                            <td class="px-4 py-2 border text-green-600 font-semibold"><?= number_format($row['amount'], 2) ?></td>
                            <td class="px-4 py-2 border"><?= $row['payment_date'] ?></td>
                            <td class="px-4 py-2 border"><?= number_format($row['total_paid'], 2) ?></td>
                            <td class="px-4 py-2 border"><?= number_format($row['total_amount'], 2) ?></td>
                            <td class="px-4 py-2 border <?= $balance > 0 ? 'text-red-600' : 'text-green-600' ?>">
                                <?= number_format($balance, 2) ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center py-4">No repayments found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
