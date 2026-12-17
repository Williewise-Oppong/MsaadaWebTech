<?php
// register.php - volunteer sign up. NGOs register on ngo/signup.php.
// @author Ewurakua Amoah (admin role check)
require_once __DIR__ . '/includes/common.php';
start_session();
require_once __DIR__ . '/includes/accounts.php';
require_once __DIR__ . '/includes/public_layout.php';

// Already logged in? Nothing to sign up for.
if (isset($_SESSION['user_id']) && in_array($_SESSION['role'] ?? null, [0, 1, 2], true)) {
    header('Location: ' . home_page($_SESSION['role']));
    exit;
}

// The form values. After a mistake, they keep what was typed.
$input = ['first_name' => '', 'last_name' => '', 'email' => '', 'phone' => '', 'password' => ''];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Keys match the field names below.
    foreach (['first_name', 'last_name', 'email', 'phone'] as $name) {
        $input[$name] = form_value($_POST, $name);   // text only
    }
    $input['password'] = form_value($_POST, 'password', false);   // false: keep spaces

    $error = check_volunteer_signup($input);
    if ($error === '') {
        $error = create_volunteer_account($input);
    }
    if ($error === '') {
        header('Location: index.php?registered=1');   // on to the log in page
        exit;
    }
}

public_page_start('Volunteer sign up', '', 'signup');
?>
    <div class="authbox">
        <div class="pagehead"><h1 class="pagetitle">Volunteer sign up</h1></div>
        <p class="authlead">Create an account to find opportunities and apply for them.</p>

        <?php
        if ($error !== '') {
            notice('error', $error);
        }
        ?>

        <form class="formbox" method="post" action="register.php">
            <div class="formrow">
                <?php
                field('First name', 'first_name', $input['first_name'], 'text', ['required' => true, 'maxlength' => 100, 'autocomplete' => 'given-name']);
                field('Last name', 'last_name', $input['last_name'], 'text', ['required' => true, 'maxlength' => 100, 'autocomplete' => 'family-name']);
                ?>
            </div>
            <?php
            field('Email', 'email', $input['email'], 'email', ['required' => true, 'maxlength' => 50, 'autocomplete' => 'email'],
                'You will log in with this.');
            field('Phone', 'phone', $input['phone'], 'tel', ['required' => true, 'maxlength' => 15, 'autocomplete' => 'tel'],
                'NGOs use it to reach you after you apply.');
            field('Password', 'password', '', 'password', ['required' => true, 'minlength' => 8, 'autocomplete' => 'new-password'],
                'At least 8 characters.');
            ?>
            <div class="formbuttons"><button class="btn" type="submit">Create account</button></div>
        </form>

        <p class="authlinks">
            Registering an organisation? <a href="ngo/signup.php">Sign up as an NGO</a><br>
            Already have an account? <a href="index.php">Log in</a>
        </p>
    </div>
<?php
public_page_end();
