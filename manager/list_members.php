<?php
require '../admin/session_init.php';
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

if (empty($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = time();
}

require '../admin/config.php'; 
include 'sidebar.php';

// Ensure PDO is available
if (!isset($pdo)) {
    die("<div style='padding:20px;color:red;'>Database connection not found. Ensure \$pdo is defined in config.php</div>");
}

// Pagination setup
$limit = 20;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Search setup
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where = '';
$params = [];

if ($search !== "") {
    $where = "WHERE member_no LIKE :s OR first_name LIKE :s OR second_name LIKE :s OR last_name LIKE :s";
    $params[':s'] = "%$search%";
}

// --- Count total ---
$countSql = "SELECT COUNT(*) AS total FROM members $where";
$stmt = $pdo->prepare($countSql);
$stmt->execute($params);
$total = $stmt->fetchColumn() ?? 0;
$totalPages = ceil($total / $limit);

// --- Fetch data ---
$sql = "SELECT * FROM members $where ORDER BY id DESC LIMIT :offset, :limit";
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->execute();
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Members List</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col">
<main class="flex-grow container mx-auto p-6">
    <div class="bg-white p-4 rounded-xl shadow-lg">

        <!-- Header and Search -->
        <div class="flex flex-col md:flex-row md:justify-between md:items-center mb-4 gap-3">
            <h2 class="text-xl font-semibold text-center md:text-left text-green-700">Members List</h2>

            <form method="get" class="flex gap-2">
                <input type="text" 
                       name="search" 
                       value="<?= htmlspecialchars($search) ?>"
                       placeholder="Search ID No / Name"
                       class="px-2 py-1 border rounded-lg focus:ring focus:ring-green-300 text-xs">
                <button type="submit"
                        class="bg-green-600 text-white px-3 py-1.5 rounded-lg text-xs hover:bg-green-700">
                    Search
                </button>
            </form>
        </div>

        <!-- Members Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full border border-gray-200 text-xs">
                <thead class="bg-green-100 text-gray-800 font-semibold">
                    <tr>
                        <th class="px-2 py-1 border">#</th>
                        <th class="px-2 py-1 border">ID No</th>
                        <th class="px-2 py-1 border">First Name</th>
                        <th class="px-2 py-1 border">Second Name</th>
                        <th class="px-2 py-1 border">Last Name</th>
                        <th class="px-2 py-1 border">Phone</th>
                        <th class="px-2 py-1 border">Email</th>
                        <th class="px-2 py-1 border">Join Date</th>
                        <th class="px-2 py-1 border">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($members): ?>
                        <?php $counter = $offset + 1; ?>
                        <?php foreach ($members as $m): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-2 py-1 border text-center"><?= $counter++ ?></td>
                                <td class="px-2 py-1 border"><?= htmlspecialchars($m['member_no']) ?></td>
                                <td class="px-2 py-1 border"><?= htmlspecialchars($m['first_name']) ?></td>
                                <td class="px-2 py-1 border"><?= htmlspecialchars($m['second_name']) ?></td>
                                <td class="px-2 py-1 border"><?= htmlspecialchars($m['last_name']) ?></td>
                                <td class="px-2 py-1 border"><?= htmlspecialchars($m['phone']) ?></td>
                                <td class="px-2 py-1 border"><?= htmlspecialchars($m['email']) ?></td>
                                <td class="px-2 py-1 border"><?= htmlspecialchars($m['join_date']) ?></td>
                                <td class="px-2 py-1 border text-center">
                                    <span class="px-2 py-0.5 rounded text-xs font-medium
                                        <?= strtolower($m['status']) === 'active' 
                                            ? 'bg-green-100 text-green-700' 
                                            : 'bg-red-100 text-red-700' ?>">
                                        <?= ucfirst($m['status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-2 text-gray-500">No members found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="mt-4 flex justify-center flex-wrap gap-1 text-xs">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <a href="?page=<?= $p ?><?= $search ? '&search=' . urlencode($search) : '' ?>"
                       class="px-3 py-1 rounded-lg border 
                              <?= $p == $page 
                                  ? 'bg-green-600 text-white' 
                                  : 'bg-white text-gray-700 hover:bg-green-50' ?>">
                        <?= $p ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>

    </div>
</main>
</body>
</html>
