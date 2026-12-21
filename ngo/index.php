<?php
// index.php - the page the site opens on: your list of opportunities.
// index.php?tab=deleted shows the deleted ones.
//
// @author Ewurakua Amoah
require_once __DIR__ . '/includes/init.php';
// Text only. Anything else counts as empty.
$keywords = is_string($_GET['keywords'] ?? null) ? $_GET['keywords'] : '';
$place    = is_string($_GET['place'] ?? null) ? $_GET['place'] : '';
$tab      = ($_GET['tab'] ?? '') === 'deleted' ? 'deleted' : '';

// Message after deleting
$top_note = isset($_GET['deleted']) ? 'Opportunity deleted. You can still find it in the Deleted tab.' : '';

formopportunities_page($ngo_id, $keywords, $place, $tab, $top_note);
