<?php
// pages.php
// One function per full page. A page = start, a few components, end.
// The page files (index.php, opportunity.php, post.php) just call these.
//
// @author Ewurakua Amoah

// The page the site opens on: search bar + list of this NGO's opportunities.
// $tab is '' (all) or 'deleted'. $top_note shows above the list.
function formopportunities_page($id, $keywords = '', $place = '', $tab = '', $top_note = '')
{
    $opportunities = get_opportunitiessearch($id, $keywords, $place, $tab);

    formpage_start('Your opportunities', 'opportunities', $id, 'narrow');
    search_bar($keywords, $place, $tab);
    echo '<div class="listcolumn">';
    page_head('Your opportunities', 'Post an opportunity', 'post.php');
    // Not approved yet? Say so.
    if (user_status($id) === 'pending') {
        echo '<p class="panenote" role="status">Your organisation is waiting for approval. '
            . 'Volunteers can\'t see your opportunities yet.</p>';
    }
    if ($top_note !== '') {
        echo '<p class="panenote" role="status">' . e($top_note) . '</p>';
    }
    list_tabs($tab);
    opportunity_list($opportunities);
    echo '</div>';
    formpage_end();
}

// One opportunity: its details first, then the applicants below.
// $applicant_id is the person whose details are open (0 = the first one).
// $top_note shows under the title.
function formopportunity_page($opportunity, $applicant_id = 0, $note = '', $top_note = '')
{
    $applicants = get_applicants($opportunity['id']);
    $selected   = pick_applicant($applicants, $applicant_id);

    formpage_start($opportunity['title'], 'opportunities', $opportunity['ngo_id']);
    opportunity_head($opportunity);
    if ($opportunity['status'] === 'draft') {
        draft_box($opportunity);                     // draft: Edit, Publish, Delete
    } elseif ($opportunity['status'] === 'deleted') {
        echo '<p class="bodytext">This opportunity was deleted. Volunteers can\'t see it.</p>';
    } else {
        status_box($opportunity);                    // open, paused, closed: Pause, Close, Reopen, Delete
    }
    if ($top_note !== '') {
        echo '<p class="panenote" role="status">' . e($top_note) . '</p>';
    }
    band();
    opportunity_info($opportunity);
    band();
    opportunity_description($opportunity);
    band();
    // Deleted: applicants can be seen but not accepted or rejected
    applicants($opportunity['id'], $applicants, $selected['id'] ?? 0, $note, $opportunity['status'] !== 'deleted');
    formpage_end();
}

// The NGO's profile form and password form.
// $p is the profile row, $note is a message such as "Profile saved."
function formprofile_page($id, $p, $note = '')
{
    // Same lists as NGO sign up
    $areas = ngo_focus_areas();
    $sizes = ngo_sizes();

    // Older rows may hold a value that is not in the list (e.g. '11-50').
    // Add it, so the dropdown shows it instead of quietly changing it.
    if (!in_array($p['focus_area'], $areas)) {
        $areas[] = $p['focus_area'];
    }
    if (!in_array($p['company_size'], $sizes)) {
        $sizes[] = $p['company_size'];
    }

    formpage_start('Your profile', 'profile', $id, 'narrow');
    page_head('Your profile');
    if ($note !== '') {
        echo '<p class="panenote" role="status">' . e($note) . '</p>';
    }
    echo '<form class="formbox" method="post" action="profile.php">';
    echo csrf_field();   // secret code
    echo '<input type="hidden" name="action" value="save_profile">';   // which form this is
    field('Organisation name', 'org_name', $p['org_name']);
    textarea_field('Mission', 'mission', 4, $p['mission']);
    field('Location', 'location', $p['location']);
    echo '<div class="formrow">';
    select_field('Focus area', 'focus_area', $areas, $p['focus_area']);
    select_field('Organisation size', 'company_size', $sizes, $p['company_size']);
    echo '</div>';
    echo '<div class="formbuttons"><button class="btn" type="submit">Save changes</button></div>';
    echo '</form>';

    band();   // grey line

    // Password form (always starts empty)
    echo '<form class="formbox" id="password" method="post" action="profile.php">';
    echo csrf_field();
    echo '<input type="hidden" name="action" value="change_password">';
    echo '<h2 class="formsection">Change your password</h2>';
    field('Current password', 'current_password', '', 'password');
    echo '<div class="formrow">';
    field('New password (8 to 72 characters)', 'new_password', '', 'password');
    field('New password again', 'new_password_again', '', 'password');
    echo '</div>';
    echo '<div class="formbuttons"><button class="btn btnoutline" type="submit">Change password</button></div>';
    echo '</form>';
    formpage_end();
}

// The form for creating a new opportunity, or editing a draft.
// $v = what was typed, to refill the form. $edit_id = the draft's id (0 = new).
function formpost_page($id, $note = '', $v = [], $edit_id = 0)
{
    $title = $edit_id > 0 ? 'Edit draft' : 'Post an opportunity';
    formpage_start($title, 'post', $id);
    if ($edit_id > 0) {
        echo '<a class="backlink" href="opportunity.php?id=' . (int) $edit_id . '">‹ Back to the draft</a>';
    }
    page_head($title);
    echo '<p class="bodytext">Tell volunteers what you need help with.</p>';
    if ($note !== '') {
        echo '<p class="panenote" role="status">' . e($note) . '</p>';
    }
    echo '<div class="formlayout">';
    opportunity_form($v, $edit_id);
    form_preview($id);
    echo '</div>';
    formpage_end();
}
