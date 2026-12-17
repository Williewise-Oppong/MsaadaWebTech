<?php
// index.php - the log in page (where the site starts).
// @author Ewurakua Amoah (log in limit, blocked accounts, admin role)
require_once __DIR__ . '/includes/common.php';
start_session();
require_once __DIR__ . '/includes/accounts.php';
require_once __DIR__ . '/includes/public_layout.php';

// Already logged in? Go to your dashboard.
if (isset($_SESSION['user_id']) && in_array($_SESSION['role'] ?? null, [0, 1, 2], true)) {
    header('Location: ' . home_page($_SESSION['role']));
    exit;
}

$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = form_value($_POST, 'email');
    $password = form_value($_POST, 'password', false);   // false: keep spaces

    // Name for the log. Not an email? Don't log it (it may be a password).
    $who = filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '(text that is not an email address)';

    if (login_locked($email)) {
        // Locked: don't check the password
        audit('log in refused (locked) for ' . $who);
        $error = 'Too many failed log in attempts. Please wait 15 minutes and try again.';
    } else {
        $user = ($email !== '' && $password !== '') ? check_login($email, $password) : null;

        if ($user !== null && $user['status'] === 'blocked') {
            // Right password, but blocked by an admin
            audit('blocked user tried to log in: ' . $who);
            $error = 'Your account has been blocked. Please contact the Msaada team.';
        } elseif ($user !== null) {
            clear_failures($email);   // forget wrong tries
            start_login($user);
            header('Location: ' . home_page($user['role']));
            exit;
        } else {
            record_failure($email);   // count this wrong try
            audit('failed log in for ' . $who);
            // Same message for wrong email or password, so emails stay secret.
            $error = 'Invalid email or password.';
        }
    }
}

public_page_start('Log in', '', 'login');
?>
    <section class="authintro" aria-label="About Msaada">
        <p class="authtagline">Volunteering that fits your skills and your time.</p>
        <p class="authlead">Msaada connects volunteers with NGOs that need them. NGOs post what they need, volunteers apply, and both sides see where things stand.</p>
        <ul class="bullets">
            <li>Volunteers search open opportunities and apply in a few minutes.</li>
            <li>NGOs post opportunities and answer applicants in one place.</li>
            <li>Everyone can follow an application from sent to answered.</li>
        </ul>
        <p class="authlead"><a class="textlink" href="about.php">Read more about Msaada</a></p>
    </section>

    <div class="authbox">
        <div class="pagehead"><h1 class="pagetitle">Log in</h1></div>

        <?php
        if ($error !== '') {
            notice('error', $error);
        } elseif (isset($_GET['registered'])) {
            notice('success', 'Your account is ready. Log in to get started.');
        } elseif (isset($_GET['loggedout'])) {
            notice('info', 'You have been logged out.');
        } elseif (isset($_GET['blocked'])) {
            // Sent here because an admin blocked the account
            notice('error', 'Your account has been blocked. Please contact the Msaada team.');
        }
        ?>

        <form class="formbox" method="post" action="index.php">
            <?php
            field('Email', 'email', $email, 'email', ['required' => true, 'autocomplete' => 'username', 'autofocus' => true]);
            field('Password', 'password', '', 'password', ['required' => true, 'autocomplete' => 'current-password']);
            ?>
            <div class="formbuttons"><button class="btn" type="submit">Log in</button></div>
        </form>

        <p class="authlinks">
            New to Msaada?
            <a href="register.php">Sign up as a volunteer</a> or
            <a href="ngo/signup.php">register your NGO</a>.
        </p>

        <?php demo_accounts_box(); ?>
    </div>
<?php
public_page_end();
