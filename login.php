<?php
session_start();
include 'config.php';

$memberLoggedIn = isset($_SESSION['member_id']);
$adminLoggedIn  = isset($_SESSION['admin_id']);

$adminDashboard = 'index.php';
$adminRole = strtolower((string)($_SESSION['role'] ?? ''));
if ($adminRole === 'manager') {
    $adminDashboard = 'manager/manager.php';
} elseif ($adminRole === 'auditor') {
    $adminDashboard = 'admin/auditor.php';
}

$portals = [
    [
        'title'    => 'Administrator',
        'subtitle' => 'Super admin, auditor & manager access',
        'href'     => $adminLoggedIn ? $adminDashboard : 'admin/login.php',
        'action'   => $adminLoggedIn ? 'Continue to dashboard' : 'Staff login',
        'color'    => 'green',
    ],
    [
        'title'    => 'Member',
        'subtitle' => 'Contributions, loans, fines & statements',
        'href'     => $memberLoggedIn ? 'user/user_dashboard.php' : 'user/login.php',
        'action'   => $memberLoggedIn ? 'Continue to dashboard' : 'Member login',
        'color'    => 'blue',
    ],
];

$styles = [
    'green' => ['bg-green-600', 'hover:bg-green-700', 'text-green-600', 'bg-green-50', 'border-green-200'],
    'blue'  => ['bg-blue-700',  'hover:bg-blue-800',  'text-blue-700',  'bg-blue-50',  'border-blue-200'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mpeketoni Group &mdash; Sign In</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen p-4">
  <div class="w-full max-w-3xl">
    <div class="text-center mb-8">
      <h1 class="text-3xl font-bold text-gray-800">Mpeketoni Group</h1>
      <p class="text-gray-600 mt-1">Choose your portal to continue</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <?php foreach ($portals as $portal): $s = $styles[$portal['color']]; ?>
        <a href="<?= $portal['href'] ?>"
           class="bg-white rounded-2xl shadow p-8 border <?= $s[4] ?> hover:shadow-lg transition flex flex-col items-center text-center">
          <div class="w-14 h-14 rounded-full <?= $s[3] ?> flex items-center justify-center mb-4">
            <span class="text-2xl <?= $s[2] ?> font-bold"><?= $portal['color'] === 'green' ? 'A' : 'M' ?></span>
          </div>
          <h2 class="text-xl font-semibold text-gray-800"><?= $portal['title'] ?></h2>
          <p class="text-sm text-gray-500 mt-1 mb-6"><?= $portal['subtitle'] ?></p>
          <span class="mt-auto <?= $s[0] ?> <?= $s[1] ?> text-white px-6 py-2 rounded-lg text-sm font-medium">
            <?= $portal['action'] ?>
          </span>
        </a>
      <?php endforeach; ?>
    </div>

    <p class="text-center text-xs text-gray-500 mt-8">
      Trouble signing in? Contact your group administrator.
    </p>
  </div>
</body>
</html>
