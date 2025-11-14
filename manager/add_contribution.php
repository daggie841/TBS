<?php
require '../admin/session_init.php';
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

if (empty($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = time();
}
include '../admin/config.php'; // ensure $pdo connection exists (not $conn)

// ==========================
// AJAX Balance Fetch
// ==========================
if (isset($_GET['ajax']) && $_GET['ajax'] === 'balance') {
    header('Content-Type: application/json');

    $type = $_GET['type'] ?? '';
    $member_id = intval($_GET['member_id'] ?? 0);

    $balance = 0.00;

    if ($member_id > 0) {
        if ($type === 'fines') {
            $stmt = $pdo->prepare("SELECT SUM(balance) AS total FROM fines WHERE member_id = ?");
            $stmt->execute([$member_id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $balance = floatval($row['total'] ?? 0);
        } elseif ($type === 'loans') {
            $statusCheck = $pdo->prepare("
                SELECT COUNT(*) AS count
                FROM loans
                WHERE member_id = ?
                AND status IN ('active', 'defaulted')
            ");
            $statusCheck->execute([$member_id]);
            $activeLoans = intval($statusCheck->fetchColumn());

            if ($activeLoans > 0) {
                $stmt = $pdo->prepare("SELECT remaining_loan FROM loan_summary WHERE member_id = ?");
                $stmt->execute([$member_id]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $balance = floatval($row['remaining_loan'] ?? 0);
            } else {
                $balance = 0.00;
            }
        }
    }

    echo json_encode(["balance" => $balance]);
    exit();
}

// ==========================
// Handle contribution form submit (Admin)
// ==========================
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $member_id = intval($_POST['member_id'] ?? 0);
    $type = trim($_POST['type'] ?? '');
    $amount = round(floatval($_POST['amount'] ?? 0), 2);
    $remarks = trim($_POST['remarks'] ?? '');

    if ($member_id <= 0) {
        $message = "Error: Please select a valid member.";
    } elseif ($amount <= 0) {
        $message = "Error: Amount must be greater than zero.";
    } elseif ($amount < 1) {
        $message = "Error: Minimum contribution is 1.";
    } elseif (!in_array($type, ['savings', 'fines', 'loans', 'others'])) {
        $message = "Error: Invalid contribution type.";
    }

    $checkBalance = 0.00;

    if (empty($message) && in_array($type, ['fines', 'loans'])) {
        if ($type === 'fines') {
            $stmt = $pdo->prepare("SELECT SUM(balance) AS total FROM fines WHERE member_id = ?");
            $stmt->execute([$member_id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $checkBalance = floatval($row['total'] ?? 0);
        } else {
            $statusCheck = $pdo->prepare("
                SELECT COUNT(*) 
                FROM loans
                WHERE member_id = ?
                AND status IN ('active', 'defaulted')
            ");
            $statusCheck->execute([$member_id]);
            $activeLoans = intval($statusCheck->fetchColumn());

            if ($activeLoans > 0) {
                $stmt = $pdo->prepare("SELECT remaining_loan FROM loan_summary WHERE member_id = ?");
                $stmt->execute([$member_id]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $checkBalance = floatval($row['remaining_loan'] ?? 0);
            } else {
                $checkBalance = 0.00;
            }
        }

        if ($amount > $checkBalance) {
            $message = "Error: Amount cannot exceed current balance (" . number_format($checkBalance, 2) . ").";
        }

        if ($checkBalance <= 0) {
            $message = "Error: This member has no pending $type balance to pay.";
        }
    }

    if (empty($message)) {
        try {
            $pdo->beginTransaction();

            $ins = $pdo->prepare("
                INSERT INTO contributions (member_id, amount, contribution_date, type, remarks)
                VALUES (?, ?, NOW(), ?, ?)
            ");
            $ins->execute([$member_id, $amount, $type, $remarks]);

            $proc = $pdo->prepare("CALL ProcessContribution(?, ?, ?)");
            $proc->execute([$member_id, $amount, $type]);

            $pdo->commit();
            $message = "Contribution saved and balances updated successfully!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Transaction failed: " . $e->getMessage();
        }
    }
}

// ==========================
// Fetch all members
// ==========================
$members = [];
$stmt = $pdo->query("
    SELECT id, member_no, CONCAT(first_name,' ',second_name,' ',last_name) AS full_name
    FROM members
    ORDER BY member_no
");
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Contribution (Admin)</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 p-6">
<div class="max-w-2xl mx-auto bg-white p-6 rounded shadow">
    <h2 class="text-2xl font-bold mb-4">Add Contribution (Admin)</h2>

    <?php if(!empty($message)): ?>
        <div class="mb-4 p-2 bg-yellow-200 text-yellow-800 rounded"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="POST" class="space-y-4" id="contributionForm">
        <label class="block">
            <span class="font-semibold">Select Member:</span>
            <select name="member_id" id="member_id" class="border p-2 w-full" required>
                <option value="">-- Select Member --</option>
                <?php foreach ($members as $m): ?>
                    <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['member_no'] . " - " . $m['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <select name="type" id="type" class="border p-2 w-full" required>
            <option value="savings">Savings</option>
            <option value="fines">Fines</option>
            <option value="loans">Loans</option>
            <option value="others">Others</option>
        </select>

        <input type="number" name="amount" step="0.01" id="amount" class="border p-2 w-full" placeholder="Amount" required>
        
        <label class="flex items-center space-x-2">
            <input type="checkbox" name="full_pay" id="full_pay">
            <span>Pay full amount</span>
        </label>

        <input type="text" name="remarks" class="border p-2 w-full" placeholder="Remarks">

        <div id="balance_info" class="p-2 bg-gray-100 rounded mt-2">Balance info will appear here</div>

        <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded">Save</button>
    </form>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const typeSelect = document.getElementById('type');
    const balanceDiv = document.getElementById('balance_info');
    const fullPayCheckbox = document.getElementById('full_pay');
    const amountInput = document.getElementById('amount');
    const memberSelect = document.getElementById('member_id');

    let currentBalance = 0;

    function fetchBalance() {
        const type = typeSelect.value;
        const memberId = memberSelect.value;
        if (!memberId) {
            balanceDiv.textContent = "Select a member first.";
            amountInput.value = "";
            amountInput.disabled = true;
            return;
        }
        fetch(`?ajax=balance&type=${encodeURIComponent(type)}&member_id=${encodeURIComponent(memberId)}`)
            .then(res => res.json())
            .then(data => {
                currentBalance = parseFloat(data.balance || 0);

                if(type === 'savings' || type === 'others') {
                    balanceDiv.textContent = `${type} (No restriction)`;
                    amountInput.removeAttribute('max');
                    amountInput.disabled = false;
                    balanceDiv.style.color = 'black';
                } else {
                    balanceDiv.textContent = `${type} balance: ${currentBalance.toFixed(2)}`;
                    amountInput.setAttribute('max', currentBalance);
                    amountInput.disabled = false;
                    balanceDiv.style.color = 'black';
                }

                if(fullPayCheckbox.checked && type !== 'savings' && type !== 'others') {
                    amountInput.value = currentBalance.toFixed(2);
                } else if(!fullPayCheckbox.checked) {
                    amountInput.value = '';
                }
            })
            .catch(err => {
                balanceDiv.textContent = 'Error fetching balance';
                console.error(err);
                amountInput.value = '';
            });
    }

    amountInput.addEventListener('input', function() {
        const type = typeSelect.value;
        let val = parseFloat(this.value || 0);

        if((type === 'fines' || type === 'loans') && val > currentBalance) {
            balanceDiv.textContent = `Error: Amount cannot exceed ${currentBalance.toFixed(2)}`;
            balanceDiv.style.color = 'red';
            this.value = currentBalance.toFixed(2);
        } else {
            if(type === 'fines' || type === 'loans') {
                balanceDiv.textContent = `${type} balance: ${currentBalance.toFixed(2)}`;
                balanceDiv.style.color = 'black';
            }
        }

        if (val < 1) {
            this.value = '';
        }
    });

    typeSelect.addEventListener('change', fetchBalance);
    fullPayCheckbox.addEventListener('change', fetchBalance);
    memberSelect.addEventListener('change', fetchBalance);
    fetchBalance();
});
</script>
</body>
</html>
