<?php
// opportunity.php?id=2&applicant=3 - one opportunity and its applicants.
require_once __DIR__ . '/includes/init.php';

$opportunity = get_opportunity($_GET['id'] ?? 0);
if ($opportunity === null) {
    header('Location: index.php');
    exit;
}

$applicant_id = $_GET['applicant'] ?? 0;
$note = '';

// BACKEND: when Accept or Reject is pressed, save $_POST['decision'] for this applicant.
// Here we only show a message so you can see where it goes.
if (isset($_POST['decision'])) {
    $applicant = pick_applicant(get_applicants($opportunity['id']), $applicant_id);
    $note = 'You ' . $_POST['decision'] . ' ' . $applicant['name'] . '.';
}

render_opportunity_page($opportunity, $applicant_id, $note);
