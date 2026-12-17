<?php
// profile.php - view and edit the logged-in NGO's profile.
require_once __DIR__ . '/includes/init.php'; // also gives us $ngo_id

$note = '';

// When the form is sent, check it and save it.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $p = [
        'org_name'     => trim($_POST['org_name'] ?? ''),
        'mission'      => trim($_POST['mission'] ?? ''),
        'location'     => trim($_POST['location'] ?? ''),
        'focus_area'   => trim($_POST['focus_area'] ?? ''),
        'company_size' => trim($_POST['company_size'] ?? ''),
    ];

    // Same limits as the NGO sign-up form, so the database never refuses the save.
    if (!csrf_ok()) {
        // No secret code, or the wrong one: maybe sent from another website. Save nothing.
        $note = 'Your session expired. Please try again.';
    } elseif ($p['org_name'] === '') {
        $note = 'Please enter your organisation name.';
    } elseif (mb_strlen($p['org_name']) > 100 || mb_strlen($p['location']) > 100) {
        $note = 'The organisation name and the location can have up to 100 characters.';   // both varchar(100)
    } elseif (mb_strlen($p['mission']) > 1000) {
        $note = 'The mission can have up to 1000 characters.';
    } else {
        save_profile($ngo_id, $p);
        // Reload the page, so a refresh does not send the form again.
        header('Location: profile.php?saved=1');
        exit;
    }
} else {
    $p = get_profile($ngo_id);
    if (isset($_GET['saved'])) {
        $note = 'Profile saved.';
    }
}

formprofile_page($ngo_id, $p, $note);
