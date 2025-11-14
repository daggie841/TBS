<?php
require '../admin/session_init.php';
require '../admin/config.php';
include '../admin/helpers.php';
require '../admin/role_check.php';


allow_roles(['super_admin', 'manager']);
include 'sidebar.php';
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin/login.php");
    exit;
}

if (empty($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = time();
}

date_default_timezone_set("Africa/Nairobi");
$current_date = date("Y-m-d H:i:s");

// --- Fetch totals ---
$total_members = $pdo->query("SELECT COUNT(*) AS total FROM members")->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
$total_loans   = $pdo->query("SELECT COUNT(*) AS total FROM loans")->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Loan status breakdown
$active_loans    = $pdo->query("SELECT COUNT(*) AS total FROM loans WHERE status='active'")->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
$cleared_loans   = $pdo->query("SELECT COUNT(*) AS total FROM loans WHERE status='cleared'")->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
$defaulted_loans = $pdo->query("SELECT COUNT(*) AS total FROM loans WHERE status='defaulted'")->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
$pending_loans   = $pdo->query("SELECT COUNT(*) AS total FROM loans WHERE status='pending'")->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
$rejected_loans  = $pdo->query("SELECT COUNT(*) AS total FROM loans WHERE status='rejected'")->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Loan money summary
$loan_summary = $pdo->query("
    SELECT SUM(COALESCE(principal,0)) AS principal_total,
           SUM(COALESCE(interest_amount,0)) AS interest_total,
           SUM(COALESCE(total_amount,0)) AS loan_total
    FROM loans
")->fetch(PDO::FETCH_ASSOC);

// Fines summary
$member_fines_summary = $pdo->query("
    SELECT COUNT(*) AS total_fines,
           SUM(COALESCE(fine_amount,0)) AS total_fine_amount,
           SUM(COALESCE(paid_amount,0)) AS total_paid,
           SUM(COALESCE(balance,0)) AS total_balance
    FROM fines
")->fetch(PDO::FETCH_ASSOC);

// Contributions summary
$contributions_query = $pdo->query("
    SELECT DATE_FORMAT(contribution_date, '%Y-%m') AS cmonth, SUM(amount) AS total_amount
    FROM contributions
    GROUP BY cmonth
    ORDER BY cmonth ASC
");

$contribution_months = [];
$contribution_totals = [];
$latest_month = "";
$latest_total = 0;

while ($row = $contributions_query->fetch(PDO::FETCH_ASSOC)) {
    $contribution_months[] = $row['cmonth'];
    $contribution_totals[] = $row['total_amount'];
    $latest_month = $row['cmonth'];
    $latest_total = $row['total_amount'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100 min-h-screen p-4">

<div class="container mx-auto">
    <!-- Top Summary Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-8 gap-3 mb-6">
        <div class="bg-blue-600 text-white rounded-2xl p-3">
            <h3 class="text-sm font-semibold">Total Members</h3>
            <p class="text-xl font-bold"><?= $total_members ?></p>
        </div>
        <div class="bg-green-600 text-white rounded-2xl p-3">
            <h3 class="text-sm font-semibold">Total Loans</h3>
            <p class="text-xl font-bold"><?= $total_loans ?></p>
        </div>
        <div class="bg-yellow-500 text-white rounded-2xl p-3">
            <h3 class="text-sm font-semibold">Active Loans</h3>
            <p class="text-xl font-bold"><?= $active_loans ?></p>
        </div>
        <div class="bg-gray-600 text-white rounded-2xl p-3">
            <h3 class="text-sm font-semibold">Pending Loans</h3>
            <p class="text-xl font-bold"><?= $pending_loans ?></p>
        </div>
        <div class="bg-red-500 text-white rounded-2xl p-3">
            <h3 class="text-sm font-semibold">Rejected Loans</h3>
            <p class="text-xl font-bold"><?= $rejected_loans ?></p>
        </div>
        <div class="bg-red-700 text-white rounded-2xl p-3">
            <h3 class="text-sm font-semibold">Defaulted Loans</h3>
            <p class="text-xl font-bold"><?= $defaulted_loans ?></p>
        </div>
        <div class="bg-purple-600 text-white rounded-2xl p-3">
            <h3 class="text-sm font-semibold">Unpaid Fines</h3>
            <p class="text-xl font-bold"><?= number_format($member_fines_summary['total_balance'],2) ?></p>
        </div>
        <div class="bg-indigo-600 text-white rounded-2xl p-3">
            <h3 class="text-sm font-semibold">Contributions (<?= $latest_month ?>)</h3>
            <p class="text-xl font-bold"><?= number_format($latest_total,2) ?></p>
        </div>
    </div>

    <!-- Loan & Fines Breakdown -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
        <div class="bg-white rounded-2xl p-3">
            <h3 class="text-lg font-bold mb-2">Loan Summary</h3>
            <ul class="space-y-1 text-gray-700 text-sm">
                <li><span class="font-semibold">Total Principal:</span> Ksh <?= number_format($loan_summary['principal_total'],2) ?></li>
                <li><span class="font-semibold">Total Interest:</span> Ksh <?= number_format($loan_summary['interest_total'],2) ?></li>
                <li><span class="font-semibold">Total Amount:</span> Ksh <?= number_format($loan_summary['loan_total'],2) ?></li>
            </ul>
        </div>
        <div class="bg-white rounded-2xl p-3">
            <h3 class="text-lg font-bold mb-2">Fines Summary</h3>
            <ul class="space-y-1 text-gray-700 text-sm">
                <li><span class="font-semibold">Total Fines:</span> <?= $member_fines_summary['total_fines'] ?></li>
                <li><span class="font-semibold">Total Fine Amount:</span> Ksh <?= number_format($member_fines_summary['total_fine_amount'],2) ?></li>
                <li><span class="font-semibold">Total Paid:</span> Ksh <?= number_format($member_fines_summary['total_paid'],2) ?></li>
                <li><span class="font-semibold">Outstanding Balance:</span> Ksh <?= number_format($member_fines_summary['total_balance'],2) ?></li>
            </ul>
        </div>
    </div>

    <!-- Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 mt-4">
        <div class="bg-white rounded-2xl p-3">
            <h3 class="text-lg font-bold mb-2">Loan Distribution</h3>
            <canvas id="loanChart" style="max-height:250px;"></canvas>
        </div>
        <div class="bg-white rounded-2xl p-3">
            <h3 class="text-lg font-bold mb-2">Fines Distribution</h3>
            <canvas id="finesChart" style="max-height:250px;"></canvas>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-3 mt-4">
        <h3 class="text-lg font-bold mb-2">Total Contributions by Month</h3>
        <canvas id="contributionsChart" style="max-height:300px;"></canvas>
    </div>

    <!-- Footer -->
    <div class="mt-4 text-xs text-gray-600">
        Last updated on: <?= $current_date ?>
    </div>
</div>

<script>
const loanCtx = document.getElementById('loanChart');
new Chart(loanCtx, {
    type: 'pie',
    data: {
        labels: ['Active', 'Cleared', 'Defaulted', 'Pending', 'Rejected'],
        datasets: [{
            data: [<?= $active_loans ?>, <?= $cleared_loans ?>, <?= $defaulted_loans ?>, <?= $pending_loans ?>, <?= $rejected_loans ?>],
            backgroundColor: ['#facc15', '#16a34a', '#dc2626', '#6b7280', '#9ca3af'],
            borderColor: '#ffffff',
            borderWidth: 2
        }]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});

const finesCtx = document.getElementById('finesChart');
new Chart(finesCtx, {
    type: 'pie',
    data: {
        labels: ['Paid', 'Outstanding'],
        datasets: [{
            data: [<?= $member_fines_summary['total_paid'] ?>, <?= $member_fines_summary['total_balance'] ?>],
            backgroundColor: ['#16a34a', '#dc2626'],
            borderColor: '#ffffff',
            borderWidth: 2
        }]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});

const contributionsCtx = document.getElementById('contributionsChart');
new Chart(contributionsCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($contribution_months) ?>,
        datasets: [{
            label: 'Total Contributions (Ksh)',
            data: <?= json_encode($contribution_totals) ?>,
            backgroundColor: '#3b82f6'
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            x: { title: { display: true, text: 'Month (YYYY-MM)' } },
            y: { title: { display: true, text: 'Amount (Ksh)' }, beginAtZero: true }
        }
    }
});
</script>

</body>
</html>
