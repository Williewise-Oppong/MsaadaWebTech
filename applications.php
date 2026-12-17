<?php
// applications.php - this page moved to the volunteer folder.
// The old address still works, so old links and bookmarks do not break.
//   applications.php                   -> volunteer/applications.php (My applications)
//   applications.php?opportunity_id=X  -> volunteer/opportunity.php?id=X (details and apply button)
$opportunity_id = (int) ($_GET['opportunity_id'] ?? 0);
if ($opportunity_id > 0) {
    header('Location: volunteer/opportunity.php?id=' . $opportunity_id);
} else {
    header('Location: volunteer/applications.php');
}
exit;
