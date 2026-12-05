<?php 
session_start();
require_once 'database.php';
if(!isset($_SESSION['user_id'])){
    header("Location: index.php");
    exit();
}
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM volunteer_profiles WHERE user_id = ?");
$stmt -> bind_param("i",$user_id);
$stmt -> execute();
$result = $stmt->get_result();
$volunteer = $result->fetch_assoc();

echo "Welcome " . $volunteer["first_name"] . " " . $volunteer["last_name"];

$stmt = $conn->query("SELECT * FROM opportunities WHERE deadline >= CURDATE()");
$opportunities = $stmt->fetch_all(MYSQLI_ASSOC);

$stmt = $conn->query("SELECT * FROM applications WHERE volunteer_id = ". $user_id);
$applications = $stmt->fetch_all(MYSQLI_ASSOC);

?>

<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Volunteer Dashboard</title>
        <link rel="stylesheet" href="css/style.css">
    </head>
    <body>
        <?php foreach($opportunities as $opp): ?>
            <!-- HTML using $opp['title'] etc -->
        <?php endforeach; ?>
    </body>
</html>