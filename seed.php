<?php
// seed.php - adds one demo NGO with three opportunities.
// Safe to run twice: the second time does nothing.
// Terminal only:  /Applications/XAMPP/xamppfiles/bin/php seed.php
// @author Ewurakua Amoah
if (PHP_SAPI !== 'cli') {   // browser? stop
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/database.php';   // works from any folder

$email = 'help@greenafrica.org';

// Already added? Stop.
$check = $conn->prepare("SELECT user_id FROM Users WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
if ($check->get_result()->fetch_assoc() !== null) {
    exit("Seed data is already there. Nothing was changed.");
}

// title, overview, place, deadline, commitment, needed, tasks, requirements
$opportunities = [
    ['Tree Planting Drive', 'Help us plant 1000 trees across the Greater Accra region.', 'Accra', '2027-03-01', 'Weekends', 20,
        "Dig holes and plant seedlings\nWater the new trees", "Able to work outdoors"],
    ['Beach Cleanup', 'Clean up Labadi beach and surrounding coastal areas.', 'Accra', '2027-02-15', 'One-time', 30,
        "Collect and sort rubbish\nRecord what was found", "Comfortable in the sun"],
    ['Environmental Education', 'Teach schoolchildren about recycling and conservation.', 'Kumasi', '2027-04-10', 'Part-time', 5,
        "Run short lessons in class\nLead a recycling activity", "Good with children"],
];

// All saved, or nothing saved.
$conn->begin_transaction();
try {
    // 1. The log in (role 1 = NGO)
    $hash = password_hash('ngo123', PASSWORD_DEFAULT);
    $role = 1;
    $statement = $conn->prepare("INSERT INTO Users (email, password, role) VALUES (?, ?, ?)");
    $statement->bind_param("ssi", $email, $hash, $role);
    $statement->execute();
    $ngo_id = $conn->insert_id;

    // 2. The NGO profile (same id)
    $statement = $conn->prepare(
        "INSERT INTO NGO_Profiles (user_id, org_name, mission, location, focus_area, company_size)
         VALUES (?, 'Green Africa Initiative', 'Environmental conservation across West Africa', 'Accra', 'Environment', '11-50 employees')"
    );
    $statement->bind_param("i", $ngo_id);
    $statement->execute();

    // 3. Each opportunity: one row in Opportunities, one in opportunities_dets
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
        $id = $conn->insert_id;   // the new id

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
