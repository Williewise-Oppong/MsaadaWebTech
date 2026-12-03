<?php
// post.php - the form for creating a new opportunity.
require_once __DIR__ . '/includes/init.php'; // also gives us $ngo_id

$note = '';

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

    if ($data['title'] === '' || $data['description'] === '') {
        $note = 'Please fill in the title and what volunteers will do.';
    } elseif (!$deadline_ok) {
        $note = 'Please pick an application deadline.';
    } else {
        $new_id = create_opportunity($ngo_id, $data);
        // Go to the new opportunity's page, so a refresh does not post it twice.
        header('Location: opportunity.php?id=' . $new_id);
        exit;
    }
}

formpost_page($ngo_id, $note);
