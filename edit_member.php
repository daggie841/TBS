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

if (!isset($_GET['id'])) {
    die("❌ Member ID missing");
}
$id = intval($_GET['id']);

// Fetch member
$stmt = $conn->prepare("SELECT * FROM members WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();

if (!$member) {
    die("❌ Member not found");
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_no = $_POST['member_no'];
    $first_name = $_POST['first_name'];
    $second_name = $_POST['second_name'];
    $last_name = $_POST['last_name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $join_date = $_POST['join_date'];
    $status = $_POST['status'];

    $update = $conn->prepare("UPDATE members SET 
        member_no=?, first_name=?, second_name=?, last_name=?, 
        phone=?, email=?, join_date=?, status=? WHERE id=?");
    $update->bind_param("ssssssssi", 
        $member_no, $first_name, $second_name, $last_name, 
        $phone, $email, $join_date, $status, $id);

    if ($update->execute()) {
        header("Location: list_members.php?msg=updated");
        exit;
    } else {
        echo "❌ Error: " . $update->error;
    }
}
include 'sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Member</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="p-6"> <!-- clean white background -->
    <div class="max-w-3xl mx-auto shadow-md rounded-lg p-6 border">
        <h2 class="text-xl font-bold mb-6">✏️ Edit Member</h2>
        <form method="post" class="space-y-4">
            
            <!-- Member No -->
            <div>
                <label class="block font-medium mb-1">ID No</label>
                <input type="text" name="member_no" value="<?= htmlspecialchars($member['member_no']) ?>" 
                    required class="border rounded px-3 py-2 w-64">
            </div>

            <!-- Names in 3 columns -->
            <div class="grid grid-cols-3 gap-4">
                <div>
                    <label class="block font-medium mb-1">First Name</label>
                    <input type="text" name="first_name" value="<?= htmlspecialchars($member['first_name']) ?>" 
                        required class="border rounded px-3 py-2 w-full">
                </div>
                <div>
                    <label class="block font-medium mb-1">Second Name</label>
                    <input type="text" name="second_name" value="<?= htmlspecialchars($member['second_name']) ?>" 
                        class="border rounded px-3 py-2 w-full">
                </div>
                <div>
                    <label class="block font-medium mb-1">Last Name</label>
                    <input type="text" name="last_name" value="<?= htmlspecialchars($member['last_name']) ?>" 
                        required class="border rounded px-3 py-2 w-full">
                </div>
            </div>

            <!-- Contact in 2 columns -->
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block font-medium mb-1">Phone</label>
                    <input type="text" name="phone" value="<?= htmlspecialchars($member['phone']) ?>" 
                        class="border rounded px-3 py-2 w-full">
                </div>
                <div>
                    <label class="block font-medium mb-1">Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($member['email']) ?>" 
                        class="border rounded px-3 py-2 w-full">
                </div>
            </div>

            <!-- Join Date & Status side by side -->
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block font-medium mb-1">Join Date</label>
                    <input type="date" name="join_date" value="<?= htmlspecialchars($member['join_date']) ?>" 
                        required class="border rounded px-3 py-2 w-full">
                </div>
                <div>
                    <label class="block font-medium mb-1">Status</label>
                    <select name="status" class="border rounded px-3 py-2 w-full">
                        <option value="active" <?= $member['status']=='active'?'selected':'' ?>>Active</option>
                        <option value="inactive" <?= $member['status']=='inactive'?'selected':'' ?>>Inactive</option>
                         <option value="suspended" <?= $member['status']=='suspended'?'selected':'' ?>>suspended</option>
                    </select>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex justify-between mt-6">
                <a href="list_members.php" class="px-4 py-2">⬅ Back</a>
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">Update</button>
            </div>
        </form>
    </div>
</body>
</html>
