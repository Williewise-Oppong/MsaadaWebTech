<?php
// profile.php - view and edit the logged-in volunteer's profile, skills and password.
// @author King Kwabenna
require_once __DIR__ . '/includes/init.php';

$note      = '';
$note_type = 'error';
$p         = get_volunteer($volunteer_id);   // what the form starts with

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (!csrf_ok()) {
        $note = 'Your session expired. Please try again.';
    } elseif ($action === 'save_profile') {
        // Each $_POST key matches the name="" of a field in profile_page().
        $typed = [
            'first_name' => trim($_POST['first_name'] ?? ''),
            'last_name'  => trim($_POST['last_name'] ?? ''),
            'location'   => trim($_POST['location'] ?? ''),
            'phone'      => trim($_POST['phone'] ?? ''),
            'bio'        => trim($_POST['bio'] ?? ''),
        ];
        $error = check_profile($typed);
        if ($error === '') {
            save_volunteer($volunteer_id, $typed);
            flash('success', 'Profile saved.');
            // Reload the page, so a refresh does not send the form again.
            header('Location: profile.php');
            exit;
        }
        $note = $error;
        $p    = array_merge($p, $typed);   // keep what was typed, so nothing is lost
    } elseif ($action === 'add_skill') {
        $result = add_skill($volunteer_id, $_POST['skill'] ?? '');
        if ($result === 'added') {
            flash('success', 'Skill added.');
        } elseif ($result === 'exists') {
            flash('info', 'That skill is already on your list.');
        } else {
            flash('error', $result);
        }
        header('Location: profile.php#skills');
        exit;
    } elseif ($action === 'remove_skill') {
        remove_skill($volunteer_id, (string) ($_POST['skill'] ?? ''));
        flash('success', 'Skill removed.');
        header('Location: profile.php#skills');
        exit;
    } elseif ($action === 'change_password') {
        $error = change_password(
            $volunteer_id,
            (string) ($_POST['current_password'] ?? ''),
            (string) ($_POST['new_password'] ?? ''),
            (string) ($_POST['new_password_again'] ?? '')
        );
        if ($error === '') {
            session_regenerate_id(true);   // a new session id after a password change
            flash('success', 'Your password was changed.');
        } else {
            flash('error', $error);
        }
        header('Location: profile.php#password');
        exit;
    }
}

profile_page($volunteer_id, $p, $note, $note_type);
