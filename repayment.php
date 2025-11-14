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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loan_id   = intval($_POST['loan_id']);
    $amount    = floatval($_POST['amount']);
    $payment_date = date("Y-m-d");

    // ✅ Fetch member_id & loan details automatically based on loan_id
    $stmt = $conn->prepare("SELECT member_id, total_amount, payment FROM loans WHERE id=?");
    $stmt->bind_param("i", $loan_id);
    $stmt->execute();
    $stmt->bind_result($member_id, $total_amount, $already_paid);
    $stmt->fetch();
    $stmt->close();

    if (!$member_id) {
        echo "<script>alert('Invalid loan selected!'); window.location='make_payment.php';</script>";
        exit;
    }

    // ✅ Remaining balance check
    $remaining = $total_amount - $already_paid;
    if ($amount > $remaining) {
        echo "<script>alert('Payment exceeds remaining balance! You can only pay up to " . number_format($remaining, 2) . "'); window.location='make_payment.php';</script>";
        exit;
    }

    // Insert repayment record
    $stmt = $conn->prepare("INSERT INTO loan_repayments (loan_id, member_id, amount, payment_date) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iids", $loan_id, $member_id, $amount, $payment_date);
    $stmt->execute();
    $stmt->close();

    // Update loan payments
    $conn->query("UPDATE loans SET payment = payment + $amount WHERE id = $loan_id");

    // ✅ Check if fully paid
    $loan = $conn->query("SELECT total_amount, payment FROM loans WHERE id = $loan_id")->fetch_assoc();
    if ($loan['payment'] >= $loan['total_amount']) {
        $conn->query("UPDATE loans SET status='cleared' WHERE id = $loan_id");
    }

    echo "<script>alert('Payment recorded successfully!'); window.location='list_loans.php';</script>";
}

// Fetch loans + members for dropdown (✅ only active loans)
$loans = $conn->query("SELECT l.id, l.member_id, CONCAT(m.first_name,' ',m.last_name) AS member_name, l.total_amount, l.payment 
                       FROM loans l 
                       JOIN members m ON l.member_id=m.id
                       WHERE l.status != 'cleared'");
?>
<div class="p-6">
    <h2 class="text-2xl font-bold mb-4">Make Loan Repayment</h2>

    <form method="POST" class="bg-white p-6 rounded-2xl shadow-md max-w-lg" id="repaymentForm">
        <div class="mb-4">
            <label class="block text-gray-700 font-semibold mb-2">Select Loan</label>
            <select name="loan_id" id="loanSelect" class="w-full border rounded-lg p-2" required>
                <option value="">-- Choose Loan --</option>
                <?php while ($row = $loans->fetch_assoc()): ?>
                    <option value="<?= $row['id'] ?>" 
    data-member="<?= $row['member_name'] ?>" 
    data-total="<?= $row['total_amount'] ?>" 
    data-paid="<?= $row['payment'] ?>">
    <?= $row['member_name'] ?> - Loan <?= $row['id'] ?> (<?= number_format($row['total_amount'], 2) ?>)
</option>

                <?php endwhile; ?>
            </select>
        </div>

        <div class="mb-4">
            <label class="block text-gray-700 font-semibold mb-2">Member Name</label>
            <input type="text" id="memberName" class="w-full border rounded-lg p-2 bg-gray-100" readonly>
        </div>

        <div class="mb-4 flex gap-4">
            <div class="flex-1">
                <label class="block text-gray-700 font-semibold mb-2">Total Loan</label>
                <input type="text" id="totalAmount" class="w-full border rounded-lg p-2 bg-gray-100" readonly>
            </div>
            <div class="flex-1">
                <label class="block text-gray-700 font-semibold mb-2">Paid</label>
                <input type="text" id="paidAmount" class="w-full border rounded-lg p-2 bg-gray-100" readonly>
            </div>
        </div>

        <div class="mb-4">
            <label class="block text-gray-700 font-semibold mb-2">Payment Option</label>
            <div class="flex gap-6 items-center">
                <label class="flex items-center gap-2">
                    <input type="radio" name="pay_option" value="custom" checked>
                    <span>Enter Amount</span>
                </label>
                <label class="flex items-center gap-2">
                    <input type="radio" name="pay_option" value="full">
                    <span>Pay Full Balance</span>
                </label>
            </div>
        </div>

        <div class="mb-4" id="customAmountSection">
            <label class="block text-gray-700 font-semibold mb-2">Amount to Pay</label>
            <input type="number" step="0.01" name="amount" id="amountInput" class="w-full border rounded-lg p-2">
            <small id="balanceNote" class="text-gray-500"></small>
        </div>

        <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">
            Record Payment
        </button>
    </form>
</div>

<script>
let loanSelect = document.getElementById('loanSelect');
let amountInput = document.getElementById('amountInput');
let paidAmount = document.getElementById('paidAmount');
let totalAmount = document.getElementById('totalAmount');
let balanceNote = document.getElementById('balanceNote');

// Track payment option
document.querySelectorAll('input[name="pay_option"]').forEach(radio => {
    radio.addEventListener('change', function() {
        if (this.value === 'custom') {
            document.getElementById('customAmountSection').style.display = 'block';
            amountInput.required = true;
        } else {
            document.getElementById('customAmountSection').style.display = 'none';
            amountInput.required = false;

            // Auto-fill with remaining balance
            let total = parseFloat(totalAmount.value || 0);
            let paid = parseFloat(paidAmount.value || 0);
            let remaining = total - paid;
            amountInput.value = remaining.toFixed(2);
        }
    });
});

// Auto-fill details when loan is selected
loanSelect.addEventListener('change', function() {
    let option = this.options[this.selectedIndex];
    let member = option.getAttribute('data-member') || '';
    let total = parseFloat(option.getAttribute('data-total') || 0);
    let paid  = parseFloat(option.getAttribute('data-paid') || 0);

    document.getElementById('memberName').value = member;
    totalAmount.value = total;
    paidAmount.value = paid;

    let remaining = total - paid;
    balanceNote.innerText = "Remaining Balance: " + remaining.toFixed(2);

    amountInput.max = remaining;
});

// Prevent entering more than balance
amountInput.addEventListener('input', function() {
    let max = parseFloat(this.max);
    if (parseFloat(this.value) > max) {
        alert("You cannot pay more than the remaining balance (" + max.toFixed(2) + ")");
        this.value = max;
    }
});
</script>
