<?php
require 'admin/session_init.php';
require 'admin/role_check.php';


allow_roles(['super_admin']);
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin/login.php");
    exit;
}

if (empty($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = time();
}
include 'config.php';
include 'sidebar.php';

// Pagination setup
$limit = 20; // rows per page
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Search handling
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchQuery = "";
$params = [];
$types = "";

if ($search !== "") {
    $searchQuery = "WHERE member_no LIKE ? OR first_name LIKE ? OR second_name LIKE ? OR last_name LIKE ?";
    $searchParam = "%$search%";
    $params = [$searchParam, $searchParam, $searchParam, $searchParam];
    $types = "ssss";
}

// Get total members count
$countSql = "SELECT COUNT(*) as total FROM members $searchQuery";
$stmt = $conn->prepare($countSql);
if ($search !== "") {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$total = $result->fetch_assoc()['total'];
$totalPages = ceil($total / $limit);

// Fetch members for current page
$sql = "SELECT * FROM members $searchQuery ORDER BY id DESC LIMIT ?, ?";
$stmt = $conn->prepare($sql);

if ($search !== "") {
    $bindParams = array_merge($params, [$offset, $limit]);
    $bindTypes = $types . "ii";

    // bind_param requires references
    $tmp = [];
    foreach ($bindParams as $key => $value) {
        $tmp[$key] = &$bindParams[$key];
    }
    $stmt->bind_param($bindTypes, ...$tmp);
} else {
    $stmt->bind_param("ii", $offset, $limit);
}

$stmt->execute();
$result = $stmt->get_result();
$members = $result->fetch_all(MYSQLI_ASSOC);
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
        <div class="flex flex-col md:flex-row md:justify-between md:items-center mb-4 gap-3">
            <h2 class="text-xl font-semibold text-center md:text-left">Members List</h2>

            <!-- Search Form -->
            <form method="get" class="flex gap-2">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                       placeholder="Search ID No / Name"
                       class="px-2 py-1 border rounded-lg focus:ring focus:ring-green-300 text-xs">
                <button type="submit"
                        class="bg-green-600 text-white px-3 py-1.5 rounded-lg text-xs hover:bg-green-700">
                    Search
                </button>
            </form>

            <!-- Add Member Button -->
            <a href="add_member.php"
               class="bg-green-600 text-white px-3 py-1.5 rounded-lg text-xs hover:bg-green-700 text-center">
               Add Member
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full border border-gray-200 text-xs">
                <thead class="bg-gray-50 text-gray-700">
                    <tr>
                        <th class="px-2 py-1 border">No</th>
                        <th class="px-2 py-1 border">ID No</th>
                        <th class="px-2 py-1 border">First Name</th>
                        <th class="px-2 py-1 border">Second Name</th>
                        <th class="px-2 py-1 border">Last Name</th>
                        <th class="px-2 py-1 border">Phone</th>
                        <th class="px-2 py-1 border">Email</th>
                        <th class="px-2 py-1 border">Join Date</th>
                        <th class="px-2 py-1 border">Status</th>
                        <th class="px-2 py-1 border">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($members) > 0): ?>
                        <?php $counter = $offset + 1; foreach ($members as $m): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-2 py-1 border text-center"><?= $counter++ ?></td>
                                <td class="px-2 py-1 border"><?= htmlspecialchars($m['member_no']) ?></td>
                                <td class="px-2 py-1 border"><?= htmlspecialchars($m['first_name']) ?></td>
                                <td class="px-2 py-1 border"><?= htmlspecialchars($m['second_name']) ?></td>
                                <td class="px-2 py-1 border"><?= htmlspecialchars($m['last_name']) ?></td>
                                <td class="px-2 py-1 border"><?= htmlspecialchars($m['phone']) ?></td>
                                <td class="px-2 py-1 border"><?= htmlspecialchars($m['email']) ?></td>
                                <td class="px-2 py-1 border"><?= htmlspecialchars($m['join_date']) ?></td>
                                <td class="px-2 py-1 border">
                                    <span class="px-1 py-0.5 rounded text-xs 
                                        <?= $m['status'] === 'active' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                                        <?= ucfirst($m['status']) ?>
                                    </span>
                                </td>
                                <td class="px-2 py-1 border text-center">
                                    <a href="edit_member.php?id=<?= $m['id'] ?>" class="text-green-800 hover:underline text-xs">Edit</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="text-center py-2 text-gray-500 text-xs">No members found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="mt-4 flex justify-center gap-1 flex-wrap text-xs">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <a href="?page=<?= $p ?><?= $search !== "" ? "&search=".urlencode($search) : "" ?>"
                       class="px-2 py-1 rounded border <?= $p == $page ? 'bg-green-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-200' ?>">
                        <?= $p ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>

    </div>
</main>
</body>
</html>
