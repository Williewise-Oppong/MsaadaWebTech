<?php
// post.php - the form for creating a new opportunity.
require_once __DIR__ . '/includes/init.php';

$note = '';

// BACKEND: when the form is sent, validate $_POST and save it to the database.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $note = ($_POST['save'] === 'draft') ? 'Saved as a draft.' : 'Opportunity published.';
}

render_post_page($note);
