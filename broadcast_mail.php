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
// email_broadcast.php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';
require 'config.php';

$flash = [];

// Default values
$today = date("Y-m-d");
$default_subject = "Next Meeting";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = htmlspecialchars(trim($_POST['subject']));
    $body    = trim($_POST['body']); // do not htmlspecialchars here to allow HTML from editor
    $date    = htmlspecialchars(trim($_POST['date']));

    if (empty($subject) || empty($body) || empty($date)) {
        $flash[] = ['type' => 'error', 'msg' => 'All fields are required.'];
    } else {
        $stmt = $conn->prepare("SELECT email FROM members WHERE email IS NOT NULL AND email <> ''");
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $email = filter_var($row['email'], FILTER_SANITIZE_EMAIL);

                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) continue;

                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'douglasnjuguna76@gmail.com';
                    $mail->Password   = 'yfuyqviauwuxmhfo';
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = 587;

                    // No-reply sender
                    $mail->setFrom('no-reply@yourdomain.com', 'Mpeketoni Group'); // always your Gmail
                    $mail->addAddress($email);

                    $mail->isHTML(true);
                    $mail->Subject = $subject . " | " . $date;
                    $mail->Body    = $body;
                    $mail->AltBody = strip_tags($body);

                    $mail->send();
                    $flash[] = ['type' => 'success', 'msg' => "✅ Sent to: $email"];
                } catch (Exception $e) {
                    $flash[] = ['type' => 'error', 'msg' => "❌ Failed: $email — {$mail->ErrorInfo}"];
                }
            }
        } else {
            $flash[] = ['type' => 'error', 'msg' => 'No emails found in the database.'];
        }
    }
}
include 'sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Email Broadcast</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- Quill Editor -->
  <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
  <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
</head>
<body class="bg-gray-100 p-4">
  <div class="max-w-2xl mx-auto bg-white rounded-xl shadow p-4">
    <h1 class="text-lg font-bold mb-2">📧 Send Bulk Email</h1>

    <?php if (!empty($flash)): ?>
      <div class="space-y-1 mb-2">
        <?php foreach ($flash as $msg): ?>
          <div class="p-2 rounded text-white text-sm
            <?= $msg['type'] === 'success' ? 'bg-green-500' : 'bg-red-500' ?>">
            <?= htmlspecialchars($msg['msg']) ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" class="space-y-2">
      <div>
        <label class="block text-xs font-semibold">Subject</label>
        <input type="text" name="subject" required 
          value="<?= $default_subject ?>"
          class="w-full p-2 border rounded-md text-sm">
      </div>

      <div>
        <label class="block text-xs font-semibold">Date</label>
        <input type="date" name="date" required 
          value="<?= $today ?>"
          class="w-full p-2 border rounded-md text-sm">
      </div>

      <div>
        <label class="block text-xs font-semibold">Message Body</label>
        <!-- Quill editor container -->
        <div id="editor" class="bg-white border rounded-md h-40"></div>
        <!-- Hidden input to hold HTML -->
        <input type="hidden" name="body" id="bodyInput">
      </div>

      <button type="submit" 
        class="w-full bg-green-600 hover:bg-green-700 text-white py-2 rounded-md text-sm">
        Send Email to All Members
      </button>
    </form>
  </div>

  <script>
    // Init Quill
    var quill = new Quill('#editor', {
      theme: 'snow',
      modules: {
        toolbar: [
          ['bold', 'italic', 'underline'],
          [{ 'color': [] }, { 'background': [] }],
          [{ 'list': 'ordered' }, { 'list': 'bullet' }],
          ['clean']
        ]
      }
    });

    // Copy HTML to hidden input before submit
    document.querySelector('form').onsubmit = function() {
      document.getElementById('bodyInput').value = quill.root.innerHTML;
    };
  </script>
</body>
</html>
