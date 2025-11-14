<?php
require 'admin/session_init.php';
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin/login.php");
    exit;
}

if (empty($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = time();
}

include 'config.php';

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $member_id = $_POST['member_id'];
    $amount = $_POST['amount'];
    $type = $_POST['type'];
    $remarks = $_POST['remarks'];
    $date = date("Y-m-d");

    $stmt = $conn->prepare("INSERT INTO contributions (member_id, amount, contribution_date, type, remarks) 
                            VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("idsss", $member_id, $amount, $date, $type, $remarks);
    $stmt->execute();
    $stmt->close();
}

// Fetch members for dropdown
$members = $conn->query("
    SELECT id, member_no, CONCAT(first_name, ' ', second_name, ' ', last_name) AS full_name 
    FROM members
");

// Fetch all contributions (audit log)
$contributions = $conn->query("
    SELECT c.id, m.member_no,
           CONCAT(m.first_name, ' ', m.second_name, ' ', m.last_name) AS full_name,
           c.amount, c.type, c.remarks, c.contribution_date 
    FROM contributions c 
    JOIN members m ON c.member_id = m.id
    ORDER BY c.contribution_date DESC
");

// Fetch balances
$balances = $conn->query("
    SELECT mb.*, m.member_no,
           CONCAT(m.first_name, ' ', m.second_name, ' ', m.last_name) AS full_name
    FROM member_balances mb 
    JOIN members m ON mb.member_id = m.id
");
include 'sidebar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Member Contributions</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 p-6">

  <div class="max-w-4xl mx-auto bg-white p-6 rounded-lg shadow">
    <h2 class="text-2xl font-bold mb-4">Add Contribution</h2>
    <form method="POST" class="space-y-4">
      <select name="member_id" class="border p-2 w-full" required>
        <option value="">-- Select Member --</option>
        <?php while($row = $members->fetch_assoc()): ?>
          <option value="<?= $row['id'] ?>">
            <?= htmlspecialchars($row['member_no'] . " - " . $row['full_name']) ?>
          </option>
        <?php endwhile; ?>
      </select>

      <input type="number" name="amount" step="0.01" class="border p-2 w-full" placeholder="Amount" required>
      
      <select name="type" class="border p-2 w-full" required>
        <option value="savings">Savings</option>
        <option value="fines">Fines</option>
        <option value="loans">Loans</option>
        <option value="others">Others</option>
      </select>
      
      <input type="text" name="remarks" class="border p-2 w-full" placeholder="Remarks">

      <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded">Save</button>
    </form>
  </div>

  <!-- Contributions Log -->
  <div class="max-w-5xl mx-auto mt-10">
    <h2 class="text-xl font-bold mb-4">All Contributions (Audit Log)</h2>
    <table class="w-full border-collapse bg-white shadow rounded">
      <thead>
        <tr class="bg-gray-200 text-left">
          <th class="p-2">ID</th>
          <th class="p-2">Member No</th>
          <th class="p-2">Member Name</th>
          <th class="p-2">Amount</th>
          <th class="p-2">Type</th>
          <th class="p-2">Remarks</th>
          <th class="p-2">Date</th>
        </tr>
      </thead>
      <tbody>
        <?php while($row = $contributions->fetch_assoc()): ?>
          <tr class="border-t">
            <td class="p-2"><?= $row['id'] ?></td>
            <td class="p-2"><?= htmlspecialchars($row['member_no']) ?></td>
            <td class="p-2"><?= htmlspecialchars($row['full_name']) ?></td>
            <td class="p-2"><?= number_format($row['amount'],2) ?></td>
            <td class="p-2"><?= ucfirst($row['type']) ?></td>
            <td class="p-2"><?= htmlspecialchars($row['remarks']) ?></td>
            <td class="p-2"><?= $row['contribution_date'] ?></td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <!-- Balances -->
  <div class="max-w-5xl mx-auto mt-10">
    <h2 class="text-xl font-bold mb-4">Member Balances</h2>
    <table class="w-full border-collapse bg-white shadow rounded">
      <thead>
        <tr class="bg-gray-200 text-left">
          <th class="p-2">Member No</th>
          <th class="p-2">Member Name</th>
          <th class="p-2">Savings</th>
          <th class="p-2">Fines</th>
          <th class="p-2">Loans</th>
          <th class="p-2">Others</th>
        </tr>
      </thead>
      <tbody>
        <?php while($row = $balances->fetch_assoc()): ?>
          <tr class="border-t">
            <td class="p-2"><?= htmlspecialchars($row['member_no']) ?></td>
            <td class="p-2"><?= htmlspecialchars($row['full_name']) ?></td>
            <td class="p-2"><?= number_format($row['savings'],2) ?></td>
            <td class="p-2"><?= number_format($row['fines'],2) ?></td>
            <td class="p-2"><?= number_format($row['loans'],2) ?></td>
            <td class="p-2"><?= number_format($row['others'],2) ?></td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>

</body>
</html>
