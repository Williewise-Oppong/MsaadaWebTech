<?php
// config.sample.php
// Copy this file to config.local.php and fill in the real details of your database.
// config.local.php is ignored by Git (see .gitignore), so your password stays on your computer
// or server and never goes to GitHub.
//
// On XAMPP you do not need this file at all: database.php already uses the XAMPP defaults.
// On the school server you do, because the database has its own user name and password.
return [
    'host' => 'localhost',
    'user' => 'your_database_user',
    'pass' => 'your_database_password',
    'name' => 'your_database_name',

    // Only set these two if your server needs them.
    // 'port'   => 3306,
    // 'socket' => '/var/run/mysqld/mysqld.sock',

    // Turn this on only for the class demo: the About page then lists the demo log-ins.
    'show_demo_accounts' => false,
];
