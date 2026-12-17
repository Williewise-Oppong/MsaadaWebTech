<?php
// post.php - the form for creating a new opportunity.
require_once __DIR__ . '/includes/init.php'; // also gives us $ngo_id

$note = '';
$data = [];   // what was typed

// Form sent: read, check, save.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Keys match the field names in opportunity_form().
    $data = [
        'title'        => form_value($_POST, 'title'),
        'location'     => form_value($_POST, 'location'),
        'commitment'   => form_value($_POST, 'commitment'),
        'needed'       => (int) form_value($_POST, 'needed'),
        'deadline'     => form_value($_POST, 'deadline'),       // YYYY-MM-DD from the date picker
        'overview'     => form_value($_POST, 'overview'),
        'description'  => form_value($_POST, 'description'),    // "What will volunteers do?"
        'requirements' => form_value($_POST, 'requirements'),
        'status'       => form_value($_POST, 'save') === 'draft' ? 'draft' : 'open',
    ];

    $deadline_ok = DateTime::createFromFormat('Y-m-d', $data['deadline']) !== false;

    // Checks, in order. The first problem is shown.
    if (!csrf_ok()) {
        // Wrong or missing secret code: save nothing
        $note = 'Your session expired. Please send the form again.';
    } elseif ($data['title'] === '' || $data['description'] === '') {
        $note = 'Please fill in the title and what volunteers will do.';
    } elseif (mb_strlen($data['title']) > 100) {
        $note = 'The title can have up to 100 characters.';        // column holds 100
    } elseif (mb_strlen($data['location']) > 100) {
        $note = 'The location can have up to 100 characters.';     // column holds 100
    } elseif (!in_array($data['commitment'], ['Weekends', 'Part-time', 'Remote', 'One-time'], true)) {
        $note = 'Please choose a commitment from the list.';
    } elseif (mb_strlen($data['overview']) > 1000 || mb_strlen($data['description']) > 2000
        || mb_strlen($data['requirements']) > 2000) {
        $note = 'The overview can have up to 1000 characters, the tasks and requirements up to 2000 each.';
    } elseif ($data['needed'] < 1) {
        $note = 'Please say how many volunteers you need (at least 1).';
    } elseif (!$deadline_ok) {
        $note = 'Please pick an application deadline.';
    } elseif ($data['deadline'] < date('Y-m-d')) {
        // Deadline before today?
        $note = 'The deadline cannot be in the past.';
    } else {
        $new_id = create_opportunity($ngo_id, $data);
        // Go to the new page, so a refresh can't post twice.
        header('Location: opportunity.php?id=' . $new_id);
        exit;
    }
}

formpost_page($ngo_id, $note, $data);   // $data refills the form
