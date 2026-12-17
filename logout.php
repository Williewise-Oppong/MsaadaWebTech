<?php
// logout.php - ends the session and goes back to the log in page.
// Both the volunteer pages and the NGO pages link here.
session_start();

$_SESSION = [];   // forget who was logged in

// Remove the session cookie from the browser too.
if (ini_get('session.use_cookies')) {
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
}
session_destroy();

header('Location: index.php?loggedout=1');
exit;
