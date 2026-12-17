<?php
// post.php - the form for creating a new opportunity.
require_once __DIR__ . '/includes/init.php'; // also gives us $ngo_id

$note = '';
$data = [];   // what was typed; empty on a fresh form

// When the form is sent, read what was typed, check it, and save it.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Each $_POST key matches the name="" of a field in opportunity_form().
    $data = [
        'title'        => trim($_POST['title'] ?? ''),
        'location'     => trim($_POST['location'] ?? ''),
        'commitment'   => trim($_POST['commitment'] ?? ''),
        'needed'       => (int) ($_POST['needed'] ?? 0),
        'deadline'     => $_POST['deadline'] ?? '',          // YYYY-MM-DD from the date picker
        'overview'     => trim($_POST['overview'] ?? ''),
        'description'  => trim($_POST['description'] ?? ''),  // "What will volunteers do?"
        'requirements' => trim($_POST['requirements'] ?? ''),
        'status'       => (($_POST['save'] ?? '') === 'draft') ? 'draft' : 'open',
    ];

    $deadline_ok = DateTime::createFromFormat('Y-m-d', $data['deadline']) !== false;

    // The checks, in order. The first problem found is the one shown.
    // mb_strlen counts characters, not bytes, so "é" counts as one.
    if (!csrf_ok()) {
        // No secret code, or the wrong one: maybe sent from another website. Save nothing.
        $note = 'Your session expired. Please send the form again.';
    } elseif ($data['title'] === '' || $data['description'] === '') {
        $note = 'Please fill in the title and what volunteers will do.';
    } elseif (mb_strlen($data['title']) > 100) {
        $note = 'The title can have up to 100 characters.';        // Opportunities.title is varchar(100)
    } elseif (mb_strlen($data['location']) > 100) {
        $note = 'The location can have up to 100 characters.';     // Opportunities.location is varchar(100)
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
        // Both are YYYY-MM-DD, so comparing them as text compares the dates.
        $note = 'The deadline cannot be in the past.';
    } else {
        $new_id = create_opportunity($ngo_id, $data);
        // Go to the new opportunity's page, so a refresh does not post it twice.
        header('Location: opportunity.php?id=' . $new_id);
        exit;
    }
}

formpost_page($ngo_id, $note, $data);   // $data refills the form after a mistake
