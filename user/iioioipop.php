<?php
require_once 'session.php';
include 'user_sidebar.php';
include '../admin/config.php';

ob_start(); // Prevent accidental whitespace before JSON

// --- Check login ---
if (!isset($_SESSION['member_no'])) {
    header("Location: login.php");
    exit();
}

$member_no = $_SESSION['member_no'];

// --- Fetch logged-in member info ---
$stmt = $pdo->prepare("SELECT id, CONCAT(first_name,' ',second_name,' ',last_name) AS full_name 
                       FROM members 
                       WHERE member_no=? AND status='active'");
$stmt->execute([$member_no]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$member) die("<div class='p-4 bg-red-100 text-red-700'>Your account is not active.</div>");
$member_id = $member['id'];

// --- Calculate available loan limit ---
$stmt = $pdo->prepare("SELECT IFNULL(SUM(amount),0) FROM contributions WHERE member_id=?");
$stmt->execute([$member_id]);
$total_contrib = $stmt->fetchColumn() ?? 0;

$max_loan = max(0, $total_contrib * 0.9);

$stmt = $pdo->prepare("SELECT IFNULL(SUM(principal),0) FROM loans WHERE member_id=? AND status='active'");
$stmt->execute([$member_id]);
$max_loan -= $stmt->fetchColumn() ?? 0;

// --- Fetch approved interest rates ---
$stmt = $pdo->query("SELECT * FROM interest_rates WHERE approval_status='approved' ORDER BY id ASC");
$rates = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Handle AJAX submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');

    $principal = floatval($_POST['principal']);
    $rate_id = intval($_POST['interest_rate_id']);
    $due_date = $_POST['due_date'] ?? null;
    $issue_date = date("Y-m-d");

    if (!isset($_POST['accept_terms'])) {
        echo json_encode(["status" => "error", "message" => "Please accept the Terms and Conditions."]);
        exit;
    }

    // Check pending loans
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE member_id=? AND status='pending'");
    $stmt->execute([$member_id]);
    if ($stmt->fetchColumn() >= 2) {
        echo json_encode(["status" => "error", "message" => "You already have pending loan requests."]);
        exit;
    }

    // Defaulted loans
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE member_id=? AND status='defaulted'");
    $stmt->execute([$member_id]);
    if ($stmt->fetchColumn() > 0) {
        echo json_encode(["status" => "error", "message" => "You have a defaulted loan."]);
        exit;
    }

    // Fetch interest rate
    $stmt = $pdo->prepare("SELECT rate FROM interest_rates WHERE id=?");
    $stmt->execute([$rate_id]);
    $interest_rate = $stmt->fetchColumn() ?? 10;

    if ($principal > $max_loan) {
        echo json_encode(["status" => "error", "message" => "Your loan limit is " . number_format($max_loan, 2)]);
        exit;
    }

    $interest_amount = $principal * ($interest_rate / 100);
    $total_amount = $principal + $interest_amount;
    $tmp_ref = "TMP" . uniqid();

    $stmt = $pdo->prepare("INSERT INTO loans 
        (loan_ref, member_id, principal, interest_rate, interest_amount, total_amount, issue_date, due_date, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
    $stmt->execute([$tmp_ref, $member_id, $principal, $interest_rate, $interest_amount, $total_amount, $issue_date, $due_date]);

    $loan_id = $pdo->lastInsertId();
    $final_ref = "LN" . date("Ym") . str_pad($loan_id, 4, "0", STR_PAD_LEFT);
    $pdo->prepare("UPDATE loans SET loan_ref=? WHERE id=?")->execute([$final_ref, $loan_id]);

    echo json_encode(["status" => "success", "message" => "✅ Loan request submitted successfully."]);
    exit;
}
?>

<!-- ======================= FRONTEND ======================= -->
<div class="p-6 md:ml-44 max-w-3xl">
    <h2 class="text-2xl font-bold text-gray-800 mb-4">💰 Request a Loan</h2>

    <div id="messageBox" class="mb-4"></div>

    <?php if (empty($rates)): ?>
        <div class="p-4 bg-yellow-100 text-yellow-800 rounded shadow">
            ⚠️ No approved interest rates available. Please contact admin.
        </div>
    <?php else: ?>

    <form id="loanForm" class="bg-white p-6 rounded-xl shadow-md border border-gray-200 grid grid-cols-1 md:grid-cols-2 gap-4">
        <input type="hidden" name="ajax" value="1">

        <!-- Member -->
        <div class="md:col-span-2">
            <label class="block text-sm font-semibold text-gray-700 mb-1">Member:</label>
            <input type="text" value="<?= htmlspecialchars($member['full_name']) ?>" readonly
                   class="w-full p-2 border border-gray-300 rounded bg-gray-100 focus:outline-none">
        </div>

        <!-- Principal -->
        <div>
            <label class="block text-sm font-semibold mb-1">Principal Amount:</label>
            <input type="number" name="principal" id="principal" step="0.01" required
                   class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-400">
            <p class="text-xs text-gray-600 mt-1">
                Available loan limit: <b><span id="loan_limit"><?= number_format($max_loan, 2) ?></span></b>
            </p>
        </div>

        <!-- Interest Rate -->
        <div>
            <label class="block text-sm font-semibold mb-1">Payment Term:</label>
            <select name="interest_rate_id" id="interest_rate_id" required
                    class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-400">
                <option value="">Select Term</option>
                <?php foreach ($rates as $r): 
                    preg_match('/\d+/', $r['name'], $match);
                    $days = $match[0] ?? 30; ?>
                    <option value="<?= $r['id'] ?>" data-days="<?= $days ?>" data-rate="<?= $r['rate'] ?>">
                        <?= htmlspecialchars($r['name']) ?> - <?= $r['rate'] ?>%
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Due Date -->
        <div>
            <label class="block text-sm font-semibold mb-1">Due Date:</label>
            <input type="text" id="due_date_display" readonly
                   class="w-full p-2 border rounded bg-gray-100">
            <input type="hidden" name="due_date" id="due_date_hidden">
        </div>

        <!-- Loan Preview -->
        <div class="md:col-span-2 p-4 bg-gray-50 rounded border">
            <h3 class="text-sm font-semibold text-gray-700 mb-2">📋 Loan Summary</h3>
            <div class="grid grid-cols-2 gap-y-1 text-sm text-gray-800">
                <p>Principal: <b><span id="preview_principal">0.00</span></b></p>
                <p>Interest: <b><span id="preview_interest">0.00</span></b></p>
                <p>Total Repayable: <b><span id="preview_total">0.00</span></b></p>
                <p>Interest Rate: <b><span id="preview_rate">0.00%</span></b></p>
            </div>
        </div>

        <!-- Terms -->
        <div class="md:col-span-2 mt-2">
            <label class="inline-flex items-center text-sm">
                <input type="checkbox" name="accept_terms" id="accept_terms" required class="mr-2">
                I agree to the 
                <a href="policy.php" target="_blank" class="text-blue-600 hover:underline">Terms & Conditions</a>
            </label>
        </div>

        <!-- Submit -->
        <div class="md:col-span-2 mt-3">
            <button type="submit" id="submitBtn"
                class="bg-blue-700 hover:bg-blue-800 text-white px-4 py-2 rounded w-full transition-all">
                Submit Loan Request
            </button>
        </div>
    </form>
    <?php endif; ?>
</div>

<!-- ======================= JAVASCRIPT ======================= -->
<script>
const maxLoan = parseFloat("<?= $max_loan ?>");

function updateLoanPreview() {
    const principal = parseFloat(document.getElementById("principal").value);
    const termSelect = document.getElementById("interest_rate_id");
    const selected = termSelect.selectedOptions[0];
    const rate = selected ? parseFloat(selected.dataset.rate) : 0;

    if (!isNaN(principal) && principal > 0) {
        const interest = principal * (rate / 100);
        const total = principal + interest;

        document.getElementById("preview_principal").innerText = principal.toFixed(2);
        document.getElementById("preview_interest").innerText = interest.toFixed(2);
        document.getElementById("preview_total").innerText = total.toFixed(2);
        document.getElementById("preview_rate").innerText = rate.toFixed(2) + "%";
    } else {
        ["preview_principal","preview_interest","preview_total"].forEach(id => document.getElementById(id).innerText = "0.00");
        document.getElementById("preview_rate").innerText = "0.00%";
    }
}

function updateDueDate() {
    const sel = document.getElementById("interest_rate_id");
    const opt = sel.selectedOptions[0];
    const days = opt ? parseInt(opt.dataset.days) : 0;
    if (days > 0) {
        const date = new Date();
        date.setDate(date.getDate() + days);
        const due = date.toISOString().split('T')[0];
        document.getElementById("due_date_display").value = due;
        document.getElementById("due_date_hidden").value = due;
    } else {
        document.getElementById("due_date_display").value = "";
        document.getElementById("due_date_hidden").value = "";
    }
    updateLoanPreview();
}

document.getElementById("principal").addEventListener("input", updateLoanPreview);
document.getElementById("interest_rate_id").addEventListener("change", updateDueDate);

document.getElementById("loanForm").addEventListener("submit", async function(e) {
    e.preventDefault();
    const msgBox = document.getElementById("messageBox");
    const btn = document.getElementById("submitBtn");
    const formData = new FormData(this);

    btn.disabled = true;
    btn.innerText = "Submitting...";

    try {
        const res = await fetch("", { method: "POST", body: formData });
        const result = await res.json();

        msgBox.innerHTML = `<div class="p-3 rounded text-white ${
            result.status === "success" ? "bg-green-600" : "bg-red-600"
        }">${result.message}</div>`;

        if (result.status === "success") {
            btn.innerText = "Submitted ✅";
            this.reset();
            updateLoanPreview();
            document.getElementById("due_date_display").value = "";
            setTimeout(() => msgBox.innerHTML = "", 4000);
        } else {
            btn.innerText = "Submit Loan Request";
        }
    } catch {
        msgBox.innerHTML = `<div class="p-3 bg-red-600 text-white rounded">⚠️ Network error. Try again.</div>`;
        btn.innerText = "Submit Loan Request";
    }

    btn.disabled = false;
});

updateDueDate();
</script>
