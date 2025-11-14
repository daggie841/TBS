<?php
// admin_withdraw_list.php
require 'admin/session_init.php';
require_once 'admin/config.php';
require 'sidebar.php';

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo "Unauthorized access.";
    exit;
}

// Pagination setup
$limit = 20;
$page = isset($_GET['page']) && is_numeric($_GET['page']) && $_GET['page'] > 0 ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Validate search input (allow only integers)
$search = $_GET['search'] ?? '';
if (!empty($search) && !preg_match('/^\d+$/', $search)) {
    $search = ''; // Invalid input ignored
}

$searchQuery = '';
$params = [];

if (!empty($search)) {
    $searchQuery = "WHERE m.member_no = :search";
    $params[':search'] = $search;
}

// Count total records
$countStmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM withdrawal w 
    LEFT JOIN members m ON w.member_id = m.id 
    $searchQuery
");
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$totalPages = max(1, ceil($total / $limit));

// Fetch paginated results
$sql = "
    SELECT 
        w.member_id, w.amount, w.withdraw_type, w.reason, w.withdrawn_by, w.withdraw_date,
        m.member_no, m.first_name, m.second_name, m.last_name
    FROM withdrawal w
    LEFT JOIN members m ON w.member_id = m.id
    $searchQuery
    ORDER BY w.withdraw_date DESC
    LIMIT :limit OFFSET :offset
";
$stmt = $pdo->prepare($sql);

// Bind parameters
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Withdrawal List</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 p-6">
<div class="max-w-6xl mx-auto bg-white shadow-lg rounded p-6 border-t-4 border-green-600">
  <h1 class="text-2xl font-bold text-green-700 mb-4">Withdrawal Listings</h1>

  <!-- Search -->
  <form method="get" class="flex mb-4">
    <input 
      type="text" 
      name="search" 
      value="<?= htmlspecialchars($search) ?>" 
      placeholder="Search by Member No..."
      pattern="\d*" 
      title="Numbers only" 
      class="border border-green-400 rounded-l px-3 py-2 w-64 focus:ring-2 focus:ring-green-500"
    >
    <button type="submit" class="bg-green-600 text-white px-4 py-2 2rounded hover:bg-green-700">Search</button>
  </form>

  <?php if (empty($rows)): ?>
    <p class="text-gray-600">No withdrawals found.</p>
  <?php else: ?>
  <div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-green-200 text-sm">
      <thead class="bg-green-100">
        <tr>
          <th class="px-3 py-2 text-left font-semibold text-green-700 uppercase">#</th>
          <th class="px-3 py-2 text-left font-semibold text-green-700 uppercase">Member</th>
          <th class="px-3 py-2 text-left font-semibold text-green-700 uppercase">Amount</th>
          <th class="px-3 py-2 text-left font-semibold text-green-700 uppercase">Type</th>
          <th class="px-3 py-2 text-left font-semibold text-green-700 uppercase">By</th>
          <th class="px-3 py-2 text-left font-semibold text-green-700 uppercase">Reason</th>
          <th class="px-3 py-2 text-left font-semibold text-green-700 uppercase">Date</th>
        </tr>
      </thead>
      <tbody class="bg-white divide-y divide-green-50">
        <?php $i = $offset + 1; foreach ($rows as $r): ?>
        <tr class="hover:bg-green-50">
          <td class="px-3 py-2"><?= $i++ ?></td>
          <td class="px-3 py-2">
            <?= htmlspecialchars($r['first_name']) ?> <?= htmlspecialchars($r['second_name']) ?> <?= htmlspecialchars($r['last_name']) ?>
          </td>
          <td class="px-3 py-2">KES <?= number_format($r['amount'], 2) ?></td>
          <td class="px-3 py-2"><?= htmlspecialchars($r['withdraw_type']) ?></td>
          <td class="px-3 py-2"><?= htmlspecialchars($r['withdrawn_by']) ?></td>
          <td class="px-3 py-2"><?= htmlspecialchars($r['reason']) ?></td>
          <td class="px-3 py-2 text-gray-500"><?= htmlspecialchars($r['withdraw_date']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Compact Pagination -->
  <div class="mt-6 flex justify-center items-center space-x-1 text-sm">
    <?php if ($page > 1): ?>
      <a href="?page=1&search=<?= urlencode($search) ?>" class="px-2 py-1 bg-green-100 text-green-700 rounded hover:bg-green-200">First</a>
      <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>" class="px-2 py-1 bg-green-600 text-white rounded hover:bg-green-700">Prev</a>
    <?php endif; ?>

    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
      <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"
         class="px-3 py-1 rounded <?= $i == $page ? 'bg-green-700 text-white' : 'bg-green-100 text-green-700 hover:bg-green-200' ?>">
         <?= $i ?>
      </a>
    <?php endfor; ?>

    <?php if ($page < $totalPages): ?>
      <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" class="px-2 py-1 bg-green-600 text-white rounded hover:bg-green-700">Next</a>
      <a href="?page=<?= $totalPages ?>&search=<?= urlencode($search) ?>" class="px-2 py-1 bg-green-100 text-green-700 rounded hover:bg-green-200">Last</a>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
</body>
</html>
