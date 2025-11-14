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
include 'config.php'; // adjust path if needed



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
            $stmt = $conn->prepare("SELECT SUM(balance) FROM fines WHERE member_id = ?");
            $stmt->bind_param("i", $member_id);
            $stmt->execute();
            $stmt->bind_result($balance);
            $stmt->fetch();
            $stmt->close();

            $balance = floatval($balance ?: 0);
        } elseif ($type === 'loans') {
            // 1) Ensure there is at least one active or defaulted loan
            $statusCheck = $conn->prepare("
                SELECT COUNT(*) 
                FROM loans
                WHERE member_id = ?
                  AND status IN ('active', 'defaulted')
            ");
            $statusCheck->bind_param("i", $member_id);
            $statusCheck->execute();
            $statusCheck->bind_result($activeLoans);
            $statusCheck->fetch();
            $statusCheck->close();

            if ($activeLoans > 0) {
                // 2) Fetch the remaining_loan from loan_summary
                // NOTE: expecting a single loan_summary row per member. If you actually have multiple rows,
                // either sum them here or adjust logic to pick the correct loan id.
                $stmt = $conn->prepare("SELECT remaining_loan FROM loan_summary WHERE member_id = ?");
                $stmt->bind_param("i", $member_id);
                $stmt->execute();
                $stmt->bind_result($balance);
                $stmt->fetch();
                $stmt->close();

                // fallback to zero if null
                $balance = floatval($balance ?: 0);
            } else {
                $balance = 0.00;
            }
        } else {
            $balance = 0.00;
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
    // basic input sanitization
    $member_id = intval($_POST['member_id'] ?? 0);
    $type = trim($_POST['type'] ?? '');
    $amount = round(floatval($_POST['amount'] ?? 0), 2);
    $remarks = trim($_POST['remarks'] ?? '');

    // validation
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

    // For fines/loans, fetch and validate balance (use safer logic)
    if (empty($message) && in_array($type, ['fines', 'loans'])) {
        if ($type === 'fines') {
            $stmt = $conn->prepare("SELECT SUM(balance) FROM fines WHERE member_id = ?");
            $stmt->bind_param("i", $member_id);
            $stmt->execute();
            $stmt->bind_result($checkBalance);
            $stmt->fetch();
            $stmt->close();

            $checkBalance = floatval($checkBalance ?: 0);
        } else { // loans
            // 1) Check there is an active/defaulted loan
            $statusCheck = $conn->prepare("
                SELECT COUNT(*) 
                FROM loans
                WHERE member_id = ?
                  AND status IN ('active', 'defaulted')
            ");
            $statusCheck->bind_param("i", $member_id);
            $statusCheck->execute();
            $statusCheck->bind_result($activeLoans);
            $statusCheck->fetch();
            $statusCheck->close();

            if ($activeLoans > 0) {
                // 2) Fetch remaining_loan from loan_summary
                $stmt = $conn->prepare("SELECT remaining_loan FROM loan_summary WHERE member_id = ?");
                $stmt->bind_param("i", $member_id);
                $stmt->execute();
                $stmt->bind_result($checkBalance);
                $stmt->fetch();
                $stmt->close();

                $checkBalance = floatval($checkBalance ?: 0);
            } else {
                $checkBalance = 0.00;
            }
        }

        // final validation for overpayment
        if ($amount > $checkBalance) {
            $message = "Error: Amount cannot exceed current balance (" . number_format($checkBalance, 2) . ").";
        }

        // don't allow contributions of zero balance (no-op)
        if ($checkBalance <= 0) {
            $message = "Error: This member has no pending $type balance to pay.";
        }
    }

    // If all validations pass -> insert contribution and call procedure inside transaction
    if (empty($message)) {
        // start transaction
        $conn->begin_transaction();

        try {
            // 1) Insert contribution record
            $ins = $conn->prepare("
                INSERT INTO contributions (member_id, amount, contribution_date, type, remarks)
                VALUES (?, ?, NOW(), ?, ?)
            ");
            $ins->bind_param("idss", $member_id, $amount, $type, $remarks);

            if (!$ins->execute()) {
                throw new Exception("Error saving contribution: " . $ins->error);
            }
            $ins->close();

            // 2) Call stored procedure to apply the contribution
            // Using a prepared CALL - ensure your stored procedure signature matches (member_id, amount, type)
            $proc = $conn->prepare("CALL ProcessContribution(?, ?, ?)");
            if ($proc === false) {
                throw new Exception("Prepare CALL failed: " . $conn->error);
            }
            $proc->bind_param("ids", $member_id, $amount, $type);

            if (!$proc->execute()) {
                // If the procedure fails, rollback
                $proc->close();
                throw new Exception("Error applying contribution (proc): " . $conn->error);
            }
            // If the proc returns result sets, you may need to fetch them or use mysqli_next_result
            // to clear them before commit. We'll clear any remaining results.
            while ($conn->more_results() && $conn->next_result()) {
                // flush
                if ($res = $conn->store_result()) {
                    $res->free();
                }
            }
            $proc->close();

            // everything ok -> commit
            $conn->commit();
            $message = "Contribution saved and balances updated successfully!";
        } catch (Exception $e) {
            $conn->rollback();
            $message = "Transaction failed: " . $e->getMessage();
        }
    }
}

// ==========================
// Fetch all members
// ==========================
$members = [];
$result = $conn->query("
    SELECT id, member_no, CONCAT(first_name,' ',second_name,' ',last_name) AS full_name
    FROM members
    ORDER BY member_no
");
while ($row = $result->fetch_assoc()) {
    $members[] = $row;
}

include 'sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Contribution (Admin)</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-green-100 p-6">
<div class="max-w-2xl mx-auto bg-white p-6 rounded shadow">
    <h2 class="text-2xl font-bold mb-4 text-center">Add Member Contribution </h2>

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

        <div id="balance_info" class="p-2 bg-green-100 rounded mt-2">Balance info will appear here</div>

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
            // clear small values
            this.value = '';
        }
    });

    typeSelect.addEventListener('change', fetchBalance);
    fullPayCheckbox.addEventListener('change', fetchBalance);
    memberSelect.addEventListener('change', fetchBalance);

    // initial state
    fetchBalance();
});
</script>
</body>
</html>
