<?php
include 'config.php';

// Set timezone
date_default_timezone_set("Africa/Nairobi");

// Fetch daily contribution trends (last 30 days for better visibility)
$query = $conn->query("
    SELECT DATE(contribution_date) AS cday, SUM(amount) AS total_amount
    FROM contributions
    WHERE contribution_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY cday
    ORDER BY cday ASC
");

$days = [];
$amounts = [];
while ($row = $query->fetch_assoc()) {
    $days[] = $row['cday'];
    $amounts[] = $row['total_amount'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Contribution Trend (Line Graph)</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
body {
    font-family: Arial, sans-serif;
    background: #f9fafb;
    margin: 0;
    padding: 30px;
}
.container {
    max-width: 900px;
    margin: auto;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    padding: 25px;
}
h2 {
    text-align: center;
    color: #333;
    margin-bottom: 20px;
}
canvas {
    width: 100%;
    max-height: 400px;
}
</style>
</head>
<body>

<div class="container">
    <h2>Contribution Trend (Last 30 Days)</h2>
    <canvas id="trendChart"></canvas>
</div>

<script>
// ===== PHP → JS Data =====
const days = <?= json_encode($days) ?>;
const amounts = <?= json_encode($amounts) ?>;

// ===== Line Chart =====
const ctx = document.getElementById('trendChart');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: days,
        datasets: [{
            label: 'Contributions (Ksh)',
            data: amounts,
            borderColor: '#2563eb',
            backgroundColor: 'rgba(37,99,235,0.15)',
            fill: true,
            tension: 0.4, // smooth curve for ups/downs
            pointBackgroundColor: '#2563eb',
            pointBorderWidth: 2,
            pointRadius: 4
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom' },
            title: {
                display: true,
                text: 'Daily Ups and Downs in Contributions',
                color: '#111',
                font: { size: 14 }
            }
        },
        scales: {
            x: {
                title: { display: true, text: 'Date', color: '#333' },
                ticks: { color: '#555' }
            },
            y: {
                title: { display: true, text: 'Amount (Ksh)', color: '#333' },
                ticks: { color: '#555', beginAtZero: true }
            }
        }
    }
});
</script>

</body>
</html>
