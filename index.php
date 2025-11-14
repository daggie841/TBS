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

include 'config.php';
include 'sidebar.php';

date_default_timezone_set("Africa/Nairobi");
$current_date = date("Y-m-d H:i:s");

// --- Fetch totals ---
$total_members = $conn->query("SELECT COUNT(*) AS total FROM members")->fetch_assoc()['total'] ?? 0;
$total_loans   = $conn->query("SELECT COUNT(*) AS total FROM loans")->fetch_assoc()['total'] ?? 0;

// Loan status breakdown
$active_loans    = $conn->query("SELECT COUNT(*) AS total FROM loans WHERE status='active'")->fetch_assoc()['total'] ?? 0;
$cleared_loans   = $conn->query("SELECT COUNT(*) AS total FROM loans WHERE status='cleared'")->fetch_assoc()['total'] ?? 0;
$defaulted_loans = $conn->query("SELECT COUNT(*) AS total FROM loans WHERE status='defaulted'")->fetch_assoc()['total'] ?? 0;
$pending_loans   = $conn->query("SELECT COUNT(*) AS total FROM loans WHERE status='pending'")->fetch_assoc()['total'] ?? 0;
$rejected_loans  = $conn->query("SELECT COUNT(*) AS total FROM loans WHERE status='rejected'")->fetch_assoc()['total'] ?? 0;

// Loan money summary
$loan_summary = $conn->query("SELECT SUM(IFNULL(principal,0)) AS principal_total,
                                     SUM(IFNULL(interest_amount,0)) AS interest_total,
                                     SUM(IFNULL(total_amount,0)) AS loan_total
                              FROM loans")->fetch_assoc();

// Fines summary
$member_fines_summary = $conn->query("SELECT COUNT(*) AS total_fines,
                                             SUM(IFNULL(fine_amount,0)) AS total_fine_amount,
                                             SUM(IFNULL(paid_amount,0)) AS total_paid,
                                             SUM(IFNULL(balance,0)) AS total_balance
                                      FROM fines")->fetch_assoc();
                                      // --- Total Contributions ---
$total_contributions_row = $conn->query("
      SELECT 
        COALESCE(SUM(savings),0) AS total_savings,
        COALESCE(SUM(others),0) AS total_others,
        (COALESCE(SUM(savings),0) + COALESCE(SUM(others),0)) AS total_contribution
    FROM member_balances
")->fetch_assoc();

$total_contributions = $total_contributions_row['total_contribution'] ?? 0;
$total_savings = $total_contributions_row['total_savings'] ?? 0;
$total_others  = $total_contributions_row['total_others'] ?? 0;

// Contributions summary
$contributions_query = $conn->query("SELECT DATE_FORMAT(contribution_date, '%Y-%m') AS cmonth, SUM(amount) AS total_amount
                                     FROM contributions GROUP BY cmonth ORDER BY cmonth ASC");
$contribution_months = [];
$contribution_totals = [];
$latest_month = "";
$latest_total = 0;
while ($row = $contributions_query->fetch_assoc()) {
    $contribution_months[] = $row['cmonth'];
    $contribution_totals[] = $row['total_amount'];
    $latest_month = $row['cmonth'];
    $latest_total = $row['total_amount'];
}
?>
<!-- HTML Dashboard here (your existing dashboard code) -->

<div class="p-3">
    <!-- Top Summary Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-8 gap-3 mb-6">
        <div class="bg-blue-600 text-white rounded-2shadow p-3">
            <h3 class="text-sm font-semibold">Total Members</h3>
            <p class="text-xl font-bold"><?= $total_members ?></p>
        </div>
        <div class="bg-green-600 text-white rounded-2shadow p-3">
            <h3 class="text-sm font-semibold">Total Loans</h3>
            <p class="text-font-bold"><?= $total_loans ?></p>
        </div>
        <div class="bg-yellow-500 text-white rounded-2shadow p-3">
            <h3 class="text-sm font-semibold">Active Loans</h3>
            <p class="text-font-bold"><?= $active_loans ?></p>
        </div>
        <div class="bg-gray-600 text-white rounded-2shadow p-3">
            <h3 class="text-sm font-semibold">Pending Loans</h3>
            <p class="text-font-bold"><?= $pending_loans ?></p>
        </div>
        <div class="bg-red-500 text-white rounded-2shadow p-3">
            <h3 class="text-sm font-semibold">Rejected Loans</h3>
            <p class="text-font-bold"><?= $rejected_loans ?></p>
        </div>
        <div class="bg-red-700 text-white rounded-2shadow p-3">
            <h3 class="text-sm font-semibold">Defaulted Loans</h3>
            <p class="text-font-bold"><?= $defaulted_loans ?></p>
        </div>
        <div class="bg-purple-600 text-white rounded-2shadow p-3">
            <h3 class="text-sm font-semibold">Unpaid Fines</h3>
            <p class="text-font-bold"><?= number_format($member_fines_summary['total_balance'],2) ?></p>
        </div>
        <div class="bg-pink-600 text-white rounded-2shadow p-3">
            <h3 class="text-sm font-semibold">Total Contributions</h3>
            <p class="text-font-bold"><?= number_format($total_contributions,2) ?></p>
        </div>
        <div class="bg-indigo-600 text-white rounded-2shadow p-3">
            <h3 class="text-sm font-semibold">Contributions (<?= $latest_month ?>)</h3>
            <p class="text-font-bold"><?= number_format($latest_total,2) ?></p>
        </div>
    </div>

    <!-- Loan & Fines Breakdown -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
        <!-- Loan Summary -->
        <div class="bg-white rounded-2shadow p-3">
            <h3 class="text-lg font-bold mb-2">Loan Summary</h3>
            <ul class="space-y-1 text-gray-700 text-sm">
                <li><span class="font-semibold">Total Principal:</span> Ksh <?= number_format($loan_summary['principal_total'],2) ?></li>
                <li><span class="font-semibold">Total Interest:</span> Ksh <?= number_format($loan_summary['interest_total'],2) ?></li>
                <li><span class="font-semibold">Total Amount:</span> Ksh <?= number_format($loan_summary['loan_total'],2) ?></li>
            </ul>
        </div>

        <!-- Fines Summary -->
        <div class="bg-white rounded-2shadow p-3">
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
        <!-- Loan Distribution Chart -->
        <div class="bg-white rounded-2shadow p-3">
            <h3 class="text-lg font-bold mb-2">Loan Distribution</h3>
            <canvas id="loanChart" style="max-height:250px;"></canvas>
        </div>

        <!-- Fines Distribution Chart -->
        <div class="bg-white rounded-2shadow p-3">
            <h3 class="text-lg font-bold mb-2">Fines Distribution</h3>
            <canvas id="finesChart" style="max-height:250px;"></canvas>
        </div>
    </div>

    <!-- Contributions Bar Graph -->
    <div class="bg-white rounded-2shadow p-3 mt-4">
        <h3 class="text-lg font-bold mb-2">Total Contributions by Month</h3>
        <canvas id="contributionsChart" style="max-height:300px;"></canvas>
    </div>

    <!-- Quick Links -->
    <div class="bg-white rounded-2shadow p-3 mt-4">
        <h3 class="text-lg font-bold mb-4">Quick Links</h3>
        <div class="flex flex-wrap gap-3 text-sm">
            <a href="list_members.php" class="green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">👥 Manage Members</a>
            <a href="list_loans.php" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">💰 Manage Loans</a>
            <a href="add_loan.php" class="bg-yellow-500 text-white px-4 py-2 rounded-lg hover:bg-yellow-600">➕ Add Loan</a>
            <a href="reports.php" class="bg-gray-700 text-white px-4 py-2 rounded-lg hover:bg-gray-800">📊 Reports</a>
            <a href="list_fines.php" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">⚖️ Manage Fines</a>
            <a href="list_contributions.php" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700">💵 Contributions</a>
            <a href="settings.php" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700">⚙️ Settings</a>
            <a href="notifications.php" class="bg-pink-600 text-white px-4 py-2 rounded-lg hover:bg-pink-700">🔔 Notifications</a>
        </div>
    </div>

    <!-- Footer -->
    <div class="mt-4 text-xs text-gray-600">
        Last updated on: <?= $current_date ?>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
