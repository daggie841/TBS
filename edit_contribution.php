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

if(!isset($_GET['id'])){
    header("Location: list_contributions.php");
    exit;
}

$id = intval($_GET['id']);

// Fetch the contribution
$stmt = $conn->prepare("SELECT * FROM contributions WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$contribution = $result->fetch_assoc();
$stmt->close();

// Fetch members
$members = $conn->query("
    SELECT id, CONCAT(first_name, ' ', second_name, ' ', last_name) AS full_name 
    FROM members 
    ORDER BY first_name ASC
")->fetch_all(MYSQLI_ASSOC);

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_id = intval($_POST['member_id']);
    $amount = floatval($_POST['amount']);
    $type = htmlspecialchars($_POST['type']);
    $remarks = htmlspecialchars($_POST['remarks']);
    $contribution_date = $_POST['contribution_date'];

    $stmt = $conn->prepare("UPDATE contributions SET member_id=?, amount=?, contribution_date=?, type=?, remarks=? WHERE id=?");
    $stmt->bind_param("idsssi", $member_id, $amount, $contribution_date, $type, $remarks, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: list_contributions.php");
    exit;
}
include 'sidebar.php';
?>

<div class="p-5 md:ml-50">
    <h2 class="text-2xl font-bold mb-6">Edit Contribution</h2>
    <form method="POST" class="bg-white p-6 rounded shadow-md space-y-4 max-w-3xl">
        <!-- Row: Member | Amount | Type -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Member -->
            <div>
                <label class="block mb-1 font-semibold">Member:</label>
                <select name="member_id" class="w-full p-2 border rounded" required>
                    <option value="">Select Member</option>
                    <?php foreach($members as $member): ?>
                        <option value="<?= $member['id'] ?>" <?= $member['id'] == $contribution['member_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($member['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Amount -->
            <div>
                <label class="block mb-1 font-semibold">Amount:</label>
                <input type="number" step="0.01" name="amount" class="w-full p-2 border rounded" value="<?= $contribution['amount'] ?>" required>
            </div>

           <!-- Contribution Type -->
            <div>
                <label class="block mb-1 font-semibold">Contribution Type:</label>
                <select name="type" class="w-full p-2 border rounded" required>
                    <?php 
                    $types = [
                        'Savings' => 'Savings',
                        'Fine'    => 'Fine',
                        'Others'  => 'Others'
                    ];
                    foreach($types as $value => $label): ?>
                        <option value="<?= $value ?>" <?= ($contribution['type'] ?? '') === $value ? 'selected' : '' ?>>
                            <?= $label ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

        <!-- Date -->
        <div>
            <label class="block mb-1 font-semibold">Date:</label>
            <input type="date" name="contribution_date" class="w-full p-2 border rounded" value="<?= $contribution['contribution_date'] ?>" required>
        </div>

        <!-- Remarks -->
        <div>
            <label class="block mb-1 font-semibold">Remarks:</label>
            <textarea name="remarks" class="w-full p-2 border rounded"><?= htmlspecialchars($contribution['remarks']) ?></textarea>
        </div>

        <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 w-full">Update Contribution</button>
    </form>
</div>
