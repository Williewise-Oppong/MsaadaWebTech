<?php
// functions.php
// Helpers and all database queries for the NGO pages.
// Pages call these and never write SQL.
//
// @author Ewurakua Amoah

require_once __DIR__ . '/../../database.php';          // $conn
require_once __DIR__ . '/../../includes/common.php';   // shared helpers
require_once __DIR__ . '/../../includes/accounts.php'; // password change, NGO dropdown lists

// Make text safe to print inside HTML. Use it on every value from the database.
function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// The id of the logged-in NGO (saved in the session at login).
function current_ngo_id()
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

// The name of the logged-in NGO. If no id is given, uses the logged-in one.
function current_ngo_name($id = null)
{
    global $conn;
    $id = $id ?? current_ngo_id();

    $statement = $conn->prepare("SELECT org_name FROM NGO_Profiles WHERE user_id = ?");
    $statement->bind_param("i", $id);   // "i" means the value is an integer
    $statement->execute();//execute sql
    $row = $statement->get_result()->fetch_assoc(); // one row, or null

    return $row['org_name'] ?? '';
}

// The NGO's profile row, or null if it has none.
function get_profile($id)
{
    global $conn;

    $statement = $conn->prepare("SELECT * FROM NGO_Profiles WHERE user_id = ?");
    $statement->bind_param("i", $id);
    $statement->execute();
    return $statement->get_result()->fetch_assoc();
}

// Save changes to the NGO's profile.
function save_profile($id, $p)
{
    global $conn;

    $statement = $conn->prepare(
        "UPDATE NGO_Profiles
         SET org_name = ?, mission = ?, location = ?, focus_area = ?, company_size = ?
         WHERE user_id = ?"
    );
    // 5 strings, then the id (an integer) for the WHERE
    $statement->bind_param("sssssi", $p['org_name'], $p['mission'], $p['location'], $p['focus_area'], $p['company_size'], $id);
    $statement->execute();
}

// Save a new opportunity from the "Post an opportunity" form.
// It goes into two tables: Opportunities (the summary card) and
// opportunities_dets (the full details page). Returns the new id.
function create_opportunity($ngo_id, $data)
{
    global $conn;

    $conn->begin_transaction(); // both inserts succeed, or neither does
    try {
        $statement = $conn->prepare(
            "INSERT INTO Opportunities
                (ngo_id, title, description, location, deadline, status, applicants, new, posted, commitment)
             VALUES (?, ?, ?, ?, ?, ?, 0, 0, CURDATE(), ?)"
        );
        $statement->bind_param(
            "issssss",
            $ngo_id,
            $data['title'],
            $data['overview'],
            $data['location'],
            $data['deadline'],
            $data['status'],
            $data['commitment']
        );
        $statement->execute();
        $new_id = $conn->insert_id;

        $statement = $conn->prepare(
            "INSERT INTO opportunities_dets (id, venue, hours, needed, deadline, overview, duties, needs)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $statement->bind_param(
            "ississss",
            $new_id,
            $data['location'],
            $data['commitment'],
            $data['needed'],
            $data['deadline'],
            $data['overview'],
            $data['description'],
            $data['requirements']
        );
        $statement->execute();

        $conn->commit();
        return $new_id;
    } catch (Throwable $error) {
        $conn->rollback();
        throw $error;
    }
}

// All opportunities posted by this NGO, newest first.
// status is one of: open, draft, paused, closed (deleted ones are left out)
function get_opportunities($id)
{
    return get_opportunitiessearch($id);
}

// This NGO's opportunities, filtered by keywords (title, overview, duties,
// requirements) and/or place. Empty filters are ignored.
// "applicants" and "new" are counted live from Applications;
// "new" = applications still pending a decision.
// Blocked volunteers are not counted.
// $tab = '' (all except deleted) or 'deleted' (only deleted).
function get_opportunitiessearch($id, $keyword = '', $place = '', $tab = '')
{
    global $conn;
    $keyword = trim($keyword);
    $place   = trim($place);

    $sql = "SELECT o.id, o.ngo_id, o.title, o.description, o.location, o.deadline,
                   o.status, o.posted, o.commitment,
                   (SELECT COUNT(*) FROM Applications a JOIN Users vu ON vu.user_id = a.volunteer_id
                     WHERE a.opportunity_id = o.id AND vu.status <> 'blocked') AS applicants,
                   (SELECT COUNT(*) FROM Applications a JOIN Users vu ON vu.user_id = a.volunteer_id
                     WHERE a.opportunity_id = o.id AND a.status = 'pending' AND vu.status <> 'blocked') AS `new`
            FROM Opportunities o
            LEFT JOIN opportunities_dets d ON d.id = o.id
            WHERE o.ngo_id = ?";
    $types  = "i";
    $params = [$id];

    // Deleted ones only show in the Deleted tab
    $sql .= $tab === 'deleted' ? " AND o.status = 'deleted'" : " AND o.status <> 'deleted'";

    if ($keyword !== '') {
        $sql .= " AND (o.title LIKE ? OR o.description LIKE ? OR d.duties LIKE ? OR d.needs LIKE ?)";
        $search = '%' . $keyword . '%';
        $types .= "ssss";
        array_push($params, $search, $search, $search, $search);
    }
    if ($place !== '') {
        $sql .= " AND o.location LIKE ?";
        $types .= "s";
        $params[] = '%' . $place . '%';
    }
    $sql .= " ORDER BY o.posted DESC, o.id DESC";

    $statement = $conn->prepare($sql);
    $statement->bind_param($types, ...$params);
    $statement->execute();
    return $statement->get_result()->fetch_all(MYSQLI_ASSOC);
}

// BACKEND: one opportunity with its full details, or null if it does not exist.
// Joins Opportunities with opportunities_dets. Only returns opportunities
// that belong to the logged-in NGO.
function get_opportunity($id)
{
    global $conn;
    $ngo_id = current_ngo_id();

    $statement = $conn->prepare(
        "SELECT o.*, d.venue, d.hours, d.needed, d.overview, d.duties, d.needs
         FROM Opportunities o
         LEFT JOIN opportunities_dets d ON d.id = o.id
         WHERE o.id = ? AND o.ngo_id = ?"
    );
    $statement->bind_param("ii", $id, $ngo_id);
    $statement->execute(); //execute sql
    return $statement->get_result()->fetch_assoc(); // one row, or null if not found
}

// Everyone who applied to one opportunity, newest first.
// Blocked volunteers are hidden.
// status is one of: pending, accepted, rejected
// Applications has no date column, so "applied" is left empty.
function get_applicants($opportunity_id)
{
    global $conn;
    $statement = $conn->prepare(
        "SELECT a.application_id, a.message, a.status, a.experience, a.phone, a.availability,
                p.first_name, p.last_name, p.email, p.location,
                (SELECT GROUP_CONCAT(s.skill ORDER BY s.skill SEPARATOR ', ')
                   FROM Volunteer_Skills s WHERE s.user_id = p.id) AS skills
         FROM Applications a
         JOIN Volunteer_Profiles p ON p.id = a.volunteer_id
         JOIN Users vu ON vu.user_id = a.volunteer_id
         WHERE a.opportunity_id = ? AND vu.status <> 'blocked'
         ORDER BY a.application_id DESC"
    );
    $statement->bind_param("i", $opportunity_id);
    $statement->execute();
    $result = $statement->get_result();

    // Shape each row into the keys the applicant components use.
    $applicants = [];
    while ($row = $result->fetch_assoc()) {
        $applicants[] = [
            'id'           => (int) $row['application_id'],
            'name'         => $row['first_name'] . ' ' . $row['last_name'],
            'location'     => $row['location'] ?? '',
            'applied'      => '',
            'status'       => $row['status'] ?? 'pending',
            'email'        => $row['email'],
            'phone'        => $row['phone'],
            'availability' => $row['availability'],
            'experience'   => $row['experience'],
            'skills'       => $row['skills'] ?? '',
            'message'      => $row['message'] ?? '',
        ];
    }
    return $applicants;

}

// Save Accept or Reject for one application.
function set_application_status($opportunity_id, $application_id, $decision)
{
    global $conn;
    if (!in_array($decision, ['accepted', 'rejected'], true)) {
        return false;
    }
    // Only if it belongs to this opportunity
    $statement = $conn->prepare(
        "UPDATE Applications SET status = ? WHERE application_id = ? AND opportunity_id = ?"
    );
    $statement->bind_param("sii", $decision, $application_id, $opportunity_id);
    $statement->execute();
    return $statement->affected_rows >= 0;
}

// Publish a draft (only this NGO's own).
function publish_opportunity($id, $ngo_id)
{
    global $conn;
    $statement = $conn->prepare(
        "UPDATE Opportunities SET status = 'open' WHERE id = ? AND ngo_id = ? AND status = 'draft'"
    );
    $statement->bind_param("ii", $id, $ngo_id);
    $statement->execute();
    return $statement->affected_rows === 1;
}

// Read the Post form. Keys match the field names in opportunity_form().
function read_opportunity_form()
{
    return [
        'title'        => form_value($_POST, 'title'),
        'location'     => form_value($_POST, 'location'),
        'commitment'   => form_value($_POST, 'commitment'),
        'needed'       => (int) form_value($_POST, 'needed'),
        'deadline'     => form_value($_POST, 'deadline'),       // YYYY-MM-DD from the date picker
        'overview'     => form_value($_POST, 'overview'),
        'description'  => form_value($_POST, 'description'),    // "What will volunteers do?"
        'requirements' => form_value($_POST, 'requirements'),
        'status'       => form_value($_POST, 'save') === 'draft' ? 'draft' : 'open',
    ];
}

// Check the Post form. Returns the first problem, or '' if it is fine.
function check_opportunity($data)
{
    $deadline_ok = DateTime::createFromFormat('Y-m-d', $data['deadline']) !== false;

    if ($data['title'] === '' || $data['description'] === '') {
        return 'Please fill in the title and what volunteers will do.';
    }
    if (mb_strlen($data['title']) > 100) {
        return 'The title can have up to 100 characters.';        // column holds 100
    }
    if (mb_strlen($data['location']) > 100) {
        return 'The location can have up to 100 characters.';     // column holds 100
    }
    if (!in_array($data['commitment'], ['Weekends', 'Part-time', 'Remote', 'One-time'], true)) {
        return 'Please choose a commitment from the list.';
    }
    if (mb_strlen($data['overview']) > 1000 || mb_strlen($data['description']) > 2000
        || mb_strlen($data['requirements']) > 2000) {
        return 'The overview can have up to 1000 characters, the tasks and requirements up to 2000 each.';
    }
    if ($data['needed'] < 1) {
        return 'Please say how many volunteers you need (at least 1).';
    }
    if (!$deadline_ok) {
        return 'Please pick an application deadline.';
    }
    if ($data['deadline'] < date('Y-m-d')) {
        return 'The deadline cannot be in the past.';
    }
    return '';
}

// Save changes to a draft (only this NGO's own, only drafts).
// $data['status'] is 'draft' (keep it a draft) or 'open' (publish it now).
function update_draft($id, $ngo_id, $data)
{
    global $conn;

    // Not theirs, or not a draft? Change nothing.
    $old = get_opportunity($id);
    if ($old === null || (int) $old['ngo_id'] !== (int) $ngo_id || $old['status'] !== 'draft') {
        return false;
    }

    $conn->begin_transaction(); // both tables change, or neither does
    try {
        $statement = $conn->prepare(
            "UPDATE Opportunities SET title = ?, description = ?, location = ?, deadline = ?, status = ?, commitment = ?
             WHERE id = ? AND ngo_id = ? AND status = 'draft'"
        );
        $statement->bind_param(
            "ssssssii",
            $data['title'], $data['overview'], $data['location'], $data['deadline'],
            $data['status'], $data['commitment'], $id, $ngo_id
        );
        $statement->execute();

        $statement = $conn->prepare(
            "UPDATE opportunities_dets SET venue = ?, hours = ?, needed = ?, deadline = ?, overview = ?, duties = ?, needs = ?
             WHERE id = ?"
        );
        $statement->bind_param(
            "ssissssi",
            $data['location'], $data['commitment'], $data['needed'], $data['deadline'],
            $data['overview'], $data['description'], $data['requirements'], $id
        );
        $statement->execute();

        $conn->commit();
        return true;
    } catch (Throwable $error) {
        $conn->rollback();
        throw $error;
    }
}

// Pause, close or reopen an opportunity (only this NGO's own).
// Allowed moves: open -> paused/closed, paused -> open/closed, closed -> open.
function set_opportunity_status($id, $ngo_id, $new)
{
    global $conn;
    $moves = [
        'paused' => ['open'],
        'closed' => ['open', 'paused'],
        'open'   => ['paused', 'closed'],
    ];
    if (!isset($moves[$new])) {
        return false;
    }
    $from = $moves[$new];
    // The list of allowed "from" statuses, as ?, ?
    $marks = implode(', ', array_fill(0, count($from), '?'));
    $statement = $conn->prepare(
        "UPDATE Opportunities SET status = ? WHERE id = ? AND ngo_id = ? AND status IN ($marks)"
    );
    $statement->bind_param("sii" . str_repeat("s", count($from)), $new, $id, $ngo_id, ...$from);
    $statement->execute();
    return $statement->affected_rows === 1;
}

// "Delete" an opportunity: it is marked deleted, not removed,
// so volunteers who applied keep their application (with a note).
// Volunteers can't see it any more; the NGO finds it in the Deleted tab.
function delete_opportunity($id, $ngo_id)
{
    global $conn;
    $statement = $conn->prepare(
        "UPDATE Opportunities SET status = 'deleted' WHERE id = ? AND ngo_id = ? AND status <> 'deleted'"
    );
    $statement->bind_param("ii", $id, $ngo_id);
    $statement->execute();
    return $statement->affected_rows === 1;
}

// Pick one applicant out of a list by id. If no id is given, return the first one.
function pick_applicant($applicants, $id)
{
    foreach ($applicants as $applicant) {
        if ($applicant['id'] === (int) $id) {
            return $applicant;
        }
    }
    return $applicants[0] ?? null;
}

// The small word shown on each applicant card.
function status_word($status)
{
    $words = ['pending' => 'New', 'accepted' => 'Accepted', 'rejected' => 'Rejected'];
    return $words[$status] ?? '';
}
