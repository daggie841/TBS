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

$message = "";
$user = null;

// Search for user by member_no
if (isset($_POST['search_member'])) {
    $member_no = trim($_POST['search_member']);
    $sql = "SELECT id, member_no, first_name, second_name, last_name, phone, email, join_date, status 
            FROM members WHERE member_no = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $member_no);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
}

// Update user details
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_user'])) {
    $id          = $_POST['id'];
    $first_name  = $_POST['first_name'];
    $second_name = $_POST['second_name'];
    $last_name   = $_POST['last_name'];
    $phone       = $_POST['phone'];
    $email       = $_POST['email'];
    $status      = $_POST['status'];

    $update = $conn->prepare("UPDATE members 
                              SET first_name=?, second_name=?, last_name=?, phone=?, email=?, status=? 
                              WHERE id=?");
    $update->bind_param("ssssssi", $first_name, $second_name, $last_name, $phone, $email, $status, $id);

    if ($update->execute()) {
        $message = "✅ User profile updated successfully!";
        $stmt = $conn->prepare("SELECT id, member_no, first_name, second_name, last_name, phone, email, join_date, status FROM members WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
    } else {
        $message = "❌ Error updating profile!";
    }
}

// Change password (admin reset)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $id = $_POST['id'];
    $new_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);

    $updatePass = $conn->prepare("UPDATE members SET password=? WHERE id=?");
    $updatePass->bind_param("si", $new_password, $id);

    if ($updatePass->execute()) {
        $message = "✅ Password reset successfully!";
    } else {
        $message = "❌ Error resetting password!";
    }
}
include 'sidebar.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin - Manage User Profile</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    function toggleEdit() {
      document.getElementById("editForm").classList.toggle("hidden");
    }
    function togglePassword() {
      document.getElementById("passwordForm").classList.toggle("hidden");
    }
  </script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
  <div class="bg-white p-6 rounded-xl shadow-lg w-full max-w-3xl">
    <h2 class="text-2xl font-bold text-green-700 mb-4">Manage User Profile</h2>

    <?php if ($message): ?>
      <div class="mb-4 p-3 rounded bg-green-100 text-green-700 text-sm"><?= $message ?></div>
    <?php endif; ?>

    <!-- Search Form -->
    <form method="POST" class="flex mb-6 space-x-2">
      <input type="text" name="search_member" placeholder="Enter Member No" 
             class="flex-1 p-2 border rounded" required>
      <button type="submit" 
              class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
        Search
      </button>
    </form>

    <?php if ($user): ?>
      <!-- User Details -->
      <div class="space-y-2">
        <p><strong>Member No:</strong> <?= $user['member_no'] ?></p>
        <p><strong>Name:</strong> <?= $user['first_name'] . " " . $user['second_name'] . " " . $user['last_name'] ?></p>
        <p><strong>Phone:</strong> <?= $user['phone'] ?></p>
        <p><strong>Email:</strong> <?= $user['email'] ?></p>
        <p><strong>Join Date:</strong> <?= $user['join_date'] ?></p>
        <p><strong>Status:</strong> <?= ucfirst($user['status']) ?></p>
      </div>

      <!-- Buttons -->
      <div class="mt-4 space-x-2">
        <button onclick="toggleEdit()" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
          Edit Profile
        </button>
        <button onclick="togglePassword()" class="bg-yellow-600 text-white px-4 py-2 rounded hover:bg-yellow-700">
          Change Password
        </button>
      </div>

      <!-- Hidden Edit Form -->
      <form method="POST" id="editForm" class="hidden mt-6 space-y-4 border-t pt-4">
        <input type="hidden" name="id" value="<?= $user['id'] ?>">

        <div>
          <label class="block text-sm">First Name</label>
          <input type="text" name="first_name" value="<?= $user['first_name'] ?>" class="w-full p-2 border rounded">
        </div>
        <div>
          <label class="block text-sm">Second Name</label>
          <input type="text" name="second_name" value="<?= $user['second_name'] ?>" class="w-full p-2 border rounded">
        </div>
        <div>
          <label class="block text-sm">Last Name</label>
          <input type="text" name="last_name" value="<?= $user['last_name'] ?>" class="w-full p-2 border rounded">
        </div>
        <div>
          <label class="block text-sm">Phone</label>
          <input type="text" name="phone" value="<?= $user['phone'] ?>" class="w-full p-2 border rounded">
        </div>
        <div>
          <label class="block text-sm">Email</label>
          <input type="email" name="email" value="<?= $user['email'] ?>" class="w-full p-2 border rounded">
        </div>
        <div>
          <label class="block text-sm">Status</label>
          <select name="status" class="w-full p-2 border rounded">
            <option value="active" <?= $user['status']=="active" ? "selected" : "" ?>>Active</option>
            <option value="inactive" <?= $user['status']=="inactive" ? "selected" : "" ?>>Inactive</option>
          </select>
        </div>

        <button type="submit" name="update_user" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
          Save Changes
        </button>
      </form>

      <!-- Hidden Change Password Form -->
      <form method="POST" id="passwordForm" class="hidden mt-6 space-y-4 border-t pt-4">
        <input type="hidden" name="id" value="<?= $user['id'] ?>">

        <div>
          <label class="block text-sm">New Password</label>
          <input type="password" name="new_password" required class="w-full p-2 border rounded">
        </div>

        <button type="submit" name="change_password" class="bg-yellow-600 text-white px-4 py-2 rounded hover:bg-yellow-700">
          Reset Password
        </button>
      </form>
    <?php elseif ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['search_member'])): ?>
      <div class="bg-red-100 text-red-600 p-3 rounded">❌ No user found with that Member No.</div>
    <?php endif; ?>
  </div>
</body>
</html>
