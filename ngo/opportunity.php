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

// Wrong or missing secret code: change nothing.
$csrf_bad = $_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_ok();
if ($csrf_bad) {
    $top_note = 'Your session expired. Please try again.';
}

// Publish pressed: open the draft.
if (!$csrf_bad && ($_POST['action'] ?? '') === 'publish') {
    // Deadline before today?
    if ($opportunity['deadline'] !== null && $opportunity['deadline'] < date('Y-m-d')) {
        $top_note = 'The deadline of this draft has already passed, so it cannot be published.';
    } elseif (publish_opportunity($opportunity['id'], $ngo_id)) {
        // Reload, so a refresh can't send it again.
        header('Location: opportunity.php?id=' . (int) $opportunity['id'] . '&published=1');
        exit;
    }
}

// Accept or Reject pressed: save it.
$decision = $_POST['decision'] ?? '';
if (!$csrf_bad && in_array($decision, ['accepted', 'rejected'], true) && $applicant_id > 0) {
    set_application_status($opportunity['id'], $applicant_id, $decision);
    // Write it in the server log
    audit('NGO ' . $ngo_id . ' ' . $decision . ' application ' . $applicant_id . ' on opportunity ' . (int) $opportunity['id']);
    $applicant = pick_applicant(get_applicants($opportunity['id']), $applicant_id);
    if ($applicant !== null) {
        $note = 'You ' . $decision . ' ' . $applicant['name'] . '.';
    }
}

formopportunity_page($opportunity, $applicant_id, $note, $top_note);
