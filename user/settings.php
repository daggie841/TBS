<?php
session_start();
include '../config.php';
require '../admin/helpers.php';

if (!isset($_SESSION['member_id'], $_SESSION['member_no'])) {
    header("Location: login.php");
    exit();
}

$member_id   = $_SESSION['member_id'];
$message     = "";
$error       = "";

function reload_member($conn, $member_id) {
    $stmt = $conn->prepare("SELECT id, member_no, first_name, second_name, last_name, phone, email, join_date, status, photo
                            FROM members WHERE id = ?");
    $stmt->bind_param("i", $member_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

$member = reload_member($conn, $member_id);
$can_edit = $member && strtolower($member['status']) === 'active';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $can_edit) {
    if (!verify_csrf_token($_POST['_csrf'] ?? '')) {
        $error = "Invalid request. Please try again.";
    } elseif (isset($_POST['update_contact'])) {
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($phone === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Enter a valid phone number and email address.";
        } else {
            $update = $conn->prepare("UPDATE members SET phone = ?, email = ? WHERE id = ?");
            $update->bind_param("ssi", $phone, $email, $member_id);
            $message = $update->execute()
                ? "✅ Contact details updated successfully!"
                : "❌ Error updating contact details.";
            $update->close();
        }

    } elseif (isset($_POST['update_password'])) {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $stmt = $conn->prepare("SELECT password FROM members WHERE id = ?");
        $stmt->bind_param("i", $member_id);
        $stmt->execute();
        $hash = $stmt->get_result()->fetch_assoc()['password'] ?? '';
        $stmt->close();

        if (!password_verify($current, $hash)) {
            $error = "Your current password is incorrect.";
        } elseif (strlen($new) < 6) {
            $error = "New password must be at least 6 characters.";
        } elseif ($new !== $confirm) {
            $error = "New password and confirmation do not match.";
        } else {
            $update = $conn->prepare("UPDATE members SET password = ? WHERE id = ?");
            $new_hash = password_hash($new, PASSWORD_DEFAULT);
            $update->bind_param("si", $new_hash, $member_id);
            if ($update->execute()) {
                session_regenerate_id(true);
                $message = "✅ Password changed successfully!";
            } else {
                $error = "❌ Error changing password.";
            }
            $update->close();
        }
    }

    $member = reload_member($conn, $member_id);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && !$can_edit) {
    $error = "Your account is " . ucfirst($member['status'] ?? 'inactive') . ". Settings cannot be changed.";
}

$token = csrf_token();
$status_class = [
    'active'    => 'bg-green-100 text-green-700',
    'inactive'  => 'bg-gray-100 text-gray-700',
    'suspended' => 'bg-red-100 text-red-700',
][strtolower($member['status'] ?? '')] ?? 'bg-gray-100 text-gray-700';

include 'user_sidebar.php';
?>

<div class="space-y-6">

  <div>
    <h1 class="text-2xl font-bold text-blue-700">Settings</h1>
    <p class="text-sm text-gray-500 mt-1">Manage your account details, contact information and password.</p>
  </div>

  <?php if ($error): ?>
    <div class="bg-red-100 text-red-700 p-3 rounded-lg text-sm"><?= e($error) ?></div>
  <?php endif; ?>

  <?php if ($message): ?>
    <div class="bg-green-100 text-green-700 p-3 rounded-lg text-sm"><?= e($message) ?></div>
  <?php endif; ?>

  <?php if (!$can_edit): ?>
    <div class="bg-yellow-100 text-yellow-800 p-3 rounded-lg text-sm">
      ⚠️ Your account is <strong><?= e(ucfirst($member['status'] ?? 'inactive')) ?></strong>. Settings are read-only — contact an administrator.
    </div>
  <?php endif; ?>

  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    <!-- Account summary -->
    <div class="bg-white p-6 rounded-xl shadow-md">
      <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Account</h2>
      <dl class="text-sm space-y-3">
        <div class="flex justify-between">
          <dt class="text-gray-500">Member No</dt>
          <dd class="font-semibold text-gray-800"><?= e($member['member_no']) ?></dd>
        </div>
        <div class="flex justify-between">
          <dt class="text-gray-500">Name</dt>
          <dd class="text-gray-800 text-right"><?= e(trim($member['first_name'] . ' ' . $member['second_name'] . ' ' . $member['last_name'])) ?></dd>
        </div>
        <div class="flex justify-between">
          <dt class="text-gray-500">Joined</dt>
          <dd class="text-gray-800"><?= e(date('d M Y', strtotime($member['join_date']))) ?></dd>
        </div>
        <div class="flex justify-between items-center">
          <dt class="text-gray-500">Status</dt>
          <dd><span class="px-3 py-1 rounded-full text-xs font-semibold <?= $status_class ?>"><?= e(ucfirst($member['status'])) ?></span></dd>
        </div>
      </dl>
      <a href="profile.php" class="inline-block mt-5 text-sm text-blue-700 hover:underline">View full profile &rarr;</a>
    </div>

    <!-- Contact details -->
    <div class="bg-white p-6 rounded-xl shadow-md">
      <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Contact Details</h2>
      <form method="POST" class="space-y-3">
        <input type="hidden" name="_csrf" value="<?= e($token) ?>">
        <div>
          <label class="block text-sm text-gray-600 mb-1">Phone</label>
          <input type="text" name="phone" value="<?= e($member['phone']) ?>" required
                 class="w-full p-2 border rounded focus:ring focus:ring-blue-300 <?= $can_edit ? '' : 'bg-gray-100 cursor-not-allowed' ?>"
                 <?= $can_edit ? '' : 'disabled' ?>>
        </div>
        <div>
          <label class="block text-sm text-gray-600 mb-1">Email</label>
          <input type="email" name="email" value="<?= e($member['email']) ?>" required
                 class="w-full p-2 border rounded focus:ring focus:ring-blue-300 <?= $can_edit ? '' : 'bg-gray-100 cursor-not-allowed' ?>"
                 <?= $can_edit ? '' : 'disabled' ?>>
        </div>
        <button type="submit" name="update_contact" <?= $can_edit ? '' : 'disabled' ?>
                class="w-full bg-blue-700 text-white py-2 rounded hover:bg-blue-800 disabled:bg-gray-400 disabled:cursor-not-allowed">
          Save Contact Details
        </button>
      </form>
    </div>

    <!-- Password -->
    <div class="bg-white p-6 rounded-xl shadow-md">
      <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Change Password</h2>
      <form method="POST" class="space-y-3">
        <input type="hidden" name="_csrf" value="<?= e($token) ?>">
        <div>
          <label class="block text-sm text-gray-600 mb-1">Current Password</label>
          <input type="password" name="current_password" required
                 class="w-full p-2 border rounded focus:ring focus:ring-blue-300 <?= $can_edit ? '' : 'bg-gray-100 cursor-not-allowed' ?>"
                 <?= $can_edit ? '' : 'disabled' ?>>
        </div>
        <div>
          <label class="block text-sm text-gray-600 mb-1">New Password</label>
          <input type="password" name="new_password" minlength="6" required
                 class="w-full p-2 border rounded focus:ring focus:ring-blue-300 <?= $can_edit ? '' : 'bg-gray-100 cursor-not-allowed' ?>"
                 <?= $can_edit ? '' : 'disabled' ?>>
          <p class="text-xs text-gray-500 mt-1">Minimum 6 characters.</p>
        </div>
        <div>
          <label class="block text-sm text-gray-600 mb-1">Confirm New Password</label>
          <input type="password" name="confirm_password" minlength="6" required
                 class="w-full p-2 border rounded focus:ring focus:ring-blue-300 <?= $can_edit ? '' : 'bg-gray-100 cursor-not-allowed' ?>"
                 <?= $can_edit ? '' : 'disabled' ?>>
        </div>
        <button type="submit" name="update_password" <?= $can_edit ? '' : 'disabled' ?>
                class="w-full bg-green-600 text-white py-2 rounded hover:bg-green-700 disabled:bg-gray-400 disabled:cursor-not-allowed">
          Update Password
        </button>
      </form>
    </div>

    <!-- Security & help -->
    <div class="bg-white p-6 rounded-xl shadow-md flex flex-col">
      <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Security</h2>
      <ul class="text-sm text-gray-600 space-y-2 list-disc pl-5">
        <li>Use a password you do not use on any other site.</li>
        <li>Sign out on shared or public devices.</li>
        <li>Contact an administrator if you suspect unauthorised access.</li>
      </ul>
      <div class="mt-auto pt-5 flex flex-col gap-2">
        <a href="policy.php" class="text-center text-sm bg-gray-700 text-white py-2 rounded hover:bg-gray-800">Loan Policy</a>
        <a href="logout.php" class="text-center text-sm border border-red-300 text-red-600 py-2 rounded hover:bg-red-50">Sign Out</a>
      </div>
    </div>

  </div>
</div>
