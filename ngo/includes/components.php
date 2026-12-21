<?php
// components.php
// Small reusable pieces. Each function prints one piece of HTML.
// Pages are built by calling these in order (see pages.php).
//
// @author Ewurakua Amoah

// ---------- Icons ----------
// Returns an inline SVG icon. It takes its colour from the text around it.
function icon($name)
{
    $paths = [
        'person'   => 'M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z',
        'search'   => 'M15.5 14h-.79l-.28-.27A6.471 6.471 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z',
        'pin'      => 'M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z',
        'clock'    => 'M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67z',
        'calendar' => 'M17 12h-5v5h5v-5zM16 1v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2h-1V1h-2zm3 18H5V8h14v11z',
        'people'   => 'M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z',
        'check'    => 'M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z',
        'mail'     => 'M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z',
        'phone'    => 'M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="' . $paths[$name] . '"/></svg>';
}

// ---------- Small building blocks ----------

// The big serif heading at the top of a page, with an optional green button on the right.
// Example: render_page_head('Your opportunities', 'Post an opportunity', 'post.php');
function page_head($title, $button_text = '', $button_link = '')
{
    echo '<div class="pagehead"><h1 class="pagetitle">' . e($title) . '</h1>';
    if ($button_text !== '') {
        echo '<a class="btn" href="' . e($button_link) . '">' . e($button_text) . '</a>';
    }
    echo '</div>';
}

// A grey strip that separates sections (like Indeed's job page).
function band()
{
    echo '<div class="band"></div>';
}

// One row with an icon, a bold label and a value underneath.
// Example: info_row('pin', 'Location', 'Kumasi, Ghana');
function info_row($icon, $label, $value)
{
    echo '<div class="inforow">' . icon($icon)
        . '<div><span class="infolabel">' . e($label) . '</span>' . e($value) . '</div></div>';
}

// A plain bullet list. Pass it an array of strings, or text with one item per line.
function bullets($items)
{
    if (!is_array($items)) {
        // preg_split('/\R/', ...) splits the text into pieces wherever there's a line break.
        // \R matches any kind of line break: Windows sends \r\n, Mac and Linux send \n.
        $items = array_filter(array_map('trim', preg_split('/\R/', (string) $items)));
    }
    echo '<ul class="bullets">';
    foreach ($items as $item) {
        echo '<li>' . e($item) . '</li>';
    }
    echo '</ul>';
}

// ---------- Search bar ----------

// The pill-shaped search bar. It sends ?keywords=...&place=... to the same page.
// $tab keeps the open tab ('' or 'deleted') when searching.
function search_bar($keywords = '', $place = '', $tab = '')
{
?>
    <form class="searchbar" action="index.php" method="get">
        <?php if ($tab !== '') { ?>
            <input type="hidden" name="tab" value="<?php echo e($tab); ?>">
        <?php } ?>
        <div class="searchfield">
            <?php echo icon('search'); ?>
            <input class="searchinput" type="text" name="keywords" value="<?php echo e($keywords); ?>"
                placeholder="Opportunity title or keywords" aria-label="Search your opportunities">
        </div>
        <div class="searchfield">
            <?php echo icon('pin'); ?>
            <input class="searchinput" type="text" name="place" value="<?php echo e($place); ?>"
                placeholder="City or Remote" aria-label="Location">
        </div>
        <button class="btn" type="submit">Search</button>
    </form>
<?php
}

// ---------- Opportunities list ----------

// One opportunity card. It links to opportunity.php?id=...
// Paused and closed opportunities show that word in the grey line, nothing fancier.
function opportunity_card($opportunity)
{
    $place = $opportunity['location'];
    if ($opportunity['commitment'] !== '') {
        $place .= ' · ' . $opportunity['commitment'];
    }

    $posted = 'Posted ' . $opportunity['posted'];
    if ($opportunity['status'] !== 'open') {
        $posted .= ' · ' . ucfirst($opportunity['status']);
    }
?>
    <a class="oppcard" href="opportunity.php?id=<?php echo (int) $opportunity['id']; ?>">
        <span>
            <span class="oppname"><?php echo e($opportunity['title']); ?></span>
            <span class="oppmeta"><?php echo e($place); ?></span>
            <span class="oppmeta"><?php echo e($posted); ?></span>
        </span>
        <span class="oppcount">
            <?php echo (int) $opportunity['applicants']; ?> applicants
            <?php if ($opportunity['new'] > 0) { ?>
                <span class="oppnew"><?php echo (int) $opportunity['new']; ?> new</span>
            <?php } ?>
        </span>
    </a>
<?php
}

// Two tabs above the list: all opportunities, and the deleted ones.
// The open tab is a filled button, the other an outline button.
function list_tabs($tab)
{
    $tabs = ['' => ['Opportunities', 'index.php'], 'deleted' => ['Deleted', 'index.php?tab=deleted']];
    echo '<nav class="panebuttons" aria-label="Opportunity lists">';
    foreach ($tabs as $key => $info) {
        $here = ($key === $tab);
        echo '<a class="btn' . ($here ? '' : ' btnoutline') . '" href="' . e($info[1]) . '"'
            . ($here ? ' aria-current="page"' : '') . '>' . e($info[0]) . '</a>';
    }
    echo '</nav>';
}

// A stack of cards. Pass it the array from get_opportunities().
function opportunity_list($opportunities)
{
    if (count($opportunities) === 0) {
        echo '<p class="bodytext">No opportunities found.</p>';
        return;
    }
    foreach ($opportunities as $opportunity) {
        opportunity_card($opportunity);
    }
}

// ---------- Opportunity details ----------

// Top of the details page: back link, title, organisation, place and date.
function opportunity_head($opportunity)
{
?>
    <a class="backlink" href="index.php">‹ Your opportunities</a>
    <div class="detailhead">
        <h1 class="detailtitle"><?php echo e($opportunity['title']); ?></h1>
        <span class="detailorg"><?php echo e(current_ngo_name()); ?></span>
        <span class="oppmeta"><?php echo e($opportunity['location'] . ' · ' . $opportunity['commitment']); ?></span>
        <span class="oppmeta">Posted <?php echo e($opportunity['posted']); ?></span>
    </div>
<?php
}

// Draft notice with Edit, Publish and Delete.
function draft_box($opportunity)
{
    $id = (int) $opportunity['id'];
?>
    <p class="bodytext">This is a draft. Volunteers cannot see it until you publish it.</p>
    <form class="panebuttons" method="post" action="opportunity.php?id=<?php echo $id; ?>">
        <?php echo csrf_field(); // secret code ?>
        <a class="btn btnoutline" href="post.php?id=<?php echo $id; ?>">Edit draft</a>
        <button class="btn" type="submit" name="action" value="publish">Publish opportunity</button>
    </form>
    <?php delete_form($id); ?>
<?php
}

// For open, paused and closed opportunities: the status and the buttons to change it.
function status_box($opportunity)
{
    $id     = (int) $opportunity['id'];
    $status = $opportunity['status'];
    $words  = [
        'open'   => 'Open. Volunteers can see it and apply.',
        'paused' => 'Paused. Volunteers can see it but cannot apply.',
        'closed' => 'Closed. Volunteers can see it but cannot apply.',
    ];
?>
    <p class="bodytext"><?php echo e($words[$status] ?? ucfirst($status)); ?></p>
    <form class="panebuttons" method="post" action="opportunity.php?id=<?php echo $id; ?>">
        <?php echo csrf_field(); // secret code ?>
        <?php if ($status === 'open') { ?>
            <button class="btn btnoutline" type="submit" name="action" value="pause">Pause</button>
        <?php } ?>
        <?php if ($status === 'open' || $status === 'paused') { ?>
            <button class="btn btnoutline" type="submit" name="action" value="close">Close</button>
        <?php } ?>
        <?php if ($status === 'paused' || $status === 'closed') { ?>
            <button class="btn" type="submit" name="action" value="reopen">Reopen</button>
        <?php } ?>
    </form>
    <?php delete_form($id); ?>
<?php
}

// Delete, with a "Yes, delete" step so it can't be pressed by mistake.
// <details> opens and closes by itself, no JavaScript needed.
function delete_form($id)
{
?>
    <details class="section">
        <summary>Delete this opportunity</summary>
        <form class="panebuttons" method="post" action="opportunity.php?id=<?php echo (int) $id; ?>">
            <?php echo csrf_field(); // secret code ?>
            <p class="bodytext">Volunteers will no longer see it. Anyone who applied will see
                "Opportunity has been removed." It moves to your Deleted tab.</p>
            <button class="btn btnoutline" type="submit" name="action" value="delete">Yes, delete</button>
        </form>
    </details>
<?php
}

// The "Opportunity details" section: four icon rows.
function opportunity_info($opportunity)
{
    echo '<section class="section"><h2 class="sectiontitle">Opportunity details</h2>';
    info_row('pin', 'Location', $opportunity['venue']);
    info_row('clock', 'Commitment', $opportunity['hours']);
    info_row('people', 'Volunteers needed', $opportunity['needed']);
    info_row('calendar', 'Application deadline', $opportunity['deadline']);
    echo '</section>';
}

// The "Full description" section.
function opportunity_description($opportunity)
{
    echo '<section class="section"><h2 class="sectiontitle">Full description</h2>';
    echo '<h3 class="subtitle">Overview</h3><p class="bodytext">' . e($opportunity['description']) . '</p>';
    echo '<h3 class="subtitle">What you will do</h3>';
    bullets($opportunity['duties']);
    echo '<h3 class="subtitle">Requirements</h3>';
    bullets($opportunity['needs']);
    echo '</section>';
}

// ---------- Applicants (list on the left, details on the right) ----------

// "Applied 2 days ago" plus a plain green word such as "New" or "Accepted".
function applicant_status_line($applicant)
{
    $word  = status_word($applicant['status']);
    $parts = [];
    if ($applicant['applied'] !== '') {
        $parts[] = 'Applied ' . e($applicant['applied']);
    }
    if ($word !== '') {
        $class = ($applicant['status'] === 'rejected') ? 'statustext statusmuted' : 'statustext';
        $parts[] = '<span class="' . $class . '">' . e($word) . '</span>';
    }
    echo '<span class="applicantmeta">' . implode(' · ', $parts) . '</span>';
}

// The list on the left. $selected_id is the applicant whose details are open.
// Each card is a link, so clicking it reloads the page with ?applicant=ID.
function applicant_list($opportunity_id, $applicants, $selected_id)
{
    echo '<div class="applicantlist">';
    foreach ($applicants as $applicant) {
        $class = ($applicant['id'] === $selected_id) ? 'applicantcard applicantselected' : 'applicantcard';
        $link  = 'opportunity.php?id=' . (int) $opportunity_id . '&applicant=' . (int) $applicant['id'] . '#applicants';

        echo '<a class="' . $class . '" href="' . $link . '">';
        echo '<span class="applicantname">' . e($applicant['name']) . '</span>';
        echo '<span class="applicantmeta">' . e($applicant['location']) . '</span>';
        applicant_status_line($applicant);
        echo '</a>';
    }
    echo '</div>';
}

// The Accept and Reject buttons. They are the only two actions on an applicant.
// BACKEND: this form posts back to the same page. Save the "decision" value
// (accepted or rejected) for this applicant, then reload.
function decision_buttons($opportunity_id, $applicant_id)
{
?>
    <form class="panebuttons" method="post"
        action="opportunity.php?id=<?php echo (int) $opportunity_id; ?>&applicant=<?php echo (int) $applicant_id; ?>#applicants">
        <?php echo csrf_field(); // secret code ?>
        <button class="btn" type="submit" name="decision" value="accepted">Accept</button>
        <button class="btn btnoutline" type="submit" name="decision" value="rejected">Reject</button>
    </form>
<?php
}

// The panel on the right: name, buttons, message, details and contact.
// $can_decide = false hides Accept and Reject (deleted opportunities).
// $note is an optional one-line message such as "You accepted Esi Owusu."
function applicant_detail($opportunity_id, $applicant, $note = '', $can_decide = true)
{
?>
    <div class="applicantpane">
        <div class="section">
            <h3 class="panename"><?php echo e($applicant['name']); ?></h3>
            <p class="oppmeta"><?php echo e(implode(' · ', array_filter([
                                    $applicant['location'],
                                    $applicant['applied'] !== '' ? 'Applied ' . $applicant['applied'] : '',
                                    status_word($applicant['status']),
                                ]))); ?></p>
            <?php if ($can_decide) {
                decision_buttons($opportunity_id, $applicant['id']);
            } ?>
            <p class="panenote" role="status"><?php echo e($note); ?></p>
        </div>
        <?php band(); ?>

        <div class="section">
            <h2 class="sectiontitle">Message</h2>
            <p class="bodytext"><?php echo e($applicant['message']); ?></p>
        </div>
        <?php band(); ?>

        <div class="section">
            <h2 class="sectiontitle">Details</h2>
            <?php
            info_row('calendar', 'Availability', $applicant['availability']);
            info_row('people', 'Experience', $applicant['experience']);
            info_row('check', 'Skills', $applicant['skills']);
            ?>
        </div>
        <?php band(); ?>

        <div class="section">
            <h2 class="sectiontitle">Contact</h2>
            <?php
            info_row('mail', 'Email', $applicant['email']);
            info_row('phone', 'Phone', $applicant['phone']);
            ?>
        </div>
    </div>
<?php
}

// The whole applicants block: heading, list on the left, details on the right.
function applicants($opportunity_id, $applicants, $selected_id, $note = '', $can_decide = true)
{
    echo '<section class="section" id="applicants">';
    echo '<h2 class="sectiontitle">Applicants (' . count($applicants) . ')</h2>';
    if (count($applicants) === 0) {
        echo '<p class="bodytext">No one has applied yet.</p></section>';
        return;
    }
    echo '<div class="applicants">';
    applicant_list($opportunity_id, $applicants, $selected_id);
    applicant_detail($opportunity_id, pick_applicant($applicants, $selected_id), $note, $can_decide);
    echo '</div></section>';
}

// ---------- Forms ----------

// A text box. Example: field('Location', 'location', 'Kumasi, Ghana');
// $type can be 'text', 'date', 'number', and so on.
function field($label, $name, $value = '', $type = 'text')
{
    echo '<div class="formgroup"><label class="formlabel" for="' . e($name) . '">' . e($label) . '</label>'
        . '<input class="formfield" type="' . e($type) . '" id="' . e($name) . '" name="' . e($name) . '" value="' . e($value) . '"></div>';
}

// A dropdown. $options is a simple list of words.
function select_field($label, $name, $options, $selected = '')
{
    echo '<div class="formgroup"><label class="formlabel" for="' . e($name) . '">' . e($label) . '</label>'
        . '<select class="formfield formselect" id="' . e($name) . '" name="' . e($name) . '">';
    foreach ($options as $option) {
        $mark = ($option === $selected) ? ' selected' : '';
        echo '<option' . $mark . '>' . e($option) . '</option>';
    }
    echo '</select></div>';
}

// A larger text area.
function textarea_field($label, $name, $rows, $value = '')
{
    echo '<div class="formgroup"><label class="formlabel" for="' . e($name) . '">' . e($label) . '</label>'
        . '<textarea class="formfield" id="' . e($name) . '" name="' . e($name) . '" rows="' . (int) $rows . '">' . e($value) . '</textarea></div>';
}

// The whole "post an opportunity" form. $edit_id > 0 = editing that draft.
// $v = what was typed, to refill the form.
function opportunity_form($v = [], $edit_id = 0)
{
?>
    <form class="formbox" method="post" action="post.php<?php echo $edit_id > 0 ? '?id=' . (int) $edit_id : ''; ?>">
        <?php echo csrf_field(); // secret code ?>
        <h2 class="formsection">The basics</h2>
        <?php
        field('Opportunity title', 'title', $v['title'] ?? '');
        echo '<div class="formrow">';
        field('Location', 'location', $v['location'] ?? '');
        select_field('Commitment', 'commitment', ['Weekends', 'Part-time', 'Remote', 'One-time'], $v['commitment'] ?? '');
        echo '</div><div class="formrow">';
        // show nothing instead of 0
        field('Volunteers needed', 'needed', empty($v['needed']) ? '' : $v['needed'], 'number');
        field('Application deadline', 'deadline', $v['deadline'] ?? '', 'date');
        echo '</div>';
        ?>

        <h2 class="formsection">The details</h2>
        <?php
        textarea_field('Short overview', 'overview', 3, $v['overview'] ?? '');
        textarea_field('What will volunteers do? (one task per line)', 'description', 5, $v['description'] ?? '');
        textarea_field('Skills or requirements (optional, one per line)', 'requirements', 3, $v['requirements'] ?? '');
        ?>

        <div class="formbuttons">
            <button class="btn" type="submit" name="save" value="publish">Publish opportunity</button>
            <button class="btn btnoutline" type="submit" name="save" value="draft">Save as draft</button>
        </div>
    </form>
<?php
}

// The small preview card beside the form.
function form_preview($id, $message = 'Your description will appear here.')
{
?>
    <aside class="previewcol">
        <p class="previewlabel">How volunteers will see it</p>
        <div class="previewcard">
            <span class="oppname">Your opportunity title</span>
            <span class="detailorg"><?php echo e(current_ngo_name($id)); ?></span>
            <span class="oppmeta">Location · Commitment</span>
            <p class="bodytext"><?php echo e($message); ?></p>
        </div>
    </aside>
<?php
}
