<?php
require '../admin/session_init.php';
require '../admin/helpers.php';
require '../admin/config.php';
include 'sidebar.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

if (empty($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = time();
}

$admin_id = $_SESSION['admin_id'];
$success = $error = "";

// --- Handle Add/Edit/Delete/Resubmit Actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['add'])) {
            $name = trim($_POST['name']);
            $rate = floatval($_POST['rate']);
            if ($name && $rate >= 0) {
                $stmt = $pdo->prepare("INSERT INTO interest_rates (name, rate, created_by, approval_status, action_type)
                    VALUES (?, ?, ?, 'pending', 'add')");
                $stmt->execute([$name, $rate, $admin_id]);
                $success = "Interest rate submitted for approval.";
            } else $error = "Please provide a valid name and rate.";
        }

        if (isset($_POST['update'])) {
            $id = intval($_POST['id']);
            $name = trim($_POST['name']);
            $rate = floatval($_POST['rate']);
            if ($name && $rate >= 0) {
                $stmt = $pdo->prepare("UPDATE interest_rates 
                    SET name=?, rate=?, updated_at=NOW(), approval_status='pending', action_type='edit', created_by=? 
                    WHERE id=?");
                $stmt->execute([$name, $rate, $admin_id, $id]);
                $success = "Update request submitted for approval.";
            } else $error = "Please provide a valid name and rate.";
        }

        if (isset($_POST['delete'])) {
            $id = intval($_POST['id']);
            $stmt = $pdo->prepare("UPDATE interest_rates 
                SET approval_status='pending', action_type='delete', created_by=? WHERE id=?");
            $stmt->execute([$admin_id, $id]);
            $success = "Delete request submitted for approval.";
        }

        if (isset($_POST['resubmit'])) {
            $id = intval($_POST['id']);
            $stmt = $pdo->prepare("UPDATE interest_rates 
                SET approval_status='pending', action_type='edit', created_by=?, updated_at=NOW() WHERE id=?");
            $stmt->execute([$admin_id, $id]);
            $success = "Resubmitted for approval.";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

$stmt = $pdo->query("SELECT * FROM interest_rates ORDER BY rate DESC");
$rates = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="p-4 md:ml-50 max-w-4xl">
    <h2 class="text-xl font-bold mb-4 text-center text-green-700">Manage Interest Rates (Manager)</h2>

    <?php if ($success): ?>
        <div class="mb-2 p-2 bg-green-600 text-white rounded text-sm"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="mb-2 p-2 bg-red-600 text-white rounded text-sm"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Add Form -->
    <form method="POST" class="bg-white p-3 rounded shadow-md grid grid-cols-1 md:grid-cols-2 gap-3 mb-4 text-sm">
        <div>
            <label class="block font-semibold mb-1">Name:</label>
            <input type="text" name="name" class="w-full p-1.5 border rounded" placeholder="e.g. Personal Loan" required>
        </div>
        <div>
            <label class="block font-semibold mb-1">Rate (%):</label>
            <input type="number" step="0.01" name="rate" class="w-full p-1.5 border rounded" placeholder="e.g. 12.5" required>
        </div>
        <div class="md:col-span-2 text-center">
            <button type="submit" name="add" class="bg-green-600 text-white px-3 py-1.5 rounded hover:bg-green-700">
                Add Interest Rate
            </button>
        </div>
    </form>

    <!-- Table -->
    <table class="w-full border-collapse border text-xs">
        <thead>
            <tr class="bg-green-700 text-white">
                <th class="border px-2 py-1">#</th>
                <th class="border px-2 py-1">Name</th>
                <th class="border px-2 py-1">Rate (%)</th>
                <th class="border px-2 py-1">Status</th>
                <th class="border px-2 py-1">Type</th>
                <th class="border px-2 py-1">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rates): $count=1; foreach ($rates as $row): ?>
                <tr class="hover:bg-gray-50">
                    <td class="border px-2 py-0.5"><?= $count++ ?></td>
                    <td class="border px-2 py-0.5"><?= htmlspecialchars($row['name']) ?></td>
                    <td class="border px-2 py-0.5"><?= number_format($row['rate'], 2) ?></td>
                    <td class="border px-2 py-0.5 font-semibold">
                        <?php
                            if ($row['approval_status'] === 'approved') echo "<span class='text-green-700'>Approved</span>";
                            elseif ($row['approval_status'] === 'rejected') echo "<span class='text-red-700'>Rejected</span>";
                            else echo "<span class='text-yellow-600'>Pending</span>";
                        ?>
                    </td>
                    <td class="border px-2 py-0.5"><?= ucfirst($row['action_type']) ?></td>
                    <td class="border px-2 py-0.5 text-center">
                        <?php if ($row['approval_status'] === 'approved'): ?>
                            <button type="button"
                                onclick="openEditModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>', <?= $row['rate'] ?>)"
                                class="bg-blue-600 text-white px-2 py-0.5 rounded hover:bg-blue-700 text-xs">Edit</button>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Submit delete request?');">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button type="submit" name="delete" class="bg-red-600 text-white px-2 py-0.5 rounded hover:bg-red-700 text-xs">Delete</button>
                            </form>

                        <?php elseif ($row['approval_status'] === 'rejected'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <button type="submit" name="resubmit" class="bg-yellow-600 text-white px-2 py-0.5 rounded hover:bg-yellow-700 text-xs">Resubmit</button>
                            </form>

                        <?php else: ?>
                            <span class="text-gray-500 italic">Pending approval</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="6" class="text-center py-2 text-gray-500">No rates found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Edit Modal -->
<div id="editModal" class="fixed inset-0 bg-black bg-opacity-40 flex items-center justify-center hidden">
    <div class="bg-white p-5 rounded-lg w-96 relative">
        <h3 class="text-lg font-semibold mb-3 text-green-700">Edit Interest Rate</h3>
        <form method="POST" id="editForm">
            <input type="hidden" name="id" id="editId">
            <div class="mb-3">
                <label class="block font-semibold mb-1">Name:</label>
                <input type="text" name="name" id="editName" class="w-full border p-2 rounded" required>
            </div>
            <div class="mb-3">
                <label class="block font-semibold mb-1">Rate (%):</label>
                <input type="number" step="0.01" name="rate" id="editRate" class="w-full border p-2 rounded" required>
            </div>
            <div class="text-center">
                <button type="submit" name="update" id="updateBtn"
                    class="bg-blue-600 text-white px-4 py-1.5 rounded hover:bg-blue-700">Update</button>
            </div>
        </form>
        <button onclick="closeModal()" class="absolute top-2 right-3 text-gray-600 hover:text-black">&times;</button>
        <p id="timerNotice" class="text-xs text-gray-500 text-center mt-2"></p>
    </div>
</div>

<script>
function openEditModal(id, name, rate) {
    const modal = document.getElementById('editModal');
    modal.classList.remove('hidden');
    document.getElementById('editId').value = id;
    document.getElementById('editName').value = name;
    document.getElementById('editRate').value = rate;
    document.getElementById('editName').disabled = false;
    document.getElementById('editRate').disabled = false;
    document.getElementById('updateBtn').disabled = false;
    document.getElementById('timerNotice').textContent = "Editable for 10 seconds...";

    // Auto lock after 10 seconds
    setTimeout(() => {
        document.getElementById('editName').disabled = true;
        document.getElementById('editRate').disabled = true;
        document.getElementById('updateBtn').disabled = true;
        document.getElementById('timerNotice').textContent = "Editing time expired. Request approval to edit again.";
    }, 10000);
}

function closeModal() {
    document.getElementById('editModal').classList.add('hidden');
}
</script>
