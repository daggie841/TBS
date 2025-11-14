<?php
require '../admin/config.php';
require '../admin/session_init.php';
require '../admin/helpers.php';
include 'sidebar.php';
require '../admin/role_check.php';


allow_roles(['super_admin ', 'manager']);
if (empty($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

$message = '';

// Fetch roles from admin_roles table
try {
    $stmt = $pdo->query("SELECT role_name FROM admin_roles ORDER BY role_name ASC");
    $roles = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    $roles = [];
    $message = "Failed to load roles.";
}

// Possible status options
$statuses = ['active', 'inactive', 'suspended'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['_csrf'] ?? '')) {
        $message = "Invalid request.";
    } else {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $role = $_POST['role'] ?? '';
        $status = $_POST['status'] ?? '';

        // Validation
        if (empty($username) || empty($email) || empty($password) || empty($confirm_password) || empty($role) || empty($status)) {
            $message = "All fields are required.";
        } elseif (!in_array($role, $roles)) {
            $message = "Invalid role selected.";
        } elseif (!in_array($status, $statuses)) {
            $message = "Invalid status selected.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "Invalid email.";
        } elseif ($password !== $confirm_password) {
            $message = "Passwords do not match.";
        } elseif (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) 
                  || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $message = "Password must be at least 8 characters with uppercase, lowercase, and number.";
        } else {
            // Check duplicate username/email
            $stmt = $pdo->prepare("SELECT id FROM admins WHERE username=:u OR email=:e LIMIT 1");
            $stmt->execute([':u'=>$username, ':e'=>$email]);
            if ($stmt->fetch()) {
                $message = "Username or email already exists.";
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO admins (username, email, password_hash, role, status) 
                                       VALUES (:u, :e, :p, :r, :s)");
                if ($stmt->execute([
                    ':u'=>$username,
                    ':e'=>$email,
                    ':p'=>$password_hash,
                    ':r'=>$role,
                    ':s'=>$status
                ])) {
                    $message = "New admin added successfully!";
                } else {
                    $message = "Failed to add new admin.";
                }
            }
        }
    }
}

$token = csrf_token();
?>

<!-- HTML Part -->
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-green-50 to-green-100 min-h-screen flex items-center justify-center">

<div class="w-full max-w-4xl bg-white rounded-2xl shadow-xl overflow-hidden border border-green-100">
    <div class="bg-green-600 text-white text-center py-4">
        <h2 class="text-2xl font-bold tracking-wide">Add New Admin</h2>
        <p class="text-sm opacity-90">Create a new administrator account below</p>
    </div>

    <div class="p-8">
      <?php if (!empty($message)): ?>
        <p class="w-full mb-4 p-3 bg-green-100 text-green-800 rounded-md border border-green-300 text-center font-medium">
          <?= e($message) ?>
        </p>
      <?php endif; ?>

      <form method="post" autocomplete="off" class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <input type="hidden" name="_csrf" value="<?= e($token) ?>">

        <div class="flex flex-col">
          <label class="text-sm font-semibold text-gray-700 mb-1">Username</label>
          <input type="text" name="username" placeholder="Enter username" required
                 class="border border-green-300 rounded-lg p-2 focus:ring-2 focus:ring-green-400 focus:outline-none">
        </div>

        <div class="flex flex-col">
          <label class="text-sm font-semibold text-gray-700 mb-1">Email</label>
          <input type="email" name="email" placeholder="Enter email" required
                 class="border border-green-300 rounded-lg p-2 focus:ring-2 focus:ring-green-400 focus:outline-none">
        </div>

        <div class="flex flex-col">
          <label class="text-sm font-semibold text-gray-700 mb-1">Password</label>
          <input type="password" name="password" id="password" placeholder="Enter password" required
                 class="border border-green-300 rounded-lg p-2 focus:ring-2 focus:ring-green-400 focus:outline-none">
        </div>

        <div class="flex flex-col">
          <label class="text-sm font-semibold text-gray-700 mb-1">Confirm Password</label>
          <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm password" required
                 class="border border-green-300 rounded-lg p-2 focus:ring-2 focus:ring-green-400 focus:outline-none">
        </div>

        <div class="flex flex-col">
          <label class="text-sm font-semibold text-gray-700 mb-1">Role</label>
          <select name="role" required
                  class="border border-green-300 rounded-lg p-2 focus:ring-2 focus:ring-green-400 focus:outline-none">
            <option value="">-- Select Role --</option>
            <?php foreach ($roles as $r): ?>
              <option value="<?= e($r) ?>"><?= e(ucfirst($r)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="flex flex-col">
          <label class="text-sm font-semibold text-gray-700 mb-1">Status</label>
          <select name="status" required
                  class="border border-green-300 rounded-lg p-2 focus:ring-2 focus:ring-green-400 focus:outline-none">
            <option value="">-- Select Status --</option>
            <?php foreach ($statuses as $s): ?>
              <option value="<?= e($s) ?>"><?= e(ucfirst($s)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-span-1 md:col-span-2 flex items-center justify-between mt-2">
          <label class="flex items-center space-x-2 text-green-700 cursor-pointer">
            <input type="checkbox" id="showPassword" class="rounded border-green-400">
            <span class="text-sm font-medium">Show Password</span>
          </label>
        </div>

        <div class="col-span-1 md:col-span-2 flex justify-center mt-4">
          <button type="submit"
                  class="bg-green-600 text-white font-semibold py-2 px-8 rounded-lg hover:bg-green-700 shadow-md hover:shadow-lg transition duration-300">
            Add Admin
          </button>
        </div>
      </form>
    </div>
</div>

<script>
document.getElementById('showPassword').addEventListener('change', function() {
  const pwd = document.getElementById('password');
  const cpwd = document.getElementById('confirm_password');
  pwd.type = cpwd.type = this.checked ? 'text' : 'password';
});
</script>

</body>
</html>
