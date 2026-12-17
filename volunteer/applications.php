<?php
// applications.php - everything this volunteer has applied for, with the NGO's answers.
// applications.php?status=pending shows only one kind (pending, accepted or rejected).
//
// @author King Kwabenna
require_once __DIR__ . '/includes/init.php';

// When "Yes, withdraw" is pressed, take the application back.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'withdraw') {
    if (!csrf_ok()) {
        flash('error', 'Your session expired. Please try again.');
    } elseif (withdraw_application($volunteer_id, (int) ($_POST['application_id'] ?? 0))) {
        flash('success', 'Your application was withdrawn.');
    } else {
        flash('error', 'That application could not be withdrawn. It may already have an answer.');
    }
    // Reload the page, so a refresh does not send the form again.
    header('Location: applications.php');
    exit;
}

$status = (string) ($_GET['status'] ?? '');
if (!in_array($status, ['pending', 'accepted', 'rejected'], true)) {
    $status = '';
}

applications_page($volunteer_id, $status);
