<?php
// includes/accounts.php
// Database work for the pages anybody can open: log in, sign up, and the numbers on the About page.
// (Same idea as volunteer/includes/functions.php: the page files call these and never write SQL.)
// Table names are written exactly as in msaada-2.sql.
//
// @author King Kwabenna

require_once __DIR__ . '/../database.php';   // $conn, app_setting(), h()
require_once __DIR__ . '/common.php';

// The hash of a password nobody knows. check_login() compares against it when the email does not
// exist, so "wrong email" and "wrong password" take the same time to answer.
const NO_SUCH_USER_HASH = '$2y$10$n9scRPuHQ0BReGElUuvRLOwzdyZxZaQbi7lniBtZb76VbtdRcicuW';

// ---------- Log in ----------

// Checks an email and password. Returns the user (user_id, role) or null when they do not match.
function check_login($email, $password)
{
    global $conn;
    $statement = $conn->prepare("SELECT user_id, password, role FROM Users WHERE email = ?");
    $statement->bind_param("s", $email);
    $statement->execute();
    $user = $statement->get_result()->fetch_assoc();

    $matches = password_verify($password, $user ? $user['password'] : NO_SUCH_USER_HASH);

    // Role 0 = volunteer, 1 = NGO. A missing or any other role cannot log in.
    $role_is_known = $user && $user['role'] !== null && in_array((int) $user['role'], [0, 1], true);

    if ($matches && $role_is_known) {
        return ['user_id' => (int) $user['user_id'], 'role' => (int) $user['role']];
    }
    return null;
}

// ---------- Limiting log in attempts ----------
// Without a limit, someone can guess passwords on an account forever.
// Each failed log in is written down (as a time) in the visitor's session.
// After 5 failures in 15 minutes, this browser cannot log in for 15 minutes, even with the right password.
// Note: the session is tied to a cookie, so someone who deletes their cookies starts again from 0.
// It stops casual guessing, not a determined attacker. (A database table would stop both.)

const LOCK_SECONDS    = 900;   // 15 minutes: how long failures are remembered, and how long the lock lasts
const MAX_LOGIN_FAILS = 5;     // wrong passwords allowed in that time

// The times of this session's failed log ins in the last 15 minutes (older ones are forgotten).
function recent_failures()
{
    $cutoff = time() - LOCK_SECONDS;
    return array_values(array_filter($_SESSION['login_fails'] ?? [], function ($time) use ($cutoff) {
        return $time > $cutoff;
    }));
}

// True when this browser has failed too often recently.
// It counts every email tried, including ones with no account, so it gives away nothing.
function login_locked()
{
    return count(recent_failures()) >= MAX_LOGIN_FAILS;
}

// Write down one failed log in.
function record_failure()
{
    $times   = recent_failures();
    $times[] = time();
    $_SESSION['login_fails'] = $times;
}
// (No "clear" function: a good log in runs start_login(), which empties the session anyway.)

// Remember who logged in. Every page reads these two values from the session.
// The session id is replaced first, so an id that was known before logging in is useless afterwards.
function start_login($user)
{
    session_regenerate_id(true);
    $_SESSION = [];
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['role']    = $user['role'];   // 0 = volunteer, 1 = NGO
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
        $statement = $conn->prepare("INSERT INTO Users (email, password, role) VALUES (?, ?, ?)");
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
        $statement = $conn->prepare("INSERT INTO Users (email, password, role) VALUES (?, ?, ?)");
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
function site_numbers()
{
    global $conn;
    $row = $conn->query(
        "SELECT
            (SELECT COUNT(*) FROM NGO_Profiles) AS ngos,
            (SELECT COUNT(*) FROM Volunteer_Profiles) AS volunteers,
            (SELECT COUNT(*) FROM Opportunities WHERE status = 'open' AND deadline >= CURDATE()) AS open_opportunities,
            (SELECT COUNT(*) FROM Applications) AS applications,
            (SELECT COUNT(*) FROM Applications WHERE status = 'accepted') AS accepted"
    )->fetch_assoc();
    return array_map('intval', $row);
}
