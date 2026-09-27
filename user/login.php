<?php
session_start();
include '../config.php';

$message = "";

// Debug mode (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_no = trim($_POST['member_no'] ?? '');
    $password  = trim($_POST['password'] ?? '');

    // --- Prepared Statement ---
    $stmt = $conn->prepare("SELECT id, member_no, password FROM members WHERE member_no = ?");
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }
    $stmt->bind_param("s", $member_no);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $stmt->bind_result($id, $db_member_no, $db_password);
        $stmt->fetch();

        // Verify hashed password
        if (password_verify($password, $db_password)) {
            // Set session variables
            $_SESSION['member_id'] = $id;
            $_SESSION['member_no'] = $db_member_no;

            // Redirect to dashboard
            header("Location: user_dashboard.php");
            exit();
        } else {
            $message = "Invalid password.";
        }
    } else {
        $message = "Invalid member number.";
    }

    $stmt->close();
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User Login</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="flex items-center justify-center h-screen bg-gray-100">
  <div class="bg-white p-8 rounded-xl shadow-md w-96">
    <h2 class="text-2xl font-bold mb-6 text-center text-blue-700">User Login</h2>

    <?php if ($message): ?>
      <div class="bg-red-100 text-red-600 p-3 rounded mb-4 text-sm"><?= $message ?></div>
    <?php endif; ?>

    <form method="POST" class="space-y-4">
      <div>
        <label class="block text-sm mb-1">ID Number (Member No)</label>
        <input type="text" name="member_no" required 
               class="w-full p-2 border rounded focus:ring focus:ring-blue-300">
      </div>

      <div>
        <label class="block text-sm mb-1">Password</label>
        <input type="password" name="password" required 
               class="w-full p-2 border rounded focus:ring focus:ring-blue-300">
      </div>

      <button type="submit" 
              class="w-full bg-blue-700 text-white p-2 rounded hover:bg-blue-800">
        Login
      </button>
    </form>
  </div>
</body>
</html>
