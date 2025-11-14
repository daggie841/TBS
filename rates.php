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
include 'sidebar.php'; // optional

// --- Handle Add/Edit/Delete Actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        $name = trim($_POST['name']);
        $rate = floatval($_POST['rate']);

        if ($name && $rate >= 0) {
            $stmt = $conn->prepare("INSERT INTO interest_rates (name, rate) VALUES (?, ?)");
            $stmt->bind_param("sd", $name, $rate);
            $stmt->execute();
            $stmt->close();
            $success = "Interest rate added successfully!";
        } else {
            $error = "Please provide a valid name and rate.";
        }
    }

    // --- Delete Interest Rate ---
    if (isset($_POST['delete'])) {
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("DELETE FROM interest_rates WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $success = "Interest rate deleted successfully!";
    }

    // --- Edit Interest Rate ---
    if (isset($_POST['edit'])) {
        $id = intval($_POST['id']);
        $name = trim($_POST['name']);
        $rate = floatval($_POST['rate']);
        if ($name && $rate >= 0) {
            $stmt = $conn->prepare("UPDATE interest_rates SET name=?, rate=?, updated_at=NOW() WHERE id=?");
            $stmt->bind_param("sdi", $name, $rate, $id);
            $stmt->execute();
            $stmt->close();
            $success = "Interest rate updated successfully!";
        } else {
            $error = "Please provide a valid name and rate.";
        }
    }
}

// --- Fetch existing interest rates (Highest first) ---
$result = $conn->query("SELECT * FROM interest_rates ORDER BY rate DESC");
?>

<div class="p-4 md:ml-50 max-w-4xl">
    <h2 class="text-xl font-bold mb-4 text-center text-green-700">Manage Interest Rates</h2>

    <?php if(isset($success)): ?>
        <div class="mb-2 p-2 bg-green-600 text-white rounded text-sm"><?= $success ?></div>
    <?php endif; ?>
    <?php if(isset($error)): ?>
        <div class="mb-2 p-2 bg-red-600 text-white rounded text-sm"><?= $error ?></div>
    <?php endif; ?>

    <!-- Add or Edit Form -->
    <form method="POST" class="bg-white p-3 rounded shadow-md grid grid-cols-1 md:grid-cols-2 gap-3 mb-4 text-sm">
        <input type="hidden" name="id" value="<?= $_POST['edit_id'] ?? '' ?>">

        <div>
            <label class="block font-semibold mb-1">Name:</label>
            <input 
                type="text" 
                name="name" 
                placeholder="Enter interest name (e.g., Personal Loan)" 
                class="w-full p-1.5 border rounded" 
                required 
                value="<?= $_POST['edit_name'] ?? '' ?>">
        </div>

        <div>
            <label class="block font-semibold mb-1">Rate (%):</label>
            <input 
                type="number" 
                step="0.01" 
                name="rate" 
                placeholder="Enter interest rate (e.g., 12.5)" 
                class="w-full p-1.5 border rounded" 
                required 
                value="<?= $_POST['edit_rate'] ?? '' ?>">
        </div>

        <div class="md:col-span-2 text-center">
            <button 
                type="submit" 
                name="<?= isset($_POST['edit_id']) ? 'edit' : 'add' ?>" 
                class="bg-green-600 text-white px-3 py-1.5 rounded hover:bg-green-700">
                <?= isset($_POST['edit_id']) ? 'Update Rate' : 'Add Rate' ?>
            </button>
        </div>
    </form>

    <!-- Existing Interest Rates -->
    <h3 class="text-lg font-semibold mb-2 text-gray-700">Existing Interest Rates</h3>
    <table class="w-full border-collapse border text-xs">
        <thead>
            <tr class="bg-green-700 text-white">
                <th class="border px-2 py-1 text-left">#</th>
                <th class="border px-2 py-1 text-left">Name</th>
                <th class="border px-2 py-1 text-left">Rate (%)</th>
                <th class="border px-2 py-1 text-left">Created</th>
                <th class="border px-2 py-1 text-left">Updated</th>
                <th class="border px-2 py-1 text-left">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $count = 1;
            while($row = $result->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50">
                    <td class="border px-2 py-0.5"><?= $count++ ?></td>
                    <td class="border px-2 py-0.5"><?= htmlspecialchars($row['name']) ?></td>
                    <td class="border px-2 py-0.5 font-semibold text-green-700"><?= number_format($row['rate'], 2) ?></td>
                    <td class="border px-2 py-0.5"><?= $row['created_at'] ?></td>
                    <td class="border px-2 py-0.5"><?= $row['updated_at'] ?></td>
                    <td class="border px-2 py-0.5 text-center">
                        <!-- Edit -->
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="edit_id" value="<?= $row['id'] ?>">
                            <input type="hidden" name="edit_name" value="<?= htmlspecialchars($row['name']) ?>">
                            <input type="hidden" name="edit_rate" value="<?= $row['rate'] ?>">
                            <button type="submit" class="bg-green-600 text-white px-2 py-0.5 rounded hover:bg-green-700 text-xs">Edit</button>
                        </form>
                        <!-- Delete -->
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this rate?');">
                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                            <button type="submit" name="delete" class="bg-red-600 text-white px-2 py-0.5 rounded hover:bg-red-700 text-xs">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
