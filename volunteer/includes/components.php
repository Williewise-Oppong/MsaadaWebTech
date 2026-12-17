<?php
// components.php
// Small reusable pieces. Each function prints one piece of HTML (or returns it as text when
// the name says so). Pages are built by calling these in order (see pages.php).
// The class names are the ones in css/style.css (lolo's stylesheet) plus a few extra ones in
// css/extra.css and volunteer/css/volunteer.css.
//
// @author King Kwabenna, Ewurakua Amoah (Verified badge, notes for removed opportunities and organisations)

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
        'building' => 'M12 7V3H2v18h20V7H12zM6 19H4v-2h2v2zm0-4H4v-2h2v2zm0-4H4V9h2v2zm0-4H4V5h2v2zm4 12H8v-2h2v2zm0-4H8v-2h2v2zm0-4H8V9h2v2zm0-4H8V5h2v2zm10 12h-8v-2h2v-2h-2v-2h2v-2h-2V9h8v10zm-2-8h-2v2h2v-2zm0 4h-2v2h2v-2z',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="' . $paths[$name] . '"/></svg>';
}

// ---------- Small building blocks ----------

// The big serif heading at the top of a page, with an optional green button on the right.
function page_head($title, $button_text = '', $button_link = '')
{
    echo '<div class="pagehead"><h1 class="pagetitle">' . e($title) . '</h1>';
    if ($button_text !== '') {
        echo '<a class="btn" href="' . e($button_link) . '">' . e($button_text) . '</a>';
    }
    echo '</div>';
}

// A grey strip that separates sections.
function band()
{
    echo '<div class="band"></div>';
}

// One row with an icon, a bold label and a value underneath.
function info_row($icon, $label, $value)
{
    echo '<div class="inforow">' . icon($icon)
        . '<div><span class="infolabel">' . e($label) . '</span>' . e($value) . '</div></div>';
}

// A plain bullet list. Pass it an array of strings, or text with one item per line.
function bullets($items)
{
    if (!is_array($items)) {
        $items = split_lines($items);
    }
    echo '<ul class="bullets">';
    foreach ($items as $item) {
        echo '<li>' . e($item) . '</li>';
    }
    echo '</ul>';
}

// "Kumasi · Weekends". When the place and the commitment say the same thing ("Remote" and "Remote")
// it is shown once.
function place_text($location, $commitment)
{
    $location   = trim((string) $location);
    $commitment = trim((string) $commitment);
    if ($commitment === '' || strcasecmp($location, $commitment) === 0) {
        return $location;
    }
    return $location === '' ? $commitment : $location . ' · ' . $commitment;
}

// The small coloured word that shows where an application stands: Pending, Accepted, Not selected.
// Returns text, so call it with echo. $prefix is optional, for example "Applied · ".
function status_badge($status, $prefix = '')
{
    $word = status_word($status);
    if ($word === '') {
        return '';
    }
    return '<span class="badge badge' . e($status) . '">' . e($prefix . $word) . '</span>';
}

// The skills of an opportunity as small tags. Skills the volunteer has are highlighted.
function skill_tags($tags, $limit = 5)
{
    if (count($tags) === 0) {
        return;
    }
    echo '<span class="tags">';
    foreach (array_slice($tags, 0, $limit) as $tag) {
        $class = $tag['have'] ? 'tag tagmatch' : 'tag';
        $title = $tag['have'] ? ' title="You have this skill"' : '';
        echo '<span class="' . $class . '"' . $title . '>' . e($tag['skill']) . '</span>';
    }
    if (count($tags) > $limit) {
        echo '<span class="tag tagmore">+' . (count($tags) - $limit) . '</span>';
    }
    echo '</span>';
}

// ---------- Search (the opportunities page) ----------

// "?keywords=reading&commitment=Weekends&page=2" for the current filters. Empty ones are left out.
function filters_query($filters, $page = 1)
{
    $query = [
        'keywords'   => $filters['keywords'],
        'place'      => $filters['place'],
        'commitment' => $filters['commitment'],
        'skills'     => $filters['skills'] ? '1' : '',
        'sort'       => $filters['sort'] === 'newest' ? '' : $filters['sort'],
        'page'       => $page > 1 ? (string) $page : '',
    ];
    return http_build_query(array_filter($query, 'strlen'));
}

// The search pill at the top of the opportunities page: keywords, place and the Search button.
// It sits inside the search form in opportunities_page(). data-live-search (on that form) tells
// volunteer.js to update the list while the person types.
function search_pill($filters)
{
    ?>
    <div class="searchbar">
        <div class="searchfield">
            <?php echo icon('search'); ?>
            <input class="searchinput" type="text" name="keywords" value="<?php echo e($filters['keywords']); ?>"
                placeholder="Title, skill or keyword" aria-label="Search opportunities" autocomplete="off">
        </div>
        <div class="searchfield">
            <?php echo icon('pin'); ?>
            <input class="searchinput" type="text" name="place" value="<?php echo e($filters['place']); ?>"
                placeholder="City or Remote" aria-label="Location" autocomplete="off">
        </div>
        <button class="btn" type="submit">Search</button>
    </div>
    <?php
}

// The commitment chips, "Matches my skills" and the sort dropdown (also inside the search form).
function search_filters($filters, $has_skills)
{
    ?>
    <div class="filterbar">
        <div class="chips" role="group" aria-label="Commitment">
            <?php
            $choices = array_merge(['' => 'Any commitment'], array_combine(commitment_options(), commitment_options()));
            foreach ($choices as $value => $label) {
                $checked = ($filters['commitment'] === $value) ? ' checked' : '';
                echo '<label class="chip"><input class="chipinput" type="radio" name="commitment" value="' . e($value) . '"'
                    . $checked . '><span class="chiplabel">' . e($label) . '</span></label>';
            }
            ?>
        </div>

        <div class="filterextras">
            <?php if ($has_skills) { ?>
                <label class="chip">
                    <input class="chipinput" type="checkbox" name="skills" value="1"<?php echo $filters['skills'] ? ' checked' : ''; ?>>
                    <span class="chiplabel">Matches my skills</span>
                </label>
            <?php } else { ?>
                <a class="textlink" href="profile.php#skills">Add skills to see matches</a>
            <?php } ?>

            <label class="sortlabel" for="sort">Sort by</label>
            <select class="formfield formselect sortselect" id="sort" name="sort">
                <?php foreach (sort_options() as $value => $label) {
                    if ($value === 'match' && !$has_skills) {
                        continue;
                    }
                    $mark = ($filters['sort'] === $value) ? ' selected' : '';
                    echo '<option value="' . e($value) . '"' . $mark . '>' . e($label) . '</option>';
                } ?>
            </select>
        </div>
    </div>
    <?php
}

// ---------- Opportunities list ----------

// One opportunity card. It links to opportunity.php?id=...
// The right side shows the deadline, or the status when the volunteer has already applied.
function opportunity_card($opportunity)
{
    $place = place_text($opportunity['location'], $opportunity['commitment']);
    $summary = $opportunity['overview'] !== null && $opportunity['overview'] !== ''
        ? $opportunity['overview']
        : $opportunity['description'];
    $days    = $opportunity['days_left'] === null ? null : (int) $opportunity['days_left'];
    $urgent  = ($days !== null && $days <= 7) ? ' oppurgent' : '';
    ?>
    <a class="oppcard" href="opportunity.php?id=<?php echo (int) $opportunity['id']; ?>">
        <span class="oppbody">
            <span class="oppname"><?php echo e($opportunity['title']); ?></span>
            <span class="opporg"><?php echo e($opportunity['org_name']); ?></span>
            <span class="oppmeta"><?php echo e($place); ?></span>
            <span class="oppsummary"><?php echo e(excerpt($summary, 140)); ?></span>
            <?php skill_tags($opportunity['skills']); ?>
        </span>
        <span class="oppside">
            <span class="oppcount"><?php echo $opportunity['deadline'] ? 'Closes ' . e(format_date($opportunity['deadline'])) : 'No deadline'; ?></span>
            <?php if ($opportunity['my_status'] !== null) {
                echo status_badge($opportunity['my_status'], 'Applied · ');
            } else { ?>
                <span class="oppnew<?php echo $urgent; ?>"><?php echo e(deadline_text($days)); ?></span>
            <?php } ?>
        </span>
    </a>
    <?php
}

// The page links under the list: "‹ Previous   Page 1 of 3   Next ›".
function pager($filters, $page, $pages)
{
    if ($pages <= 1) {
        return;
    }
    echo '<nav class="pager" aria-label="Pages">';
    if ($page > 1) {
        echo '<a class="btn btnoutline" data-live-link href="index.php?' . e(filters_query($filters, $page - 1)) . '">‹ Previous</a>';
    }
    echo '<span class="pagerinfo">Page ' . (int) $page . ' of ' . (int) $pages . '</span>';
    if ($page < $pages) {
        echo '<a class="btn btnoutline" data-live-link href="index.php?' . e(filters_query($filters, $page + 1)) . '">Next ›</a>';
    }
    echo '</nav>';
}

// Everything under the filters: the count, the cards, the page links.
// This is the part volunteer.js replaces while the person types (index.php?partial=1).
function opportunity_results($result, $filters)
{
    $total  = $result['total'];
    $active = filters_active($filters);

    echo '<div class="resultshead"><p class="resultsline">';
    echo e($total . ' ' . ($total === 1 ? 'opportunity' : 'opportunities') . ($active ? ' match your search' : ' open now'));
    echo '</p>';
    if ($active) {
        echo '<a class="textlink" data-live-link href="index.php">Clear filters</a>';
    }
    echo '</div>';

    if ($total === 0) {
        echo '<div class="emptystate"><h2 class="sectiontitle">'
            . ($active ? 'No opportunities match your search' : 'No opportunities are open right now')
            . '</h2><p class="bodytext">'
            . ($active ? 'Try fewer words, another place or a different commitment.' : 'New ones are posted often, so check back soon.')
            . '</p></div>';
        return;
    }

    foreach ($result['rows'] as $opportunity) {
        opportunity_card($opportunity);
    }
    pager($filters, $result['page'], $result['pages']);
}

// ---------- Opportunity details ----------

// Top of the details page: back link, title, organisation, place and date.
function opportunity_head($opportunity)
{
    ?>
    <a class="backlink" href="index.php">‹ Opportunities</a>
    <div class="detailhead">
        <h1 class="detailtitle"><?php echo e($opportunity['title']); ?></h1>
        <span class="detailorg"><?php echo e($opportunity['org_name']); ?></span>
        <span class="oppmeta"><?php echo e(place_text($opportunity['location'], $opportunity['commitment'])); ?></span>
        <span class="oppmeta">Posted <?php echo e(format_date($opportunity['posted'])); ?></span>
        <div class="detailactions">
            <?php if ($opportunity['my_application_id'] !== null) {
                echo status_badge($opportunity['my_status'], 'Applied · ');
                echo '<a class="textlink" href="applications.php">View my applications</a>';
            } elseif ($opportunity['is_open']) {
                echo '<a class="btn" href="apply.php?id=' . (int) $opportunity['id'] . '">Apply now</a>';
                echo '<span class="oppmeta inline">' . e(deadline_text($opportunity['days_left'])) . '</span>';
            } else {
                echo '<span class="oppmeta inline">Applications are closed.</span>';
            } ?>
        </div>
    </div>
    <?php
}

// The "Opportunity details" section: four icon rows.
function opportunity_info($opportunity)
{
    $place      = $opportunity['venue'] ?: $opportunity['location'];
    $commitment = $opportunity['commitment'];
    if ($opportunity['hours'] && $opportunity['hours'] !== $commitment) {
        $commitment .= ' · ' . $opportunity['hours'];
    }
    $deadline = $opportunity['deadline'] ? format_date($opportunity['deadline']) : 'No deadline';
    if ($opportunity['deadline'] && $opportunity['days_left'] !== null) {
        $deadline .= ' (' . strtolower(deadline_text($opportunity['days_left'])) . ')';
    }

    echo '<section class="section"><h2 class="sectiontitle">Opportunity details</h2>';
    info_row('pin', 'Location', $place);
    info_row('clock', 'Commitment', $commitment);
    if ((int) $opportunity['needed'] > 0) {
        info_row('people', 'Volunteers needed', $opportunity['needed']);
    }
    info_row('calendar', 'Application deadline', $deadline);
    echo '</section>';
}

// The "Full description" section.
function opportunity_description($opportunity)
{
    $overview = $opportunity['overview'] ?: $opportunity['description'];
    echo '<section class="section"><h2 class="sectiontitle">Full description</h2>';
    echo '<h3 class="subtitle">Overview</h3><p class="bodytext">' . e($overview) . '</p>';
    if (count(split_lines($opportunity['duties'])) > 0) {
        echo '<h3 class="subtitle">What you will do</h3>';
        bullets($opportunity['duties']);
    }
    if (count(split_lines($opportunity['needs'])) > 0) {
        echo '<h3 class="subtitle">Requirements</h3>';
        bullets($opportunity['needs']);
    }
    echo '</section>';
}

// "Skills that help": the tags, with the ones the volunteer has highlighted.
function opportunity_skills($opportunity, $has_skills)
{
    if (count($opportunity['skills']) === 0) {
        return;
    }
    $matches = count(array_filter($opportunity['skills'], function ($tag) {
        return $tag['have'];
    }));
    echo '<section class="section"><h2 class="sectiontitle">Skills that help</h2>';
    skill_tags($opportunity['skills'], 50);
    if (!$has_skills) {
        echo '<p class="oppmeta">Add your skills on your <a href="profile.php#skills">profile</a> to see how well you match.</p>';
    } else {
        echo '<p class="oppmeta">You have ' . (int) $matches . ' of the ' . count($opportunity['skills']) . ' '
            . (count($opportunity['skills']) === 1 ? 'skill' : 'skills') . ' listed.</p>';
    }
    echo '</section>';
}

// A short "About the organisation" section.
function organisation_section($opportunity, $more)
{
    echo '<section class="section"><h2 class="sectiontitle">About ' . e($opportunity['org_name']) . '</h2>';
    // Badge for NGOs an admin has checked
    if ((int) $opportunity['verified'] === 1) {
        echo '<p><span class="tag">Verified by Msaada</span></p>';
    }
    if ($opportunity['mission']) {
        echo '<p class="bodytext">' . e($opportunity['mission']) . '</p>';
    }
    if ($opportunity['org_location']) {
        info_row('pin', 'Based in', $opportunity['org_location']);
    }
    if ($opportunity['focus_area']) {
        info_row('building', 'Focus area', $opportunity['focus_area']);
    }
    if (count($more) > 0) {
        echo '<h3 class="subtitle morehead">More from this organisation</h3><ul class="morelist">';
        foreach ($more as $other) {
            echo '<li><a href="opportunity.php?id=' . (int) $other['id'] . '">' . e($other['title']) . '</a>'
                . ' <span class="oppmeta inline">' . e(place_text($other['location'], $other['commitment'])) . '</span></li>';
        }
        echo '</ul>';
    }
    echo '</section>';
}

// The block at the bottom of the details page: apply, already applied, or closed.
function apply_panel($opportunity)
{
    echo '<section class="section applypanel">';
    if ($opportunity['my_application_id'] !== null) {
        echo '<h2 class="sectiontitle">Your application</h2>';
        echo '<p class="bodytext">You have applied for this opportunity. ' . status_badge($opportunity['my_status']) . '</p>';
        echo '<a class="btn btnoutline" href="applications.php">View my applications</a>';
    } elseif ($opportunity['is_open']) {
        echo '<h2 class="sectiontitle">Interested?</h2>';
        echo '<p class="bodytext">Tell ' . e($opportunity['org_name']) . ' a little about yourself. It takes about two minutes.</p>';
        echo '<a class="btn" href="apply.php?id=' . (int) $opportunity['id'] . '">Apply now</a>';
    } else {
        echo '<h2 class="sectiontitle">Applications are closed</h2>';
        echo '<p class="bodytext">' . e($opportunity['why_closed']) . '</p>';
        echo '<a class="btn btnoutline" href="index.php">Browse other opportunities</a>';
    }
    echo '</section>';
}

// ---------- The apply form ----------

// The small card beside the apply form: what you are applying to, and what the NGO will see.
function apply_preview($opportunity, $volunteer, $skills)
{
    ?>
    <aside class="previewcol">
        <p class="previewlabel">You are applying for</p>
        <div class="previewcard">
            <span class="oppname"><?php echo e($opportunity['title']); ?></span>
            <span class="detailorg"><?php echo e($opportunity['org_name']); ?></span>
            <span class="oppmeta"><?php echo e(place_text($opportunity['location'], $opportunity['commitment'])); ?></span>
            <span class="oppmeta">Closes <?php echo e($opportunity['deadline'] ? format_date($opportunity['deadline']) : 'when filled'); ?></span>
        </div>

        <p class="previewlabel previewgap">What <?php echo e($opportunity['org_name']); ?> will see</p>
        <div class="previewcard">
            <span class="oppname"><?php echo e($volunteer['first_name'] . ' ' . $volunteer['last_name']); ?></span>
            <span class="oppmeta"><?php echo e($volunteer['email']); ?></span>
            <?php if (count($skills) > 0) { ?>
                <span class="tags">
                    <?php foreach (array_slice($skills, 0, 6) as $skill) { ?>
                        <span class="tag"><?php echo e($skill); ?></span>
                    <?php } ?>
                </span>
            <?php } else { ?>
                <span class="oppmeta">No skills listed yet. <a href="profile.php#skills">Add some</a>.</span>
            <?php } ?>
            <span class="oppmeta">plus the details you type here</span>
        </div>
    </aside>
    <?php
}

// ---------- My applications ----------

// The little progress line: Applied > In review > Decision.
function application_steps($status)
{
    $decided = ($status === 'accepted' || $status === 'rejected');
    $last    = $status === 'accepted' ? 'Accepted' : ($status === 'rejected' ? 'Not selected' : 'Decision');
    $steps   = [
        ['Applied', 'stepdone'],
        ['In review', $decided ? 'stepdone' : 'stepnow'],
        [$last, $decided ? ($status === 'accepted' ? 'stepdone' : 'stepmuted') : ''],
    ];
    echo '<ol class="steps" aria-label="Application progress">';
    foreach ($steps as $step) {
        echo '<li class="step ' . $step[1] . '">' . e($step[0]) . '</li>';
    }
    echo '</ol>';
}

// The "Withdraw" button. It opens a small confirmation first, so nobody withdraws by accident.
function withdraw_form($application)
{
    ?>
    <details class="withdraw">
        <summary class="textlink">Withdraw application</summary>
        <form class="withdrawbox" method="post" action="applications.php">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="withdraw">
            <input type="hidden" name="application_id" value="<?php echo (int) $application['application_id']; ?>">
            <p class="oppmeta">Take your application back? The NGO will no longer see it.</p>
            <button class="btn btnoutline btnsmall" type="submit">Yes, withdraw</button>
        </form>
    </details>
    <?php
}

// One application on the "My applications" page.
function application_card($application)
{
    $place = place_text($application['location'], $application['commitment']);
    $gone    = $application['ngo_status'] !== 'allowed';             // NGO blocked (or back to pending)
    $removed = $application['opportunity_status'] === 'deleted';      // NGO deleted the opportunity
    ?>
    <article class="oppcard appcard">
        <div class="oppbody">
            <?php if ($gone || $removed) { ?>
                <!-- No link: the opportunity page can't be opened any more -->
                <span class="oppname"><?php echo e($application['title']); ?></span>
                <span class="opporg"><?php echo e($application['org_name']); ?></span>
                <span class="oppmeta"><?php echo $gone ? 'This organisation is no longer on Msaada.' : 'Opportunity has been removed.'; ?></span>
            <?php } else { ?>
                <a class="oppname applink" href="opportunity.php?id=<?php echo (int) $application['opportunity_id']; ?>"><?php echo e($application['title']); ?></a>
                <span class="opporg"><?php echo e($application['org_name']); ?></span>
            <?php } ?>
            <span class="oppmeta"><?php echo e($place); ?></span>
            <?php application_steps($application['status']); ?>
            <?php if (trim((string) $application['message']) !== '') { ?>
                <span class="oppmeta">Your message: <?php echo e(excerpt($application['message'], 120)); ?></span>
            <?php } ?>
            <?php if ($application['status'] === 'accepted' && !$gone) { ?>
                <p class="nextstep">
                    <?php echo icon('mail'); ?>
                    <span><strong>You were accepted.</strong> Get in touch with <?php echo e($application['org_name']); ?> at
                    <a href="mailto:<?php echo e($application['ngo_email']); ?>"><?php echo e($application['ngo_email']); ?></a>
                    to agree the next step.</span>
                </p>
            <?php } ?>
        </div>
        <div class="oppside">
            <?php echo status_badge($application['status']); ?>
            <?php if ($application['status'] === 'pending') {
                withdraw_form($application);
            } ?>
        </div>
    </article>
    <?php
}

// The row of filter links at the top: All 5 · Pending 2 · Accepted 2 · Not selected 1
function application_tabs($counts, $current)
{
    $tabs = [
        ''         => ['All', $counts['total']],
        'pending'  => ['Pending', $counts['pending']],
        'accepted' => ['Accepted', $counts['accepted']],
        'rejected' => ['Not selected', $counts['rejected']],
    ];
    echo '<nav class="chips tabs" aria-label="Filter applications">';
    foreach ($tabs as $value => $tab) {
        $class = ($value === $current) ? 'chiplabel chipon' : 'chiplabel';
        $link  = 'applications.php' . ($value === '' ? '' : '?status=' . $value);
        echo '<a class="' . $class . '"' . ($value === $current ? ' aria-current="page"' : '') . ' href="' . e($link) . '">'
            . e($tab[0]) . ' <span class="chipcount">' . (int) $tab[1] . '</span></a>';
    }
    echo '</nav>';
}

// ---------- Profile ----------

// The skills box: the current skills with a small remove button, and an add field.
function skills_box($skills, $suggestions)
{
    ?>
    <section class="formbox" id="skills">
        <h2 class="formsection">Your skills</h2>
        <p class="bodytext">NGOs see these when you apply, and we use them to highlight the opportunities that suit you.</p>

        <?php if (count($skills) === 0) { ?>
            <p class="oppmeta">You have not added any skills yet.</p>
        <?php } else { ?>
            <ul class="skilllist">
                <?php foreach ($skills as $skill) { ?>
                    <li class="tag tagmatch">
                        <?php echo e($skill); ?>
                        <form class="inlineform" method="post" action="profile.php#skills">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="remove_skill">
                            <input type="hidden" name="skill" value="<?php echo e($skill); ?>">
                            <button class="tagremove" type="submit" aria-label="Remove <?php echo e($skill); ?>">×</button>
                        </form>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>

        <form class="addskill" method="post" action="profile.php#skills">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="add_skill">
            <div class="formgroup">
                <label class="formlabel" for="skill">Add a skill</label>
                <input class="formfield" type="text" id="skill" name="skill" maxlength="50" list="skillsuggest"
                    placeholder="For example: First aid" autocomplete="off" required>
                <datalist id="skillsuggest">
                    <?php foreach ($suggestions as $suggestion) {
                        echo '<option value="' . e($suggestion) . '">';
                    } ?>
                </datalist>
            </div>
            <button class="btn btnoutline" type="submit">Add skill</button>
        </form>
    </section>
    <?php
}
