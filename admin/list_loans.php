<?php
require 'session_init.php';
require 'config.php';
include 'sidebar.php';
require 'role_check.php';


allow_roles(['super_admin', 'auditor']);
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

if (empty($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = time();
}

date_default_timezone_set("Africa/Nairobi");
$today = date("Y-m-d");

// ✅ Update overdue loans to defaulted
$update_stmt = $pdo->prepare("
    UPDATE loans 
    SET status = 'defaulted' 
    WHERE due_date < :today 
    AND status != 'cleared'
");
$update_stmt->execute([':today' => $today]);

// --- Filter by status ---
$status_filter = $_GET['status'] ?? '';
$allowed_statuses = ['active','cleared','defaulted','pending','rejected'];
$where_status = "";
$params = [];

if ($status_filter && in_array($status_filter, $allowed_statuses)) {
    $where_status = " AND l.status = :status";
    $params[':status'] = $status_filter;
}

// --- Pagination ---
$per_page = 20;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $per_page;

// --- Total count ---
$count_sql = "
    SELECT COUNT(*) AS total
    FROM loans l
    JOIN members m ON l.member_id = m.id
    WHERE 1=1 $where_status
";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_loans_count = $count_stmt->fetchColumn();

// --- Fetch current page loans ---
$sql = "
    SELECT l.id, CONCAT(m.first_name,' ',m.second_name,' ',m.last_name) AS member_name,
           l.principal, l.interest_rate, l.interest_amount, l.total_amount,
           l.issue_date, l.due_date, l.status
    FROM loans l
    JOIN members m ON l.member_id = m.id
    WHERE 1=1 $where_status
    ORDER BY l.issue_date DESC
    LIMIT :limit OFFSET :offset
";
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Totals ---
$totals = ['principal'=>0,'interest_amount'=>0,'total_amount'=>0];
$status_totals = ['active'=>0,'cleared'=>0,'defaulted'=>0];

foreach ($result as $loan) {
    if (!in_array($loan['status'], ['pending','rejected'])) {
        $totals['principal'] += $loan['principal'];
        $totals['interest_amount'] += $loan['interest_amount'];
        $totals['total_amount'] += $loan['total_amount'];
        if (isset($status_totals[$loan['status']])) {
            $status_totals[$loan['status']] += $loan['total_amount'];
        }
    }
}

$current_date = date("Y-m-d H:i:s");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Loans Report</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
@media print {
    body * { visibility: hidden; }
    #printArea, #printArea * { visibility: visible; }
    #printArea { position: absolute; left: 0; top: 0; width: 100%; }
    .no-print { display: none !important; }
}
table td, table th { padding: 4px 6px; font-size: 12px; }
</style>
<script>
function printDiv() { window.print(); }
</script>
</head>
<body class="bg-gray-100">
<div class="p-4 md:ml-50">
    <div class="flex justify-between items-center mb-2 no-print">
        <h2 class="text-xl font-bold">Loans Report</h2>
        <button onclick="printDiv()" class="bg-green-700 text-white px-3 py-1 rounded">Print</button>
    </div>

    <div id="printArea">
        <div class="text-center mb-4">
            <img src="images/logo.png" alt="Logo" class="mx-auto h-16 w-auto mb-1">
            <h1 class="text-xl font-bold uppercase">Loans Report</h1>
            <p class="text-xs text-gray-600">Generated on: <?= $current_date ?></p>
        </div>

        <!-- Status Filter -->
        <form method="GET" class="mb-2 flex gap-2 items-center no-print">
            <label for="status" class="font-semibold text-sm">Filter by Status:</label>
            <select name="status" id="status" class="border px-2 py-1 rounded text-sm">
                <option value="">All</option>
                <?php foreach ($allowed_statuses as $status): ?>
                    <option value="<?= $status ?>" <?= $status_filter==$status?'selected':'' ?>><?= ucfirst($status) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="bg-green-700 text-white px-3 py-1 rounded text-sm">Filter</button>
        </form>

        <div class="overflow-x-auto bg-white shadow rounded-lg mb-2">
            <table class="min-w-full border border-gray-200 text-sm">
                <thead class="bg-green-700 text-white text-xs">
                    <tr>
                        <th class="px-2 py-1 border">#</th>
                        <th class="px-2 py-1 border">Member</th>
                        <th class="px-2 py-1 border">Principal</th>
                        <th class="px-2 py-1 border">Interest %</th>
                        <th class="px-2 py-1 border">Interest Amt</th>
                        <th class="px-2 py-1 border">Total Loan</th>
                        <th class="px-2 py-1 border">Issue Date</th>
                        <th class="px-2 py-1 border">Due Date</th>
                        <th class="px-2 py-1 border">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result): ?>
                        <?php foreach($result as $index => $loan): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-2 py-1 border"><?= $offset + $index + 1 ?></td>
                                <td class="px-2 py-1 border"><?= htmlspecialchars($loan['member_name']) ?></td>
                                <td class="px-2 py-1 border text-right"><?= number_format($loan['principal'],2) ?></td>
                                <td class="px-2 py-1 border text-center"><?= htmlspecialchars($loan['interest_rate']) ?>%</td>
                                <td class="px-2 py-1 border text-right"><?= number_format($loan['interest_amount'],2) ?></td>
                                <td class="px-2 py-1 border font-semibold text-blue-700 text-right"><?= number_format($loan['total_amount'],2) ?></td>
                                <td class="px-2 py-1 border text-center"><?= htmlspecialchars($loan['issue_date']) ?></td>
                                <td class="px-2 py-1 border text-center"><?= htmlspecialchars($loan['due_date']) ?></td>
                                <td class="px-2 py-1 border text-center">
                                    <?php 
                                        $status_colors = [
                                            'cleared'=>'text-green-700',
                                            'defaulted'=>'text-red-700',
                                            'active'=>'text-blue-700',
                                            'pending'=>'text-gray-600',
                                            'rejected'=>'text-orange-600'
                                        ];
                                        $color = $status_colors[$loan['status']] ?? 'text-black';
                                        echo "<span class='{$color} font-semibold'>".ucfirst($loan['status'])."</span>";
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="bg-gray-200 font-bold text-xs">
                            <td colspan="2" class="px-2 py-1 border text-right">Totals:</td>
                            <td class="px-2 py-1 border text-right"><?= number_format($totals['principal'],2) ?></td>
                            <td class="px-2 py-1 border">-</td>
                            <td class="px-2 py-1 border text-right"><?= number_format($totals['interest_amount'],2) ?></td>
                            <td class="px-2 py-1 border text-blue-700 text-right"><?= number_format($totals['total_amount'],2) ?></td>
                            <td colspan="4" class="px-2 py-1 border text-right">
                                Calculated on: <?= $current_date ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="px-2 py-2 text-center text-gray-500">No loans found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php
        $total_pages = ceil($total_loans_count / $per_page);
        if ($total_pages > 1):
        ?>
        <div class="flex justify-center gap-2 mt-2 no-print">
            <?php for($p=1;$p<=$total_pages;$p++): ?>
                <a href="?status=<?= $status_filter ?>&page=<?= $p ?>" 
                   class="px-2 py-1 border rounded <?= $p==$page?'bg-green-700 text-white':'bg-white text-black' ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>

        <div class="print-footer mt-2 text-center">
            <img src="images/logo.png" alt="Logo" style="height:40px; width:auto; display:block; margin:0 auto 4px;">
            <div style="font-weight:600;">Report Summary</div>
            <div style="font-size:10px;color:#555;">Printed on: <?= $current_date ?></div>
        </div>
    </div>

    <div class="bg-white p-4 shadow rounded-lg no-print mt-2">
        <canvas id="loanStatusChart" height="100"></canvas>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('loanStatusChart').getContext('2d');
const loanStatusChart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: ['Active', 'Cleared', 'Defaulted'],
        datasets: [{
            label: 'Total Amount by Status',
            data: [
                <?= $status_totals['active'] ?>,
                <?= $status_totals['cleared'] ?>,
                <?= $status_totals['defaulted'] ?>
            ],
            backgroundColor: [
                'rgba(59,130,246,0.7)',
                'rgba(34,197,94,0.7)',
                'rgba(220,38,38,0.7)'
            ],
            borderColor: [
                'rgba(59,130,246,1)',
                'rgba(34,197,94,1)',
                'rgba(220,38,38,1)'
            ],
            borderWidth: 1
        }]
    },
    options: {
        responsive:true,
        scales: {
            y: { beginAtZero: true }
        }
    }
});
</script>
</body>
</html>
