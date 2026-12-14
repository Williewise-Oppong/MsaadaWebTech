<?php
// ngo/signup.php - NGO sign up. Volunteers sign up on ../register.php.
// Starts the same way as the other pages: load the shared files, check the form, save, redirect.
//
// @author William Assan (first version), King Kwabenna (this version, with the shared layout)
require_once __DIR__ . '/../includes/common.php';
start_session();
require_once __DIR__ . '/../includes/accounts.php';       // also loads ../database.php ($conn)
require_once __DIR__ . '/../includes/public_layout.php';

// Already logged in? Nothing to sign up for.
if (isset($_SESSION['user_id']) && in_array($_SESSION['role'] ?? null, [0, 1], true)) {
    header('Location: ' . home_page($_SESSION['role'], '../'));
    exit;
}

// What the form starts with. After a mistake it shows what was typed (but never the password).
$input = [
    'org_name' => '', 'email' => '', 'password' => '', 'mission' => '',
    'location' => '', 'focus_area' => '', 'company_size' => '',
];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Each key matches the name="" of a field below.
    foreach (['org_name', 'email', 'mission', 'location', 'focus_area', 'company_size'] as $name) {
        $input[$name] = trim($_POST[$name] ?? '');
    }
    $input['password'] = (string) ($_POST['password'] ?? '');

    $error = check_ngo_signup($input);
    if ($error === '') {
        $error = create_ngo_account($input);
    }
    if ($error === '') {
        header('Location: ../index.php?registered=1');   // on to the log in page
        exit;
    }
}

public_page_start('Register your NGO', '../', 'signup');
?>
    <div class="authbox">
        <div class="pagehead"><h1 class="pagetitle">Register your NGO</h1></div>
        <p class="authlead">Join Msaada and connect with volunteers.</p>

        <?php
        if ($error !== '') {
            notice('error', $error);
        }
        ?>

        <form class="formbox" method="post" action="signup.php">
            <?php
            field('Organisation name', 'org_name', $input['org_name'], 'text', ['required' => true, 'maxlength' => 100, 'autocomplete' => 'organization']);
            field('Email address', 'email', $input['email'], 'email', ['required' => true, 'maxlength' => 100, 'autocomplete' => 'email'],
                'You will log in with this.');
            field('Password', 'password', '', 'password', ['required' => true, 'minlength' => 8, 'autocomplete' => 'new-password'],
                'At least 8 characters.');
            textarea_field('Organisation mission', 'mission', 4, $input['mission'], ['required' => true, 'maxlength' => 1000],
                'One or two sentences. Volunteers read this on your opportunities.');
            field('Location', 'location', $input['location'], 'text', ['required' => true, 'maxlength' => 100]);
            select_field('Focus area', 'focus_area', ngo_focus_areas(), $input['focus_area'], ['required' => true], 'Select focus area');
            select_field('Organisation size', 'company_size', ngo_sizes(), $input['company_size'], ['required' => true], 'Select organisation size');
            ?>
            <div class="formbuttons"><button class="btn" type="submit">Register NGO</button></div>
        </form>

        <p class="authlinks">
            Want to volunteer instead? <a href="../register.php">Sign up as a volunteer</a><br>
            Already registered? <a href="../index.php">Log in</a>
        </p>
    </div>
<?php
public_page_end('../');
