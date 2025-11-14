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

// --- Fetch members with their contributions ---
$members = $conn->query("
    SELECT m.id, CONCAT(m.first_name,' ',m.second_name,' ',m.last_name) AS full_name,
           IFNULL(SUM(c.amount),0) AS total_contributions
    FROM members m
    LEFT JOIN contributions c ON m.id = c.member_id
    WHERE m.status = 'active'
    GROUP BY m.id
    ORDER BY m.first_name ASC
")->fetch_all(MYSQLI_ASSOC);

// --- Fetch interest rate options ---
$rates = $conn->query("SELECT * FROM interest_rates WHERE approval_status = 'approved' ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);


// --- Handle AJAX submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');

    $member_id = intval($_POST['member_id']);
    $principal = floatval($_POST['principal']);
    $issue_date = $_POST['issue_date'];
    $due_date = $_POST['due_date'];
    $selected_rate_id = intval($_POST['interest_rate_id']);

    // Get selected interest rate
    $rate_row = $conn->prepare("SELECT rate, name FROM interest_rates WHERE id=?");
    $rate_row->bind_param("i", $selected_rate_id);
    $rate_row->execute();
    $rate_data = $rate_row->get_result()->fetch_assoc();
    $interest_rate = $rate_data['rate'] ?? 10;
    $rate_row->close();

    // Check defaulted loans
    $stmt = $conn->prepare("SELECT COUNT(*) AS defaults FROM loans WHERE member_id=? AND status='defaulted'");
    $stmt->bind_param("i", $member_id);
    $stmt->execute();
    $defaults = $stmt->get_result()->fetch_assoc()['defaults'];
    $stmt->close();

    if ($defaults > 0) {
        echo json_encode(["status" => "error", "message" => "This member has a defaulted loan and is not eligible for a new loan."]);
        exit;
    }

    // Get contributions
    $stmt = $conn->prepare("SELECT IFNULL(SUM(amount),0) AS total FROM contributions WHERE member_id=?");
    $stmt->bind_param("i", $member_id);
    $stmt->execute();
    $total_contributions = $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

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
    $stmt = $conn->prepare("INSERT INTO loans 
        (loan_ref, member_id, principal, interest_rate, interest_amount, total_amount, issue_date, due_date, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')");
    $stmt->bind_param("sidddsss", $temp_ref, $member_id, $principal, $interest_rate, $interest_amount, $total_amount, $issue_date, $due_date);
    $stmt->execute();
    $loan_id = $stmt->insert_id;
    $stmt->close();

    // Generate loan ref
    $loan_ref = "LN" . date('Ym', strtotime($issue_date)) . str_pad($loan_id, 4, "0", STR_PAD_LEFT);
    $stmt = $conn->prepare("UPDATE loans SET loan_ref=? WHERE id=?");
    $stmt->bind_param("si", $loan_ref, $loan_id);
    $stmt->execute();
    $stmt->close();

    echo json_encode(["status" => "success", "message" => "Loan added successfully!"]);
    exit;
}

include 'sidebar.php';
?>

<div class="p-6 md:ml-30 max-w-3xl">
    <h2 class="text-2xl font-bold mb-4 text-gray-800 text-center">Add New Loan</h2>

    <!-- Feedback Alert -->
    <div id="alertBox" class="hidden mb-4 p-3 rounded text-sm font-medium"></div>

    <form id="loanForm" class="bg-white p-5 rounded-xl shadow-md grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Member -->
        <div>
            <label class="block text-sm font-semibold mb-1">Member:</label>
            <select name="member_id" class="w-full p-2 border border-gray-300 rounded text-sm focus:ring focus:ring-green-300" required>
                <option value="">Select Member</option>
                <?php foreach($members as $m): ?>
                    <option value="<?= $m['id'] ?>">
                        <?= htmlspecialchars($m['full_name']) ?> 
                        (Ksh <?= number_format($m['total_contributions'],2) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Principal -->
        <div>
            <label class="block text-sm font-semibold mb-1">Principal Amount (Ksh):</label>
            <input type="number" step="0.01" name="principal" id="principal" class="w-full p-2 border border-gray-300 rounded text-sm focus:ring focus:ring-green-300" required>
        </div>

        <!-- Issue Date -->
        <div>
            <label class="block text-sm font-semibold mb-1">Issue Date:</label>
            <input type="date" name="issue_date" id="issue_date" class="w-full p-2 border border-gray-300 rounded text-sm focus:ring focus:ring-green-300" required>
        </div>

        <!-- Interest Rate -->
        <div>
            <label class="block text-sm font-semibold mb-1">Interest Term:</label>
            <select name="interest_rate_id" id="interest_rate_id" class="w-full p-2 border border-gray-300 rounded text-sm focus:ring focus:ring-green-300" required>
                <option value="">Select Term</option>
                <?php foreach($rates as $r):
                    preg_match('/\d+/', $r['name'], $match);
                    $days = $match[0] ?? 30;
                ?>
                    <option value="<?= $r['id'] ?>" data-days="<?= $days ?>" data-rate="<?= $r['rate'] ?>">
                        <?= htmlspecialchars($r['name']) ?> - <?= number_format($r['rate'],2) ?>%
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Due Date -->
        <div>
            <label class="block text-sm font-semibold mb-1">Due Date:</label>
            <input type="date" name="due_date" id="due_date" class="w-full p-2 border border-gray-300 rounded text-sm bg-gray-100" readonly required>
        </div>

        <!-- Calculated values -->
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

        <!-- Submit -->
        <div class="md:col-span-2">
            <button type="submit" class="w-full bg-green-700 text-white font-semibold py-2 rounded-lg hover:bg-green-800 transition">
                Submit Loan
            </button>
        </div>
    </form>
</div>

<script>
// Auto calculate due date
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

// Auto calculate interest & total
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

// AJAX submit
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

    // Auto-hide after 5s
    setTimeout(() => alertBox.classList.add('hidden'), 5000);
});
</script>
