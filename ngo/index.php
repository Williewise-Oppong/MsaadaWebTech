<?php
// index.php - the page the site opens on: your list of opportunities.
require_once __DIR__ . '/includes/init.php';
// Only accept plain text. A crafted address like ?keywords[]=x sends a list instead,
// which made trim() crash with a 500 error. Anything that is not text counts as empty.
$keywords = is_string($_GET['keywords'] ?? null) ? $_GET['keywords'] : '';
$place    = is_string($_GET['place'] ?? null) ? $_GET['place'] : '';

formopportunities_page($ngo_id, $keywords, $place);
