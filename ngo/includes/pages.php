<?php
// pages.php
// One function per full page. A page = start, a few components, end.
// The page files (index.php, opportunity.php, post.php) just call these.

// The page the site opens on: search bar + list of this NGO's opportunities.
function formopportunities_page($keywords = '', $place = '')
{
    // BACKEND: filter get_opportunities() by $keywords and $place.
    $opportunities = get_opportunities();

    formpage_start('Your opportunities', 'opportunities', 'narrow');
    search_bar($keywords, $place);
    echo '<div class="listcolumn">';
    page_head('Your opportunities', 'Post an opportunity', 'post.php');
    opportunity_list($opportunities);
    echo '</div>';
    formpage_end();
}

// One opportunity: its details first, then the applicants below.
// $applicant_id is the person whose details are open (0 = the first one).
function formopportunity_page($opportunity, $applicant_id = 0, $note = '')
{
    $applicants = get_applicants($opportunity['id']);
    $selected   = pick_applicant($applicants, $applicant_id);

    formpage_start($opportunity['title'], 'opportunities');
    opportunity_head($opportunity);
    band();
    opportunity_info($opportunity);
    band();
    opportunity_description($opportunity);
    band();
    applicants($opportunity['id'], $applicants, $selected['id'], $note);
    formpage_end();
}

// The form for creating a new opportunity.
function formpost_page($note = '')
{
    formpage_start('Post an opportunity', 'post');
    page_head('Post an opportunity');
    echo '<p class="bodytext">Tell volunteers what you need help with.</p>';
    if ($note !== '') {
        echo '<p class="panenote" role="status">' . e($note) . '</p>';
    }
    echo '<div class="formlayout">';
    opportunity_form();
    form_preview();
    echo '</div>';
    formpage_end();
}
