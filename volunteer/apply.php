<?php
// apply.php?id=2 - the form for applying to one opportunity.
// @author King Kwabenna
require_once __DIR__ . '/includes/init.php';

$opportunity_id = (int) ($_GET['id'] ?? 0);
$opportunity    = get_opportunity($opportunity_id, $volunteer_id);

if ($opportunity === null) {
    flash('error', 'That opportunity is not available.');
    header('Location: index.php');
    exit;
}

// Already applied, or no longer open: go back to the details page, which explains why.
if ($opportunity['my_application_id'] !== null || !$opportunity['is_open']) {
    header('Location: opportunity.php?id=' . $opportunity_id);
    exit;
}

// What the form starts with: the phone number from the profile, the rest empty.
$volunteer = get_volunteer($volunteer_id);
$values = [
    'phone'        => $volunteer['phone'],
    'availability' => '',
    'experience'   => '',
    'message'      => '',
];
$error = '';

// When the form is sent, read what was typed, check it, and save it.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Each $_POST key matches the name="" of a field in apply_page().
    $values = [
        'phone'        => trim($_POST['phone'] ?? ''),
        'availability' => trim($_POST['availability'] ?? ''),
        'experience'   => trim($_POST['experience'] ?? ''),
        'message'      => trim($_POST['message'] ?? ''),
    ];

    if (!csrf_ok()) {
        $error = 'Your session expired. Please send the form again.';
    } else {
        $error = check_application($values);
    }

    if ($error === '') {
        $result = apply_to_opportunity($volunteer_id, $opportunity_id, $values);
        if ($result['ok']) {
            flash('success', 'Your application was sent to ' . $result['org'] . '. You will see their answer here.');
            // Go to another page, so a refresh does not send the application twice.
            header('Location: applications.php');
            exit;
        }
        $error = $result['error'];
    }
}

apply_page($volunteer_id, $opportunity, $values, $error);
