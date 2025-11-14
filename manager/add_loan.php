<?php
require '../admin/session_init.php';
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

if (empty($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = time();
}

require '../admin/config.php'; // should define $pdo (PDO connection)

// --- Fetch members with their contributions ---
$membersQuery = "
    SELECT m.id, CONCAT(m.first_name, ' ', m.second_name, ' ', m.last_name) AS full_name,
           IFNULL(SUM(c.amount), 0) AS total_contributions
    FROM members m
    LEFT JOIN contributions c ON m.id = c.member_id
    WHERE m.status = 'active'
    GROUP BY m.id
    ORDER BY m.first_name ASC
";
$members = $pdo->query($membersQuery)->fetchAll(PDO::FETCH_ASSOC);

// --- Fetch interest rate options ---
$rates = $pdo->query("SELECT * FROM interest_rates ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

// --- Handle AJAX submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');

    $member_id = intval($_POST['member_id']);
    $principal = floatval($_POST['principal']);
    $issue_date = $_POST['issue_date'];
    $due_date = $_POST['due_date'];
    $selected_rate_id = intval($_POST['interest_rate_id']);

    // Get selected interest rate
    $rate_stmt = $pdo->prepare("SELECT rate, name FROM interest_rates WHERE id = ?");
    $rate_stmt->execute([$selected_rate_id]);
    $rate_data = $rate_stmt->fetch(PDO::FETCH_ASSOC);
    $interest_rate = $rate_data['rate'] ?? 10;

    // Check defaulted loans
    $stmt = $pdo->prepare("SELECT COUNT(*) AS defaults FROM loans WHERE member_id = ? AND status = 'defaulted'");
    $stmt->execute([$member_id]);
    $defaults = $stmt->fetchColumn();

    if ($defaults > 0) {
        echo json_encode(["status" => "error", "message" => "This member has a defaulted loan and is not eligible for a new loan."]);
        exit;
    }

    // Get contributions
    $stmt = $pdo->prepare("SELECT IFNULL(SUM(amount),0) AS total FROM contributions WHERE member_id = ?");
    $stmt->execute([$member_id]);
    $total_contributions = $stmt->fetchColumn();

    $max_loan = $total_contributions * 0.9;
    if ($principal > $max_loan) {
        echo json_encode(["status" => "error", "message" => "Loan limit exceeded. Maximum allowed: " . number_format($max_loan, 2)]);
        exit;
    }

    // Calculate values
    $interest_amount = $principal * ($interest_rate / 100);
    $total_amount = $principal + $interest_amount;

    // Insert loan
    $temp_ref = "TMP" . uniqid();
    $insert = $pdo->prepare("
        INSERT INTO loans 
        (loan_ref, member_id, principal, interest_rate, interest_amount, total_amount, issue_date, due_date, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')
    ");
    $insert->execute([$temp_ref, $member_id, $principal, $interest_rate, $interest_amount, $total_amount, $issue_date, $due_date]);
    $loan_id = $pdo->lastInsertId();

    // Generate loan ref
    $loan_ref = "LN" . date('Ym', strtotime($issue_date)) . str_pad($loan_id, 4, "0", STR_PAD_LEFT);
    $update = $pdo->prepare("UPDATE loans SET loan_ref = ? WHERE id = ?");
    $update->execute([$loan_ref, $loan_id]);

    echo json_encode(["status" => "success", "message" => "Loan added successfully!"]);
    exit;
}

include 'sidebar.php';
?>

<div class="p-6 md:ml-30 max-w-3xl">
    <h2 class="text-2xl font-bold mb-4 text-gray-800 text-center">Add New Loan</h2>

    <div id="alertBox" class="hidden mb-4 p-3 rounded text-sm font-medium"></div>

    <form id="loanForm" class="bg-white p-5 rounded-xl shadow-md grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-semibold mb-1">Member:</label>
            <select name="member_id" class="w-full p-2 border border-gray-300 rounded text-sm focus:ring focus:ring-green-300" required>
                <option value="">Select Member</option>
                <?php foreach ($members as $m): ?>
                    <option value="<?= $m['id'] ?>">
                        <?= htmlspecialchars($m['full_name']) ?> 
                        (Ksh <?= number_format($m['total_contributions'], 2) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="block text-sm font-semibold mb-1">Principal Amount (Ksh):</label>
            <input type="number" step="0.01" name="principal" id="principal" class="w-full p-2 border border-gray-300 rounded text-sm focus:ring focus:ring-green-300" required>
        </div>

        <div>
            <label class="block text-sm font-semibold mb-1">Issue Date:</label>
            <input type="date" name="issue_date" id="issue_date" class="w-full p-2 border border-gray-300 rounded text-sm focus:ring focus:ring-green-300" required>
        </div>

        <div>
            <label class="block text-sm font-semibold mb-1">Interest Term:</label>
            <select name="interest_rate_id" id="interest_rate_id" class="w-full p-2 border border-gray-300 rounded text-sm focus:ring focus:ring-green-300" required>
                <option value="">Select Term</option>
                <?php foreach ($rates as $r):
                    preg_match('/\d+/', $r['name'], $match);
                    $days = $match[0] ?? 30;
                ?>
                    <option value="<?= $r['id'] ?>" data-days="<?= $days ?>" data-rate="<?= $r['rate'] ?>">
                        <?= htmlspecialchars($r['name']) ?> - <?= number_format($r['rate'], 2) ?>%
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="block text-sm font-semibold mb-1">Due Date:</label>
            <input type="date" name="due_date" id="due_date" class="w-full p-2 border border-gray-300 rounded text-sm bg-gray-100" readonly required>
        </div>

        <div>
            <label class="block text-sm font-semibold mb-1">Interest Rate (%):</label>
            <input type="text" id="show_rate" class="w-full p-2 border border-gray-300 rounded text-sm bg-gray-100" readonly>
        </div>

        <div>
            <label class="block text-sm font-semibold mb-1">Interest Amount (Ksh):</label>
            <input type="text" id="show_interest" class="w-full p-2 border border-gray-300 rounded text-sm bg-gray-100" readonly>
        </div>

        <div>
            <label class="block text-sm font-semibold mb-1">Total Amount (Ksh):</label>
            <input type="text" id="show_total" class="w-full p-2 border border-gray-300 rounded text-sm bg-gray-100" readonly>
        </div>

        <div class="md:col-span-2">
            <button type="submit" class="w-full bg-green-700 text-white font-semibold py-2 rounded-lg hover:bg-green-800 transition">
                Submit Loan
            </button>
        </div>
    </form>
</div>

<script>
function updateDueDate() {
    const issueDate = document.getElementById('issue_date').value;
    const selectedOption = document.getElementById('interest_rate_id').selectedOptions[0];
    const dueInput = document.getElementById('due_date');
    const days = selectedOption ? parseInt(selectedOption.dataset.days) : 0;

    if (issueDate && days) {
        const issue = new Date(issueDate);
        issue.setDate(issue.getDate() + days);
        dueInput.value = issue.toISOString().split('T')[0];
    } else {
        dueInput.value = '';
    }
}

function updateCalculations() {
    const principal = parseFloat(document.getElementById('principal').value) || 0;
    const selectedOption = document.getElementById('interest_rate_id').selectedOptions[0];
    const rate = selectedOption ? parseFloat(selectedOption.dataset.rate) : 0;

    const interest = principal * (rate / 100);
    const total = principal + interest;

    document.getElementById('show_rate').value = rate.toFixed(2);
    document.getElementById('show_interest').value = interest.toFixed(2);
    document.getElementById('show_total').value = total.toFixed(2);
}

document.getElementById('issue_date').addEventListener('change', updateDueDate);
document.getElementById('interest_rate_id').addEventListener('change', () => {
    updateDueDate();
    updateCalculations();
});
document.getElementById('principal').addEventListener('input', updateCalculations);

document.getElementById('loanForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    formData.append('ajax', '1');

    const alertBox = document.getElementById('alertBox');
    alertBox.classList.remove('hidden', 'bg-green-100', 'bg-red-100', 'text-green-700', 'text-red-700');
    alertBox.textContent = 'Submitting...';
    alertBox.classList.add('bg-yellow-100', 'text-yellow-700');

    const res = await fetch('', { method: 'POST', body: formData });
    const data = await res.json();

    alertBox.classList.remove('bg-yellow-100', 'text-yellow-700');

    if (data.status === 'success') {
        alertBox.classList.add('bg-green-100', 'text-green-700');
        alertBox.textContent = data.message;
        document.getElementById('loanForm').reset();
        document.getElementById('due_date').value = '';
        document.getElementById('show_rate').value = '';
        document.getElementById('show_interest').value = '';
        document.getElementById('show_total').value = '';
    } else {
        alertBox.classList.add('bg-red-100', 'text-red-700');
        alertBox.textContent = data.message;
    }

    setTimeout(() => alertBox.classList.add('hidden'), 5000);
});
</script>
