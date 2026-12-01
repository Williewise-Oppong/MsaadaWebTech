<?php
// index.php - the page the site opens on: your list of opportunities.
require_once __DIR__ . '/includes/init.php';

$keywords = $_GET['keywords'] ?? '';
$place    = $_GET['place'] ?? '';

render_opportunities_page($keywords, $place);
