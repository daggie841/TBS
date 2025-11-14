<?php
// admin_withdraw_input.php
require 'admin/session_init.php';
require_once 'admin/config.php';
require 'sidebar.php';

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo "Unauthorized access.";
    exit;
}

$errors = [];
$success = null;
$selectedMember = null;

// Fetch all members for dropdown
$stmt = $pdo->query("SELECT id, member_no, CONCAT(first_name, ' ', second_name, ' ', last_name) AS full_name FROM members ORDER BY member_no ASC");
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Handle filter ---
if (isset($_GET['filter_member'])) {
    $member_id = intval($_GET['member_id']);
    if ($member_id > 0) {
        $stmt = $pdo->prepare("
            SELECT 
                m.id,
                m.member_no,
                CONCAT(m.first_name, ' ', m.second_name, ' ', m.last_name) AS full_name,
                IFNULL(b.savings,0) AS savings,
                IFNULL(b.others,0) AS others
            FROM members m
            LEFT JOIN member_balances b ON b.member_id = m.id
            WHERE m.id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $member_id]);
        $selectedMember = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$selectedMember) $errors[] = "Member not found.";
    } else {
        $errors[] = "Please select a member.";
    }
}

// --- Handle withdrawal ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_id = intval($_POST['member_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0.0);
    $withdraw_type = $_POST['withdraw_type'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    $withdrawn_by = $_SESSION['admin_name'] ?? 'Admin';

    if ($member_id <= 0) $errors[] = "Invalid member ID.";
    if ($amount <= 0) $errors[] = "Amount must be greater than zero.";
    if (!in_array($withdraw_type, ['savings', 'others'])) $errors[] = "Invalid withdrawal type.";

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT `$withdraw_type` FROM member_balances WHERE member_id=:member_id FOR UPDATE");
            $stmt->execute(['member_id' => $member_id]);
            $balance = $stmt->fetchColumn();

            if ($balance === false) throw new Exception("Member balance not found.");
            if ($balance < $amount) throw new Exception("Insufficient funds in $withdraw_type.");

            $stmt = $pdo->prepare("UPDATE member_balances 
                                   SET `$withdraw_type` = `$withdraw_type` - :amount 
                                   WHERE member_id = :member_id");
            $stmt->execute(['amount' => $amount, 'member_id' => $member_id]);

            $stmt = $pdo->prepare("INSERT INTO withdrawal (member_id, amount, withdraw_type, reason, withdrawn_by) 
                                   VALUES (:member_id, :amount, :withdraw_type, :reason, :withdrawn_by)");
            $stmt->execute([
                'member_id' => $member_id,
                'amount' => $amount,
                'withdraw_type' => $withdraw_type,
                'reason' => $reason,
                'withdrawn_by' => $withdrawn_by
            ]);

            $pdo->commit();
            $success = "Withdrawal of KES " . number_format($amount, 2) . " successful.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Transaction failed: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Make Withdrawal</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-6">

  <div class="max-w-3xl mx-auto bg-white shadow-md rounded p-6">
    <h1 class="text-xl font-semibold mb-4">Make Withdrawal</h1>

    <?php if (!empty($errors)): ?>
      <div class="bg-red-50 border border-red-300 text-red-700 p-3 mb-3 rounded">
        <ul><?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul>
      </div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="bg-green-50 border border-green-300 text-green-700 p-3 mb-3 rounded">
        <?= htmlspecialchars($success) ?>
      </div>
    <?php endif; ?>

    <!-- Filter by Member Dropdown -->
    <form method="GET" class="flex gap-2 mb-6 items-center">
      <select name="member_id" class="flex-1 border rounded px-3 py-2 focus:ring-indigo-200">
        <option value="">-- Select Member Number --</option>
        <?php foreach ($members as $m): ?>
          <option value="<?= $m['id'] ?>" <?= isset($_GET['member_id']) && $_GET['member_id'] == $m['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($m['member_no'] . " - " . $m['full_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" name="filter_member" class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700">
        Filter
      </button>
    </form>

  <?php if ($selectedMember): ?>
  <!-- Display Member Details and Withdrawal Form Side by Side -->
  <div class="grid grid-cols-1 md:grid-cols-2 gap-6 ml-35">
    
    <!-- Member Details -->
    <div class="border border-green-400 rounded bg-green-50 p-4 shadow-sm">
      <h2 class="text-lg font-semibold text-green-700 mb-2">Member Details</h2>
      <div class="space-y-1 text-gray-700">
        <p><strong>Member No:</strong> <?= htmlspecialchars($selectedMember['member_no']) ?></p>
        <p><strong>Full Name:</strong> <?= htmlspecialchars($selectedMember['full_name']) ?></p>
        <p><strong>Savings:</strong> KES <?= number_format($selectedMember['savings'], 2) ?></p>
        <p><strong>Others:</strong> KES <?= number_format($selectedMember['others'], 2) ?></p>
      </div>
    </div>

    <!-- Withdrawal Form -->
    <div class="border border-green-400 rounded bg-white p-4 shadow-md">
      <h2 class="text-lg font-semibold text-green-700 mb-3">Withdrawal Form</h2>
      <form method="POST" class="space-y-4">
        <input type="hidden" name="member_id" value="<?= htmlspecialchars($selectedMember['id']) ?>">

        <div>
          <label class="block text-sm font-medium text-gray-700">Amount</label>
          <input type="number" step="0.01" name="amount" required 
                 class="mt-1 block w-full rounded border border-green-400 shadow-sm focus:ring-green-300 focus:border-green-500">
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700">Withdraw Type</label>
          <select name="withdraw_type" required 
                  class="mt-1 block w-full rounded border border-green-400 shadow-sm focus:ring-green-300 focus:border-green-500">
            <option value="savings">Savings</option>
            <option value="others">Others</option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700">Reason</label>
          <input type="text" name="reason" 
                 class="mt-1 block w-full rounded border border-green-400 shadow-sm focus:ring-green-300 focus:border-green-500">
        </div>

        <button type="submit" 
                class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 w-full">
          Confirm Withdrawal
        </button>
      </form>
    </div>
  </div>
<?php endif; ?>

  </div>
</body>
</html>
