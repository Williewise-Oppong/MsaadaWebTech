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
        <h1>Welcome,<?php echo $volunteer['first_name']. ' ' . $volunteer['last_name']; ?></h1>

        <h2>Open Opportunities</h2>
        <?php if(count($opportunities) == 0): ?>
            <p>No Opportunities found.</p>
        <?php else: ?>
            <?php foreach($opportunities as $opp): ?>
                <div>
                    <h3><?php echo $opp['title']; ?></h3>
                    <p><?php echo $opp['description']; ?></p>
                    <p>Location: <?php echo $opp['location']; ?></p>
                    <p>Deadline: <?php echo $opp['deadline'] ?></p>
                    <a href="applications.php?opportunity_id=<?php echo $opp['opportunity_id']; ?>">Apply</a>
                </div>
                <hr>
            <?php endforeach; ?>
        <?php endif; ?>
    </body>
</html>