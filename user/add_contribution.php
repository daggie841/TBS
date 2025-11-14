<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// add_contribution.php
require_once 'session.php';     // must define checkUserSession() and getUserInfo($pdo)
require_once '../admin/config.php'; // defines $pdo

// Ensure user is logged in
checkUserSession();
$user = getUserInfo($pdo);

if (!isset($_SESSION['member_id'])) {
    die("Access denied. Please log in first.");
}
$logged_member_id = intval($_SESSION['member_id']);

// -------------------------------
// AJAX: return balance for type
// -------------------------------
if (isset($_GET['ajax']) && $_GET['ajax'] === 'balance') {
    header('Content-Type: application/json; charset=utf-8');

    $type = $_GET['type'] ?? '';
    $balance = 0.0;

    try {
        if ($logged_member_id > 0) {
            if ($type === 'fines') {
                $stmt = $pdo->prepare("SELECT COALESCE(SUM(balance),0) AS total FROM fines WHERE member_id = ?");
                $stmt->execute([$logged_member_id]);
                $balance = (float)$stmt->fetchColumn();
            } elseif ($type === 'loans') {
                // check if active/defaulted loans exist
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE member_id = ? AND status IN ('active','defaulted')");
                $stmt->execute([$logged_member_id]);
                $activeLoans = (int)$stmt->fetchColumn();

                if ($activeLoans > 0) {
                    $stmt = $pdo->prepare("SELECT COALESCE(remaining_loan,0) FROM loan_summary WHERE member_id = ?");
                    $stmt->execute([$logged_member_id]);
                    $val = $stmt->fetchColumn();
                    $balance = $val !== false ? (float)$val : 0.0;
                } else {
                    $balance = 0.0;
                }
            } else {
                $balance = 0.0;
            }
        }
        echo json_encode(['balance' => $balance]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'DB error: ' . $e->getMessage()]);
    }
    exit();
}

// -------------------------------
// POST: handle contribution submit
// -------------------------------
$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_id = $logged_member_id; // always use session user
    $type = $_POST['type'] ?? 'others';
    $amount = round(floatval($_POST['amount'] ?? 0), 2);
    $remarks = trim($_POST['remarks'] ?? '');

    // get current balance to validate against
    $checkBalance = 0.0;
    try {
        if ($type === 'fines') {
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(balance),0) FROM fines WHERE member_id = ?");
            $stmt->execute([$member_id]);
            $checkBalance = (float)$stmt->fetchColumn();
        } elseif ($type === 'loans') {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE member_id = ? AND status IN ('active','defaulted')");
            $stmt->execute([$member_id]);
            $activeLoans = (int)$stmt->fetchColumn();

            if ($activeLoans > 0) {
                $stmt = $pdo->prepare("SELECT COALESCE(remaining_loan,0) FROM loan_summary WHERE member_id = ?");
                $stmt->execute([$member_id]);
                $checkBalance = (float)$stmt->fetchColumn();
            } else {
                $checkBalance = 0.0;
            }
        } else {
            $checkBalance = INF; // no maximum for savings/others
        }
    } catch (PDOException $e) {
        $message = "DB error: " . $e->getMessage();
    }

    // validations
    if ($amount < 1) {
        $message = "Error: Contribution amount must be at least 1.";
    } elseif (in_array($type, ['fines', 'loans']) && $amount > $checkBalance) {
        $message = "Error: You cannot pay more than the current balance (" . number_format($checkBalance, 2) . ").";
    } elseif ($amount == 0.00) {
        $message = "Error: Contribution cannot be 0.00.";
    }

    // insert
    if (empty($message)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO contributions (member_id, amount, contribution_date, type, remarks) VALUES (?, ?, NOW(), ?, ?)");
            $stmt->execute([$member_id, $amount, $type, $remarks]);

            // call stored procedure (if it exists)
            $proc = $pdo->prepare("CALL ProcessContribution(?, ?, ?)");
            $proc->execute([$member_id, $amount, $type]);

            $pdo->commit();
            $message = "Contribution saved successfully!";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = "Error: " . $e->getMessage();
        }
    }
}

// -------------------------------
// Fetch member info to display
// -------------------------------
try {
    $stmt = $pdo->prepare("SELECT id, member_no, CONCAT(first_name,' ',second_name,' ',last_name) AS full_name FROM members WHERE id = ?");
    $stmt->execute([$logged_member_id]);
    $member = $stmt->fetch();
    if (!$member) {
        die("Member not found.");
    }
} catch (PDOException $e) {
    die("DB error: " . $e->getMessage());
}
?>
  <?php include 'user_sidebar.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Add Contribution</title>
<link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 p-6">


  <div class="max-w-2xl mx-auto bg-white p-6 rounded shadow md:ml-72">
    <h2 class="text-2xl text-center font-bold mb-4">Add Contribution</h2>

    <?php if(!empty($message)): ?>
      <div class="mb-4 p-2 bg-yellow-200 text-yellow-800 rounded"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="POST" class="space-y-4" id="contributionForm">
      <p class="font-semibold">Member: <?= htmlspecialchars($member['member_no'] . " - " . $member['full_name']) ?></p>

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

      <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded">Save</button>
    </form>
  </div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const typeSelect = document.getElementById('type');
    const balanceDiv = document.getElementById('balance_info');
    const fullPayCheckbox = document.getElementById('full_pay');
    const amountInput = document.getElementById('amount');

    let currentBalance = 0;

    function fetchBalance() {
        const type = typeSelect.value;
        fetch(`?ajax=balance&type=${encodeURIComponent(type)}`)
            .then(res => res.json())
            .then(data => {
                currentBalance = parseFloat(data.balance || 0);

                if(type === 'savings' || type === 'others') {
                    balanceDiv.textContent = `${type} (No restriction)`;
                    amountInput.removeAttribute('max');
                } else {
                    balanceDiv.textContent = `${type} remaining: ${currentBalance.toFixed(2)}`;
                    amountInput.setAttribute('max', currentBalance);
                }

                if(fullPayCheckbox.checked && type !== 'savings' && type !== 'others') {
                    amountInput.value = currentBalance.toFixed(2);
                } else if(!fullPayCheckbox.checked && type !== 'savings' && type !== 'others') {
                    amountInput.value = '';
                }
            })
            .catch(err => {
                balanceDiv.textContent = 'Error fetching balance';
                console.error(err);
                amountInput.value = '';
            });
    }

    amountInput.addEventListener("input", function() {
        const type = typeSelect.value;
        let val = parseFloat(this.value);
        if (isNaN(val)) return;
        if ((type === 'fines' || type === 'loans') && val > currentBalance) {
            this.value = currentBalance.toFixed(2);
        }
        if (val < 1) this.value = "";
    });

    typeSelect.addEventListener('change', fetchBalance);
    fullPayCheckbox.addEventListener('change', fetchBalance);

    // initial
    fetchBalance();
});
</script>
</body>
</html>
