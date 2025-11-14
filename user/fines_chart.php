<?php
require_once 'session.php';
include '../admin/config.php';


checkUserSession();
$user = getUserInfo($pdo);

$member_id = $_SESSION['member_id'] ?? 0;
if ($member_id == 0) {
    die("Unauthorized access. Please log in.");
}

date_default_timezone_set("Africa/Nairobi");

// ======= FETCH FINE DATA =======
$stmt = $pdo->prepare("
    SELECT fine_date, fine_amount, paid_amount
    FROM fines
    WHERE member_id = ?
    ORDER BY fine_date ASC
");
$stmt->execute([$member_id]);
$fine_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

$fine_labels = [];
$fine_amounts = [];
$paid_fines = [];

foreach ($fine_data as $row) {
    $fine_labels[] = date("M d", strtotime($row['fine_date']));
    $fine_amounts[] = (float)$row['fine_amount'];
    $paid_fines[] = (float)($row['paid_amount'] ?? 0);
}

// ======= FETCH LOAN DATA =======
$stmt = $pdo->prepare("
    SELECT issue_date, total_amount, payment
    FROM loans
    WHERE member_id = ?
    ORDER BY issue_date ASC
");
$stmt->execute([$member_id]);
$loan_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

$loan_labels = [];
$total_amounts = [];
$loan_paid = [];

foreach ($loan_data as $row) {
    $loan_labels[] = date("M d", strtotime($row['issue_date']));
    $total_amounts[] = (float)$row['total_amount'];
    $loan_paid[] = (float)($row['payment'] ?? 0);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Fine & Loan Line Charts</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-6">
    <!-- Fine Line Chart -->
    <div class="bg-white rounded-2xl shadow p-4">
        <h3 class="text-lg font-bold mb-2 text-center text-gray-700">Fines Overview</h3>
        <canvas id="fineLineChart" height="160"></canvas>
    </div>

    <!-- Loan Line Chart -->
    <div class="bg-white rounded-2xl shadow p-4">
        <h3 class="text-lg font-bold mb-2 text-center text-gray-700">Loans Overview</h3>
        <canvas id="loanLineChart" height="160"></canvas>
    </div>
</div>

<script>
// ======== FINE CHART ==========
const fineCtx = document.getElementById('fineLineChart').getContext('2d');
new Chart(fineCtx, {
    type: 'line',
    data: {
        labels: ['Total Fine', 'Paid Fine', 'Outstanding'],
        datasets: [{
            label: 'Fine Performance',
            data: [
                <?= $member_fines_summary['total_fine_amount'] ?>,
                <?= $member_fines_summary['total_paid'] ?>,
                <?= $member_fines_summary['total_balance'] ?>
            ],
            borderColor: 'orange',
            backgroundColor: 'orange',
            borderWidth: 2,
            pointBackgroundColor: 'yellow',
            pointBorderColor: 'orange',
            pointRadius: 5,
            fill: false,
            tension: 0
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            title: { display: true, text: 'Fine Report', font: { size: 14 } }
        },
        scales: {
            y: { beginAtZero: true, title: { display: true, text: 'Amount (Ksh)' } },
            x: { grid: { color: '#ddd' } }
        }
    }
});

// ======== LOAN CHART ==========
const loanCtx = document.getElementById('loanLineChart').getContext('2d');
new Chart(loanCtx, {
    type: 'line',
    data: {
        labels: ['Total Loan', 'Paid Loan', 'Remaining Loan'],
        datasets: [{
            label: 'Loan Performance',
            data: [
                <?= $total_loan ?>,
                <?= $total_paid ?>,
                <?= $remaining_loan ?>
            ],
            borderColor: '#3b82f6',
            backgroundColor: '#3b82f6',
            borderWidth: 2,
            pointBackgroundColor: 'lightblue',
            pointBorderColor: '#3b82f6',
            pointRadius: 5,
            fill: false,
            tension: 0
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            title: { display: true, text: 'Loan Report', font: { size: 14 } }
        },
        scales: {
            y: { beginAtZero: true, title: { display: true, text: 'Amount (Ksh)' } },
            x: { grid: { color: '#ddd' } }
        }
    }
});
</script>
