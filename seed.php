<?php
require_once 'database.php';

// Create a dummy NGO user
$hashed = password_hash("ngo123", PASSWORD_DEFAULT);
$conn->query("INSERT INTO users (email, password, role) VALUES ('help@greenafrica.org', '$hashed', 1)");
$ngo_id = $conn->insert_id;

// Create their NGO profile
$conn->query("INSERT INTO ngo_profiles (user_id, org_name, mission, location, focus_area) 
              VALUES ($ngo_id, 'Green Africa Initiative', 'Environmental conservation across West Africa', 'Accra', 'Environment')");

// Create some opportunities
$conn->query("INSERT INTO opportunities (ngo_id, title, description, location, deadline, status) VALUES 
($ngo_id, 'Tree Planting Drive', 'Help us plant 1000 trees across the Greater Accra region.', 'Accra', '2027-03-01', 'open'),
($ngo_id, 'Beach Cleanup', 'Clean up Labadi beach and surrounding coastal areas.', 'Accra', '2027-02-15', 'open'),
($ngo_id, 'Environmental Education', 'Teach schoolchildren about recycling and conservation.', 'Kumasi', '2027-04-10', 'open')");

echo "Seed data inserted successfully!";
?>