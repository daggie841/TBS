<?php
session_start();
include '../config.php';
include 'user_sidebar.php';

if (!isset($_SESSION['member_no'])) {
    header("Location: login.php");
    exit();
}

$member_no = $_SESSION['member_no'];
$message = "";
$member = null;

// Fetch member info
$stmt = $conn->prepare("SELECT id, member_no, first_name, second_name, last_name, phone, email, join_date, status, photo 
                        FROM members WHERE member_no = ?");
$stmt->bind_param("s", $member_no);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();

$can_edit = ($member && strtolower($member['status']) === 'active');

// Update profile info + photo
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_member']) && $can_edit) {
    $id          = $_POST['id'];
    $first_name  = $_POST['first_name'];
    $second_name = $_POST['second_name'];
    $last_name   = $_POST['last_name'];
    $phone       = $_POST['phone'];
    $email       = $_POST['email'];
    $photo_name  = $member['photo']; // keep old photo by default

    // Handle photo upload if provided
    if (!empty($_FILES['photo']['name'])) {
        $upload_dir = "../photo/";
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        $file_tmp  = $_FILES['photo']['tmp_name'];
        $file_name = time() . "_" . basename($_FILES['photo']['name']);
        $target_path = $upload_dir . $file_name;

        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            if (move_uploaded_file($file_tmp, $target_path)) {
                $photo_name = $file_name;
            } else {
                $message = "⚠️ Failed to upload photo.";
            }
        } else {
            $message = "⚠️ Invalid image type. Allowed: JPG, PNG, GIF.";
        }
    }

    $update = $conn->prepare("UPDATE members 
                              SET first_name=?, second_name=?, last_name=?, phone=?, email=?, photo=? 
                              WHERE id=?");
    $update->bind_param("ssssssi", $first_name, $second_name, $last_name, $phone, $email, $photo_name, $id);

    if ($update->execute()) {
        $message = "✅ Profile updated successfully!";
        // reload member data
        $stmt = $conn->prepare("SELECT * FROM members WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $member = $stmt->get_result()->fetch_assoc();
    } else {
        $message = "❌ Error updating profile!";
    }
}

// Change password
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password']) && $can_edit) {
    $id = $_POST['id'];
    $new_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
    $updatePass = $conn->prepare("UPDATE members SET password=? WHERE id=?");
    $updatePass->bind_param("si", $new_password, $id);
    $message = $updatePass->execute() ? "✅ Password changed successfully!" : "❌ Error changing password!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My Profile</title>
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
<body class="bg-gray-50 min-h-screen flex items-center justify-center">
  <div class="bg-white p-6 rounded-xl shadow-md w-full max-w-6xl">
    <h2 class="text-2xl font-bold text-green-700 mb-3 text-center">My Profile</h2>

    <?php if ($message): ?>
      <div class="mb-4 p-3 rounded bg-green-100 text-green-700 text-sm text-center"><?= $message ?></div>
    <?php endif; ?>

    <?php if ($member): ?>
    <div class="grid grid-cols-2 gap-6">
      <!-- LEFT COLUMN -->
      <div class="text-sm">
        <h3 class="text-lg font-semibold text-gray-800 mb-2 border-b pb-1">Profile Details</h3>

        <div class="flex flex-col items-center mb-3">
          <?php if (!empty($member['photo'])): ?>
            <img src="../photo/<?= htmlspecialchars($member['photo']) ?>" alt="Profile Photo" class="w-32 h-32 rounded-full object-cover shadow mb-2">
          <?php else: ?>
            <img src="../photo/default.png" alt="Default Photo" class="w-32 h-32 rounded-full object-cover shadow mb-2">
          <?php endif; ?>
        </div>

        <p><strong>Member No:</strong> <?= $member['member_no'] ?></p>
        <p><strong>Name:</strong> <?= $member['first_name']." ".$member['second_name']." ".$member['last_name'] ?></p>
        <p><strong>Phone:</strong> <?= $member['phone'] ?></p>
        <p><strong>Email:</strong> <?= $member['email'] ?></p>
        <p><strong>Join Date:</strong> <?= $member['join_date'] ?></p>
        <p><strong>Status:</strong> <?= ucfirst($member['status']) ?></p>

        <?php if ($can_edit): ?>
        <div class="mt-4 flex gap-2">
          <button onclick="toggleEdit()" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 text-sm">Edit</button>
          <button onclick="togglePassword()" class="bg-yellow-600 text-white px-4 py-2 rounded hover:bg-yellow-700 text-sm">Change Password</button>
        </div>
        <?php else: ?>
        <div class="mt-4 p-2 bg-red-100 text-red-700 rounded text-sm">
          ⚠️ Account <strong><?= ucfirst($member['status']) ?></strong>. Editing disabled.
        </div>
        <?php endif; ?>
      </div>

      <!-- RIGHT COLUMN -->
      <div class="border-l pl-6">
        <!-- Edit Profile Form -->
        <form method="POST" id="editForm" enctype="multipart/form-data" class="hidden space-y-3">
          <input type="hidden" name="id" value="<?= $member['id'] ?>">
          <h3 class="text-lg font-semibold text-gray-800 mb-1">Edit Profile</h3>

          <div class="grid grid-cols-2 gap-3">
            <input type="text" name="first_name" placeholder="First Name" value="<?= $member['first_name'] ?>" class="p-2 border rounded w-full text-sm">
            <input type="text" name="second_name" placeholder="Second Name" value="<?= $member['second_name'] ?>" class="p-2 border rounded w-full text-sm">
            <input type="text" name="last_name" placeholder="Last Name" value="<?= $member['last_name'] ?>" class="p-2 border rounded w-full text-sm">
            <input type="text" name="phone" placeholder="Phone" value="<?= $member['phone'] ?>" class="p-2 border rounded w-full text-sm">
          </div>

          <input type="email" name="email" placeholder="Email" value="<?= $member['email'] ?>" class="p-2 border rounded w-full text-sm">

          <div>
            <label class="block text-sm">Profile Photo</label>
            <input type="file" name="photo" accept="image/*" class="p-2 border rounded w-full text-sm">
          </div>

          <button type="submit" name="update_member" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 text-sm">
            Save Changes
          </button>
        </form>

        <!-- Password Form -->
        <form method="POST" id="passwordForm" class="hidden mt-4 space-y-3">
          <input type="hidden" name="id" value="<?= $member['id'] ?>">
          <h3 class="text-lg font-semibold text-gray-800 mb-1">Change Password</h3>

          <input type="password" name="new_password" placeholder="Enter new password" required class="p-2 border rounded w-full text-sm">
          <button type="submit" name="change_password" class="bg-yellow-600 text-white px-4 py-2 rounded hover:bg-yellow-700 text-sm">
            Update Password
          </button>
        </form>
      </div>
    </div>
    <?php endif; ?>
  </div>
</body>
</html>
