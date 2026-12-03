<?php
// index.php - the page the site opens on: your list of opportunities.
require_once __DIR__ . '/includes/init.php';

$keywords = $_GET['keywords'] ?? '';
$place    = $_GET['place'] ?? '';

formopportunities_page($ngo_id, $keywords, $place);
