<?php
// init.php
// Every volunteer page starts by including this one file.
// It checks who is logged in, then loads all the other include files, so pages never repeat
// the same require lines. (Same idea as ngo/includes/init.php.)
//
// @author King Kwabenna, Ewurakua Amoah (log out blocked volunteers)

session_start();

// Only logged-in volunteers (role 0) may use these pages.
// An NGO that lands here is sent to its own dashboard. Everyone else goes to the login page.
$logged_in = isset($_SESSION['user_id']);
if (!$logged_in || ($_SESSION['role'] ?? null) !== 0) {
    if (isset($_GET['partial'])) {
        // A background request from volunteer.js: just say "not allowed", the script handles it.
        http_response_code(401);
        exit;
    }
    $is_ngo = $logged_in && ($_SESSION['role'] ?? null) === 1;
    header('Location: ' . ($is_ngo ? '../ngo/index.php' : '../index.php'));
    exit;
}

// The logged-in volunteer's id. Every page can use $volunteer_id.
$volunteer_id = (int) $_SESSION['user_id'];

require_once __DIR__ . '/../../includes/forms.php';  // text boxes and dropdowns shared with the public pages
require_once __DIR__ . '/functions.php';   // helpers + database queries
require_once __DIR__ . '/layout.php';      // header, footer, page start and end
require_once __DIR__ . '/components.php';  // small reusable pieces (cards, buttons, rows)
require_once __DIR__ . '/pages.php';       // one function per full page

use_friendly_errors();                     // a calm error page instead of a PHP error dump

// Blocked by an admin while logged in? Log out now.
if (isset($_GET['partial']) && user_status($volunteer_id) === 'blocked') {
    http_response_code(401);   // live search: volunteer.js sends them to the log in page
    exit;
}
kick_out_if_blocked($volunteer_id, '../');
