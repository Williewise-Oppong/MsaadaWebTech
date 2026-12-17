<?php
// opportunity.php?id=2&applicant=3 - one opportunity and its applicants.
require_once __DIR__ . '/includes/init.php';

$opportunity = get_opportunity($_GET['id'] ?? 0);
if ($opportunity === null) {
    header('Location: index.php');
    exit;
}

$applicant_id = (int) ($_GET['applicant'] ?? 0);
$note     = '';
$top_note = isset($_GET['published']) ? 'Published. Volunteers can now see and apply for this opportunity.' : '';

// A form sent without the right secret code (for example from another website) changes nothing.
$csrf_bad = $_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_ok();
if ($csrf_bad) {
    $top_note = 'Your session expired. Please try again.';
}

// When Publish is pressed on a draft, make it open.
if (!$csrf_bad && ($_POST['action'] ?? '') === 'publish') {
    // Both dates are YYYY-MM-DD, so comparing them as text compares the dates.
    if ($opportunity['deadline'] !== null && $opportunity['deadline'] < date('Y-m-d')) {
        $top_note = 'The deadline of this draft has already passed, so it cannot be published.';
    } elseif (publish_opportunity($opportunity['id'], $ngo_id)) {
        // Reload the page, so a refresh does not send the form again.
        header('Location: opportunity.php?id=' . (int) $opportunity['id'] . '&published=1');
        exit;
    }
}

// When Accept or Reject is pressed, save the decision for this applicant.
// get_opportunity() above already checked this opportunity belongs to this NGO.
$decision = $_POST['decision'] ?? '';
if (!$csrf_bad && in_array($decision, ['accepted', 'rejected'], true) && $applicant_id > 0) {
    set_application_status($opportunity['id'], $applicant_id, $decision);
    $applicant = pick_applicant(get_applicants($opportunity['id']), $applicant_id);
    if ($applicant !== null) {
        $note = 'You ' . $decision . ' ' . $applicant['name'] . '.';
    }
}

formopportunity_page($opportunity, $applicant_id, $note, $top_note);
