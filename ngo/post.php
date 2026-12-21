<?php
// post.php       - the form for creating a new opportunity.
// post.php?id=5  - the same form, for editing a draft. Only drafts can be edited.
//
// @author Ewurakua Amoah
require_once __DIR__ . '/includes/init.php'; // also gives us $ngo_id

$note    = '';
$data    = [];   // what was typed
$edit_id = (int) ($_GET['id'] ?? 0);

// Editing? Load the draft into the form.
if ($edit_id > 0) {
    $draft = get_opportunity($edit_id);
    if ($draft === null || $draft['status'] !== 'draft') {
        // Not theirs, or already published: go back to its page (or the list)
        header('Location: ' . ($draft === null ? 'index.php' : 'opportunity.php?id=' . $edit_id));
        exit;
    }
    $data = [
        'title'        => $draft['title'],
        'location'     => $draft['location'],
        'commitment'   => $draft['commitment'],
        'needed'       => (int) $draft['needed'],
        'deadline'     => $draft['deadline'],
        'overview'     => $draft['description'],   // the overview is kept in description
        'description'  => $draft['duties'],
        'requirements' => $draft['needs'],
    ];
}

// Form sent: read, check, save.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = read_opportunity_form();

    if (!csrf_ok()) {
        // Wrong or missing secret code: save nothing
        $note = 'Your session expired. Please send the form again.';
    } else {
        $note = check_opportunity($data);   // '' = no problems
    }

    if ($note === '' && $edit_id > 0) {
        // Save the draft (or publish it)
        update_draft($edit_id, $ngo_id, $data);
        $done = $data['status'] === 'open' ? 'published=1' : 'saved=1';
        header('Location: opportunity.php?id=' . $edit_id . '&' . $done);
        exit;
    }
    if ($note === '') {
        $new_id = create_opportunity($ngo_id, $data);
        // Go to the new page, so a refresh can't post twice.
        header('Location: opportunity.php?id=' . $new_id);
        exit;
    }
}

formpost_page($ngo_id, $note, $data, $edit_id);   // $data refills the form
