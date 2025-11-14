<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../admin/config.php'; // Ensure $pdo is defined

// User must already be logged in by now (handled in parent file)
if (!isset($_SESSION['member_no'])) {
    header("Location: login.php");
    exit();
}

$member_no = $_SESSION['member_no'];

// Fetch user info
try {
    $stmt = $pdo->prepare("SELECT first_name, second_name, last_name, email, photo FROM members WHERE member_no = ?");
    $stmt->execute([$member_no]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $full_name = trim($user['first_name'] . " " . $user['second_name'] . " " . $user['last_name']);
    $email = $user['email'];
    $photo = !empty($user['photo']) ? 'photo/' . $user['photo'] : 'photo/default.png';
} catch (PDOException $e) {
    die("DB Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TBS User Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
  <style>
    .tbs-header, .tbs-sidebar, .tbs-main {
      font-family: 'Inter', sans-serif;
    }
    .tbs-nav a.active {
      background-color: rgba(255, 255, 255, 0.15);
    }
    .tbs-dropdown a {
      transition: padding-left 0.2s ease;
    }
    .tbs-dropdown a:hover {
      padding-left: 1.2rem;
    }
  </style>

  <script defer>
    let isCollapsed = false;

    function toggleDropdown(id) {
      document.querySelectorAll('[id$="-dropdown"]').forEach(el => {
        if (el.id !== id) el.classList.add('hidden');
      });
      document.getElementById(id).classList.toggle('hidden');
    }

    function toggleSidebar() {
      const sidebar = document.getElementById('tbs-sidebar');
      const backdrop = document.getElementById('tbs-backdrop');
      sidebar.classList.toggle('-translate-x-full');
      backdrop.classList.toggle('hidden');
    }

    function toggleCollapse() {
      const sidebar = document.getElementById('tbs-sidebar');
      const labels = sidebar.querySelectorAll('.menu-label');
      const dropdowns = sidebar.querySelectorAll('.tbs-dropdown');
      const collapseBtn = document.getElementById('collapse-btn');

      isCollapsed = !isCollapsed;

      if (isCollapsed) {
        sidebar.classList.add('md:w-20');
        sidebar.classList.remove('md:w-64');
        labels.forEach(label => label.classList.add('hidden'));
        dropdowns.forEach(dd => dd.classList.add('hidden'));
        collapseBtn.querySelector('span').textContent = 'chevron_right';
      } else {
        sidebar.classList.remove('md:w-20');
        sidebar.classList.add('md:w-64');
        labels.forEach(label => label.classList.remove('hidden'));
        collapseBtn.querySelector('span').textContent = 'chevron_left';
      }
    }

    function iconClickHandler() {
      if (isCollapsed) toggleCollapse();
    }
  </script>
</head>

<body class="bg-gray-100 flex flex-col md:flex-row h-screen">

  <!-- Mobile Header -->
  <header class="tbs-header md:hidden bg-blue-700 text-white flex justify-between items-center px-4 py-3 shadow-lg fixed top-0 left-0 right-0 z-40">
    <button onclick="toggleSidebar()" class="focus:outline-none">
      <span class="material-icons text-3xl">menu</span>
    </button>
    <div class="text-lg font-semibold">TBS System</div>
    <img src="../<?= htmlspecialchars($photo ?? 'user.png') ?>" class="w-10 h-10 rounded-full border-2 border-white object-cover" alt="User">
  </header>

  <!-- Backdrop for mobile -->
  <div id="tbs-backdrop" class="fixed inset-0 bg-black bg-opacity-50 hidden z-30 md:hidden" onclick="toggleSidebar()"></div>

  <!-- Sidebar -->
  <aside id="tbs-sidebar" class="tbs-sidebar fixed md:static top-0 left-0 w-3/4 md:w-64 bg-blue-800 text-white h-full transform -translate-x-full md:translate-x-0 transition-all duration-300 z-40 flex flex-col shadow-lg">

<!-- Header with Dashboard title and Collapse -->
<div class="p-4 md:p-6 flex justify-between items-center border-b border-blue-600">
  <span class="font-bold text-lg md:text-xl menu-label">User Dashboard</span>

  <div class="flex items-center space-x-2">
    <!-- Collapse Arrow -->
    <button id="collapse-btn" onclick="toggleCollapse()" class="flex items-center justify-center px-2 py-2 hover:text-yellow-300 transition-all">
      <span class="material-icons">chevron_left</span>
    </button>

    <!-- Close button for mobile -->
    <button onclick="toggleSidebar()" class="md:hidden focus:outline-none">
      <span class="material-icons">close</span>
    </button>
  </div>
</div>


    <!-- User Info -->
    <div class="px-4 py-4 border-b border-blue-600 flex items-center space-x-3">
      <img src="../<?= htmlspecialchars($photo ?? 'user.png') ?>" class="w-12 h-12 rounded-full border-2 border-white object-cover" alt="User">
      <div class="menu-label">
        <div class="font-semibold text-sm md:text-base"><?= htmlspecialchars($full_name ?? 'John Doe') ?></div>
        <div class="text-xs text-gray-300"><?= htmlspecialchars($email ?? 'user@example.com') ?></div>
      </div>
    </div>

    <!-- Navigation -->
    <nav class="tbs-nav flex-1 p-4 space-y-2 overflow-y-auto text-sm md:text-base">
      <a href="user_dashboard.php" class="flex items-center px-4 py-2 rounded hover:bg-blue-700 transition-all" onclick="iconClickHandler()">
        <span class="material-icons mr-3">dashboard</span> <span class="menu-label">Dashboard</span>
      </a>

      <!-- Contributions -->
      <div>
        <button onclick="toggleDropdown('contributions-dropdown')" class="flex justify-between items-center w-full px-4 py-2 rounded hover:bg-blue-700" onclick="iconClickHandler()">
          <span class="flex items-center"><span class="material-icons mr-3">payment</span> <span class="menu-label">Contributions</span></span>
          <span class="material-icons menu-label">expand_more</span>
        </button>
        <div id="contributions-dropdown" class="tbs-dropdown hidden pl-12 mt-1 space-y-1">
          <a href="add_contribution.php" class="block hover:text-yellow-300">Add Contribution</a>
          <a href="list_contribution.php" class="block hover:text-yellow-300">Contributions</a>
          <a href="report_contributions.php" class="block hover:text-yellow-300">Report</a>
        </div>
      </div>

      <!-- Loans -->
      <div>
        <button onclick="toggleDropdown('loans-dropdown')" class="flex justify-between items-center w-full px-4 py-2 rounded hover:bg-blue-700" onclick="iconClickHandler()">
          <span class="flex items-center"><span class="material-icons mr-3">account_balance</span> <span class="menu-label">Loans</span></span>
          <span class="material-icons menu-label">expand_more</span>
        </button>
        <div id="loans-dropdown" class="tbs-dropdown hidden pl-12 mt-1 space-y-1">
          <a href="loan.php" class="block hover:text-yellow-300">Request</a>
          <a href="loan_status.php" class="block hover:text-yellow-300">Loan Status</a>
          <a href="loan_report.php" class="block hover:text-yellow-300">Loans Report</a>
        </div>
      </div>

      <!-- Fines -->
      <div>
        <button onclick="toggleDropdown('fines-dropdown')" class="flex justify-between items-center w-full px-4 py-2 rounded hover:bg-blue-700" onclick="iconClickHandler()">
          <span class="flex items-center"><span class="material-icons mr-3">paid</span> <span class="menu-label">Fines</span></span>
          <span class="material-icons menu-label">expand_more</span>
        </button>
        <div id="fines-dropdown" class="tbs-dropdown hidden pl-12 mt-1 space-y-1">
          <a href="#" class="block hover:text-yellow-300">Pay</a>
          <a href="fine_report.php" class="block hover:text-yellow-300">Fine Report</a>
        </div>
      </div>

      <!-- Others -->
      <a href="profile.php" class="flex items-center px-4 py-2 rounded hover:bg-blue-700" onclick="iconClickHandler()">
        <span class="material-icons mr-3">account_circle</span> <span class="menu-label">Profile</span>
      </a>
      <a href="settings.php" class="flex items-center px-4 py-2 rounded hover:bg-blue-700" onclick="iconClickHandler()">
        <span class="material-icons mr-3">settings</span> <span class="menu-label">Settings</span>
      </a>
    </nav>


      <a href="logout.php" class="flex items-center justify-center px-4 py-2 font-semibold hover:text-yellow-300">
        <span class="material-icons mr-2">logout</span> <span class="menu-label">Logout</span>
      </a>
    </div>
  </aside>

  <!-- Main Content -->
  <main class="tbs-main flex-1 mt-16 md:mt-0 p-6 overflow-y-auto">
  
</body>
</html>
