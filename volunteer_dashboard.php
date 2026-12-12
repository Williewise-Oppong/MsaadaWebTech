<?php
session_start();
require_once 'database.php';

// Only logged-in volunteers (role 0) may use this page.
if(!isset($_SESSION['user_id'])){
    header("Location: index.php");
    exit();
}
if(($_SESSION['role'] ?? null) !== 0){
    header("Location: ngo/index.php");
    exit();
}
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM Volunteer_Profiles WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$volunteer = $stmt->get_result()->fetch_assoc();

// Open opportunities whose deadline has not passed, with the NGO's name. Drafts are hidden.
$opportunities = $conn->query("
    SELECT o.id, o.title, o.description, o.location, o.deadline, o.commitment, n.org_name
    FROM Opportunities o
    JOIN NGO_Profiles n ON n.user_id = o.ngo_id
    WHERE o.status = 'open' AND o.deadline >= CURDATE()
    ORDER BY o.deadline
")->fetch_all(MYSQLI_ASSOC);

// The opportunities this volunteer has already applied to.
$stmt = $conn->prepare("SELECT opportunity_id FROM Applications WHERE volunteer_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$applied_ids = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'opportunity_id');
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
                    <span><?php echo h($volunteer['first_name'] . ' ' . $volunteer['last_name']); ?></span>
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
                            <?php $applied = in_array($opp['id'], $applied_ids); ?>
                            <div class="oppcard">
                                <div>
                                    <span class="oppname"><?php echo h($opp['title']); ?></span>
                                    <span class="oppmeta"><?php echo h($opp['org_name']); ?></span>
                                    <span class="oppmeta"><?php echo h($opp['description']); ?></span>
                                    <span class="oppmeta"><?php echo h($opp['location'] . ' · ' . $opp['commitment']); ?> &nbsp;&middot;&nbsp; Deadline: <?php echo h($opp['deadline']); ?></span>
                                </div>
                                <div>
                                    <?php if($applied): ?>
                                        <a class="btn btnoutline" href="applications.php?opportunity_id=<?php echo (int)$opp['id']; ?>">Applied</a>
                                    <?php else: ?>
                                        <a class="btn" href="applications.php?opportunity_id=<?php echo (int)$opp['id']; ?>">Apply</a>
                                    <?php endif; ?>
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
