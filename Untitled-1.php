<?php
// admin_withdraw.php
require 'admin/session_init.php';
require_once 'admin/config.php';

// Optional sidebar
if (file_exists('sidebar.php')) {
    include 'sidebar.php';
}

// Ensure admin
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo "Unauthorized access.";
    exit;
}

$errors = [];
$success = null;

// Handle POST submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_id = isset($_POST['member_id']) ? intval($_POST['member_id']) : 0;
    $member_no = trim($_POST['member_search'] ?? '');
    $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0.0;
    $withdraw_type = $_POST['withdraw_type'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    $withdrawn_by = $_SESSION['admin_name'] ?? 'admin';

    // Auto-fetch member_id if hidden field is empty
    if ($member_id <= 0 && !empty($member_no)) {
        // Extract only the member_no part in case user clicked suggestion
        $parts = explode(' - ', $member_no);
        $member_no_clean = trim($parts[0]);
        $stmt = $pdo->prepare("SELECT id FROM members WHERE member_no = :member_no LIMIT 1");
        $stmt->execute(['member_no' => $member_no_clean]);
        $member_id = $stmt->fetchColumn();
    }

    // Basic validation
    if ($member_id <= 0) $errors[] = "Invalid member ID.";
    if ($amount <= 0) $errors[] = "Amount must be greater than zero.";
    if (!in_array($withdraw_type, ['savings', 'others'])) $errors[] = "Invalid withdrawal type.";

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT `$withdraw_type` FROM member_balances WHERE member_id = :member_id FOR UPDATE");
            $stmt->execute(['member_id' => $member_id]);
            $balanceRow = $stmt->fetchColumn();

            if ($balanceRow === false) {
                throw new Exception("Member not found.");
            }

            $currentBalance = floatval($balanceRow);
            if ($currentBalance < $amount) {
                throw new Exception("Insufficient funds in {$withdraw_type}. Current: {$currentBalance}");
            }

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
            $success = "Withdrawal of " . number_format($amount, 2) . " from {$withdraw_type} successful for member #{$member_no_clean}.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Transaction failed: " . $e->getMessage();
        }
    }
}

// Fetch recent withdrawals
$recentWithdrawals = [];
try {
    $stmt = $pdo->query("SELECT w.id, w.member_id, w.amount, w.withdraw_type, w.reason, w.withdrawn_by, w.withdraw_date,
                                m.member_no, m.first_name, m.second_name, m.last_name
                         FROM withdrawal w
                         LEFT JOIN members m ON w.member_id = m.id
                         ORDER BY w.withdraw_date DESC
                         LIMIT 20");
    $recentWithdrawals = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // ignore
}

// AJAX member search
if (isset($_GET['search_member']) && !empty($_GET['q'])) {
    $term = trim($_GET['q']);
    $stmt = $pdo->prepare("SELECT id, member_no, first_name, second_name, last_name 
                           FROM members 
                           WHERE member_no LIKE :term 
                           ORDER BY member_no ASC
                           LIMIT 10");
    $stmt->execute(['term' => "%$term%"]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    header('Content-Type: application/json');
    echo json_encode($results);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Withdrawals</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">

<div class="max-w-5xl mx-auto p-6">
  <header class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Admin Withdrawals</h1>
    <p class="text-sm text-gray-600">Only <span class="font-medium">savings</span> and <span class="font-medium">others</span> can be withdrawn.</p>
  </header>

  <!-- Messages -->
  <?php if (!empty($errors)): ?>
    <div class="mb-4 bg-red-50 border border-red-200 text-red-800 p-4 rounded">
      <strong class="block font-medium">Error</strong>
      <ul class="mt-2 list-disc list-inside">
        <?php foreach ($errors as $err): ?>
          <li><?= htmlspecialchars($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <?php if ($success): ?>
    <div class="mb-4 bg-green-50 border border-green-200 text-green-800 p-4 rounded">
      <?= htmlspecialchars($success) ?>
    </div>
  <?php endif; ?>

  <!-- Withdraw Form -->
  <div class="bg-white shadow rounded p-6 mb-6">
    <form method="POST" class="space-y-4">
      <!-- Live Member Search -->
      <div>
        <label class="block text-sm font-medium text-gray-700">Member Number</label>
        <input type="text" id="member_search" name="member_search" placeholder="Type member number..." 
               class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:ring focus:ring-indigo-200" autocomplete="off" />
        <input type="hidden" name="member_id" id="member_id">
        <ul id="member_list" class="bg-white border border-gray-300 mt-1 rounded shadow max-h-48 overflow-y-auto hidden"></ul>
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700">Amount</label>
        <input type="number" step="0.01" name="amount" required class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:ring focus:ring-indigo-200" />
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700">Withdraw Type</label>
        <select name="withdraw_type" required class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:ring focus:ring-indigo-200">
          <option value="savings">Savings</option>
          <option value="others">Others</option>
        </select>
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700">Reason (optional)</label>
        <input type="text" name="reason" class="mt-1 block w-full rounded border-gray-300 shadow-sm focus:ring focus:ring-indigo-200" />
      </div>

      <div class="flex items-center gap-3">
        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700">Withdraw</button>
        <button type="reset" class="px-4 py-2 border rounded text-gray-700">Reset</button>
      </div>
    </form>
  </div>

  <!-- Recent Withdrawals -->
  <section class="bg-white shadow rounded p-6">
    <h2 class="text-lg font-semibold text-gray-800 mb-4">Recent Withdrawals</h2>
    <?php if (empty($recentWithdrawals)): ?>
      <p class="text-sm text-gray-600">No withdrawals recorded yet.</p>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
              <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Member</th>
              <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
              <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
              <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">By</th>
              <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Reason</th>
              <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-100">
            <?php foreach ($recentWithdrawals as $row): ?>
              <tr>
                <td class="px-4 py-2 text-sm text-gray-700"><?= htmlspecialchars($row['id']) ?></td>
                <td class="px-4 py-2 text-sm text-gray-700">
                  <?= htmlspecialchars($row['member_no'] ?? $row['member_id']) ?> -
                  <?= htmlspecialchars($row['first_name'] ?? '') ?> <?= htmlspecialchars($row['second_name'] ?? '') ?> <?= htmlspecialchars($row['last_name'] ?? '') ?>
                </td>
                <td class="px-4 py-2 text-sm text-gray-700">KES <?= number_format($row['amount'], 2) ?></td>
                <td class="px-4 py-2 text-sm text-gray-700"><?= htmlspecialchars($row['withdraw_type']) ?></td>
                <td class="px-4 py-2 text-sm text-gray-700"><?= htmlspecialchars($row['withdrawn_by']) ?></td>
                <td class="px-4 py-2 text-sm text-gray-700"><?= htmlspecialchars($row['reason']) ?></td>
                <td class="px-4 py-2 text-sm text-gray-500"><?= htmlspecialchars($row['withdraw_date']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>

<script>
const searchInput = document.getElementById('member_search');
const memberList = document.getElementById('member_list');
const memberIdInput = document.getElementById('member_id');

searchInput.addEventListener('input', function() {
    const query = this.value.trim();
    if (query.length < 2) {
        memberList.innerHTML = '';
        memberList.classList.add('hidden');
        memberIdInput.value = '';
        return;
    }

    fetch(`admin_withdraw.php?search_member=1&q=${encodeURIComponent(query)}`)
        .then(res => res.json())
        .then(data => {
            memberList.innerHTML = '';
            if (data.length === 0) {
                memberList.classList.add('hidden');
                return;
            }
            data.forEach(member => {
                const li = document.createElement('li');
                li.textContent = `${member.member_no} - ${member.first_name} ${member.second_name} ${member.last_name}`;
                li.classList.add('px-4', 'py-2', 'cursor-pointer', 'hover:bg-indigo-100');
                li.addEventListener('click', () => {
                    searchInput.value = li.textContent;
                    memberIdInput.value = member.id;
                    memberList.innerHTML = '';
                    memberList.classList.add('hidden');
                });
                memberList.appendChild(li);
            });
            memberList.classList.remove('hidden');
        });
});

document.addEventListener('click', e => {
    if (!memberList.contains(e.target) && e.target !== searchInput) {
        memberList.classList.add('hidden');
    }
});
</script>

</body>
</html>
