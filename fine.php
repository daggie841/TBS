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
$today = date("Y-m-d");

// --- 1. Update overdue loans to defaulted ---
$conn->query("
    UPDATE loans 
    SET status = 'defaulted' 
    WHERE due_date < '$today' 
    AND status != 'cleared'
");

// --- 2. Process automatic fines for overdue loans ---
$repayments = $conn->query("
    SELECT r.id AS repayment_id, r.loan_id, r.member_id, l.total_amount, l.due_date
    FROM loan_repayments r
    JOIN loans l ON l.id = r.loan_id
    WHERE l.status = 'defaulted'
")->fetch_all(MYSQLI_ASSOC);

foreach ($repayments as $repayment) {
    $due_date = new DateTime($repayment['due_date']);
    $now = new DateTime($today);
    $days_overdue = $due_date->diff($now)->days;
    $periods = floor($days_overdue / 30); // every 30 days overdue = new fine

    if ($periods <= 0) continue;

    $existing_fines = $conn->query("
        SELECT COUNT(*) AS count FROM fines 
        WHERE loan_id = {$repayment['loan_id']}
    ")->fetch_assoc()['count'];

    for ($i = $existing_fines + 1; $i <= $periods; $i++) {
        $fine_amount = $repayment['total_amount'] * 0.05; // 5% fine
        $paid_amount = 0;
        $balance = $fine_amount;

        $conn->query("
            INSERT INTO fines (member_id, loan_id, fine_amount, paid_amount, balance, reason, fine_date, status)
            VALUES (
                {$repayment['member_id']},
                {$repayment['loan_id']},
                $fine_amount,
                $paid_amount,
                $balance,
                'Loan defaulted - Period $i',
                '$today',
                'unpaid'
            )
        ");
    }
}

// --- 3. Admin manual fine creation ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['manual_fine'])) {
    $member_id = intval($_POST['member_id']);
    $loan_id = intval($_POST['loan_id'] ?? 0);
    $amount = floatval($_POST['amount']);
    $reason = $conn->real_escape_string($_POST['reason']);
    $fine_date = $_POST['fine_date'] ?? $today;

    $paid_amount = 0;
    $balance = $amount;

    $conn->query("
        INSERT INTO fines (member_id, loan_id, fine_amount, paid_amount, balance, reason, fine_date, status)
        VALUES ($member_id, $loan_id, $amount, $paid_amount, $balance, '$reason', '$fine_date', 'unpaid')
    ");

    echo "<div class='max-w-lg mx-auto bg-green-100 text-green-800 p-3 rounded mt-4'>
            Fine successfully added!
          </div>";
}

// --- 4. Return loans JSON if requested via AJAX ---
if (isset($_GET['action']) && $_GET['action'] === 'get_loans' && isset($_GET['member_id'])) {
    $member_id = intval($_GET['member_id']);
    $loans = [];
    if ($member_id > 0) {
        $result = $conn->query("SELECT id, status FROM loans WHERE member_id = $member_id AND status IN ('defaulted', 'active')");
        while ($row = $result->fetch_assoc()) $loans[] = $row;
    }
    header('Content-Type: application/json');
    echo json_encode($loans);
    exit;
}
?>

<!-- --- Admin Fine Form ---> 
<script src="https://cdn.tailwindcss.com"></script>
<div class="max-w-lg mx-auto bg-white p-6 rounded-lg shadow-md mt-6">
    <h2 class="text-2xl font-bold mb-4 text-gray-700">Create Manual Fine</h2>
    <form method="POST" class="space-y-4">
        <input type="hidden" name="manual_fine" value="1">

        <!-- Member -->
        <div>
            <label class="block text-gray-600 font-medium mb-1">Member:</label>
            <select id="memberSelect" name="member_id" required
                    class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-400">
                <option value="">-- Select Member --</option>
                <?php
                $members = $conn->query("SELECT id, CONCAT(first_name,' ',second_name,' ',last_name) AS name FROM members");
                while ($m = $members->fetch_assoc()) {
                    echo "<option value='{$m['id']}'>{$m['name']}</option>";
                }
                ?>
            </select>
        </div>

        <!-- Loan -->
        <div>
            <label class="block text-gray-600 font-medium mb-1">Loan (optional):</label>
            <select id="loanSelect" name="loan_id"
                    class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-400">
                <option value="">-- No Loan / Select Loan --</option>
            </select>
        </div>

        <!-- Amount -->
        <div>
            <label class="block text-gray-600 font-medium mb-1">Fine Amount:</label>
            <input type="number" name="amount" step="0.01" required
                   class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-400">
        </div>

        <!-- Reason -->
        <div>
            <label class="block text-gray-600 font-medium mb-1">Reason:</label>
            <input type="text" name="reason" required
                   class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-400">
        </div>

        <!-- Date -->
        <div>
            <label class="block text-gray-600 font-medium mb-1">Fine Date:</label>
            <input type="date" name="fine_date" value="<?= $today ?>"
                   class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-400">
        </div>

        <!-- Submit -->
        <div>
            <button type="submit"
                    class="w-full bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-4 rounded transition-colors">
                Create Fine
            </button>
        </div>
    </form>
</div>

<!-- --- JavaScript to load loans dynamically ---> 
<script>
document.getElementById('memberSelect').addEventListener('change', function() {
    const memberId = this.value;
    const loanSelect = document.getElementById('loanSelect');
    loanSelect.innerHTML = '<option value="">-- No Loan / Select Loan --</option>';
    if (!memberId) return;

    fetch(`?action=get_loans&member_id=${memberId}`)
        .then(res => res.json())
        .then(data => {
            if (data.length === 0) {
                const opt = document.createElement('option');
                opt.value = '';
                opt.textContent = 'No loans available';
                loanSelect.appendChild(opt);
            } else {
                data.forEach(loan => {
                    const opt = document.createElement('option');
                    opt.value = loan.id;
                    opt.textContent = `Loan #${loan.id} - ${loan.status}`;
                    loanSelect.appendChild(opt);
                });
            }
        })
        .catch(err => console.error(err));
});
</script>
