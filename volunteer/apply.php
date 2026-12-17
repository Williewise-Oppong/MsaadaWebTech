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

// Already applied, or closed: back to the details page.
if ($opportunity['my_application_id'] !== null || !$opportunity['is_open']) {
    header('Location: opportunity.php?id=' . $opportunity_id);
    exit;
}

// Form values: phone from the profile, the rest empty.
$volunteer = get_volunteer($volunteer_id);
$values = [
    'phone'        => $volunteer['phone'],
    'availability' => '',
    'experience'   => '',
    'message'      => '',
];
$error = '';

// Form sent: read, check, save.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Keys match the field names in apply_page().
    $values = [
        'phone'        => form_value($_POST, 'phone'),
        'availability' => form_value($_POST, 'availability'),
        'experience'   => form_value($_POST, 'experience'),
        'message'      => form_value($_POST, 'message'),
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
            // Go to another page, so a refresh can't apply twice.
            header('Location: applications.php');
            exit;
        }
        $error = $result['error'];
    }
}

apply_page($volunteer_id, $opportunity, $values, $error);
