<?php
// functions.php
// Helpers and every database query used by the volunteer pages.
// The page files never write SQL: they call a function from here.
// (Same idea as ngo/includes/functions.php.)
//
// Table names are written exactly as in msaada-2.sql (for example Volunteer_Profiles).
// A Linux server treats Volunteer_Profiles and volunteer_profiles as two different tables.
// An application with no status in the database (the column allows NULL) counts as pending,
// the same as on the NGO pages.
//
// @author King Kwabenna

require_once __DIR__ . '/../../database.php';        // gives us $conn and h()
require_once __DIR__ . '/../../includes/common.php'; // text helpers shared with the public pages

// Make text safe to print inside HTML. Use it on every value from the database or the user.
if (!function_exists('e')) {
    function e($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}

// ---------- Messages, forms and safety ----------

// Keep a one-time message for the next page (shown once, then forgotten).
// $type is 'success', 'error' or 'info'.
function flash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

// Read the one-time message and clear it. Returns null when there is none.
function take_flash()
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// A secret code stored in the session. Every form carries it, and the page checks it when the
// form comes back. A form sent from another website does not know the code, so it is refused.
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// The hidden field every POST form must contain.
function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

// True when the form that just arrived carries the right code.
function csrf_ok()
{
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

// If something goes wrong that we did not plan for, show a calm page and keep the details
// in the server log instead of showing them to the visitor.
function use_friendly_errors()
{
    set_exception_handler(function ($error) {
        error_log('Msaada: ' . $error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine());
        if (!headers_sent()) {
            http_response_code(500);
        }
        if (isset($_GET['partial'])) {
            echo 'Something went wrong. Please reload the page.';
            return;
        }
        echo '<p style="font-family:sans-serif;padding:2rem">Something went wrong on our side. '
            . '<a href="index.php">Back to opportunities</a></p>';
    });
}

// ---------- Small text helpers ----------

// What the three application statuses are called for a volunteer.
function status_word($status)
{
    $words = ['pending' => 'Pending', 'accepted' => 'Accepted', 'rejected' => 'Not selected'];
    return $words[$status] ?? '';
}

// "12 days left", "Closes today", "Closed" ... from the number of days until the deadline.
function deadline_text($days)
{
    if ($days === null) {
        return 'No deadline';
    }
    $days = (int) $days;
    if ($days < 0) {
        return 'Closed';
    }
    if ($days === 0) {
        return 'Closes today';
    }
    return $days === 1 ? '1 day left' : $days . ' days left';
}

// Turn a text into a LIKE pattern. % and _ typed by the visitor are matched as plain characters
// (the query says ESCAPE '|', so | is the escape character).
function like_pattern($text)
{
    return '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], (string) $text) . '%';
}

// ---------- The volunteer (profile, skills, password) ----------

// The logged-in volunteer's profile with the log-in email, or null.
function get_volunteer($id)
{
    global $conn;
    $statement = $conn->prepare(
        "SELECT p.id, p.first_name, p.last_name, p.bio, p.location, p.phone, u.email
         FROM Volunteer_Profiles p
         JOIN Users u ON u.user_id = p.id
         WHERE p.id = ?"
    );
    $statement->bind_param("i", $id);
    $statement->execute();
    return $statement->get_result()->fetch_assoc();
}

// "First Last" for the top bar.
function current_volunteer_name($id)
{
    global $conn;
    $statement = $conn->prepare("SELECT first_name, last_name FROM Volunteer_Profiles WHERE id = ?");
    $statement->bind_param("i", $id);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    return $row ? trim($row['first_name'] . ' ' . $row['last_name']) : '';
}

// Check the profile form. Returns an error message, or '' when everything is fine.
function check_profile($p)
{
    if ($p['first_name'] === '' || $p['last_name'] === '') {
        return 'Please enter your first and last name.';
    }
    if (text_length($p['first_name']) > 100 || text_length($p['last_name']) > 100) {
        return 'Names can have at most 100 characters.';
    }
    if (text_length($p['location']) > 100) {
        return 'Location can have at most 100 characters.';
    }
    if (text_length($p['bio']) > 1000) {
        return 'Your bio can have at most 1000 characters.';
    }
    return phone_problem($p['phone']);
}

// Save changes to the volunteer's profile (the email is changed nowhere: it is the log-in name).
function save_volunteer($id, $p)
{
    global $conn;
    $statement = $conn->prepare(
        "UPDATE Volunteer_Profiles
         SET first_name = ?, last_name = ?, bio = ?, location = ?, phone = ?
         WHERE id = ?"
    );
    // 5 strings, then the id (an integer) for the WHERE
    $statement->bind_param("sssssi", $p['first_name'], $p['last_name'], $p['bio'], $p['location'], $p['phone'], $id);
    $statement->execute();
}

// The volunteer's skills, A to Z.
function get_skills($id)
{
    global $conn;
    $statement = $conn->prepare("SELECT skill FROM Volunteer_Skills WHERE user_id = ? ORDER BY skill");
    $statement->bind_param("i", $id);
    $statement->execute();
    return array_column($statement->get_result()->fetch_all(MYSQLI_ASSOC), 'skill');
}

// Add one skill. Returns 'added', 'exists' (already on the list) or an error message.
function add_skill($id, $skill)
{
    global $conn;
    $skill = trim(preg_replace('/\s+/', ' ', (string) $skill));
    if (text_length($skill) < 2 || text_length($skill) > 50) {
        return 'A skill needs between 2 and 50 characters.';
    }
    $count = $conn->prepare("SELECT COUNT(*) AS n FROM Volunteer_Skills WHERE user_id = ?");
    $count->bind_param("i", $id);
    $count->execute();
    if ((int) $count->get_result()->fetch_assoc()['n'] >= 30) {
        return 'You can list up to 30 skills.';
    }
    // INSERT IGNORE skips the row (instead of failing) when the skill is already there.
    $statement = $conn->prepare("INSERT IGNORE INTO Volunteer_Skills (user_id, skill) VALUES (?, ?)");
    $statement->bind_param("is", $id, $skill);
    $statement->execute();
    return $statement->affected_rows === 1 ? 'added' : 'exists';
}

// Remove one skill from the volunteer's list.
function remove_skill($id, $skill)
{
    global $conn;
    $statement = $conn->prepare("DELETE FROM Volunteer_Skills WHERE user_id = ? AND skill = ?");
    $statement->bind_param("is", $id, $skill);
    $statement->execute();
    return $statement->affected_rows > 0;
}

// Skill names already used on the site, to suggest while typing (the list in the add-skill box).
function suggest_skills()
{
    global $conn;
    $result = $conn->query(
        "SELECT skill FROM (
             SELECT skill FROM Volunteer_Skills
             UNION
             SELECT skill FROM Opportunity_Skills
         ) AS all_skills
         ORDER BY skill LIMIT 200"
    );
    return array_column($result->fetch_all(MYSQLI_ASSOC), 'skill');
}

// Change the log-in password. Returns an error message, or '' when it worked.
function change_password($user_id, $current, $new, $again)
{
    global $conn;
    if ($new !== $again) {
        return 'The two new passwords are not the same.';
    }
    $password_error = check_new_password($new);
    if ($password_error !== '') {
        return $password_error;
    }
    $statement = $conn->prepare("SELECT password FROM Users WHERE user_id = ?");
    $statement->bind_param("i", $user_id);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    if (!$row || !password_verify($current, $row['password'])) {
        return 'Your current password is not correct.';
    }
    $hash = password_hash($new, PASSWORD_DEFAULT);
    $statement = $conn->prepare("UPDATE Users SET password = ? WHERE user_id = ?");
    $statement->bind_param("si", $hash, $user_id);
    $statement->execute();
    return '';
}

// ---------- Finding opportunities ----------

// The commitment choices. They are the same four as the "Post an opportunity" form (ngo/includes/components.php).
function commitment_options()
{
    return ['Weekends', 'Part-time', 'Remote', 'One-time'];
}

// The sort choices shown in the dropdown: code => label.
function sort_options()
{
    return [
        'newest'  => 'Newest first',
        'closing' => 'Closing soonest',
        'match'   => 'Best skill match',
        'title'   => 'Title A to Z',
    ];
}

// Read the search form (from $_GET) into one clean array. Anything unexpected is dropped.
function read_filters($source)
{
    $commitment = (string) ($source['commitment'] ?? '');
    $sort       = (string) ($source['sort'] ?? '');
    return [
        'keywords'   => cut(trim((string) ($source['keywords'] ?? '')), 100),
        'place'      => cut(trim((string) ($source['place'] ?? '')), 100),
        'commitment' => in_array($commitment, commitment_options(), true) ? $commitment : '',
        'skills'     => !empty($source['skills']),
        'sort'       => array_key_exists($sort, sort_options()) ? $sort : 'newest',
        'page'       => max(1, (int) ($source['page'] ?? 1)),
    ];
}

// True when any filter (other than sort and page) is switched on.
function filters_active($filters)
{
    return $filters['keywords'] !== '' || $filters['place'] !== '' || $filters['commitment'] !== '' || $filters['skills'];
}

// The skills each opportunity asks for, and which of them this volunteer has.
// Returns [opportunity id => [['skill' => 'Tutoring', 'have' => true], ...]].
function get_skill_tags($opportunity_ids, $volunteer_id)
{
    global $conn;
    if (count($opportunity_ids) === 0) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($opportunity_ids), '?'));
    $statement = $conn->prepare(
        "SELECT os.opportunity_id, os.skill,
                EXISTS (SELECT 1 FROM Volunteer_Skills vs WHERE vs.user_id = ? AND vs.skill = os.skill) AS have
         FROM Opportunity_Skills os
         WHERE os.opportunity_id IN ($marks)
         ORDER BY os.skill"
    );
    $statement->bind_param('i' . str_repeat('i', count($opportunity_ids)), $volunteer_id, ...$opportunity_ids);
    $statement->execute();
    $tags = [];
    foreach ($statement->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $tags[(int) $row['opportunity_id']][] = ['skill' => $row['skill'], 'have' => (bool) $row['have']];
    }
    return $tags;
}

// The open opportunities that match the filters, one page at a time.
// Only opportunities that are open AND whose deadline has not passed are listed.
// Returns ['rows' => [...], 'total' => 14, 'page' => 1, 'pages' => 2].
function search_opportunities($volunteer_id, $filters, $per_page = 10)
{
    global $conn;

    $from = "FROM Opportunities o
             JOIN NGO_Profiles n ON n.user_id = o.ngo_id
             LEFT JOIN opportunities_dets d ON d.id = o.id";

    // The WHERE part is built once and used for both the count and the list.
    $where  = "o.status = 'open' AND (o.deadline IS NULL OR o.deadline >= CURDATE())";
    $types  = '';
    $params = [];

    // Every word typed must appear somewhere (title, details, organisation or skill).
    $words = array_slice(array_filter(preg_split('/\s+/', $filters['keywords'])), 0, 5);
    foreach ($words as $word) {
        $where .= " AND (o.title LIKE ? ESCAPE '|' OR o.description LIKE ? ESCAPE '|'
                    OR d.overview LIKE ? ESCAPE '|' OR d.duties LIKE ? ESCAPE '|'
                    OR d.needs LIKE ? ESCAPE '|' OR n.org_name LIKE ? ESCAPE '|'
                    OR EXISTS (SELECT 1 FROM Opportunity_Skills os
                               WHERE os.opportunity_id = o.id AND os.skill LIKE ? ESCAPE '|'))";
        $like = like_pattern($word);
        $types .= 'sssssss';
        array_push($params, $like, $like, $like, $like, $like, $like, $like);
    }
    if ($filters['place'] !== '') {
        $where .= " AND (o.location LIKE ? ESCAPE '|' OR d.venue LIKE ? ESCAPE '|')";
        $like = like_pattern($filters['place']);
        $types .= 'ss';
        array_push($params, $like, $like);
    }
    if ($filters['commitment'] !== '') {
        $where .= " AND o.commitment = ?";
        $types .= 's';
        $params[] = $filters['commitment'];
    }
    if ($filters['skills']) {
        $where .= " AND EXISTS (SELECT 1 FROM Opportunity_Skills os
                                JOIN Volunteer_Skills vs ON vs.skill = os.skill
                                WHERE os.opportunity_id = o.id AND vs.user_id = ?)";
        $types .= 'i';
        $params[] = $volunteer_id;
    }

    // 1. How many are there? (to know how many pages)
    $statement = $conn->prepare("SELECT COUNT(*) AS total $from WHERE $where");
    if ($types !== '') {
        $statement->bind_param($types, ...$params);
    }
    $statement->execute();
    $total = (int) $statement->get_result()->fetch_assoc()['total'];
    $pages = max(1, (int) ceil($total / $per_page));
    $page  = min($filters['page'], $pages);

    // 2. The rows for this page.
    $orders = [
        'newest'  => 'o.posted DESC, o.id DESC',
        'closing' => 'ISNULL(o.deadline), o.deadline ASC, o.id ASC',
        'match'   => 'skill_matches DESC, o.posted DESC, o.id DESC',
        'title'   => 'o.title ASC, o.id ASC',
    ];
    $sql = "SELECT o.id, o.title, o.description, o.location, o.commitment, o.deadline, o.posted,
                   n.org_name, d.overview, d.needed,
                   DATEDIFF(o.deadline, CURDATE()) AS days_left,
                   (SELECT COUNT(*) FROM Opportunity_Skills os
                      JOIN Volunteer_Skills vs ON vs.skill = os.skill AND vs.user_id = ?
                     WHERE os.opportunity_id = o.id) AS skill_matches,
                   (SELECT COALESCE(a.status, 'pending') FROM Applications a
                     WHERE a.opportunity_id = o.id AND a.volunteer_id = ?
                     ORDER BY a.application_id DESC LIMIT 1) AS my_status
            $from
            WHERE $where
            ORDER BY " . $orders[$filters['sort']] . "
            LIMIT ? OFFSET ?";
    $offset     = ($page - 1) * $per_page;
    $all_types  = 'ii' . $types . 'ii';
    $all_params = array_merge([$volunteer_id, $volunteer_id], $params, [$per_page, $offset]);

    $statement = $conn->prepare($sql);
    $statement->bind_param($all_types, ...$all_params);
    $statement->execute();
    $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);

    // 3. The skill tags for those rows.
    $tags = get_skill_tags(array_map('intval', array_column($rows, 'id')), $volunteer_id);
    foreach ($rows as $index => $row) {
        $rows[$index]['skills'] = $tags[(int) $row['id']] ?? [];
    }

    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
}

// One opportunity with everything the details page needs, or null when it does not exist
// or is a draft the volunteer has no business seeing.
// Adds: is_open (can this volunteer apply?), why_closed, skills, my_application_id, my_status.
function get_opportunity($id, $volunteer_id)
{
    global $conn;
    $statement = $conn->prepare(
        "SELECT o.id, o.ngo_id, o.title, o.description, o.location, o.deadline, o.status, o.posted, o.commitment,
                DATEDIFF(o.deadline, CURDATE()) AS days_left,
                d.venue, d.hours, d.needed, d.overview, d.duties, d.needs,
                n.org_name, n.mission, n.location AS org_location, n.focus_area, n.company_size,
                a.application_id AS my_application_id, COALESCE(a.status, 'pending') AS my_status
         FROM Opportunities o
         JOIN NGO_Profiles n ON n.user_id = o.ngo_id
         LEFT JOIN opportunities_dets d ON d.id = o.id
         LEFT JOIN Applications a ON a.opportunity_id = o.id AND a.volunteer_id = ?
         WHERE o.id = ?
           AND (o.status IN ('open', 'paused', 'closed') OR a.application_id IS NOT NULL)
         ORDER BY a.application_id DESC
         LIMIT 1"
    );
    $statement->bind_param("ii", $volunteer_id, $id);
    $statement->execute();
    $opp = $statement->get_result()->fetch_assoc();
    if ($opp === null) {
        return null;
    }

    $deadline_passed = $opp['deadline'] !== null && (int) $opp['days_left'] < 0;
    $opp['is_open']  = $opp['status'] === 'open' && !$deadline_passed;
    if ($opp['is_open']) {
        $opp['why_closed'] = '';
    } elseif ($opp['status'] === 'open') {
        $opp['why_closed'] = 'The deadline for this opportunity has passed.';
    } else {
        $opp['why_closed'] = 'This opportunity is not taking applications right now.';
    }

    $tags = get_skill_tags([(int) $opp['id']], $volunteer_id);
    $opp['skills'] = $tags[(int) $opp['id']] ?? [];
    return $opp;
}

// Up to $limit other open opportunities from the same organisation.
function more_from_ngo($ngo_id, $exclude_id, $limit = 3)
{
    global $conn;
    $statement = $conn->prepare(
        "SELECT id, title, location, commitment
         FROM Opportunities
         WHERE ngo_id = ? AND id <> ? AND status = 'open' AND (deadline IS NULL OR deadline >= CURDATE())
         ORDER BY posted DESC, id DESC
         LIMIT ?"
    );
    $statement->bind_param("iii", $ngo_id, $exclude_id, $limit);
    $statement->execute();
    return $statement->get_result()->fetch_all(MYSQLI_ASSOC);
}

// ---------- Applications ----------

// Check the apply form. Returns an error message, or '' when everything is fine.
function check_application($data)
{
    if ($data['experience'] === '' || $data['availability'] === '' || $data['phone'] === '') {
        return 'Please fill in your experience, availability and phone number.';
    }
    $phone_error = phone_problem($data['phone']);
    if ($phone_error !== '') {
        return $phone_error;
    }
    if (text_length($data['experience']) > 1000) {
        return 'Experience can have at most 1000 characters.';
    }
    if (text_length($data['availability']) > 200) {
        return 'Availability can have at most 200 characters.';
    }
    if (text_length($data['message']) > 1000) {
        return 'Your message can have at most 1000 characters.';
    }
    return '';
}

// Send an application. The checks and the insert happen inside one transaction, so two clicks
// at the same moment cannot create two applications.
// Returns ['ok' => true, 'org' => 'Name of the NGO'] or ['ok' => false, 'error' => 'Why not'].
function apply_to_opportunity($volunteer_id, $opportunity_id, $data)
{
    global $conn;
    $error = '';
    $org   = '';

    $conn->begin_transaction();
    try {
        // FOR UPDATE locks this opportunity's row until we commit, so the checks below stay true.
        $statement = $conn->prepare(
            "SELECT o.status, o.deadline, DATEDIFF(o.deadline, CURDATE()) AS days_left, n.org_name
             FROM Opportunities o
             JOIN NGO_Profiles n ON n.user_id = o.ngo_id
             WHERE o.id = ?
             FOR UPDATE"
        );
        $statement->bind_param("i", $opportunity_id);
        $statement->execute();
        $opp = $statement->get_result()->fetch_assoc();

        if ($opp === null) {
            $error = 'That opportunity does not exist.';
        } elseif ($opp['status'] !== 'open' || ($opp['deadline'] !== null && (int) $opp['days_left'] < 0)) {
            $error = 'This opportunity is no longer taking applications.';
        } else {
            $org = $opp['org_name'];
            $statement = $conn->prepare("SELECT application_id FROM Applications WHERE opportunity_id = ? AND volunteer_id = ?");
            $statement->bind_param("ii", $opportunity_id, $volunteer_id);
            $statement->execute();
            if ($statement->get_result()->fetch_assoc() !== null) {
                $error = 'You have already applied for this opportunity.';
            } else {
                $statement = $conn->prepare(
                    "INSERT INTO Applications (opportunity_id, volunteer_id, message, status, experience, phone, availability)
                     VALUES (?, ?, ?, 'pending', ?, ?, ?)"
                );
                $statement->bind_param(
                    "iissss",
                    $opportunity_id,
                    $volunteer_id,
                    $data['message'],
                    $data['experience'],
                    $data['phone'],
                    $data['availability']
                );
                $statement->execute();
            }
        }

        if ($error === '') {
            $conn->commit();
        } else {
            $conn->rollback();
        }
    } catch (Throwable $problem) {
        $conn->rollback();
        throw $problem;
    }

    return $error === '' ? ['ok' => true, 'org' => $org] : ['ok' => false, 'error' => $error];
}

// How many applications the volunteer has, in total and per status.
function application_counts($volunteer_id)
{
    global $conn;
    $statement = $conn->prepare("SELECT COALESCE(status, 'pending') AS status, COUNT(*) AS n FROM Applications WHERE volunteer_id = ? GROUP BY 1");
    $statement->bind_param("i", $volunteer_id);
    $statement->execute();
    $counts = ['total' => 0, 'pending' => 0, 'accepted' => 0, 'rejected' => 0];
    foreach ($statement->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $key = (string) $row['status'];
        if (isset($counts[$key])) {
            $counts[$key] = (int) $row['n'];
        }
        $counts['total'] += (int) $row['n'];
    }
    return $counts;
}

// The volunteer's applications, newest first. $status can be '', 'pending', 'accepted' or 'rejected'.
// The NGO's log-in email is included, but the page only shows it once the application is accepted.
function get_my_applications($volunteer_id, $status = '')
{
    global $conn;
    $sql = "SELECT a.application_id, COALESCE(a.status, 'pending') AS status, a.message, a.experience, a.availability, a.phone,
                   o.id AS opportunity_id, o.title, o.location, o.commitment, o.deadline, o.status AS opportunity_status,
                   n.org_name, u.email AS ngo_email
            FROM Applications a
            JOIN Opportunities o ON o.id = a.opportunity_id
            JOIN NGO_Profiles n ON n.user_id = o.ngo_id
            JOIN Users u ON u.user_id = o.ngo_id
            WHERE a.volunteer_id = ?";
    if ($status !== '') {
        $sql .= " AND COALESCE(a.status, 'pending') = ?";
    }
    $sql .= " ORDER BY a.application_id DESC";

    $statement = $conn->prepare($sql);
    if ($status !== '') {
        $statement->bind_param("is", $volunteer_id, $status);
    } else {
        $statement->bind_param("i", $volunteer_id);
    }
    $statement->execute();
    return $statement->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Take back an application that is still pending. Only the volunteer's own application is touched.
// Returns true when one application was removed.
function withdraw_application($volunteer_id, $application_id)
{
    global $conn;
    $statement = $conn->prepare(
        "DELETE FROM Applications WHERE application_id = ? AND volunteer_id = ? AND COALESCE(status, 'pending') = 'pending'"
    );
    $statement->bind_param("ii", $application_id, $volunteer_id);
    $statement->execute();
    return $statement->affected_rows === 1;
}
