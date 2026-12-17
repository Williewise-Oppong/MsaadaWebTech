<?php
// index.php - the page the volunteer side opens on: search and browse open opportunities.
// @author King Kwabenna
require_once __DIR__ . '/includes/init.php';

// ?keywords=...&place=...&commitment=...&skills=1&sort=...&page=2 (all optional)
$filters = read_filters($_GET);

opportunities_page($volunteer_id, $filters);
