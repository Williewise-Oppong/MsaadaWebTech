<?php
// pages.php
// One function per full page. A page = start, a few components, end.
// The page files (index.php, opportunity.php, apply.php ...) just call these.
//
// @author King Kwabenna

// The row of three numbers under the heading: all applications, pending, accepted.
function application_summary($counts)
{
    $items = [
        ['applications.php', $counts['total'], 'Applications'],
        ['applications.php?status=pending', $counts['pending'], 'Pending'],
        ['applications.php?status=accepted', $counts['accepted'], 'Accepted'],
    ];
    echo '<div class="summary">';
    foreach ($items as $item) {
        echo '<a class="summaryitem" href="' . e($item[0]) . '"><span class="summarynum">' . (int) $item[1]
            . '</span><span class="summarylabel">' . e($item[2]) . '</span></a>';
    }
    echo '</div>';
}

// The page the site opens on: search bar, filters and the list of open opportunities.
// With ?partial=1 only the list is printed (volunteer.js asks for that while the person types).
function opportunities_page($volunteer_id, $filters)
{
    $skills     = get_skills($volunteer_id);
    $has_skills = count($skills) > 0;

    // Without skills there is nothing to match, so those two options switch themselves off.
    if (!$has_skills) {
        $filters['skills'] = false;
        if ($filters['sort'] === 'match') {
            $filters['sort'] = 'newest';
        }
    }

    $result = search_opportunities($volunteer_id, $filters);

    if (isset($_GET['partial'])) {
        opportunity_results($result, $filters);
        return;
    }

    $volunteer = get_volunteer($volunteer_id);
    volunteer_page_start('Opportunities', 'opportunities', $volunteer_id, 'narrow');

    // One form holds the search pill, the filters and the list, so volunteer.js can read all of
    // them together. (The layout is the same as ngo/index.php: pill first, then a narrower column.)
    echo '<form class="searchform" action="index.php" method="get" data-live-search>';
    search_pill($filters);
    echo '<div class="listcolumn">';
    page_head('Opportunities');
    echo '<p class="bodytext welcome">Welcome back, ' . e($volunteer['first_name']) . '. Here is where you can help next.</p>';
    application_summary(application_counts($volunteer_id));
    search_filters($filters, $has_skills);
    echo '<div data-live-results aria-live="polite">';
    opportunity_results($result, $filters);
    echo '</div>';
    echo '</div>';
    echo '</form>';
    volunteer_page_end();
}

// One opportunity: its details first, then the skills, the organisation and the apply block.
function opportunity_page($volunteer_id, $opportunity)
{
    $has_skills = count(get_skills($volunteer_id)) > 0;
    $more       = more_from_ngo($opportunity['ngo_id'], $opportunity['id']);

    volunteer_page_start($opportunity['title'], 'opportunities', $volunteer_id);
    opportunity_head($opportunity);
    band();
    opportunity_info($opportunity);
    band();
    opportunity_description($opportunity);
    if (count($opportunity['skills']) > 0) {
        band();
        opportunity_skills($opportunity, $has_skills);
    }
    band();
    organisation_section($opportunity, $more);
    band();
    apply_panel($opportunity);
    volunteer_page_end();
}

// The apply form. $values holds what was typed (so a mistake does not wipe the form).
function apply_page($volunteer_id, $opportunity, $values, $error = '')
{
    $volunteer = get_volunteer($volunteer_id);
    $skills    = get_skills($volunteer_id);

    volunteer_page_start('Apply: ' . $opportunity['title'], 'opportunities', $volunteer_id);
    echo '<a class="backlink" href="opportunity.php?id=' . (int) $opportunity['id'] . '">‹ Back to the opportunity</a>';
    page_head('Apply for ' . $opportunity['title']);
    echo '<p class="bodytext">Your answers go to ' . e($opportunity['org_name'])
        . ' together with your name, email and skills. They can accept or decline, and you will see their answer under My applications.</p>';
    if ($error !== '') {
        notice('error', $error);
    }

    echo '<div class="formlayout">';
    echo '<form class="formbox" method="post" action="apply.php?id=' . (int) $opportunity['id'] . '">';
    echo csrf_field();
    echo '<h2 class="formsection">Your application</h2>';
    field('Phone number', 'phone', $values['phone'], 'tel', ['required' => true, 'maxlength' => 15, 'autocomplete' => 'tel'],
        'The NGO may call you about this opportunity.');
    field('Availability', 'availability', $values['availability'], 'text', ['required' => true, 'maxlength' => 200],
        'For example: Saturdays, 9am to 12pm.');
    textarea_field('Relevant experience', 'experience', 4, $values['experience'], ['required' => true, 'maxlength' => 1000, 'data-count' => 1000],
        'Anything that helps. If you are new to this, say so: enthusiasm counts.');
    textarea_field('Message to ' . $opportunity['org_name'] . ' (optional)', 'message', 4, $values['message'], ['maxlength' => 1000, 'data-count' => 1000]);
    echo '<div class="formbuttons">'
        . '<button class="btn" type="submit">Send application</button>'
        . '<a class="btn btnoutline" href="opportunity.php?id=' . (int) $opportunity['id'] . '">Cancel</a>'
        . '</div>';
    echo '</form>';
    apply_preview($opportunity, $volunteer, $skills);
    echo '</div>';
    volunteer_page_end();
}

// The list of everything this volunteer has applied for. $status filters it ('' = all).
function applications_page($volunteer_id, $status)
{
    $counts       = application_counts($volunteer_id);
    $applications = get_my_applications($volunteer_id, $status);

    volunteer_page_start('My applications', 'applications', $volunteer_id, 'narrow');
    echo '<div class="listcolumn">';
    page_head('My applications', 'Find opportunities', 'index.php');
    application_tabs($counts, $status);
    if (count($applications) === 0) {
        echo '<div class="emptystate"><h2 class="sectiontitle">'
            . ($counts['total'] === 0 ? 'You have not applied yet' : 'Nothing here')
            . '</h2><p class="bodytext">'
            . ($counts['total'] === 0
                ? 'Find an opportunity that suits you and send your first application.'
                : 'None of your applications have this status.')
            . '</p><a class="btn" href="index.php">Browse opportunities</a></div>';
    } else {
        foreach ($applications as $application) {
            application_card($application);
        }
    }
    echo '</div>';
    volunteer_page_end();
}

// The profile page: details, skills and password.
// $p is the profile row (or what was typed), $note is a message, $note_type is 'success' or 'error'.
function profile_page($volunteer_id, $p, $note = '', $note_type = 'error')
{
    $skills = get_skills($volunteer_id);

    volunteer_page_start('Your profile', 'profile', $volunteer_id, 'narrow');
    page_head('Your profile');
    if ($note !== '') {
        notice($note_type, $note);
    }

    echo '<form class="formbox stackbox" method="post" action="profile.php">';
    echo csrf_field();
    echo '<input type="hidden" name="action" value="save_profile">';
    echo '<h2 class="formsection">Your details</h2>';
    echo '<div class="formrow">';
    field('First name', 'first_name', $p['first_name'], 'text', ['required' => true, 'maxlength' => 100]);
    field('Last name', 'last_name', $p['last_name'], 'text', ['required' => true, 'maxlength' => 100]);
    echo '</div>';
    field('Email (you log in with this)', 'email', $p['email'], 'email', ['readonly' => true]);
    echo '<div class="formrow">';
    field('Phone', 'phone', $p['phone'], 'tel', ['required' => true, 'maxlength' => 15, 'autocomplete' => 'tel']);
    field('Location', 'location', $p['location'], 'text', ['maxlength' => 100], '');
    echo '</div>';
    textarea_field('About you', 'bio', 4, $p['bio'], ['maxlength' => 1000, 'data-count' => 1000],
        'A few lines for the NGOs you apply to.');
    echo '<div class="formbuttons"><button class="btn" type="submit">Save changes</button></div>';
    echo '</form>';

    echo '<div class="stackgap"></div>';
    skills_box($skills, suggest_skills());

    echo '<div class="stackgap"></div>';
    echo '<form class="formbox stackbox" id="password" method="post" action="profile.php#password">';
    echo csrf_field();
    echo '<input type="hidden" name="action" value="change_password">';
    echo '<h2 class="formsection">Change your password</h2>';
    field('Current password', 'current_password', '', 'password', ['required' => true, 'autocomplete' => 'current-password']);
    echo '<div class="formrow">';
    field('New password', 'new_password', '', 'password', ['required' => true, 'minlength' => 8, 'autocomplete' => 'new-password'], 'At least 8 characters.');
    field('New password again', 'new_password_again', '', 'password', ['required' => true, 'minlength' => 8, 'autocomplete' => 'new-password']);
    echo '</div>';
    echo '<div class="formbuttons"><button class="btn btnoutline" type="submit">Change password</button></div>';
    echo '</form>';
    volunteer_page_end();
}
