<?php
// opportunity.php?id=2&applicant=3 - one opportunity and its applicants.
require_once __DIR__ . '/includes/init.php';

$opportunity = get_opportunity($_GET['id'] ?? 0);
if ($opportunity === null) {
    header('Location: index.php');
    exit;
}

$applicant_id = (int) ($_GET['applicant'] ?? 0);
$note = '';

// When Accept or Reject is pressed, save the decision for this applicant.
// get_opportunity() above already checked this opportunity belongs to this NGO.
$decision = $_POST['decision'] ?? '';
if (in_array($decision, ['accepted', 'rejected'], true) && $applicant_id > 0) {
    set_application_status($opportunity['id'], $applicant_id, $decision);
    $applicant = pick_applicant(get_applicants($opportunity['id']), $applicant_id);
    if ($applicant !== null) {
        $note = 'You ' . $decision . ' ' . $applicant['name'] . '.';
    }
}

formopportunity_page($opportunity, $applicant_id, $note);
