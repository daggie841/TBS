<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mpeketoni Group</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">

  <script defer>
    // Toggle dropdown menus (only one open at a time)
    function toggleDropdown(id) {
      document.querySelectorAll('[id$="-dropdown"]').forEach(el => {
        if (el.id !== id) el.classList.add('hidden');
      });
      const dropdown = document.getElementById(id);
      dropdown.classList.toggle('hidden');
    }

    // Toggle mobile sidebar
    function toggleSidebar() {
      const sidebar = document.getElementById('sidebar');
      const backdrop = document.getElementById('backdrop');
      sidebar.classList.toggle('-translate-x-full');
      backdrop.classList.toggle('hidden');
    }
  </script>
</head>
<body class="flex bg-gray-100">

<!-- Mobile Header -->
<header class="md:hidden flex items-center justify-between text-green-700 w-10 h-16 px-2">
  <button onclick="toggleSidebar()" class="text-green-700 focus:outline-none">
    <span class="material-icons text-3xl">menu</span>
  </button>
</header>


<!-- Backdrop for mobile sidebar -->
<div id="backdrop" class="fixed inset-0 bg-black bg-opacity-50 hidden z-10 md:hidden" onclick="toggleSidebar()"></div>

<!-- Sidebar (one version, responsive) -->
<aside id="sidebar" 
  class="fixed top-0 left-0 w-1/2 md:w-64 bg-green-800 text-white h-full md:h-screen flex flex-col shadow-lg 
         transform -translate-x-full md:translate-x-0 transition-transform duration-300 z-20">

  <!-- Sidebar Header -->
  <div class="p-4 md:p-6 text-lg md:text-2xl font-bold border-b border-green-600 flex justify-between items-center">
    📊 Manager Dashboard
    <!-- Close button only visible on mobile -->
    <button onclick="toggleSidebar()" class="text-gray-200 focus:outline-none md:hidden">
      <span class="material-icons">close</span>
    </button>
  </div>

 <!-- Sidebar Navigation -->
<nav class="flex-1 p-3 space-y-1 overflow-y-auto text-sm leading-tight">
  <!-- Dashboard -->
  <a href="manager.php" onclick="toggleSidebar()" class="flex items-center px-3 py-1.5 rounded transition-colors hover:text-yellow-300">
    <span class="material-icons mr-2 text-base">dashboard</span> Dashboard
  </a>

  <!-- Members Dropdown -->
  <div>
    <button onclick="toggleDropdown('members-dropdown')" class="flex justify-between items-center w-full px-3 py-1.5 rounded hover:text-yellow-300">
      <span class="flex items-center"><span class="material-icons mr-2 text-base">group</span> Members</span>
      <span class="material-icons text-base">expand_more</span>
    </button>
    <div id="members-dropdown" class="hidden pl-8 mt-0.5 space-y-0.5">
      <a href="add_member.php" onclick="toggleSidebar()" class="block px-3 py-1 hover:text-yellow-300">Add Member</a>
      <a href="list_members.php" onclick="toggleSidebar()" class="block px-3 py-1 hover:text-yellow-300">Members</a>
    </div>
  </div>

  <!-- Contributions Dropdown -->
  <div>
    <button onclick="toggleDropdown('contributions-dropdown')" class="flex justify-between items-center w-full px-3 py-1.5 rounded hover:text-yellow-300">
      <span class="flex items-center"><span class="material-icons mr-2 text-base">payment</span> Contributions</span>
      <span class="material-icons text-base">expand_more</span>
    </button>
    <div id="contributions-dropdown" class="hidden pl-8 mt-0.5 space-y-0.5">
      <a href="add_contribution.php" onclick="toggleSidebar()" class="block px-3 py-1 hover:text-yellow-300">Add Contribution</a>
      <a href="list_contributions.php" onclick="toggleSidebar()" class="block px-3 py-1 hover:text-yellow-300">Contributions</a>
      <a href="report_contributions.php" onclick="toggleSidebar()" class="block px-3 py-1 hover:text-yellow-300">Report</a>
    </div>
  </div>

  <!-- Loans Dropdown -->
  <div>
    <button onclick="toggleDropdown('loans-dropdown')" class="flex justify-between items-center w-full px-3 py-1.5 rounded hover:text-yellow-300">
      <span class="flex items-center"><span class="material-icons mr-2 text-base">account_balance</span> Loans</span>
      <span class="material-icons text-base">expand_more</span>
    </button>
    <div id="loans-dropdown" class="hidden pl-8 mt-0.5 space-y-0.5">
      <a href="add_loan.php" onclick="toggleSidebar()" class="block px-3 py-1 hover:text-yellow-300">Add Loan</a>
      <a href="rates.php" onclick="toggleSidebar()" class="block px-3 py-1 hover:text-yellow-300">Interest Rate</a>
      <a href="list_loans.php" onclick="toggleSidebar()" class="block px-3 py-1 hover:text-yellow-300">List Loans</a>
      <a href="search_loan.php" onclick="toggleSidebar()" class="block px-3 py-1 hover:text-yellow-300">Loans Report</a>
    </div>
  </div>

  <!-- Fines Dropdown -->
  <div>
    <button onclick="toggleDropdown('fees-dropdown')" class="flex justify-between items-center w-full px-3 py-1.5 rounded hover:text-yellow-300">
      <span class="flex items-center"><span class="material-icons mr-2 text-base">paid</span> Fines</span>
      <span class="material-icons text-base">expand_more</span>
    </button>
    <div id="fees-dropdown" class="hidden pl-8 mt-0.5 space-y-0.5">
      <a href="view_fines.php" onclick="toggleSidebar()" class="block px-3 py-1 hover:text-yellow-300">Fine Report</a>
    </div>
  </div>
     <div>
    <button onclick="toggleDropdown('admins-dropdown')" class="flex justify-between items-center w-full px-3 py-1.5 rounded hover:text-yellow-300">
        <span class="flex items-center">
            <span class="material-icons mr-2 text-base">admin_panel_settings</span> Admins
        </span>
        <span class="material-icons text-base">expand_more</span>
    </button>
    <div id="admins-dropdown" class="hidden pl-8 mt-0.5 space-y-0.5">
        <a href="add_admin.php" onclick="toggleSidebar()" class="block px-3 py-1 hover:text-yellow-300">Add Admin</a>
        <a href="list_admins.php" onclick="toggleSidebar()" class="block px-3 py-1 hover:text-yellow-300">List Admins</a>
        <a href="admin_logs.php" onclick="toggleSidebar()" class="block px-3 py-1 hover:text-yellow-300">Admin Logs</a>
    </div>
</div>
  <!-- Other Links -->
  <a href="loan.php" onclick="toggleSidebar()" class="flex items-center px-3 py-1.5 rounded hover:text-yellow-300">
    <span class="material-icons mr-2 text-base">request_quote</span> Loan Approval
  </a>

  <a href="profile.php" onclick="toggleSidebar()" class="flex items-center px-3 py-1.5 rounded hover:text-yellow-300">
    <span class="material-icons mr-2 text-base">account_circle</span> User Profile
  </a>

  <a href="broadcast_mail.php" onclick="toggleSidebar()" class="flex items-center px-3 py-1.5 rounded hover:text-yellow-300">
    <span class="material-icons mr-2 text-base">email</span> Send Email
  </a>

  <a href="user/login.php" onclick="toggleSidebar()" target="_blank" class="flex items-center px-3 py-1.5 rounded hover:text-yellow-300">
    <span class="material-icons mr-2 text-base">login</span> User Login
  </a>
  <a href="admin/add_admin.php" onclick="toggleSidebar()" class="flex items-center px-3 py-1.5 rounded hover:text-yellow-300">
    <span class="material-icons mr-2 text-base">settings</span> Settings
  </a>
</nav>
  <div class="p-4 border-t border-green-600 mt-auto">
    <a href="../admin/logout.php" onclick="toggleSidebar()" class="flex items-center justify-center px-4 py-2 rounded text-white font-semibold hover:text-yellow-300">
      <span class="material-icons mr-2">logout</span> Logout
    </a>
  </div>
</aside>

<!-- Main Content -->
<main class="flex-1 p-4 md:ml-64">
 

</body>
</html>
