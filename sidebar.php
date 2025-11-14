<?php
require 'admin/config.php';
require 'admin/session_init.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin/login.php");
    exit;
}

$admin_id = $_SESSION['admin_id'];

// Fetch admin details (email + role)
try {
    $stmt = $pdo->prepare("
        SELECT a.email, r.role_name 
        FROM admins a
        JOIN admin_roles r ON a.role = r.id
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
document.addEventListener("DOMContentLoaded", () => {

  // ✅ Toggle any dropdown independently
  document.querySelectorAll("[data-dropdown-btn]").forEach(btn => {
    btn.addEventListener("click", (e) => {
      const dropdownId = btn.getAttribute("data-dropdown-btn");
      const dropdown = document.getElementById(dropdownId);
      
      // Close all others
      document.querySelectorAll("[id$='-dropdown']").forEach(el => {
        if (el !== dropdown) el.classList.add("hidden");
      });

      dropdown.classList.toggle("hidden");
      e.stopPropagation();
    });
  });

  // Close dropdowns when clicking outside
  document.addEventListener("click", (e) => {
    if (!e.target.closest("[data-dropdown-btn]")) {
      document.querySelectorAll("[id$='-dropdown']").forEach(el => el.classList.add("hidden"));
    }
  });

  // ✅ Sidebar collapse (desktop)
  const sidebar = document.getElementById("sidebar");
  const collapseBtn = document.getElementById("collapse-icon");
  const main = document.getElementById("main-content");

  window.toggleCollapse = () => {
    sidebar.classList.toggle("w-64");
    sidebar.classList.toggle("w-20");
    sidebar.querySelectorAll(".nav-label").forEach(l => l.classList.toggle("hidden"));

    collapseBtn.textContent = sidebar.classList.contains("w-64") ? "chevron_left" : "chevron_right";

    main.classList.toggle("md:ml-64");
    main.classList.toggle("md:ml-20");
  };

  // ✅ Mobile sidebar toggle
  const mobileSidebar = document.getElementById("mobile-sidebar");
  const backdrop = document.getElementById("backdrop");

  window.toggleSidebar = () => {
    mobileSidebar.classList.toggle("-translate-x-full");
    backdrop.classList.toggle("hidden");
    document.body.classList.toggle("overflow-hidden");
  };

});
</script>

<style>
#sidebar, #mobile-sidebar {
  transition: all 0.3s ease-in-out;
}
[id$='-dropdown'] {
  transition: all 0.2s ease;
}
</style>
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

<!-- ✅ Backdrop for mobile -->
<div id="backdrop" class="fixed inset-0 bg-black bg-opacity-50 hidden z-20 md:hidden" onclick="toggleSidebar()"></div>

<!-- ✅ Mobile Sidebar -->
<aside id="mobile-sidebar"
  class="fixed top-0 left-0 w-3/4 sm:w-1/2 bg-green-800 text-white h-full transform -translate-x-full transition-transform duration-300 z-30 md:hidden shadow-xl rounded-r-xl">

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

  <!-- ✅ Mobile Nav -->
  <nav class="flex-1 p-3 space-y-1 overflow-y-auto text-sm leading-tight">
    <a href="index.php" onclick="toggleSidebar()" class="flex items-center px-3 py-2 rounded hover:bg-green-700 transition">
      <span class="material-icons mr-2">dashboard</span> Dashboard
    </a>

    <!-- Members -->
    <div>
      <button data-dropdown-btn="mobile-members-dropdown" class="flex justify-between items-center w-full px-3 py-2 rounded hover:bg-green-700">
        <span class="flex items-center"><span class="material-icons mr-2">group</span> Members</span>
        <span class="material-icons">expand_more</span>
      </button>
      <div id="mobile-members-dropdown" class="hidden pl-8 space-y-1">
        <a href="add_member.php" onclick="toggleSidebar()" class="block py-1 hover:text-yellow-300">Add Member</a>
        <a href="list_members.php" onclick="toggleSidebar()" class="block py-1 hover:text-yellow-300">Members</a>
      </div>
    </div>

    <!-- Contributions -->
    <div>
      <button data-dropdown-btn="mobile-contributions-dropdown" class="flex justify-between items-center w-full px-3 py-2 rounded hover:bg-green-700">
        <span class="flex items-center"><span class="material-icons mr-2">payment</span> Contributions</span>
        <span class="material-icons">expand_more</span>
      </button>
      <div id="mobile-contributions-dropdown" class="hidden pl-8 space-y-1">
        <a href="add_contribution.php" onclick="toggleSidebar()" class="block py-1 hover:text-yellow-300">Add Contribution</a>
        <a href="list_contributions.php" onclick="toggleSidebar()" class="block py-1 hover:text-yellow-300">Contributions</a>
        <a href="report_contributions.php" onclick="toggleSidebar()" class="block py-1 hover:text-yellow-300">Report</a>
      </div>
    </div>

    <!-- Loans -->
    <div>
      <button data-dropdown-btn="mobile-loans-dropdown" class="flex justify-between items-center w-full px-3 py-2 rounded hover:bg-green-700">
        <span class="flex items-center"><span class="material-icons mr-2">account_balance</span> Loans</span>
        <span class="material-icons">expand_more</span>
      </button>
      <div id="mobile-loans-dropdown" class="hidden pl-8 space-y-1">
        <a href="add_loan.php" onclick="toggleSidebar()" class="block py-1 hover:text-yellow-300">Add Loan</a>
        <a href="rates.php" onclick="toggleSidebar()" class="block py-1 hover:text-yellow-300">Interest Rate</a>
        <a href="approve_interest.php" onclick="toggleSidebar()" class="block py-1 hover:text-yellow-300">Approve Rates</a>
        <a href="list_loans.php" onclick="toggleSidebar()" class="block py-1 hover:text-yellow-300">List Loans</a>
        <a href="search_loan.php" onclick="toggleSidebar()" class="block py-1 hover:text-yellow-300">Loans Report</a>
      </div>
    </div>

    <!-- Fines -->
    <div>
      <button data-dropdown-btn="mobile-fines-dropdown" class="flex justify-between items-center w-full px-3 py-2 rounded hover:bg-green-700">
        <span class="flex items-center"><span class="material-icons mr-2">paid</span> Fines</span>
        <span class="material-icons">expand_more</span>
      </button>
      <div id="mobile-fines-dropdown" class="hidden pl-8 space-y-1">
        <a href="view_fines.php" onclick="toggleSidebar()" class="block py-1 hover:text-yellow-300">Fine Report</a>
      </div>
    </div>

    <!-- Admins -->
    <div>
      <button data-dropdown-btn="mobile-admins-dropdown" class="flex justify-between items-center w-full px-3 py-2 rounded hover:bg-green-700">
        <span class="flex items-center"><span class="material-icons mr-2">admin_panel_settings</span> Admins</span>
        <span class="material-icons">expand_more</span>
      </button>
      <div id="mobile-admins-dropdown" class="hidden pl-8 space-y-1">
        <a href="add_admin.php" onclick="toggleSidebar()" class="block py-1 hover:text-yellow-300">Add Admin</a>
        <a href="list_admins.php" onclick="toggleSidebar()" class="block py-1 hover:text-yellow-300">List Admins</a>
        <a href="manage_admin.php" onclick="toggleSidebar()" class="block py-1 hover:text-yellow-300">Manage Roles</a>
        <a href="admin_logs.php" onclick="toggleSidebar()" class="block py-1 hover:text-yellow-300">Admin Logs</a>
      </div>
    </div>

    <!-- Other Links -->
    <a href="loan.php" onclick="toggleSidebar()" class="flex items-center px-3 py-2 rounded hover:bg-green-700"><span class="material-icons mr-2">request_quote</span> Loan Approval</a>
    <a href="profile.php" onclick="toggleSidebar()" class="flex items-center px-3 py-2 rounded hover:bg-green-700"><span class="material-icons mr-2">account_circle</span> User Profile</a>
    <a href="broadcast_mail.php" onclick="toggleSidebar()" class="flex items-center px-3 py-2 rounded hover:bg-green-700"><span class="material-icons mr-2">email</span> Send Email</a>
    <a href="user/login.php" onclick="toggleSidebar()" target="_blank" class="flex items-center px-3 py-2 rounded hover:bg-green-700"><span class="material-icons mr-2">login</span> User Login</a>
    <a href="admin/add_admin.php" onclick="toggleSidebar()" class="flex items-center px-3 py-2 rounded hover:bg-green-700"><span class="material-icons mr-2">settings</span> Settings</a>
  </nav>

  <div class="p-4 border-t border-green-600 mt-auto">
    <a href="admin/logout.php" onclick="toggleSidebar()" class="flex items-center justify-center px-4 py-2 rounded text-white font-semibold hover:text-yellow-300">
      <span class="material-icons mr-2">logout</span> Logout
    </a>
  </div>
</aside>

<!-- ✅ Desktop Sidebar -->
<aside id="sidebar"
  class="hidden md:flex flex-col w-64 bg-green-800 text-white h-screen fixed top-0 left-0 transition-all duration-300 z-10 shadow-lg">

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

  <!-- ✅ Desktop Nav -->
  <nav class="flex-1 p-3 space-y-1 overflow-y-auto text-sm leading-tight">
    <a href="index.php" class="flex items-center px-3 py-2 rounded hover:bg-green-700">
      <span class="material-icons mr-2">dashboard</span> <span class="nav-label">Dashboard</span>
    </a>

    <!-- Members -->
    <div>
      <button data-dropdown-btn="members-dropdown" class="flex justify-between items-center w-full px-3 py-2 rounded hover:bg-green-700">
        <span class="flex items-center"><span class="material-icons mr-2">group</span> <span class="nav-label">Members</span></span>
        <span class="material-icons">expand_more</span>
      </button>
      <div id="members-dropdown" class="hidden pl-8 space-y-1">
        <a href="add_member.php" class="block py-1 hover:text-yellow-300">Add Member</a>
        <a href="list_members.php" class="block py-1 hover:text-yellow-300">Members</a>
      </div>
    </div>

    <!-- Contributions -->
    <div>
      <button data-dropdown-btn="contributions-dropdown" class="flex justify-between items-center w-full px-3 py-2 rounded hover:bg-green-700">
        <span class="flex items-center"><span class="material-icons mr-2">payment</span> <span class="nav-label">Contributions</span></span>
        <span class="material-icons">expand_more</span>
      </button>
      <div id="contributions-dropdown" class="hidden pl-8 space-y-1">
        <a href="add_contribution.php" class="block py-1 hover:text-yellow-300">Add Contribution</a>
        <a href="list_contributions.php" class="block py-1 hover:text-yellow-300">Contributions</a>
        <a href="report_contributions.php" class="block py-1 hover:text-yellow-300">Report</a>
      </div>
    </div>
     <div>
  <button data-dropdown-btn="withdrawals-dropdown" class="flex justify-between items-center w-full px-3 py-2 rounded hover:bg-green-700">
    <span class="flex items-center">
      <span class="material-icons mr-2">account_balance_wallet</span>
      <span class="nav-label">Withdrawals</span>
    </span>
    <span class="material-icons">expand_more</span>
  </button>

  <div id="withdrawals-dropdown" class="hidden pl-8 space-y-1">
    <a href="withdraw.php" class="block py-1 hover:text-yellow-300">Make Withdrawal</a>
    <a href="withdraw_list.php" class="block py-1 hover:text-yellow-300">List Withdrawals</a>
    <a href="withdrawal_reports.php" class="block py-1 hover:text-yellow-300">Withdrawal Reports</a>
  </div>
</div>

    <!-- Loans -->
    <div>
      <button data-dropdown-btn="loans-dropdown" class="flex justify-between items-center w-full px-3 py-2 rounded hover:bg-green-700">
        <span class="flex items-center"><span class="material-icons mr-2">account_balance</span> <span class="nav-label">Loans</span></span>
        <span class="material-icons">expand_more</span>
      </button>
      <div id="loans-dropdown" class="hidden pl-8 space-y-1">
        <a href="add_loan.php" class="block py-1 hover:text-yellow-300">Add Loan</a>
        <a href="rates.php" class="block py-1 hover:text-yellow-300">Interest Rate</a>
        <a href="approve_interest.php" class="block py-1 hover:text-yellow-300">Approve Rates</a>
        <a href="list_loans.php" class="block py-1 hover:text-yellow-300">List Loans</a>
        <a href="search_loan.php" class="block py-1 hover:text-yellow-300">Loans Report</a>
      </div>
    </div>

    <!-- Fines -->
    <div>
      <button data-dropdown-btn="fines-dropdown" class="flex justify-between items-center w-full px-3 py-2 rounded hover:bg-green-700">
        <span class="flex items-center"><span class="material-icons mr-2">paid</span> <span class="nav-label">Fines</span></span>
        <span class="material-icons">expand_more</span>
      </button>
      <div id="fines-dropdown" class="hidden pl-8 space-y-1">
        <a href="view_fines.php" class="block py-1 hover:text-yellow-300">Fine Report</a>
      </div>
    </div>

    <!-- Admins -->
    <div>
      <button data-dropdown-btn="admins-dropdown" class="flex justify-between items-center w-full px-3 py-2 rounded hover:bg-green-700">
        <span class="flex items-center"><span class="material-icons mr-2">admin_panel_settings</span> <span class="nav-label">Admins</span></span>
        <span class="material-icons">expand_more</span>
      </button>
      <div id="admins-dropdown" class="hidden pl-8 space-y-1">
        <a href="add_admin.php" class="block py-1 hover:text-yellow-300">Add Admin</a>
        <a href="list_admins.php" class="block py-1 hover:text-yellow-300">List Admins</a>
        <a href="manage_admin.php" class="block py-1 hover:text-yellow-300">Manage Roles</a>
        <a href="admin_logs.php" class="block py-1 hover:text-yellow-300">Admin Logs</a>
      </div>
    </div>

    <!-- Other Links -->
    <a href="loan.php" class="flex items-center px-3 py-2 rounded hover:bg-green-700"><span class="material-icons mr-2">request_quote</span><span class="nav-label">Loan Approval</span></a>
    <a href="profile.php" class="flex items-center px-3 py-2 rounded hover:bg-green-700"><span class="material-icons mr-2">account_circle</span><span class="nav-label">User Profile</span></a>
    <a href="broadcast_mail.php" class="flex items-center px-3 py-2 rounded hover:bg-green-700"><span class="material-icons mr-2">email</span><span class="nav-label">Send Email</span></a>
    <a href="user/login.php" target="_blank" class="flex items-center px-3 py-2 rounded hover:bg-green-700"><span class="material-icons mr-2">login</span><span class="nav-label">User Login</span></a>
    <a href="withdraw.php" class="flex items-center px-3 py-2 rounded hover:bg-green-700"><span class="material-icons mr-2">settings</span><span class="nav-label">Settings</span></a>
  </nav>

  <div class="p-4 border-t border-green-600 mt-auto">
    <a href="admin/logout.php" class="flex items-center justify-center px-4 py-2 rounded text-white font-semibold hover:text-yellow-300">
      <span class="material-icons mr-2">logout</span> Logout
    </a>
  </div>
</aside>

<!-- ✅ Main content -->
<main id="main-content" class="pt-16 md:pt-0 md:ml-64 p-6 transition-all duration-300">
</body>
</html>
