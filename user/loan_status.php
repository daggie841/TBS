<?php
session_start();
include '../config.php';

// --- Check login ---
if (!isset($_SESSION['member_no'])) {
    header("Location: login.php");
    exit();
}

$member_no = $_SESSION['member_no'];

// Fetch logged-in member info
$stmt = $conn->prepare("SELECT id, CONCAT(first_name,' ',second_name,' ',last_name) AS full_name 
                        FROM members WHERE member_no=?");
$stmt->bind_param("s", $member_no);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$member) {
    die("Invalid member.");
}

$member_id = $member['id'];

// --- Fetch all loans for this member ---
$stmt = $conn->prepare("
    SELECT loan_ref, principal, interest_rate, interest_amount, total_amount, 
           issue_date, due_date, status
    FROM loans
    WHERE member_id=?
    ORDER BY issue_date DESC
");
$stmt->bind_param("i", $member_id);
$stmt->execute();
$loans = $stmt->get_result();
$stmt->close();

include 'user_sidebar.php';
?>

<!-- Page Content -->
<div class="p-4 md:ml-50 max-w-5xl">
    <h2 class="text-xl font-bold mb-4">My Loan Applications</h2>

    <table class="w-full bg-white rounded shadow text-sm">
        <thead>
            <tr class="bg-gray-200 text-left">
                <th class="p-2">Loan Ref</th>
                <th class="p-2">Principal</th>
                <th class="p-2">Interest</th>
                <th class="p-2">Total</th>
                <th class="p-2">Issue Date</th>
                <th class="p-2">Due Date</th>
                <th class="p-2">Status</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($loans->num_rows > 0): ?>
            <?php while($row = $loans->fetch_assoc()): ?>
                <tr class="border-b hover:bg-gray-50">
                    <td class="p-2"><?php echo htmlspecialchars($row['loan_ref']); ?></td>
                    <td class="p-2"><?php echo number_format($row['principal'], 2); ?></td>
                    <td class="p-2">
                        <?php echo number_format($row['interest_amount'], 2); ?> (<?php echo $row['interest_rate']; ?>%)
                    </td>
                    <td class="p-2"><?php echo number_format($row['total_amount'], 2); ?></td>
                    <td class="p-2"><?php echo $row['issue_date']; ?></td>
                    <td class="p-2"><?php echo $row['due_date']; ?></td>
                    <td class="p-2">
                        <?php
                        $status = $row['status'];
                        $badge = "bg-gray-500";
                        if ($status === 'pending') $badge = "bg-yellow-500";
                        if ($status === 'active') $badge = "bg-green-600";
                        if ($status === 'rejected') $badge = "bg-red-600";
                        if ($status === 'cleared') $badge = "bg-blue-600";
                        if ($status === 'defaulted') $badge = "bg-purple-600";
                        ?>
                        <span class="px-2 py-1 rounded text-white text-xs <?= $badge ?>">
                            <?= ucfirst($status) ?>
                        </span>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="7" class="p-3 text-center text-gray-500">No loan applications found.</td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
