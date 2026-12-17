<?php
// admin/includes/init.php
// Every admin page starts with this file.
//
// @author Ewurakua Amoah

require_once __DIR__ . '/../../includes/common.php';
start_session();

// Not logged in? Go to the log in page.
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}
// Not an admin (role 2)? Go to your own home page.
if (($_SESSION['role'] ?? null) !== 2) {
    header('Location: ' . home_page($_SESSION['role'] ?? 0, '../'));
    exit;
}

// The logged-in admin's id
$admin_id = (int) $_SESSION['user_id'];

require_once __DIR__ . '/functions.php';   // database queries
require_once __DIR__ . '/layout.php';      // page start and end

// Account gone? Log out.
kick_out_if_blocked($admin_id, '../');
