<?php
// includes/accounts.php
// Account work: log in, log in limit, password change, sign up, About numbers.
// Table names match msaada-2.sql.
//
// Roles:    0 = volunteer, 1 = NGO, 2 = admin
// Statuses: 'pending' (new NGO), 'allowed', 'blocked'
//
// @author King Kwabenna, Ewurakua Amoah (log in limit, admin role, user statuses, blocked accounts)

require_once __DIR__ . '/../database.php';   // $conn, app_setting(), h()
require_once __DIR__ . '/common.php';

// ---------- Database updates ----------

// Add new tables and columns if they are missing.
// So nobody has to re-import the database.
function update_schema()
{
    global $conn;

    // Wrong passwords (for the log in limit)
    $conn->query(
        "CREATE TABLE IF NOT EXISTS Login_Attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            attempt_key CHAR(64) NOT NULL,
            attempted_at DATETIME NOT NULL,
            INDEX (attempt_key, attempted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    // Every admin decision, shown on the admin's user page
    $conn->query(
        "CREATE TABLE IF NOT EXISTS Admin_History (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            admin_id INT NOT NULL,
            change_text VARCHAR(255) NOT NULL,
            reason VARCHAR(255) NOT NULL DEFAULT '',
            changed_at DATETIME NOT NULL,
            INDEX (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    // New columns in Users
    $has_columns = $conn->query("SHOW COLUMNS FROM Users LIKE 'verified'")->num_rows > 0;
    if (!$has_columns) {
        $conn->query(
            "ALTER TABLE Users
                ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'allowed',
                ADD COLUMN verified TINYINT(1) NOT NULL DEFAULT 0,
                ADD COLUMN note TEXT NULL,
                ADD COLUMN created_at DATETIME NULL"
        );
        // NGOs that were already here count as confirmed
        $conn->query("UPDATE Users SET verified = 1 WHERE role = 1");
    }
}
update_schema();

// ---------- Account status ----------

// A user's status ('pending', 'allowed', 'blocked'), or '' if the user is gone.
function user_status($id)
{
    global $conn;
    $statement = $conn->prepare("SELECT status FROM Users WHERE user_id = ?");
    $statement->bind_param("i", $id);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    return $row ? $row['status'] : '';
}

// Log out a user who was blocked or deleted while logged in.
// $base is the way back to the project root ('../' inside a folder).
function kick_out_if_blocked($id, $base)
{
    $status = user_status($id);
    if ($status === 'blocked' || $status === '') {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . $base . 'index.php' . ($status === 'blocked' ? '?blocked=1' : ''));
        exit;
    }
}

// The hash of a password nobody knows. check_login() compares against it when the email does not
// exist, so "wrong email" and "wrong password" take the same time to answer.
const NO_SUCH_USER_HASH = '$2y$10$n9scRPuHQ0BReGElUuvRLOwzdyZxZaQbi7lniBtZb76VbtdRcicuW';

// ---------- Log in ----------

// Checks an email and password. Returns the user (user_id, role, status) or null when they do not match.
function check_login($email, $password)
{
    global $conn;
    $statement = $conn->prepare("SELECT user_id, password, role, status FROM Users WHERE email = ?");
    $statement->bind_param("s", $email);
    $statement->execute();
    $user = $statement->get_result()->fetch_assoc();

    $matches = password_verify($password, $user ? $user['password'] : NO_SUCH_USER_HASH);

    // Role 0 = volunteer, 1 = NGO, 2 = admin. Any other role cannot log in.
    $role_is_known = $user && $user['role'] !== null && in_array((int) $user['role'], [0, 1, 2], true);

    if ($matches && $role_is_known) {
        return ['user_id' => (int) $user['user_id'], 'role' => (int) $user['role'], 'status' => $user['status']];
    }
    return null;
}

// ---------- Log in limit ----------
// Too many wrong passwords = no log in for 15 minutes.

const LOCK_MINUTES    = 15;   // how long the lock lasts
const MAX_EMAIL_FAILS = 5;    // wrong tries allowed per email
const MAX_IP_FAILS    = 20;   // wrong tries allowed per computer

// Two keys: one for the email, one for the computer.
// Hashed, so no typed text is saved.
function login_keys($email)
{
    return [
        hash('sha256', 'email:' . strtolower($email)),
        hash('sha256', 'ip:' . ($_SERVER['REMOTE_ADDR'] ?? '')),
    ];
}

// Count wrong tries in the last 15 minutes.
function recent_failures($key)
{
    global $conn;
    $statement = $conn->prepare(
        "SELECT COUNT(*) AS n FROM Login_Attempts
         WHERE attempt_key = ? AND attempted_at > NOW() - INTERVAL " . LOCK_MINUTES . " MINUTE"
    );
    $statement->bind_param("s", $key);
    $statement->execute();
    return (int) $statement->get_result()->fetch_assoc()['n'];
}

// True if this email or computer is locked.
function login_locked($email)
{
    [$email_key, $ip_key] = login_keys($email);
    return recent_failures($email_key) >= MAX_EMAIL_FAILS || recent_failures($ip_key) >= MAX_IP_FAILS;
}

// Save one wrong try.
function record_failure($email)
{
    global $conn;
    $statement = $conn->prepare("INSERT INTO Login_Attempts (attempt_key, attempted_at) VALUES (?, NOW())");
    foreach (login_keys($email) as $key) {
        $statement->bind_param("s", $key);
        $statement->execute();
    }
    // Delete old tries
    $conn->query("DELETE FROM Login_Attempts WHERE attempted_at < NOW() - INTERVAL " . LOCK_MINUTES . " MINUTE");
}

// Forget this email's wrong tries after a good log in.
function clear_failures($email)
{
    global $conn;
    $key = login_keys($email)[0];
    $statement = $conn->prepare("DELETE FROM Login_Attempts WHERE attempt_key = ?");
    $statement->bind_param("s", $key);
    $statement->execute();
}

// Remember who logged in. Every page reads these two values from the session.
// The session id is replaced first, so an id that was known before logging in is useless afterwards.
function start_login($user)
{
    session_regenerate_id(true);
    $_SESSION = [];
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['role']    = $user['role'];   // 0 = volunteer, 1 = NGO, 2 = admin
}

// ---------- Change password ----------

// Change the password. Returns an error, or '' if it worked.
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

// ---------- Sign up ----------

// Checks the volunteer sign-up form. Returns '' when it is fine, or a sentence saying what to fix.
function check_volunteer_signup($input)
{
    if ($input['first_name'] === '' || $input['last_name'] === '' || $input['email'] === ''
        || $input['phone'] === '' || $input['password'] === '') {
        return 'Please fill in every field.';
    }
    if (text_length($input['first_name']) > 100 || text_length($input['last_name']) > 100) {
        return 'Names can have up to 100 characters.';
    }
    if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid email address.';
    }
    if (text_length($input['email']) > 50) {
        return 'Email addresses can have up to 50 characters.';
    }
    $phone_error = phone_problem($input['phone']);
    if ($phone_error !== '') {
        return $phone_error;
    }
    return check_new_password($input['password']);
}

// Creates a volunteer: one row in Users and one in Volunteer_Profiles (with the same id).
// Both are saved or neither is. Returns '' when it worked, or a sentence saying what went wrong.
function create_volunteer_account($input)
{
    global $conn;
    $hash = password_hash($input['password'], PASSWORD_DEFAULT);
    $role = 0;

    $conn->begin_transaction();
    try {
        $statement = $conn->prepare("INSERT INTO Users (email, password, role, created_at) VALUES (?, ?, ?, NOW())");
        $statement->bind_param("ssi", $input['email'], $hash, $role);
        $statement->execute();
        $user_id = $conn->insert_id;

        $statement = $conn->prepare(
            "INSERT INTO Volunteer_Profiles (id, first_name, last_name, email, phone) VALUES (?, ?, ?, ?, ?)"
        );
        $statement->bind_param("issss", $user_id, $input['first_name'], $input['last_name'], $input['email'], $input['phone']);
        $statement->execute();

        $conn->commit();
        return '';
    } catch (mysqli_sql_exception $error) {
        $conn->rollback();
        if ((int) $error->getCode() === 1062) {   // 1062 = the email is already in Users
            return 'An account with that email already exists. Try logging in instead.';
        }
        error_log('Msaada sign-up failed: ' . $error->getMessage());
        return 'We could not create your account. Please try again.';
    }
}

// The choices in the NGO sign-up dropdowns (the same lists as the NGO profile page).
function ngo_focus_areas()
{
    return ['Education', 'Healthcare', 'Environment', 'Poverty Alleviation', 'Human Rights', 'Community Development', 'Other'];
}

function ngo_sizes()
{
    return ['1-10 employees', '11-50 employees', '51-100 employees', '100+ employees'];
}

// Checks the NGO sign-up form. Returns '' when it is fine, or a sentence saying what to fix.
function check_ngo_signup($input)
{
    foreach (['org_name', 'email', 'password', 'mission', 'location', 'focus_area', 'company_size'] as $name) {
        if ($input[$name] === '') {
            return 'Please fill in all fields.';
        }
    }
    if (text_length($input['org_name']) > 100 || text_length($input['location']) > 100) {
        return 'The organisation name and the location can have up to 100 characters.';
    }
    if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid email address.';
    }
    if (text_length($input['email']) > 100) {
        return 'Email addresses can have up to 100 characters.';
    }
    if (text_length($input['mission']) > 1000) {
        return 'The mission can have up to 1000 characters.';
    }
    if (!in_array($input['focus_area'], ngo_focus_areas(), true)) {
        return 'Please choose a focus area from the list.';
    }
    if (!in_array($input['company_size'], ngo_sizes(), true)) {
        return 'Please choose an organisation size from the list.';
    }
    return check_new_password($input['password']);
}

// Creates an NGO: one row in Users (role 1) and one in NGO_Profiles (same id). Both are saved or neither is.
// Returns '' when it worked, or a sentence saying what went wrong.
function create_ngo_account($input)
{
    global $conn;
    $hash = password_hash($input['password'], PASSWORD_DEFAULT);
    $role = 1;

    $conn->begin_transaction();
    try {
        // A new NGO starts as pending: volunteers see its posts after an admin allows it
        $statement = $conn->prepare("INSERT INTO Users (email, password, role, status, created_at) VALUES (?, ?, ?, 'pending', NOW())");
        $statement->bind_param("ssi", $input['email'], $hash, $role);
        $statement->execute();
        $user_id = $conn->insert_id;

        $statement = $conn->prepare(
            "INSERT INTO NGO_Profiles (user_id, org_name, mission, location, focus_area, company_size)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $statement->bind_param(
            "isssss",
            $user_id,
            $input['org_name'],
            $input['mission'],
            $input['location'],
            $input['focus_area'],
            $input['company_size']
        );
        $statement->execute();

        $conn->commit();
        return '';
    } catch (mysqli_sql_exception $error) {
        $conn->rollback();
        if ((int) $error->getCode() === 1062) {   // 1062 = the email is already in Users
            return 'An account with this email already exists.';
        }
        error_log('Msaada NGO sign-up failed: ' . $error->getMessage());
        return 'Registration failed. Please try again.';
    }
}

// ---------- About page ----------

// A few live numbers for the About page, counted from the database.
// Only allowed users count (not pending or blocked).
function site_numbers()
{
    global $conn;
    $row = $conn->query(
        "SELECT
            (SELECT COUNT(*) FROM Users WHERE role = 1 AND status = 'allowed') AS ngos,
            (SELECT COUNT(*) FROM Users WHERE role = 0 AND status = 'allowed') AS volunteers,
            (SELECT COUNT(*) FROM Opportunities o JOIN Users u ON u.user_id = o.ngo_id
              WHERE o.status = 'open' AND o.deadline >= CURDATE() AND u.status = 'allowed') AS open_opportunities,
            (SELECT COUNT(*) FROM Applications) AS applications,
            (SELECT COUNT(*) FROM Applications WHERE status = 'accepted') AS accepted"
    )->fetch_assoc();
    return array_map('intval', $row);
}
