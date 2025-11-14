<?php
require_once 'session.php';
include '../config.php';
include 'user_sidebar.php';

checkUserSession();
$user = getUserInfo($pdo);

$member_id = $_SESSION['member_id'] ?? 0;
if ($member_id == 0) {
    die("Unauthorized access. Please log in.");
}

date_default_timezone_set("Africa/Nairobi");
$current_date = date("Y-m-d H:i:s");

// Enable error display for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ---------------- LOAN SUMMARY ----------------
$stmt = $pdo->prepare("SELECT total_loan, total_paid, remaining_loan FROM loan_summary WHERE member_id = ?");
$stmt->execute([$member_id]);
$loan_summary = $stmt->fetch(PDO::FETCH_ASSOC) ?? ['total_loan'=>0, 'total_paid'=>0, 'remaining_loan'=>0];

$total_loan = $loan_summary['total_loan'];
$total_paid = $loan_summary['total_paid'];
$remaining_loan = $loan_summary['remaining_loan'];

// ---------------- LOAN COUNTS ----------------
$statuses = ['pending','active','cleared','defaulted','rejected'];
$loan_counts = [];
foreach ($statuses as $status) {
    $stmt = $pdo->prepare("SELECT COUNT(*) AS total FROM loans WHERE member_id=? AND status=?");
    $stmt->execute([$member_id, $status]);
    $loan_counts[$status] = $stmt->fetchColumn();
}

// ---------------- FINES SUMMARY ----------------
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) AS total_fines,
        SUM(fine_amount) AS total_fine_amount,
        SUM(paid_amount) AS total_paid,
        SUM(balance) AS total_balance
    FROM fines WHERE member_id=?
");
$stmt->execute([$member_id]);
$member_fines_summary = $stmt->fetch(PDO::FETCH_ASSOC) ?? [
    'total_fines'=>0,
    'total_fine_amount'=>0,
    'total_paid'=>0,
    'total_balance'=>0
];

// ---------------- FINES BREAKDOWN ----------------
$stmt = $pdo->prepare("
    SELECT 
        SUM(CASE WHEN paid_amount = 0 THEN 1 ELSE 0 END) AS unpaid,
        SUM(CASE WHEN paid_amount > 0 AND paid_amount < fine_amount THEN 1 ELSE 0 END) AS partial,
        SUM(CASE WHEN paid_amount >= fine_amount THEN 1 ELSE 0 END) AS paid
    FROM fines WHERE member_id=?
");
$stmt->execute([$member_id]);
$fine_breakdown = $stmt->fetch(PDO::FETCH_ASSOC);
$unpaid_fines  = $fine_breakdown['unpaid'] ?? 0;
$partial_fines = $fine_breakdown['partial'] ?? 0;
$paid_fines    = $fine_breakdown['paid'] ?? 0;

// ---------------- CONTRIBUTIONS FROM MEMBER_BALANCES ----------------
$stmt = $pdo->prepare("
    SELECT 
        COALESCE(savings, 0) AS savings,
        COALESCE(others, 0) AS others,
        (COALESCE(savings, 0) + COALESCE(others, 0)) AS total_contribution
    FROM member_balances
    WHERE member_id = ?
");
$stmt->execute([$member_id]);
$contribution_row = $stmt->fetch(PDO::FETCH_ASSOC);

$saving_amount = $contribution_row['savings'] ?? 0;
$other_amount  = $contribution_row['others'] ?? 0;
$total_contribution = $contribution_row['total_contribution'] ?? 0;

?>

<div class="p-6">
    <!-- Summary Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-8 gap-2 mb-6 text-white">
        <div class="bg-gray-600 rounded-2xl shadow p-2 text-center">
            <h3 class="text-xs font-semibold">Total Loans</h3>
            <p class="text-lg font-bold"><?= number_format($total_loan,2) ?></p>
        </div>
        <div class="bg-blue-500 rounded-2xl shadow p-2 text-center">
            <h3 class="text-xs font-semibold">Pending</h3>
            <p class="text-lg font-bold"><?= $loan_counts['pending'] ?></p>
        </div>
        <div class="bg-green-500 rounded-2xl shadow p-2 text-center">
            <h3 class="text-xs font-semibold">Active</h3>
            <p class="text-lg font-bold"><?= $loan_counts['active'] ?></p>
        </div>
        <div class="bg-indigo-500 rounded-2xl shadow p-2 text-center">
            <h3 class="text-xs font-semibold">Cleared</h3>
            <p class="text-lg font-bold"><?= $loan_counts['cleared'] ?></p>
        </div>
        <div class="bg-red-600 rounded-2xl shadow p-2 text-center">
            <h3 class="text-xs font-semibold">Defaulted</h3>
            <p class="text-lg font-bold"><?= $loan_counts['defaulted'] ?></p>
        </div>
        <div class="bg-gray-800 rounded-2xl shadow p-2 text-center">
            <h3 class="text-xs font-semibold">Rejected</h3>
            <p class="text-lg font-bold"><?= $loan_counts['rejected'] ?></p>
        </div>
        <div class="bg-yellow-500 rounded-2xl shadow p-2 text-center">
            <h3 class="text-xs font-semibold">Outstanding Fines</h3>
            <p class="text-lg font-bold"><?= number_format($member_fines_summary['total_balance'],2) ?></p>
        </div>
        <div class="bg-purple-600 rounded-2xl shadow p-2 text-center">
            <h3 class="text-xs font-semibold">Total Contributions</h3>
            <p class="text-lg font-bold"><?= number_format($total_contribution,2) ?></p>
        </div>
    </div>

    <!-- Loan + Fines Summary -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl shadow p-4">
            <h3 class="text-lg font-bold mb-2">My Loan Summary</h3>
            <ul class="text-sm text-gray-700">
                <li><b>Total Loan:</b> Ksh <?= number_format($total_loan,2) ?></li>
                <li><b>Total Paid:</b> Ksh <?= number_format($total_paid,2) ?></li>
                <li><b>Remaining Loan:</b> Ksh <?= number_format($remaining_loan,2) ?></li>
            </ul>
        </div>
        <div class="bg-white rounded-2xl shadow p-4">
            <h3 class="text-lg font-bold mb-2">My Fines Summary</h3>
            <ul class="text-sm text-gray-700">
                <li><b>Total Fines:</b> <?= $member_fines_summary['total_fines'] ?></li>
                <li><b>Total Fine Amount:</b> Ksh <?= number_format($member_fines_summary['total_fine_amount'],2) ?></li>
                <li><b>Total Paid:</b> Ksh <?= number_format($member_fines_summary['total_paid'],2) ?></li>
                <li><b>Outstanding Balance:</b> Ksh <?= number_format($member_fines_summary['total_balance'],2) ?></li>
            </ul>
        </div>
    </div>
<?php include 'fines_chart.php'; ?>
    <!-- Contributions Breakdown -->
    <div class="bg-white rounded-2xl shadow p-4 mt-4">
        <h3 class="text-lg font-bold mb-2">My Contribution Breakdown</h3>
        <ul class="text-sm text-gray-700">
            <li><b>Saving:</b> Ksh <?= number_format($saving_amount,2) ?></li>
            <li><b>Other Contributions:</b> Ksh <?= number_format($other_amount,2) ?></li>
            <li><b>Total Contribution:</b> <span class="font-semibold">Ksh <?= number_format($total_contribution,2) ?></span></li>
        </ul>

        <!-- Chart Container -->
        <canvas id="contributionChart" style="max-height:300px;" class="mt-4"></canvas>
    </div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
 

// ---- CONTRIBUTION CHART ----
new Chart(document.getElementById('contributionChart'), {
    type: 'bar',
    data: {
        labels: ['Savings', 'Others'],
        datasets: [{
            label: 'My Contributions (Ksh)',
            data: [<?= $saving_amount ?>, <?= $other_amount ?>],
            backgroundColor: ['#3b82f6', '#9333ea']
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            x: { title: { display: true, text: 'Contribution Type' } },
            y: { title: { display: true, text: 'Amount (Ksh)' }, beginAtZero: true }
        }
    }
});
</script>
