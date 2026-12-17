<?php
// database.php
// Opens the database connection ($conn) that every page uses, and defines h(),
// the helper that makes text safe to print inside HTML.
//
// The settings below are the XAMPP defaults (user "root", no password, database "msaada"),
// so the site works on a fresh XAMPP with no extra setup.
//
// On a real server (like the school server) do NOT put a password in this file.
// Copy config.sample.php to config.local.php and write the real details there.
// config.local.php is listed in .gitignore, so the password never goes to GitHub.

$db_settings = [
    'host'               => 'localhost',
    'user'               => 'root',
    'pass'               => '',
    'name'               => 'msaada',
    'port'               => 3306,
    'socket'             => null,
    'show_demo_accounts' => false,   // About page lists the demo accounts when this is true
];

if (is_file(__DIR__ . '/config.local.php')) {
    $local_settings = require __DIR__ . '/config.local.php';
    if (is_array($local_settings)) {
        $db_settings = array_merge($db_settings, $local_settings);
    }
}

// Report database errors as exceptions, so a failed query can never go unnoticed.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(
        $db_settings['host'],
        $db_settings['user'],
        $db_settings['pass'],
        $db_settings['name'],
        (int) $db_settings['port'],
        $db_settings['socket']
    );
    $conn->set_charset('utf8mb4');   // the tables use utf8mb4, so the connection must too
} catch (mysqli_sql_exception $error) {
    // Keep the details in the server log, never on the page.
    error_log('Msaada database connection failed: ' . $error->getMessage());
    http_response_code(500);
    die('Sorry, the site cannot reach its database right now.');
}

// Read one setting, for example app_setting('show_demo_accounts').
function app_setting($key, $default = null)
{
    global $db_settings;
    return array_key_exists($key, $db_settings) ? $db_settings[$key] : $default;
}

// Make text safe to print inside HTML. Use it on every value from the database or the user.
if (!function_exists('h')) {
    function h($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}
