<?php
// opportunity.php?id=2 - one opportunity: details, skills, the organisation and the apply button.
// @author King Kwabenna
require_once __DIR__ . '/includes/init.php';

$opportunity = get_opportunity((int) ($_GET['id'] ?? 0), $volunteer_id);
if ($opportunity === null) {
    // Missing, or a draft the NGO has not published yet.
    flash('error', 'That opportunity is not available.');
    header('Location: index.php');
    exit;
}

opportunity_page($volunteer_id, $opportunity);
