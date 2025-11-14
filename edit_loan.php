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
// --- Check loan ID ---
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: list_loans.php");
    exit;
}
$loan_id = intval($_GET['id']);

// --- Fetch loan details ---
$stmt = $conn->prepare("
    SELECT l.*, CONCAT(m.first_name,' ',m.second_name,' ',m.last_name) AS member_name
    FROM loans l
    JOIN members m ON l.member_id = m.id
    WHERE l.id = ?
");
$stmt->bind_param("i", $loan_id);
$stmt->execute();
$loan = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$loan) {
    header("Location: list_loans.php");
    exit;
}

// --- Determine if loan is read-only ---
$readonly = in_array($loan['status'], ['cleared', 'rejected']);

// --- Fetch interest rates / terms ---
$rates_result = $conn->query("SELECT * FROM interest_rates ORDER BY id ASC");
$interest_rates = [];
while ($row = $rates_result->fetch_assoc()) {
    $interest_rates[] = $row;
}

// --- Handle update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($readonly) {
        die("This loan cannot be edited because it is cleared or rejected.");
    }

    $principal = floatval($_POST['principal']);
    $interest_rate = floatval($_POST['interest_rate']); // from hidden input
    $issue_date = $_POST['issue_date'];
    $term_days = intval($_POST['term_days']);

    // Calculate due date dynamically
    $due_date = date('Y-m-d', strtotime($issue_date . " +{$term_days} days"));

    // Recalculate interest and total
    $interest_amount = $principal * ($interest_rate / 100);
    $total_amount = $principal + $interest_amount;

    $stmt = $conn->prepare("UPDATE loans 
        SET principal=?, interest_rate=?, interest_amount=?, total_amount=?, issue_date=?, due_date=? 
        WHERE id=?");
    $stmt->bind_param("dddsssi", $principal, $interest_rate, $interest_amount, $total_amount, $issue_date, $due_date, $loan_id);
    $stmt->execute();
    $stmt->close();

    header("Location: list_loans.php");
    exit;
}
include 'sidebar.php';
?>

<div class="p-4 md:ml-50 max-w-3xl">
    <h2 class="text-xl font-bold mb-4">Edit Loan - <?= htmlspecialchars($loan['member_name']) ?></h2>

    <form method="POST" class="bg-white p-4 rounded shadow-md grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Principal -->
        <div>
            <label class="block text-sm font-semibold mb-1">Principal Amount:</label>
            <input type="number" step="0.01" id="principal" name="principal" 
                   value="<?= htmlspecialchars($loan['principal']) ?>" 
                   class="w-full p-2 border rounded text-sm" 
                   <?= $readonly ? 'readonly' : '' ?> required>
        </div>

        <!-- Issue Date -->
        <div>
            <label class="block text-sm font-semibold mb-1">Issue Date:</label>
            <input type="date" id="issue_date" name="issue_date" 
                   value="<?= htmlspecialchars($loan['issue_date']) ?>" 
                   class="w-full p-2 border rounded text-sm" 
                   <?= $readonly ? 'readonly' : '' ?> required>
        </div>

        <!-- Term Days Dropdown -->
        <div>
            <label class="block text-sm font-semibold mb-1">Term:</label>
            <select id="term_days" name="term_days" class="w-full p-2 border rounded text-sm" 
                    <?= $readonly ? 'disabled' : '' ?> required>
                <?php 
                $selected_term = 0;
                foreach ($interest_rates as $rate): 
                    $selected = ($selected_term == $rate['rate']) ? 'selected' : '';
                ?>
                    <option value="<?= $rate['rate'] ?>" data-rate="<?= $rate['rate_value'] ?? $rate['rate'] ?>" <?= $selected ?>>
                        <?= htmlspecialchars($rate['name']) ?> (<?= $rate['rate'] ?> days)
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="text-xs text-gray-500 mt-1">Select how many days the member has to repay the loan. Interest rate is applied automatically.</p>
        </div>

        <!-- Due Date -->
        <div>
            <label class="block text-sm font-semibold mb-1">Due Date:</label>
            <input type="date" id="due_date" name="due_date" 
                   value="<?= htmlspecialchars($loan['due_date']) ?>" 
                   class="w-full p-2 border rounded text-sm bg-gray-100 cursor-not-allowed" readonly>
        </div>

        <!-- Interest Amount -->
        <div>
            <label class="block text-sm font-semibold mb-1">Interest Amount:</label>
            <input type="text" id="interest_amount" class="w-full p-2 border rounded text-sm bg-gray-100" readonly>
        </div>

        <!-- Total Amount -->
        <div>
            <label class="block text-sm font-semibold mb-1">Total Amount:</label>
            <input type="text" id="total_amount" class="w-full p-2 border rounded text-sm bg-gray-100" readonly>
        </div>

        <!-- Hidden input for interest rate -->
        <input type="hidden" id="interest_rate" name="interest_rate" value="<?= htmlspecialchars($loan['interest_rate']) ?>">

        <!-- Submit -->
        <?php if (!$readonly): ?>
        <div class="md:col-span-2">
            <button type="submit" class="bg-green-700 text-white px-4 py-2 rounded text-sm hover:bg-green-800 w-full">
                Update Loan
            </button>
        </div>
        <?php endif; ?>
    </form>
</div>

<script>
// Function to update due date
function updateDueDate() {
    const issueDate = document.getElementById('issue_date').value;
    const termDays = parseInt(document.getElementById('term_days').value);

    if(issueDate && !isNaN(termDays)) {
        const date = new Date(issueDate);
        date.setDate(date.getDate() + termDays);
        const yyyy = date.getFullYear();
        const mm = String(date.getMonth() + 1).padStart(2, '0');
        const dd = String(date.getDate()).padStart(2, '0');
        document.getElementById('due_date').value = `${yyyy}-${mm}-${dd}`;
    }
}

// Function to update interest and total amount
function updateAmounts() {
    const principal = parseFloat(document.getElementById('principal').value) || 0;
    const termSelect = document.getElementById('term_days');
    const selectedOption = termSelect.options[termSelect.selectedIndex];
    const interestRate = parseFloat(selectedOption.getAttribute('data-rate')) || 0;

    document.getElementById('interest_rate').value = interestRate; // update hidden input
    const interestAmount = principal * (interestRate / 100);
    const totalAmount = principal + interestAmount;

    document.getElementById('interest_amount').value = interestAmount.toFixed(2);
    document.getElementById('total_amount').value = totalAmount.toFixed(2);
}

// Attach event listeners only if form is editable
if (!<?= $readonly ? 'true' : 'false' ?>) {
    document.getElementById('issue_date').addEventListener('change', updateDueDate);
    document.getElementById('term_days').addEventListener('change', () => { updateDueDate(); updateAmounts(); });
    document.getElementById('principal').addEventListener('input', updateAmounts);
    updateDueDate();
    updateAmounts();
}
</script>
