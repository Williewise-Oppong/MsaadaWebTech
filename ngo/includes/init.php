<?php
// init.php
// Every page file starts by including this one file.
// It loads all the function files, so pages never repeat the same require lines.
//
// @author Ewurakua Amoah

session_start();

// Only logged-in NGOs (role 1) may use these pages. Everyone else goes to the login page.
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? null) !== 1) {
    header('Location: ../index.php');
    exit;
}

// The logged-in NGO's id. Every page can use $ngo_id.
$ngo_id = (int) $_SESSION['user_id'];

require_once __DIR__ . '/functions.php';   // helpers + database queries
require_once __DIR__ . '/layout.php';      // header, footer, page start and end
require_once __DIR__ . '/components.php';  // small reusable pieces (cards, buttons, rows)
require_once __DIR__ . '/pages.php';       // one function per full page

// Blocked by an admin while logged in? Log out now.
kick_out_if_blocked($ngo_id, '../');
