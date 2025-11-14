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
include '../admin/config.php'; // ensure $pdo connection exists (not $conn)

include 'sidebar.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_no = trim($_POST['member_no']);
    $first_name = trim($_POST['first_name']);
    $second_name = trim($_POST['second_name']);
    $last_name = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $join_date = $_POST['join_date'];
    $status = $_POST['status'];
    $password = password_hash($member_no, PASSWORD_DEFAULT); // store ID as password

    // --- Check each duplicate separately ---
    $duplicate_check = $conn->prepare("SELECT member_no, phone, email FROM members 
                                       WHERE member_no = ? OR phone = ? OR email = ?");
    $duplicate_check->bind_param("sss", $member_no, $phone, $email);
    $duplicate_check->execute();
    $result = $duplicate_check->get_result();

    if ($result->num_rows > 0) {
        $existing = $result->fetch_assoc();

        if ($existing['member_no'] === $member_no) {
            $message = "❌ Error: Member ID already exists!";
        } elseif ($existing['phone'] === $phone) {
            $message = "❌ Error: Phone number already registered!";
        } elseif ($existing['email'] === $email) {
            $message = "❌ Error: Email address already registered!";
        }
    } else {
        // --- Insert new member ---
        $stmt = $conn->prepare("INSERT INTO members 
            (member_no, first_name, second_name, last_name, phone, email, join_date, status, password) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssss", $member_no, $first_name, $second_name, $last_name, 
                          $phone, $email, $join_date, $status, $password);

        if ($stmt->execute()) {
            $message = "✅ Member added successfully!";
        } else {
            $message = "❌ Error: " . $stmt->error;
        }
        $stmt->close();
    }

    $duplicate_check->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Member</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex flex-col items-center">
    <main class="flex-grow flex items-center justify-center w-full">
        <div class="bg-white p-6 rounded-xl shadow-lg w-full max-w-3xl">
            <h2 class="text-xl font-semibold text-center mb-4">Add New Member</h2>

            <?php if (!empty($message)): ?>
                <div class="mb-4 text-center p-2 rounded-lg text-sm
                            <?= strpos($message, '✅') !== false ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <form method="post" class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-gray-700 text-sm">ID Number:</label>
                    <input type="text" name="member_no" required 
                           class="w-full p-1.5 border rounded-lg text-sm focus:ring focus:ring-green-300"
                           placeholder="Enter member ID number">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm">First Name:</label>
                    <input type="text" name="first_name" required 
                           class="w-full p-1.5 border rounded-lg text-sm focus:ring focus:ring-green-300"
                           placeholder="Enter first name">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm">Second Name:</label>
                    <input type="text" name="second_name" 
                           class="w-full p-1.5 border rounded-lg text-sm focus:ring focus:ring-green-300"
                           placeholder="Enter second name">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm">Last Name:</label>
                    <input type="text" name="last_name" required 
                           class="w-full p-1.5 border rounded-lg text-sm focus:ring focus:ring-green-300"
                           placeholder="Enter last name">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm">Phone:</label>
                    <input type="text" name="phone" required 
                           class="w-full p-1.5 border rounded-lg text-sm focus:ring focus:ring-green-300"
                           placeholder="Enter phone number">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm">Email:</label>
                    <input type="email" name="email" required 
                           class="w-full p-1.5 border rounded-lg text-sm focus:ring focus:ring-green-300"
                           placeholder="Enter email address">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm">Join Date:</label>
                    <input type="date" name="join_date" required 
                           class="w-full p-1.5 border rounded-lg text-sm focus:ring focus:ring-green-300">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm">Status:</label>
                    <select name="status" class="w-full p-1.5 border rounded-lg text-sm focus:ring focus:ring-green-300">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>

                <div class="col-span-2">
                    <button type="submit" 
                            class="w-full bg-green-600 text-white py-2 rounded-lg hover:bg-green-700 transition text-sm">
                        Save Member
                    </button>
                </div>
            </form>

            <div class="text-center mt-3">
                <a href="list_members.php" class="text-green-600 hover:underline text-sm">View All Members</a>
            </div>
        </div>
    </main>
</body>
</html>
