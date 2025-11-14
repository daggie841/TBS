<?php
// session_init.php — include at top of every admin page BEFORE output
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_name('admin_session_v1');
session_set_cookie_params([
    'lifetime' => 0,               // session cookie until browser close
    'path' => '/',
    'domain' => $_SERVER['HTTP_HOST'],
    'secure' => $secure,           // only send cookie over HTTPS
    'httponly' => true,            // not accessible to JS
    'samesite' => 'Lax'            // or 'Strict' depending on needs
]);
session_start();

// regenerate session ID on privilege change / occasionally
if (empty($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = time();
}
