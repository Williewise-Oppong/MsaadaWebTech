<?php 
session_start();
require_once 'database.php';
// Volunteers only (role 0). NGOs (role 1) have their own pages in ngo/.
if(!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? null) !== 0){
    header("Location: index.php");
    exit();
}
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM volunteer_profiles WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$volunteer = $result->fetch_assoc();

$stmt = $conn->query("SELECT * FROM opportunities WHERE status = 'open' AND deadline >= CURDATE()");
$opportunities = $stmt->fetch_all(MYSQLI_ASSOC);

$stmt = $conn->query("SELECT * FROM applications WHERE volunteer_id = " . $user_id);
$applications = $stmt->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Volunteer Dashboard – Msaada</title>
        <link rel="stylesheet" href="css/style.css">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@600&family=Nunito:wght@400;500;700&display=swap" rel="stylesheet">
    </head>
    <body>
        <div class="page">

            <header class="header">
                <a class="logo" href="volunteer_dashboard.php">Msaada</a>
                <nav class="mainnav">
                    <a class="navlink navactive" href="volunteer_dashboard.php">Dashboard</a>
                    <a class="navlink" href="applications.php">My Applications</a>
                </nav>
                <div class="account">
                    <span><?php echo $volunteer['first_name'] . ' ' . $volunteer['last_name']; ?></span>
                    <div class="accountdivider"></div>
                    <a class="navlink" href="logout.php">Log out</a>
                </div>
            </header>

            <main class="pagemain narrow">
                <div class="pagehead">
                    <h1 class="pagetitle">Open Opportunities</h1>
                </div>

                <div class="listcolumn">
                    <?php if(count($opportunities) == 0): ?>
                        <p>No opportunities found right now. Check back soon.</p>
                    <?php else: ?>
                        <?php foreach($opportunities as $opp): ?>
                            <div class="oppcard">
                                <div>
                                    <span class="oppname"><?php echo $opp['title']; ?></span>
                                    <span class="oppmeta"><?php echo $opp['description']; ?></span>
                                    <span class="oppmeta"><?php echo $opp['location']; ?> &nbsp;&middot;&nbsp; Deadline: <?php echo $opp['deadline']; ?></span>
                                </div>
                                <div>
                                    <a class="btn" href="applications.php?opportunity_id=<?php echo $opp['id']; ?>">Apply</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </main>

            <footer class="footer">
                <span>Msaada &copy; 2025</span>
            </footer>

        </div>
    </body>
</html>
