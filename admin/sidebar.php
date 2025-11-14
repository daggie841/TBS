<?php
require 'config.php';
require 'session_init.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$admin_id = $_SESSION['admin_id'];

// Fetch admin details (email + role)
try {
    $stmt = $pdo->prepare("
        SELECT a.email, r.role_name 
        FROM admins a
        JOIN admin_roles r ON a.id = r.id
        WHERE a.id = ?
        LIMIT 1
    ");
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching admin details: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mpeketoni Group Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
  <script defer>
    // Toggle dropdowns
    function toggleDropdown(id) {
      document.querySelectorAll('[id$="-dropdown"]').forEach(el => {
        if (el.id !== id) el.classList.add('hidden');
      });
      document.getElementById(id).classList.toggle('hidden');
    }

    // Toggle sidebar collapse (desktop)
    function toggleCollapse() {
      const sidebar = document.getElementById('sidebar');
      const labels = sidebar.querySelectorAll('.nav-label');
      const collapseBtn = document.getElementById('collapse-icon');
      const main = document.getElementById('main-content');

      sidebar.classList.toggle('w-64');
      sidebar.classList.toggle('w-20');
      labels.forEach(l => l.classList.toggle('hidden'));

      collapseBtn.textContent = sidebar.classList.contains('w-64') ? 'chevron_left' : 'chevron_right';

      // Adjust main content width
      if (sidebar.classList.contains('w-20')) {
        main.classList.remove('md:ml-64');
        main.classList.add('md:ml-20');
      } else {
        main.classList.remove('md:ml-20');
        main.classList.add('md:ml-64');
      }
    }

    // Toggle mobile sidebar
    function toggleSidebar() {
      const sidebar = document.getElementById('mobile-sidebar');
      const backdrop = document.getElementById('backdrop');
      sidebar.classList.toggle('-translate-x-full');
      backdrop.classList.toggle('hidden');
    }
  </script>
</head>
<body class="bg-gray-100 min-h-screen">

<!-- ✅ Mobile Header -->
<header class="md:hidden fixed top-0 left-0 right-0 bg-green-700 text-white flex justify-between items-center px-4 py-3 z-30">
  <button onclick="toggleSidebar()" class="focus:outline-none">
    <span class="material-icons text-3xl">menu</span>
  </button>
  <div class="text-sm text-right">
    <?php if ($admin): ?>
      <p class="font-semibold"><?= htmlspecialchars($admin['email']) ?></p>
      <p class="text-xs italic"><?= htmlspecialchars($admin['role_name']) ?></p>
    <?php endif; ?>
  </div>
</header>

<!-- ✅ Mobile Sidebar (1/2 width) -->
<div id="backdrop" class="fixed inset-0 bg-black bg-opacity-50 hidden z-20 md:hidden" onclick="toggleSidebar()"></div>

<aside id="mobile-sidebar"
  class="fixed top-0 left-0 w-1/2 bg-green-800 text-white h-full transform -translate-x-full transition-transform duration-300 z-30 md:hidden shadow-lg">

  <div class="flex justify-between items-center p-4 border-b border-green-600">
    <h1 class="font-bold">📊 Mpeketoni Group</h1>
    <button onclick="toggleSidebar()" class="focus:outline-none text-gray-200">
      <span class="material-icons">close</span>
    </button>
  </div>

  <div class="p-4 border-b border-green-700 text-sm">
    <?php if ($admin): ?>
      <p><strong>Email:</strong> <?= htmlspecialchars($admin['email']) ?></p>
      <p><strong>Role:</strong> <?= htmlspecialchars($admin['role_name']) ?></p>
    <?php endif; ?>
  </div>

  <nav class="p-3 space-y-1 text-sm">
    <a href="auditor.php" onclick="toggleSidebar()" class="block px-3 py-2 rounded hover:bg-green-700">Dashboard</a>
    <a href="list_members.php" onclick="toggleSidebar()" class="block px-3 py-2 rounded hover:bg-green-700">Members</a>
    <a href="list_contributions.php" onclick="toggleSidebar()" class="block px-3 py-2 rounded hover:bg-green-700">Contributions</a>
    <a href="list_loans.php" onclick="toggleSidebar()" class="block px-3 py-2 rounded hover:bg-green-700">Loans</a>
    <a href="view_fines.php" onclick="toggleSidebar()" class="block px-3 py-2 rounded hover:bg-green-700">Fines</a>
    <a href="logout.php" onclick="toggleSidebar()" class="block px-3 py-2 rounded hover:bg-green-700">Logout</a>
  </nav>
</aside>

<!-- ✅ Desktop Sidebar -->
<aside id="sidebar"
  class="hidden md:flex flex-col w-64 bg-green-800 text-white h-screen fixed top-0 left-0 transition-all duration-300 z-10">

  <div class="flex justify-between items-center p-4 border-b border-green-600">
    <span class="font-bold text-lg nav-label">📊 Mpeketoni Group</span>
    <button onclick="toggleCollapse()" class="focus:outline-none">
      <span id="collapse-icon" class="material-icons">chevron_left</span>
    </button>
  </div>

  <div class="p-4 bg-green-700 text-sm border-b border-green-600 nav-label">
    <?php if ($admin): ?>
      <p><strong>Email:</strong> <?= htmlspecialchars($admin['email']) ?></p>
      <p><strong>Role:</strong> <?= htmlspecialchars($admin['role_name']) ?></p>
    <?php endif; ?>
  </div>

  <nav class="flex-1 p-3 space-y-1 text-sm overflow-y-auto">
    <a href="auditor.php" class="flex items-center px-3 py-2 rounded hover:bg-green-700">
      <span class="material-icons mr-2 text-base">dashboard</span> <span class="nav-label">Dashboard</span>
    </a>
    <a href="list_members.php" class="flex items-center px-3 py-2 rounded hover:bg-green-700">
      <span class="material-icons mr-2 text-base">groups</span> <span class="nav-label">Members</span>
    </a>
    <div>
      <button onclick="toggleDropdown('contributions-dropdown')" class="flex justify-between items-center w-full px-3 py-2 rounded hover:bg-green-700">
        <span class="flex items-center">
          <span class="material-icons mr-2 text-base">payment</span>
          <span class="nav-label">Contributions</span>
        </span>
        <span class="material-icons text-base">expand_more</span>
      </button>
      <div id="contributions-dropdown" class="hidden pl-8 space-y-1 mt-1">
        <a href="list_contributions.php" class="block px-3 py-1 hover:text-yellow-300">List</a>
        <a href="report_contributions.php" class="block px-3 py-1 hover:text-yellow-300">Report</a>
      </div>
    </div>

    <div>
      <button onclick="toggleDropdown('loans-dropdown')" class="flex justify-between items-center w-full px-3 py-2 rounded hover:bg-green-700">
        <span class="flex items-center">
          <span class="material-icons mr-2 text-base">account_balance</span>
          <span class="nav-label">Loans</span>
        </span>
        <span class="material-icons text-base">expand_more</span>
      </button>
      <div id="loans-dropdown" class="hidden pl-8 space-y-1 mt-1">
        <a href="list_loans.php" class="block px-3 py-1 hover:text-yellow-300">List</a>
      </div>
    </div>

    <div>
      <button onclick="toggleDropdown('fines-dropdown')" class="flex justify-between items-center w-full px-3 py-2 rounded hover:bg-green-700">
        <span class="flex items-center">
          <span class="material-icons mr-2 text-base">paid</span>
          <span class="nav-label">Fines</span>
        </span>
        <span class="material-icons text-base">expand_more</span>
      </button>
      <div id="fines-dropdown" class="hidden pl-8 space-y-1 mt-1">
        <a href="view_fines.php" class="block px-3 py-1 hover:text-yellow-300">Fine Report</a>
      </div>
    </div>
  </nav>

  <div class="p-4 border-t border-green-600">
    <a href="logout.php" class="flex items-center justify-center px-4 py-2 rounded hover:text-yellow-300 font-semibold">
      <span class="material-icons mr-2">logout</span> <span class="nav-label">Logout</span>
    </a>
  </div>
</aside>

<!-- ✅ Main Content -->
<main id="main-content" class="transition-all md:ml-64 p-6 mt-16 md:mt-0">
  <!-- your page content here -->
