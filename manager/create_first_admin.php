<?php
require '../admin/config.php';
require '../admin/helpers.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Basic validation
    if (empty($username) || empty($email) || empty($password)) {
        $message = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email address.";
    } elseif (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) 
        || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $message = "Password must be at least 8 characters and include uppercase, lowercase, and a number.";
    } else {
        // Check if admin exists
        $stmt = $pdo->prepare("SELECT id FROM admins LIMIT 1");
        $stmt->execute();
        if ($stmt->fetch()) {
            $message = "An admin already exists. Use login instead.";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO admins (username, email, password_hash) VALUES (:u,:e,:p)");
            if ($stmt->execute([':u'=>$username, ':e'=>$email, ':p'=>$password_hash])) {
                $message = "First admin created successfully! You can now log in.";
            } else {
                $message = "Failed to create admin.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Create First Admin</title>
</head>
<body>
<h2>Create First Admin</h2>

<?php if (!empty($message)) echo '<p>' . e($message) . '</p>'; ?>

<form method="post" autocomplete="off">
    <label>Username: <input type="text" name="username" required></label><br>
    <label>Email: <input type="email" name="email" required></label><br>
    <label>Password: <input type="password" name="password" required></label><br>
    <button type="submit">Create Admin</button>
</form>
</body>
</html>
