<?php
require 'config.php';
require 'session_init.php';
require 'helpers.php';

$nonce = base64_encode(random_bytes(8));
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-$nonce' https://cdn.tailwindcss.com; style-src 'self' 'unsafe-inline';");

$error = '';
$locked = false;
$unlockTime = 0;

define('LOCK_DURATION', 20); // 20 seconds lock
define('MAX_ATTEMPTS', 5);   // Lock after 5 failed attempts

if (!isset($_SESSION['lock_start'])) {
    $_SESSION['lock_start'] = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['_csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid request.');
    }

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Random delay to reduce brute-force speed
    usleep(random_int(100000, 300000));

    // ✅ Fetch admin along with role_name
    $stmt = $pdo->prepare("
        SELECT a.id, a.username, a.password_hash, a.login_attempts, a.is_active, r.role_name
        FROM admins a
        LEFT JOIN admin_roles r ON a.role = r.id
        WHERE a.username = :u
        LIMIT 1
    ");
    $stmt->execute([':u' => $username]);
    $admin = $stmt->fetch();

    $hash = $admin['password_hash'] ?? password_hash('invalid_password', PASSWORD_DEFAULT);

    // --- Handle lock logic ---
    if ($admin && $admin['login_attempts'] >= MAX_ATTEMPTS) {
        if (time() - $_SESSION['lock_start'] < LOCK_DURATION) {
            $locked = true;
            $unlockTime = $_SESSION['lock_start'] + LOCK_DURATION;
        } else {
            reset_login_attempts($pdo, $username);
            $_SESSION['lock_start'] = 0;
        }
    }

    // --- Verify password and status ---
    $isValid = $admin && $admin['is_active'] && password_verify($password, $hash);

    if ($locked) {
        $error = "Too many login attempts. Please wait.";
    } elseif ($isValid) {
        reset_login_attempts($pdo, $username);
        session_regenerate_id(true);

        // ✅ Set session variables for role-based access
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['username'] = $admin['username'];
        $_SESSION['role'] = $admin['role_name']; // store the role name
        $_SESSION['logged_in_at'] = time();
        unset($_SESSION['lock_start']);

        // Update last login time
        $stmt = $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id=:id");
        $stmt->execute([':id' => $admin['id']]);

        // ✅ Redirect based on role_name
        $role = strtolower(trim($admin['role_name'] ?? ''));

        switch ($role) {
            case 'super_admin':
                header("Location: ../index.php");
                break;
            case 'auditor':
                header("Location: auditor.php");
                break;
            case 'manager':
                header("Location: ../manager/manager.php");
                break;
            case 'account_officer':
                header("Location: /admin/account_officer.php");
                break;
            default:
                header("Location: /admin/index.php"); // fallback
        }
        exit;

    } else {
        if ($admin) {
            increment_login_attempt($pdo, null, $username);
            if ($admin['login_attempts'] + 1 >= MAX_ATTEMPTS) {
                $_SESSION['lock_start'] = time();
                $locked = true;
                $unlockTime = $_SESSION['lock_start'] + LOCK_DURATION;
            }
        }
        $error = "Invalid username or password.";
    }

    // --- Log attempt ---
    $stmtLog = $pdo->prepare("INSERT INTO login_audit (username, ip_address, attempt_time, success) VALUES (:u, :ip, NOW(), :s)");
    $stmtLog->execute([
        ':u' => $username,
        ':ip' => $_SERVER['REMOTE_ADDR'],
        ':s' => $isValid ? 1 : 0
    ]);
}

$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login</title>
<script src="https://cdn.tailwindcss.com" nonce="<?= $nonce ?>"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
<div class="bg-white shadow-lg rounded-lg overflow-hidden max-w-4xl w-full flex flex-col md:flex-row">
    <div class="md:w-1/2">
      <img src="photos/dove.jpg" alt="Login Image" class="w-full h-full object-cover">
    </div>
    <div class="md:w-1/2 p-8 flex flex-col justify-center">
      <h2 class="text-2xl font-bold mb-6 text-gray-700">Admin Login</h2>

      <div id="lockMessage" class="p-4 bg-yellow-100 border border-yellow-300 text-yellow-700 rounded mb-4" style="display: none;">
          Too many login attempts. Please wait <span id="countdown"></span> before retrying.
      </div>

      <form id="loginForm" method="post" autocomplete="off" class="space-y-4">
          <input type="hidden" name="_csrf" value="<?= e($token) ?>">
          <div>
            <label class="block text-gray-600 mb-1">Username</label>
            <input name="username" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
          </div>
          <div>
            <label class="block text-gray-600 mb-1">Password</label>
            <input name="password" type="password" required class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
          </div>
          <button type="submit" class="w-full bg-green-500 text-white py-2 rounded-lg hover:bg-green-600 transition">Login</button>
          <?php if (!empty($error)) echo '<p class="text-red-500 mt-2">'.e($error).'</p>'; ?>
      </form>

      <script nonce="<?= $nonce ?>">
          const unlockTime = <?= $unlockTime ?> * 1000;
          const lockMessage = document.getElementById('lockMessage');
          const countdownEl = document.getElementById('countdown');
          const loginForm = document.getElementById('loginForm');

          function startCountdown() {
              const now = Date.now();
              let diff = unlockTime - now;
              if(diff <= 0) {
                  lockMessage.style.display = 'none';
                  loginForm.querySelectorAll('input, button').forEach(el => el.disabled = false);
                  return;
              }
              lockMessage.style.display = 'block';
              loginForm.querySelectorAll('input, button').forEach(el => el.disabled = true);
              const seconds = Math.ceil(diff / 1000);
              countdownEl.textContent = seconds + "s";
              setTimeout(startCountdown, 500);
          }

          <?php if($locked): ?>
          startCountdown();
          <?php endif; ?>
      </script>
    </div>
</div>
</body>
</html>
