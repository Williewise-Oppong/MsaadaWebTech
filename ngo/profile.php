<?php
// profile.php - edit the NGO's profile and change its password.
// Two forms. The hidden "action" field says which one was sent.
//@author Ewurakua Amoah
require_once __DIR__ . '/includes/init.php'; // also gives us $ngo_id

$note  = '';
$saved = get_profile($ngo_id);   // what is saved now
$p     = $saved;                 // what the form shows

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = form_value($_POST, 'action');

    if (!csrf_ok()) {
        // Wrong or missing secret code: save nothing
        $note = 'Your session expired. Please try again.';
    } elseif ($action === 'save_profile') {
        $p = [
            'org_name'     => form_value($_POST, 'org_name'),
            'mission'      => form_value($_POST, 'mission'),
            'location'     => form_value($_POST, 'location'),
            'focus_area'   => form_value($_POST, 'focus_area'),
            'company_size' => form_value($_POST, 'company_size'),
        ];

        // Dropdowns must use a value from the list.
        // An old value may stay if it is not changed.
        $area_ok = in_array($p['focus_area'], ngo_focus_areas(), true) || $p['focus_area'] === (string) $saved['focus_area'];
        $size_ok = in_array($p['company_size'], ngo_sizes(), true) || $p['company_size'] === (string) $saved['company_size'];

        // Same limits as NGO sign up.
        if ($p['org_name'] === '') {
            $note = 'Please enter your organisation name.';
        } elseif (mb_strlen($p['org_name']) > 100 || mb_strlen($p['location']) > 100) {
            $note = 'The organisation name and the location can have up to 100 characters.';   // columns hold 100
        } elseif (mb_strlen($p['mission']) > 1000) {
            $note = 'The mission can have up to 1000 characters.';
        } elseif (!$area_ok || !$size_ok) {
            $note = 'Please choose a focus area and an organisation size from the lists.';
        } else {
            save_profile($ngo_id, $p);
            // Reload, so a refresh can't send it again.
            header('Location: profile.php?saved=1');
            exit;
        }
    } elseif ($action === 'change_password') {
        // Same function as the volunteer profile.
        $note = change_password(
            $ngo_id,
            form_value($_POST, 'current_password', false),   // false: keep spaces
            form_value($_POST, 'new_password', false),
            form_value($_POST, 'new_password_again', false)
        );
        if ($note === '') {
            session_regenerate_id(true);   // new session id
            header('Location: profile.php?password=1');
            exit;
        }
    }
} elseif (isset($_GET['saved'])) {
    $note = 'Profile saved.';
} elseif (isset($_GET['password'])) {
    $note = 'Your password was changed.';
}

formprofile_page($ngo_id, $p, $note);
