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

    if ($p['org_name'] === '') {
        $note = 'Please enter your organisation name.';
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
