<?php
// opportunity.php?id=2&applicant=3 - one opportunity and its applicants.
//
// @author Ewurakua Amoah
require_once __DIR__ . '/includes/init.php';

$opportunity = get_opportunity($_GET['id'] ?? 0);
if ($opportunity === null) {
    header('Location: index.php');
    exit;
}

$id           = (int) $opportunity['id'];
$applicant_id = (int) ($_GET['applicant'] ?? 0);
$deleted      = $opportunity['status'] === 'deleted';
$note         = '';

// Messages after a reload
$top_notes = [
    'published' => 'Published. Volunteers can now see and apply for this opportunity.',
    'saved'     => 'Draft saved.',
    'changed'   => 'Status changed.',
];
$top_note = '';
foreach ($top_notes as $key => $text) {
    if (isset($_GET[$key])) {
        $top_note = $text;
    }
}

// Wrong or missing secret code: change nothing.
$csrf_bad = $_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_ok();
if ($csrf_bad) {
    $top_note = 'Your session expired. Please try again.';
}

$action = $csrf_bad ? '' : ($_POST['action'] ?? '');

// Publish pressed: open the draft.
if ($action === 'publish') {
    // Deadline before today?
    if ($opportunity['deadline'] !== null && $opportunity['deadline'] < date('Y-m-d')) {
        $top_note = 'The deadline of this draft has already passed, so it cannot be published.';
    } elseif (publish_opportunity($id, $ngo_id)) {
        // Reload, so a refresh can't send it again.
        header('Location: opportunity.php?id=' . $id . '&published=1');
        exit;
    }
}

// Pause, Close or Reopen pressed.
$new_status = ['pause' => 'paused', 'close' => 'closed', 'reopen' => 'open'][$action] ?? '';
if ($new_status !== '') {
    if ($new_status === 'open' && $opportunity['deadline'] !== null && $opportunity['deadline'] < date('Y-m-d')) {
        // Can't reopen after the deadline
        $top_note = 'The deadline has passed, so it cannot be reopened.';
    } elseif (set_opportunity_status($id, $ngo_id, $new_status)) {
        header('Location: opportunity.php?id=' . $id . '&changed=1');
        exit;
    }
}

// Delete pressed (after "Yes, delete").
if ($action === 'delete' && delete_opportunity($id, $ngo_id)) {
    audit('NGO ' . $ngo_id . ' deleted opportunity ' . $id);
    header('Location: index.php?deleted=1');
    exit;
}

// Accept or Reject pressed: save it. (Not on deleted opportunities.)
$decision = $_POST['decision'] ?? '';
if (!$csrf_bad && !$deleted && in_array($decision, ['accepted', 'rejected'], true) && $applicant_id > 0) {
    set_application_status($id, $applicant_id, $decision);
    // Write it in the server log
    audit('NGO ' . $ngo_id . ' ' . $decision . ' application ' . $applicant_id . ' on opportunity ' . $id);
    $applicant = pick_applicant(get_applicants($id), $applicant_id);
    if ($applicant !== null) {
        $note = 'You ' . $decision . ' ' . $applicant['name'] . '.';
    }
}

formopportunity_page($opportunity, $applicant_id, $note, $top_note);
