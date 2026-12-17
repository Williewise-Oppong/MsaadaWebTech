<?php
// admin/includes/functions.php
// Helpers and database queries for the admin pages.
//
// @author Ewurakua Amoah

require_once __DIR__ . '/../../includes/accounts.php';   // $conn, h(), form_value(), csrf, audit()
require_once __DIR__ . '/../../includes/forms.php';      // field(), select_field(), textarea_field()

// ---------- Messages ----------

// Keep a message for the next page.
function flash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

// Read the message once, then forget it.
function take_flash()
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// ---------- Words ----------

// 0 -> Volunteer, 1 -> NGO, 2 -> Admin
function role_name($role)
{
    $names = [0 => 'Volunteer', 1 => 'NGO', 2 => 'Admin'];
    return $names[(int) $role] ?? 'Unknown';
}

// The status as a word. Volunteers say "Active" instead of "Allowed".
function status_name($role, $status)
{
    if ($status === 'allowed') {
        return (int) $role === 0 ? 'Active' : 'Allowed';
    }
    return ucfirst($status);
}

// The statuses an admin can pick for this role.
function status_choices($role)
{
    return (int) $role === 1 ? ['pending', 'allowed', 'blocked'] : ['allowed', 'blocked'];
}

// ---------- The user list ----------

// The tabs: key => [label, which users]
function user_tabs()
{
    return [
        'review'     => ['Needs review', "u.role = 1 AND u.status = 'pending'"],
        'ngos'       => ['NGOs', "u.role = 1"],
        'volunteers' => ['Volunteers', "u.role = 0"],
        'blocked'    => ['Blocked', "u.status = 'blocked'"],
        'all'        => ['All', "1 = 1"],
    ];
}

// How many users each tab has.
function tab_counts()
{
    global $conn;
    $counts = [];
    foreach (user_tabs() as $key => $tab) {
        $row = $conn->query("SELECT COUNT(*) AS n FROM Users u WHERE " . $tab[1])->fetch_assoc();
        $counts[$key] = (int) $row['n'];
    }
    return $counts;
}

// The users in one tab, newest first. $search looks in names and emails.
function list_users($tab, $search)
{
    global $conn;
    $sql = "SELECT u.user_id, u.email, u.role, u.status, u.verified, u.created_at,
                   COALESCE(n.org_name, CONCAT(v.first_name, ' ', v.last_name), '') AS name
            FROM Users u
            LEFT JOIN NGO_Profiles n ON n.user_id = u.user_id
            LEFT JOIN Volunteer_Profiles v ON v.id = u.user_id
            WHERE " . user_tabs()[$tab][1];
    if ($search !== '') {
        $sql .= " AND (u.email LIKE ? OR n.org_name LIKE ? OR CONCAT(v.first_name, ' ', v.last_name) LIKE ?)";
    }
    $sql .= " ORDER BY u.user_id DESC LIMIT 200";

    $statement = $conn->prepare($sql);
    if ($search !== '') {
        $like = '%' . $search . '%';
        $statement->bind_param("sss", $like, $like, $like);
    }
    $statement->execute();
    return $statement->get_result()->fetch_all(MYSQLI_ASSOC);
}

// ---------- One user ----------

// One user with their profile, or null. (Never the password.)
function get_user($id)
{
    global $conn;
    $statement = $conn->prepare(
        "SELECT u.user_id, u.email, u.role, u.status, u.verified, u.note, u.created_at,
                n.org_name, n.mission, n.location AS org_location, n.focus_area, n.company_size,
                v.first_name, v.last_name, v.bio, v.location AS vol_location, v.phone
         FROM Users u
         LEFT JOIN NGO_Profiles n ON n.user_id = u.user_id
         LEFT JOIN Volunteer_Profiles v ON v.id = u.user_id
         WHERE u.user_id = ?"
    );
    $statement->bind_param("i", $id);
    $statement->execute();
    return $statement->get_result()->fetch_assoc();
}

// The name to show: organisation name, or first + last name, or the email.
function user_name($user)
{
    if ((int) $user['role'] === 1 && $user['org_name']) {
        return $user['org_name'];
    }
    if ((int) $user['role'] === 0 && $user['first_name']) {
        return trim($user['first_name'] . ' ' . $user['last_name']);
    }
    return $user['email'];
}

// An NGO's opportunities, newest first.
function user_opportunities($id)
{
    global $conn;
    $statement = $conn->prepare(
        "SELECT o.id, o.title, o.status, o.deadline,
                (SELECT COUNT(*) FROM Applications a WHERE a.opportunity_id = o.id) AS applicants
         FROM Opportunities o
         WHERE o.ngo_id = ?
         ORDER BY o.id DESC"
    );
    $statement->bind_param("i", $id);
    $statement->execute();
    return $statement->get_result()->fetch_all(MYSQLI_ASSOC);
}

// A volunteer's applications, newest first.
function user_applications($id)
{
    global $conn;
    $statement = $conn->prepare(
        "SELECT a.application_id, COALESCE(a.status, 'pending') AS status, o.title, n.org_name
         FROM Applications a
         JOIN Opportunities o ON o.id = a.opportunity_id
         JOIN NGO_Profiles n ON n.user_id = o.ngo_id
         WHERE a.volunteer_id = ?
         ORDER BY a.application_id DESC"
    );
    $statement->bind_param("i", $id);
    $statement->execute();
    return $statement->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Every admin decision about this user, newest first.
function user_history($id)
{
    global $conn;
    $statement = $conn->prepare(
        "SELECT h.change_text, h.reason, h.changed_at, a.email AS admin_email
         FROM Admin_History h
         LEFT JOIN Users a ON a.user_id = h.admin_id
         WHERE h.user_id = ?
         ORDER BY h.id DESC"
    );
    $statement->bind_param("i", $id);
    $statement->execute();
    return $statement->get_result()->fetch_all(MYSQLI_ASSOC);
}

// The logged-in admin's email, for the top bar.
function admin_email($id)
{
    global $conn;
    $statement = $conn->prepare("SELECT email FROM Users WHERE user_id = ?");
    $statement->bind_param("i", $id);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    return $row ? $row['email'] : '';
}

// ---------- Admin decisions ----------

// Save one decision in the history and the server log.
function add_history($user_id, $admin_id, $change, $reason)
{
    global $conn;
    $statement = $conn->prepare(
        "INSERT INTO Admin_History (user_id, admin_id, change_text, reason, changed_at) VALUES (?, ?, ?, ?, NOW())"
    );
    $statement->bind_param("iiss", $user_id, $admin_id, $change, $reason);
    $statement->execute();
    audit('admin ' . $admin_id . ' changed user ' . $user_id . ': ' . $change . ($reason !== '' ? ' (' . $reason . ')' : ''));
}

// Check a reason. Returns an error, or ''.
function reason_problem($reason)
{
    return text_length($reason) > 255 ? 'The reason can have up to 255 characters.' : '';
}

// Change a user's status. Returns an error, or '' if it worked.
function set_status($user, $admin_id, $new, $reason)
{
    global $conn;
    if ((int) $user['role'] === 2) {
        return 'Admins cannot be changed.';
    }
    if (!in_array($new, status_choices($user['role']), true)) {
        return 'Please pick a status from the list.';
    }
    if ($new === $user['status']) {
        return 'The status is already ' . status_name($user['role'], $new) . '.';
    }
    $error = reason_problem($reason);
    if ($error !== '') {
        return $error;
    }

    $statement = $conn->prepare("UPDATE Users SET status = ? WHERE user_id = ?");
    $statement->bind_param("si", $new, $user['user_id']);
    $statement->execute();

    $change = 'Status: ' . status_name($user['role'], $user['status']) . ' → ' . status_name($user['role'], $new);
    add_history($user['user_id'], $admin_id, $change, $reason);
    return '';
}

// Turn the Verified badge on or off. Returns an error, or '' if it worked.
function set_verified($user, $admin_id, $on, $reason)
{
    global $conn;
    if ((int) $user['role'] !== 1) {
        return 'Only NGOs can be verified.';
    }
    // The badge can only be given to an allowed NGO (it can be taken away any time)
    if ($on && $user['status'] !== 'allowed') {
        return 'Only allowed NGOs can be verified.';
    }
    if ((int) $user['verified'] === ($on ? 1 : 0)) {
        return $on ? 'This NGO is already verified.' : 'This NGO is not verified.';
    }
    $error = reason_problem($reason);
    if ($error !== '') {
        return $error;
    }

    $value = $on ? 1 : 0;
    $statement = $conn->prepare("UPDATE Users SET verified = ? WHERE user_id = ?");
    $statement->bind_param("ii", $value, $user['user_id']);
    $statement->execute();

    add_history($user['user_id'], $admin_id, $on ? 'Verified: No → Yes' : 'Verified: Yes → No', $reason);
    return '';
}

// Save the private admin note. Returns an error, or ''.
function save_note($user, $note)
{
    global $conn;
    if ((int) $user['role'] === 2) {
        return 'Admins cannot be changed.';
    }
    if (text_length($note) > 2000) {
        return 'The note can have up to 2000 characters.';
    }
    $statement = $conn->prepare("UPDATE Users SET note = ? WHERE user_id = ?");
    $statement->bind_param("si", $note, $user['user_id']);
    $statement->execute();
    return '';
}

// Run one DELETE with the user's id. (Used by delete_user.)
function delete_rows($sql, $id)
{
    global $conn;
    $statement = $conn->prepare($sql);
    $statement->bind_param("i", $id);
    $statement->execute();
}

// Delete a user and everything that belongs to them.
// Returns an error, or '' if it worked. Cannot be undone.
function delete_user($user, $admin_id)
{
    global $conn;
    if ((int) $user['role'] === 2) {
        return 'Admins cannot be deleted.';
    }
    $id = (int) $user['user_id'];

    // All of it, or none of it
    $conn->begin_transaction();
    try {
        if ((int) $user['role'] === 1) {
            // NGO: applications to its opportunities, then the opportunities, then the profile
            delete_rows("DELETE a FROM Applications a JOIN Opportunities o ON o.id = a.opportunity_id WHERE o.ngo_id = ?", $id);
            delete_rows("DELETE s FROM Opportunity_Skills s JOIN Opportunities o ON o.id = s.opportunity_id WHERE o.ngo_id = ?", $id);
            delete_rows("DELETE d FROM opportunities_dets d JOIN Opportunities o ON o.id = d.id WHERE o.ngo_id = ?", $id);
            delete_rows("DELETE FROM Opportunities WHERE ngo_id = ?", $id);
            delete_rows("DELETE FROM NGO_Profiles WHERE user_id = ?", $id);
        } else {
            // Volunteer: applications, skills, then the profile
            delete_rows("DELETE FROM Applications WHERE volunteer_id = ?", $id);
            delete_rows("DELETE FROM Volunteer_Skills WHERE user_id = ?", $id);
            delete_rows("DELETE FROM Volunteer_Profiles WHERE id = ?", $id);
        }
        delete_rows("DELETE FROM Admin_History WHERE user_id = ?", $id);
        delete_rows("DELETE FROM Users WHERE user_id = ?", $id);
        $conn->commit();
    } catch (mysqli_sql_exception $error) {
        $conn->rollback();
        error_log('Msaada delete failed: ' . $error->getMessage());
        return 'The user could not be deleted. Nothing was changed.';
    }

    audit('admin ' . $admin_id . ' deleted user ' . $id . ' (' . $user['email'] . ', ' . role_name($user['role']) . ')');
    return '';
}

// Create a new admin. Returns ['error' => '...'] or ['id' => new id].
function create_admin($email, $password, $again, $admin_id)
{
    global $conn;
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['error' => 'Please enter a valid email address.'];
    }
    if (text_length($email) > 100) {
        return ['error' => 'Email addresses can have up to 100 characters.'];
    }
    if ($password !== $again) {
        return ['error' => 'The two passwords are not the same.'];
    }
    $password_error = check_new_password($password);
    if ($password_error !== '') {
        return ['error' => $password_error];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $statement = $conn->prepare(
            "INSERT INTO Users (email, password, role, status, created_at) VALUES (?, ?, 2, 'allowed', NOW())"
        );
        $statement->bind_param("ss", $email, $hash);
        $statement->execute();
    } catch (mysqli_sql_exception $error) {
        if ((int) $error->getCode() === 1062) {   // 1062 = email already used
            return ['error' => 'An account with that email already exists.'];
        }
        throw $error;
    }

    $new_id = $conn->insert_id;
    add_history($new_id, $admin_id, 'Admin account created', '');
    return ['id' => $new_id];
}
