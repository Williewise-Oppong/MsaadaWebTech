<?php
// includes/common.php
// Small helpers used by every page.
// No database work in here.
//
// @author King Kwabenna, Ewurakua Amoah (CSRF protection, form_value, audit log)

// Make text safe to print inside HTML. (database.php defines the same helper for the pages that
// load it first, so it is only created when it does not exist yet.)
if (!function_exists('h')) {
    function h($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}

// Starts the session with safer cookie settings: the browser keeps the cookie away from
// JavaScript (httponly) and does not send it along with requests that start on other websites (Lax).
// Call it once, at the very top of a page, before anything is printed.
function start_session()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ---------- Reading forms ----------

// Get one form value as text. A list counts as empty.
// $trim = false keeps spaces (for passwords).
// Example: form_value($_POST, 'email')
function form_value($source, $name, $trim = true)
{
    $value = $source[$name] ?? '';
    if (!is_string($value)) {
        return '';
    }
    return $trim ? trim($value) : $value;
}

// ---------- Security log ----------

// Write one line to the server log (xamppfiles/logs/php_error_log).
// Example: audit('failed log in for ama@x.com');
function audit($message)
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'terminal';
    // Remove line breaks, so nobody can fake log lines
    error_log('Msaada audit: ' . preg_replace('/[\r\n\t]+/', ' ', $message) . ' (ip ' . $ip . ')');
}

// ---------- CSRF protection ----------

// A secret code kept in the session.
// Forms from other websites don't know it, so they are refused.
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// The hidden field every form needs.
function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

// True if the form sent the right code.
function csrf_ok()
{
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

// Where a logged-in person starts: their volunteer, NGO or admin home page.
// $base is the way back to the project root ('' in the root, '../' inside a folder).
function home_page($role, $base = '')
{
    $pages = [0 => 'volunteer/index.php', 1 => 'ngo/index.php', 2 => 'admin/index.php'];
    return $base . ($pages[(int) $role] ?? 'volunteer/index.php');
}

// How many characters a piece of text has (not bytes), so "é" counts as one.
function text_length($text)
{
    $text = (string) $text;
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
}

// The first $max characters of a piece of text.
function cut($text, $max)
{
    $text = (string) $text;
    return function_exists('mb_substr') ? mb_substr($text, 0, $max, 'UTF-8') : substr($text, 0, $max);
}

// A short version of a long text, cut at $max characters with "…" at the end.
// Line breaks and double spaces become single spaces first.
function excerpt($text, $max = 150)
{
    $text = trim(preg_replace('/\s+/', ' ', (string) $text));
    if (text_length($text) <= $max) {
        return $text;
    }
    return rtrim(cut($text, $max - 1)) . '…';
}

// Text with one item per line -> a plain list of the non-empty lines.
function split_lines($text)
{
    $lines = array_map('trim', preg_split('/\R/', (string) $text));
    return array_values(array_filter($lines, 'strlen'));
}

// True when a phone number looks like one and fits the database column (15 characters).
// Allowed: digits, spaces, + ( ) and -, with at least 6 digits. For example "024 123 4567" or "+233241234567".
function valid_phone($phone)
{
    return strlen($phone) <= 15
        && preg_match('/^[0-9+() \-]+$/', $phone) === 1
        && preg_match_all('/[0-9]/', $phone) >= 6;
}

// The sentence shown when a phone number is not accepted (every form uses this one).
function phone_problem($phone)
{
    return valid_phone($phone) ? '' : 'Please enter a phone number with 6 to 15 characters, for example 024 123 4567.';
}

// A new password must have 8 to 72 characters (passwords are stored with bcrypt, which reads only the first 72).
// Returns '' when it is fine, or a sentence saying what to fix.
function check_new_password($password)
{
    if (strlen($password) < 8) {
        return 'Your password needs at least 8 characters.';
    }
    if (strlen($password) > 72) {
        return 'Your password can have up to 72 characters.';
    }
    return '';
}

// "2027-01-15" -> "15 Jan 2027". Empty or unreadable dates come back as an empty string.
function format_date($ymd)
{
    if ($ymd === null || $ymd === '') {
        return '';
    }
    $time = strtotime((string) $ymd);
    return $time ? date('j M Y', $time) : '';
}

// A box with a message at the top of a page. $type is 'success', 'error' or 'info'.
// Errors use role="alert" so a screen reader reads them out straight away.
function notice($type, $message)
{
    $type = in_array($type, ['success', 'error', 'info'], true) ? $type : 'info';
    $role = ($type === 'error') ? 'alert' : 'status';
    echo '<p class="notice notice' . $type . '" role="' . $role . '">'
        . htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') . '</p>';
}
