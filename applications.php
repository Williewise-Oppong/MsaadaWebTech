<?php
// applications.php
//   applications.php                    -> My Applications list
//   applications.php?opportunity_id=X   -> one opportunity + the apply form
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

// Volunteer profile, for the navbar and to pre-fill the phone number.
$stmt = $conn->prepare("SELECT * FROM Volunteer_Profiles WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$volunteer = $stmt->get_result()->fetch_assoc();

// One opportunity with its details, or null.
function find_opportunity($conn, $opportunity_id){
    $stmt = $conn->prepare("
        SELECT o.*, n.org_name, d.hours, d.needed, d.overview, d.duties, d.needs
        FROM Opportunities o
        JOIN NGO_Profiles n ON n.user_id = o.ngo_id
        LEFT JOIN opportunities_dets d ON d.id = o.id
        WHERE o.id = ?
    ");
    $stmt->bind_param("i", $opportunity_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// This volunteer's application to one opportunity, or null.
function find_application($conn, $user_id, $opportunity_id){
    $stmt = $conn->prepare("SELECT application_id, status FROM Applications WHERE volunteer_id = ? AND opportunity_id = ?");
    $stmt->bind_param("ii", $user_id, $opportunity_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Text with one item per line -> array of non-empty lines.
function lines($text){
    return array_filter(array_map('trim', preg_split('/\R/', (string)$text)));
}

// ---------- No opportunity_id: show My Applications ----------
if(!isset($_GET['opportunity_id']) && $_SERVER["REQUEST_METHOD"] != "POST"){

    $stmt = $conn->prepare("
        SELECT a.application_id, a.status, o.id AS opportunity_id, o.title, o.location, o.deadline, n.org_name
        FROM Applications a
        JOIN Opportunities o ON a.opportunity_id = o.id
        JOIN NGO_Profiles n ON n.user_id = o.ngo_id
        WHERE a.volunteer_id = ?
        ORDER BY a.application_id DESC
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
                    <span><?php echo h($volunteer['first_name'] . ' ' . $volunteer['last_name']); ?></span>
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
                            <a class="oppcard" href="applications.php?opportunity_id=<?php echo (int)$app['opportunity_id']; ?>">
                                <div>
                                    <span class="oppname"><?php echo h($app['title']); ?></span>
                                    <span class="oppmeta"><?php echo h($app['org_name']); ?></span>
                                    <span class="oppmeta"><?php echo h($app['location']); ?> &nbsp;&middot;&nbsp; Deadline: <?php echo h($app['deadline']); ?></span>
                                    <span class="oppmeta">Status: <strong><?php echo h(ucfirst((string)$app['status'])); ?></strong></span>
                                </div>
                            </a>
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

// ---------- One opportunity: details + apply form ----------
$opportunity_id = (int)($_POST['opportunity_id'] ?? $_GET['opportunity_id'] ?? 0);
$opp = find_opportunity($conn, $opportunity_id);

if($opp == null){
    header("Location: volunteer_dashboard.php");
    exit();
}

$application = find_application($conn, $user_id, $opportunity_id);
$is_open = $opp['status'] === 'open' && $opp['deadline'] >= date('Y-m-d');

// Form values (pre-fill the phone number from the profile).
$message      = '';
$experience   = '';
$availability = '';
$phone        = $volunteer['phone'] ?? '';

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $message      = trim($_POST['message'] ?? '');
    $experience   = trim($_POST['experience'] ?? '');
    $availability = trim($_POST['availability'] ?? '');
    $phone        = trim($_POST['phone'] ?? '');

    if($application != null){
        $error = "You have already applied for this opportunity.";
    }
    else if(!$is_open){
        $error = "This opportunity is no longer taking applications.";
    }
    else if($experience === '' || $availability === '' || $phone === ''){
        $error = "Please fill in your experience, availability and phone number.";
    }
    else if(strlen($phone) > 15){
        $error = "Phone number must be 15 characters or fewer.";
    }
    else{
        $stmt = $conn->prepare("
            INSERT INTO Applications(opportunity_id, volunteer_id, message, status, experience, phone, availability)
            VALUES (?, ?, ?, 'pending', ?, ?, ?)
        ");
        $stmt->bind_param("iissss", $opportunity_id, $user_id, $message, $experience, $phone, $availability);
        $stmt->execute();

        header("Location: applications.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo h($opp['title']); ?> - Msaada</title>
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
                    <span><?php echo h($volunteer['first_name'] . ' ' . $volunteer['last_name']); ?></span>
                    <div class="accountdivider"></div>
                    <a class="navlink" href="logout.php">Log out</a>
                </div>
            </header>
            <main class="pagemain narrow">
                <a class="backlink" href="volunteer_dashboard.php">&larr; Back to opportunities</a>
                <div class="detailhead">
                    <h1 class="detailtitle"><?php echo h($opp['title']); ?></h1>
                    <span class="detailorg"><?php echo h($opp['org_name']); ?></span>
                    <span class="oppmeta"><?php echo h($opp['location'] . ' · ' . $opp['commitment']); ?></span>
                </div>
                <div class="band"></div>
                <div class="section">
                    <h2 class="sectiontitle">About this opportunity</h2>
                    <p class="bodytext"><?php echo h($opp['overview'] ?: $opp['description']); ?></p>

                    <?php if(count(lines($opp['duties'])) > 0): ?>
                        <h3 class="subtitle">What you will do</h3>
                        <ul class="bullets">
                            <?php foreach(lines($opp['duties']) as $line): ?>
                                <li><?php echo h($line); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if(count(lines($opp['needs'])) > 0): ?>
                        <h3 class="subtitle">Requirements</h3>
                        <ul class="bullets">
                            <?php foreach(lines($opp['needs']) as $line): ?>
                                <li><?php echo h($line); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <div class="inforow">
                        <div>
                            <span class="infolabel">Deadline</span>
                            <span><?php echo h($opp['deadline']); ?></span>
                        </div>
                    </div>
                    <?php if(!empty($opp['needed'])): ?>
                        <div class="inforow">
                            <div>
                                <span class="infolabel">Volunteers needed</span>
                                <span><?php echo (int)$opp['needed']; ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="band"></div>
                <div class="section">
                    <?php if($application != null): ?>
                        <p class="bodytext">You have applied for this opportunity. Status: <strong><?php echo h(ucfirst((string)$application['status'])); ?></strong></p>
                        <a class="btn btnoutline" href="applications.php">My Applications</a>
                    <?php elseif(!$is_open): ?>
                        <p class="bodytext">This opportunity is no longer taking applications.</p>
                        <a class="btn btnoutline" href="volunteer_dashboard.php">Back to Dashboard</a>
                    <?php else: ?>
                        <h2 class="sectiontitle">Apply</h2>
                        <p class="bodytext">Your name, email and the details below will be shared with the NGO.</p>

                        <?php if(isset($error)): ?>
                            <p style="color: red; margin-bottom: 1rem;"><?php echo h($error); ?></p>
                        <?php endif; ?>

                        <form method="POST" action="applications.php?opportunity_id=<?php echo (int)$opp['id']; ?>">
                            <input type="hidden" name="opportunity_id" value="<?php echo (int)$opp['id']; ?>">
                            <div class="formgroup">
                                <label class="formlabel" for="experience">Relevant experience</label>
                                <textarea class="formfield" id="experience" name="experience" rows="3" required><?php echo h($experience); ?></textarea>
                            </div>
                            <div class="formgroup">
                                <label class="formlabel" for="availability">Availability</label>
                                <input class="formfield" type="text" id="availability" name="availability" placeholder="e.g. Saturdays, 9am to 12pm" value="<?php echo h($availability); ?>" required>
                            </div>
                            <div class="formgroup">
                                <label class="formlabel" for="phone">Phone</label>
                                <input class="formfield" type="tel" id="phone" name="phone" maxlength="15" value="<?php echo h($phone); ?>" required>
                            </div>
                            <div class="formgroup">
                                <label class="formlabel" for="message">Message to the NGO (optional)</label>
                                <textarea class="formfield" id="message" name="message" rows="4"><?php echo h($message); ?></textarea>
                            </div>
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
