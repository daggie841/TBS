<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require 'admin/session_init.php';
require 'admin/role_check.php';


allow_roles(['super_admin']);

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin/login.php");
    exit;
}

include 'sidebar.php';

if (empty($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = time();
}

require_once 'admin/config.php';

// --- Fetch all admins with their role names ---
try {
    $stmt = $pdo->query("
        SELECT a.id, a.username, a.email, r.role_name AS role, a.status, a.created_at, a.last_login 
        FROM admins a
        LEFT JOIN admin_roles r ON a.role = r.id
        ORDER BY a.id ASC
    ");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("DB query error: " . htmlspecialchars($e->getMessage()));
}

// --- Fetch available roles for dropdown (super admin use) ---
try {
    $rolesStmt = $pdo->query("SELECT id, role_name FROM admin_roles ORDER BY role_name ASC");
    $roles = $rolesStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $roles = [];
}

// --- Handle AJAX update request ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'], $_POST['id'])) {
    header('Content-Type: application/json');

    if ($_SESSION['role'] !== 'super_admin') {
        echo json_encode(['success' => false, 'message' => 'Access denied']);
        exit;
    }

    $id = intval($_POST['id']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $role = trim($_POST['role']);
    $status = trim($_POST['status']);

    try {
        $stmt = $pdo->prepare("UPDATE admins SET username = :username, email = :email, role = :role, status = :status WHERE id = :id");
        $stmt->execute([
            'username' => $username,
            'email' => $email,
            'role' => $role,
            'status' => $status,
            'id' => $id
        ]);
        echo json_encode(['success' => true, 'message' => 'Admin updated successfully']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}
?>

<body class="bg-gray-100 overflow-x-hidden">
<div class="container mx-auto ml-[200px] py-4 px-4">
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-bold text-gray-800">Admin Records</h1>
        <?php if ($_SESSION['role'] === 'super_admin'): ?>
            <a href="add_admin.php" class="bg-green-600 text-white px-3 py-1.5 rounded hover:bg-green-700">Add Admin</a>
        <?php endif; ?>
    </div>

    <div id="msg" class="fixed top-4 right-4 px-4 py-2 rounded shadow text-white hidden"></div>

    <div class="bg-white shadow-md rounded-lg w-full">
        <table class="w-full text-sm">
            <thead class="bg-green-500 text-white text-left">
                <tr>
                    <th class="py-2 px-3">ID</th>
                    <th class="py-2 px-3">Username</th>
                    <th class="py-2 px-3">Email</th>
                    <th class="py-2 px-3">Role</th>
                    <th class="py-2 px-3">Status</th>
                    <th class="py-2 px-3">Created At</th>
                    <th class="py-2 px-3">Last Login</th>
                    <th class="py-2 px-3">Actions</th>
                </tr>
            </thead>
            <tbody class="text-gray-700">
                <?php foreach ($admins as $row): ?>
                    <tr class="border-b hover:bg-green-50" data-id="<?= $row['id'] ?>">
                        <td class="py-1 px-3"><?= htmlspecialchars($row['id']) ?></td>
                        <td class="py-1 px-3 editable" data-field="username"><?= htmlspecialchars($row['username']) ?></td>
                        <td class="py-1 px-3 editable" data-field="email"><?= htmlspecialchars($row['email']) ?></td>
                        <td class="py-1 px-3 editable" data-field="role" data-value="<?= htmlspecialchars($row['role']) ?>">
                            <?= htmlspecialchars($row['role']) ?>
                        </td>
                        <td class="py-1 px-3 editable" data-field="status"><?= htmlspecialchars($row['status']) ?></td>
                        <td class="py-1 px-3"><?= htmlspecialchars($row['created_at']) ?></td>
                        <td class="py-1 px-3"><?= htmlspecialchars($row['last_login']) ?></td>
                        <td class="py-1 px-3">
                            <?php if ($_SESSION['role'] === 'super_admin'): ?>
                                <button class="edit-btn bg-green-600 text-white px-2 py-0.5 rounded hover:bg-green-700 text-sm">Edit</button>
                                <button class="save-btn bg-green-600 text-white px-2 py-0.5 rounded hover:bg-green-700 text-sm hidden">Save</button>
                            <?php else: ?>
                                <span class="text-gray-400 text-xs">Read-only</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const row = this.closest('tr');
        this.classList.add('hidden');
        row.querySelector('.save-btn').classList.remove('hidden');
        row.querySelectorAll('.editable').forEach(cell => {
            const val = cell.textContent.trim();
            const field = cell.dataset.field;

            if (field === 'status') {
                cell.innerHTML = `
                    <select class="border rounded px-2 py-0.5 text-sm">
                        <option value="active" ${val === 'active' ? 'selected' : ''}>Active</option>
                        <option value="inactive" ${val === 'inactive' ? 'selected' : ''}>Inactive</option>
                        <option value="suspended" ${val === 'suspended' ? 'selected' : ''}>Suspended</option>
                    </select>`;
            } else if (field === 'role') {
                const roles = <?= json_encode($roles) ?>;
                let options = roles.map(r => 
                    `<option value="${r.id}" ${r.role_name === val ? 'selected' : ''}>${r.role_name}</option>`
                ).join('');
                cell.innerHTML = `<select class="border rounded px-2 py-0.5 text-sm">${options}</select>`;
            } else {
                cell.innerHTML = `<input type="text" class="border rounded px-2 py-0.5 text-sm w-full" value="${val}">`;
            }
        });
    });
});

document.querySelectorAll('.save-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const row = this.closest('tr');
        const id = row.dataset.id;
        const data = {
            ajax: 1,
            id: id,
            username: row.querySelector('[data-field="username"] input').value.trim(),
            email: row.querySelector('[data-field="email"] input').value.trim(),
            role: row.querySelector('[data-field="role"] select').value.trim(),
            status: row.querySelector('[data-field="status"] select').value.trim()
        };

        fetch('', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams(data).toString()
        })
        .then(r => r.json())
        .then(res => {
            const msg = document.getElementById('msg');
            msg.textContent = res.message;
            msg.className = 'fixed top-4 right-4 px-4 py-2 rounded shadow text-white ' + (res.success ? 'bg-green-600' : 'bg-red-600');
            msg.classList.remove('hidden');
            setTimeout(() => msg.classList.add('hidden'), 4000);

            if (res.success) location.reload();
        });
    });
});
</script>
</body>
