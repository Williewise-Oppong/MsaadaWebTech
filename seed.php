<?php
// seed.php - adds one demo NGO (Green Africa Initiative) with three open opportunities.
// Table names are written exactly as in msaada-2.sql: a Linux server treats
// "Users" and "users" as two different tables.
// Running it again is safe: if the NGO's email is already there, it stops and changes nothing.
//
// Run it from the terminal only, in the project folder:
//     /Applications/XAMPP/xamppfiles/bin/php seed.php
// Opening it in a browser does nothing. Otherwise any visitor could create this NGO,
// whose password (below) is written in this file for anyone on GitHub to read.
if (PHP_SAPI !== 'cli') {   // PHP_SAPI is 'cli' in the terminal, something else under Apache
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/database.php';   // __DIR__ = this file's folder, so it works from any folder

$email = 'help@greenafrica.org';

// Already seeded? Then there is nothing to do (a second insert would hit the unique email).
$check = $conn->prepare("SELECT user_id FROM Users WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
if ($check->get_result()->fetch_assoc() !== null) {
    exit("Seed data is already there. Nothing was changed.");
}

// Each opportunity: title, overview, location, deadline, commitment, volunteers needed, tasks, requirements.
// Tasks and requirements are one per line, the same way the post form saves them.
$opportunities = [
    ['Tree Planting Drive', 'Help us plant 1000 trees across the Greater Accra region.', 'Accra', '2027-03-01', 'Weekends', 20,
        "Dig holes and plant seedlings\nWater the new trees", "Able to work outdoors"],
    ['Beach Cleanup', 'Clean up Labadi beach and surrounding coastal areas.', 'Accra', '2027-02-15', 'One-time', 30,
        "Collect and sort rubbish\nRecord what was found", "Comfortable in the sun"],
    ['Environmental Education', 'Teach schoolchildren about recycling and conservation.', 'Kumasi', '2027-04-10', 'Part-time', 5,
        "Run short lessons in class\nLead a recycling activity", "Good with children"],
];

// Everything goes in together: if one insert fails, none of them stay.
$conn->begin_transaction();
try {
    // 1. The log in (role 1 = NGO). user_id is auto-increment, so it is left out.
    $hash = password_hash('ngo123', PASSWORD_DEFAULT);
    $role = 1;
    $statement = $conn->prepare("INSERT INTO Users (email, password, role) VALUES (?, ?, ?)");
    $statement->bind_param("ssi", $email, $hash, $role);
    $statement->execute();
    $ngo_id = $conn->insert_id;

    // 2. The NGO's profile, with the same id as its log in.
    $statement = $conn->prepare(
        "INSERT INTO NGO_Profiles (user_id, org_name, mission, location, focus_area, company_size)
         VALUES (?, 'Green Africa Initiative', 'Environmental conservation across West Africa', 'Accra', 'Environment', '11-50 employees')"
    );
    $statement->bind_param("i", $ngo_id);
    $statement->execute();

    // 3. The opportunities. Each one is a row in Opportunities (the card) and one in opportunities_dets (the details page).
    //    applicants, new, posted and commitment cannot be empty in Opportunities, so they are filled in too.
    $card = $conn->prepare(
        "INSERT INTO Opportunities (ngo_id, title, description, location, deadline, status, applicants, new, posted, commitment)
         VALUES (?, ?, ?, ?, ?, 'open', 0, 0, CURDATE(), ?)"
    );
    $details = $conn->prepare(
        "INSERT INTO opportunities_dets (id, venue, hours, needed, deadline, overview, duties, needs)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    foreach ($opportunities as [$title, $overview, $place, $deadline, $commitment, $needed, $tasks, $needs]) {
        $card->bind_param("isssss", $ngo_id, $title, $overview, $place, $deadline, $commitment);
        $card->execute();
        $id = $conn->insert_id;   // Opportunities.id is auto-increment; opportunities_dets uses the same id

        $details->bind_param("ississss", $id, $place, $commitment, $needed, $deadline, $overview, $tasks, $needs);
        $details->execute();
    }

    $conn->commit();
    echo "Seed data inserted successfully!";
} catch (mysqli_sql_exception $error) {
    $conn->rollback();
    error_log('Msaada seed failed: ' . $error->getMessage());
    echo "Seeding failed, nothing was saved. See the server log for details.";
}
