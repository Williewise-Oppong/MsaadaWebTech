<?php
session_start();
require_once 'database.php';

if(!isset($_SESSION['user_id'])){
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch volunteer name for navbar
$stmt = $conn->prepare("SELECT * FROM volunteer_profiles WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$volunteer = $stmt->get_result()->fetch_assoc();

// POST: submit the application
if($_SERVER["REQUEST_METHOD"] == "POST"){
    $opportunity_id = (int)$_POST['opportunity_id'];

    $stmt = $conn->prepare("SELECT application_id FROM applications WHERE volunteer_id = ? AND opportunity_id = ?");
    $stmt->bind_param("ii", $user_id, $opportunity_id);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();

    if($existing == null){
        $stmt = $conn->prepare("INSERT INTO applications(volunteer_id, opportunity_id, status) VALUES (?, ?, 'pending')");
        $stmt->bind_param("ii", $user_id, $opportunity_id);
        $stmt->execute();
    }

    header("Location: volunteer_dashboard.php");
    exit();
}

// GET: no opportunity_id -> show My Applications list
if(!isset($_GET['opportunity_id'])){

    $stmt = $conn->prepare("
        SELECT a.*, o.title, o.location, o.deadline
        FROM applications a
        JOIN opportunities o ON a.opportunity_id = o.opportunity_id
        WHERE a.volunteer_id = ?
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $my_applications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>My Applications - Msaada</title>
        <link rel="stylesheet" href="css/style.css">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@600&family=Nunito:wght@400;500;700&display=swap" rel="stylesheet">
    </head>
    <body>
        <div class="page">
            <header class="header">
                <a class="logo" href="volunteer_dashboard.php">Msaada</a>
                <nav class="mainnav">
                    <a class="navlink" href="volunteer_dashboard.php">Dashboard</a>
                    <a class="navlink navactive" href="applications.php">My Applications</a>
                </nav>
                <div class="account">
                    <span><?php echo $volunteer['first_name'] . ' ' . $volunteer['last_name']; ?></span>
                    <div class="accountdivider"></div>
                    <a class="navlink" href="logout.php">Log out</a>
                </div>
            </header>
            <main class="pagemain narrow">
                <div class="pagehead">
                    <h1 class="pagetitle">My Applications</h1>
                </div>
                <div class="listcolumn">
                    <?php if(count($my_applications) == 0): ?>
                        <p>You haven't applied to any opportunities yet. <a href="volunteer_dashboard.php">Browse open opportunities.</a></p>
                    <?php else: ?>
                        <?php foreach($my_applications as $app): ?>
                            <div class="oppcard">
                                <div>
                                    <span class="oppname"><?php echo $app['title']; ?></span>
                                    <span class="oppmeta"><?php echo $app['location']; ?> &nbsp;&middot;&nbsp; Deadline: <?php echo $app['deadline']; ?></span>
                                    <span class="oppmeta">Status: <strong><?php echo ucfirst($app['status']); ?></strong></span>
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
<?php
    exit();
}

// GET: opportunity_id IS set -> show the apply form
$opportunity_id = (int)$_GET['opportunity_id'];

$stmt = $conn->prepare("SELECT * FROM opportunities WHERE opportunity_id = ?");
$stmt->bind_param("i", $opportunity_id);
$stmt->execute();
$opp = $stmt->get_result()->fetch_assoc();

if($opp == null){
    header("Location: volunteer_dashboard.php");
    exit();
}

$stmt = $conn->prepare("SELECT application_id FROM applications WHERE volunteer_id = ? AND opportunity_id = ?");
$stmt->bind_param("ii", $user_id, $opportunity_id);
$stmt->execute();
$already_applied = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo $opp['title']; ?> - Msaada</title>
        <link rel="stylesheet" href="css/style.css">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@600&family=Nunito:wght@400;500;700&display=swap" rel="stylesheet">
    </head>
    <body>
        <div class="page">
            <header class="header">
                <a class="logo" href="volunteer_dashboard.php">Msaada</a>
                <nav class="mainnav">
                    <a class="navlink" href="volunteer_dashboard.php">Dashboard</a>
                    <a class="navlink" href="applications.php">My Applications</a>
                </nav>
                <div class="account">
                    <span><?php echo $volunteer['first_name'] . ' ' . $volunteer['last_name']; ?></span>
                    <div class="accountdivider"></div>
                    <a class="navlink" href="logout.php">Log out</a>
                </div>
            </header>
            <main class="pagemain narrow">
                <a class="backlink" href="volunteer_dashboard.php">&larr; Back to opportunities</a>
                <div class="detailhead">
                    <h1 class="detailtitle"><?php echo $opp['title']; ?></h1>
                    <span class="detailorg"><?php echo $opp['location']; ?></span>
                </div>
                <div class="band"></div>
                <div class="section">
                    <h2 class="sectiontitle">About this opportunity</h2>
                    <p class="bodytext"><?php echo $opp['description']; ?></p>
                    <div class="inforow">
                        <div>
                            <span class="infolabel">Deadline</span>
                            <span><?php echo $opp['deadline']; ?></span>
                        </div>
                    </div>
                </div>
                <div class="band"></div>
                <div class="section">
                    <?php if($already_applied != null): ?>
                        <p class="bodytext">You have already applied for this opportunity. We will notify you of any updates.</p>
                        <a class="btn btnoutline" href="volunteer_dashboard.php">Back to Dashboard</a>
                    <?php else: ?>
                        <h2 class="sectiontitle">Apply</h2>
                        <p class="bodytext">Ready to volunteer? Click below to submit your application. Your profile details will be shared with the NGO.</p>
                        <form method="POST">
                            <input type="hidden" name="opportunity_id" value="<?php echo $opp['opportunity_id']; ?>">
                            <div class="formbuttons">
                                <button class="btn" type="submit">Submit Application</button>
                                <a class="btn btnoutline" href="volunteer_dashboard.php">Cancel</a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </main>
            <footer class="footer">
                <span>Msaada &copy; 2025</span>
            </footer>
        </div>
    </body>
</html>
