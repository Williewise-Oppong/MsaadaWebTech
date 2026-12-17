<?php
// pages.php
// One function per full page. A page = start, a few components, end.
// The page files (index.php, opportunity.php, post.php) just call these.

// The page the site opens on: search bar + list of this NGO's opportunities.
function formopportunities_page($id, $keywords = '', $place = '')
{
    $opportunities = get_opportunitiessearch($id, $keywords, $place);

    formpage_start('Your opportunities', 'opportunities', $id, 'narrow');
    search_bar($keywords, $place);
    echo '<div class="listcolumn">';
    page_head('Your opportunities', 'Post an opportunity', 'post.php');
    opportunity_list($opportunities);
    echo '</div>';
    formpage_end();
}

// One opportunity: its details first, then the applicants below.
// $applicant_id is the person whose details are open (0 = the first one).
// $note goes in the applicant panel, $top_note under the title (about publishing).
function formopportunity_page($opportunity, $applicant_id = 0, $note = '', $top_note = '')
{
    $applicants = get_applicants($opportunity['id']);
    $selected   = pick_applicant($applicants, $applicant_id);

    formpage_start($opportunity['title'], 'opportunities', $opportunity['ngo_id']);
    opportunity_head($opportunity);
    if ($opportunity['status'] === 'draft') {
        draft_box($opportunity, $top_note);          // draft: explain + Publish button
    } elseif ($top_note !== '') {
        echo '<p class="panenote" role="status">' . e($top_note) . '</p>';   // e.g. "Published."
    }
    band();
    opportunity_info($opportunity);
    band();
    opportunity_description($opportunity);
    band();
    applicants($opportunity['id'], $applicants, $selected['id'] ?? 0, $note);
    formpage_end();
}

// The NGO's profile: a form to view and edit its details.
// $p is the profile row, $note is a message such as "Profile saved."
function formprofile_page($id, $p, $note = '')
{
    // Same choices as the NGO sign-up form (ngo/signup.php).
    $areas = ['Education', 'Healthcare', 'Environment', 'Poverty Alleviation', 'Human Rights', 'Community Development', 'Other'];
    $sizes = ['1-10 employees', '11-50 employees', '51-100 employees', '100+ employees'];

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
    echo csrf_field();   // hidden secret code, checked in profile.php
    field('Organisation name', 'org_name', $p['org_name']);
    textarea_field('Mission', 'mission', 4, $p['mission']);
    field('Location', 'location', $p['location']);
    echo '<div class="formrow">';
    select_field('Focus area', 'focus_area', $areas, $p['focus_area']);
    select_field('Organisation size', 'company_size', $sizes, $p['company_size']);
    echo '</div>';
    echo '<div class="formbuttons"><button class="btn" type="submit">Save changes</button></div>';
    echo '</form>';
    formpage_end();
}

// The form for creating a new opportunity.
// $v is what was typed (after a mistake), so the form can be filled in again.
function formpost_page($id, $note = '', $v = [])
{
    formpage_start('Post an opportunity', 'post', $id);
    page_head('Post an opportunity');
    echo '<p class="bodytext">Tell volunteers what you need help with.</p>';
    if ($note !== '') {
        echo '<p class="panenote" role="status">' . e($note) . '</p>';
    }
    echo '<div class="formlayout">';
    opportunity_form($v);
    form_preview($id);
    echo '</div>';
    formpage_end();
}
