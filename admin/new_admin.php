<?php
// admin/new_admin.php
// Create another admin account (email + password).
//
// @author Ewurakua Amoah

require_once __DIR__ . '/includes/init.php';

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = form_value($_POST, 'email');

    if (!csrf_ok()) {
        $error = 'Your session expired. Please try again.';
    } else {
        // Passwords keep their spaces (false = no trim)
        $result = create_admin($email, form_value($_POST, 'password', false), form_value($_POST, 'again', false), $admin_id);
        if (isset($result['error'])) {
            $error = $result['error'];
        } else {
            flash('success', 'Admin ' . $email . ' created.');
            header('Location: user.php?id=' . $result['id']);
            exit;
        }
    }
}

admin_page_start('New admin', 'new_admin', $admin_id);
?>
<div class="pagehead">
    <h1 class="pagetitle">New admin</h1>
</div>

<?php if ($error !== '') {
    notice('error', $error);
} ?>

<form class="formbox" method="post" action="new_admin.php">
    <?php echo csrf_field(); ?>
    <?php field('Email', 'email', $email, 'email', ['required' => true, 'maxlength' => 100, 'autocomplete' => 'off']); ?>
    <div class="formrow">
        <?php field('Password', 'password', '', 'password', ['required' => true, 'minlength' => 8, 'maxlength' => 72, 'autocomplete' => 'new-password'], '8 to 72 characters.'); ?>
        <?php field('Password again', 'again', '', 'password', ['required' => true, 'maxlength' => 72, 'autocomplete' => 'new-password']); ?>
    </div>
    <div class="formbuttons">
        <button class="btn" type="submit">Create admin</button>
    </div>
</form>
<?php
admin_page_end();
