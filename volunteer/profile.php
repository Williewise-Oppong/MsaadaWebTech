<?php
// profile.php - the volunteer's profile, skills and password.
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
        // Keys match the field names in profile_page().
        $typed = [
            'first_name' => form_value($_POST, 'first_name'),
            'last_name'  => form_value($_POST, 'last_name'),
            'location'   => form_value($_POST, 'location'),
            'phone'      => form_value($_POST, 'phone'),
            'bio'        => form_value($_POST, 'bio'),
        ];
        $error = check_profile($typed);
        if ($error === '') {
            save_volunteer($volunteer_id, $typed);
            flash('success', 'Profile saved.');
            // Reload, so a refresh can't send it again.
            header('Location: profile.php');
            exit;
        }
        $note = $error;
        $p    = array_merge($p, $typed);   // keep what was typed
    } elseif ($action === 'add_skill') {
        $result = add_skill($volunteer_id, form_value($_POST, 'skill'));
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
        remove_skill($volunteer_id, form_value($_POST, 'skill', false));   // exact name
        flash('success', 'Skill removed.');
        header('Location: profile.php#skills');
        exit;
    } elseif ($action === 'change_password') {
        $error = change_password(
            $volunteer_id,
            form_value($_POST, 'current_password', false),   // false: keep spaces
            form_value($_POST, 'new_password', false),
            form_value($_POST, 'new_password_again', false)
        );
        if ($error === '') {
            session_regenerate_id(true);   // new session id
            flash('success', 'Your password was changed.');
        } else {
            flash('error', $error);
        }
        header('Location: profile.php#password');
        exit;
    }
}

profile_page($volunteer_id, $p, $note, $note_type);
