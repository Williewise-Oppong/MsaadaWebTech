<?php
// admin/user.php?id=5
// One user: details, status, Verified badge, private note, history and delete.
//
// @author Ewurakua Amoah

require_once __DIR__ . '/includes/init.php';

// Find the user
$id   = (int) ($_GET['id'] ?? 0);
$user = $id > 0 ? get_user($id) : null;
if (!$user) {
    http_response_code(404);
    admin_page_start('User not found', 'users', $admin_id);
    notice('error', 'That user does not exist.');
    echo '<a class="backlink" href="index.php">← All users</a>';
    admin_page_end();
    exit;
}

$role     = (int) $user['role'];
$is_admin = ($role === 2);
$here     = 'user.php?id=' . $id;

// ---------- Forms ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        flash('error', 'Your session expired. Please try again.');
        header('Location: ' . $here);
        exit;
    }

    $action = form_value($_POST, 'action');
    $reason = form_value($_POST, 'reason');
    $error  = '';
    $done   = '';

    if ($action === 'status') {
        $error = set_status($user, $admin_id, form_value($_POST, 'status'), $reason);
        $done  = 'Status changed.';
    } elseif ($action === 'verify') {
        $error = set_verified($user, $admin_id, form_value($_POST, 'verified') === '1', $reason);
        $done  = 'Verified badge changed.';
    } elseif ($action === 'note') {
        $error = save_note($user, form_value($_POST, 'note'));
        $done  = 'Note saved.';
    } elseif ($action === 'delete') {
        // The admin must type the user's email to confirm
        if (strcasecmp(form_value($_POST, 'confirm'), $user['email']) !== 0) {
            $error = 'The email you typed does not match. Nothing was deleted.';
        } else {
            $error = delete_user($user, $admin_id);
            if ($error === '') {
                flash('success', 'Deleted ' . $user['email'] . '.');
                header('Location: index.php?tab=all');
                exit;
            }
        }
    } else {
        $error = 'Unknown action.';
    }

    flash($error === '' ? 'success' : 'error', $error === '' ? $done : $error);
    header('Location: ' . $here);
    exit;
}

// ---------- Page ----------
$joined  = $user['created_at'] ? format_date(substr($user['created_at'], 0, 10)) : 'Unknown';
$history = user_history($id);

admin_page_start(user_name($user), 'users', $admin_id);
?>
<a class="backlink" href="index.php">← All users</a>

<div class="detailhead">
    <h1 class="detailtitle"><?php echo h(user_name($user)); ?></h1>
    <p class="tags">
        <span class="tag"><?php echo h(role_name($role)); ?></span>
        <?php if (!$is_admin) { ?>
            <span class="tag"><?php echo h(status_name($role, $user['status'])); ?></span>
        <?php } ?>
        <?php if ($role === 1 && (int) $user['verified'] === 1) { ?>
            <span class="tag tagmatch">Verified</span>
        <?php } ?>
    </p>
</div>

<div class="band"></div>

<!-- Details -->
<div class="section">
    <h2 class="sectiontitle">Details</h2>
    <ul class="bullets">
        <li>Email: <?php echo h($user['email']); ?></li>
        <li>Joined: <?php echo h($joined); ?></li>
        <?php if ($role === 1) { ?>
            <li>Organisation: <?php echo h($user['org_name'] ?? ''); ?></li>
            <li>Location: <?php echo h($user['org_location'] ?? ''); ?></li>
            <li>Focus area: <?php echo h($user['focus_area'] ?? ''); ?></li>
            <li>Size: <?php echo h($user['company_size'] ?? ''); ?></li>
        <?php } elseif ($role === 0) { ?>
            <li>Name: <?php echo h(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))); ?></li>
            <li>Location: <?php echo h($user['vol_location'] ?? ''); ?></li>
            <li>Phone: <?php echo h($user['phone'] ?? ''); ?></li>
        <?php } ?>
    </ul>
    <?php if ($role === 1 && !empty($user['mission'])) { ?>
        <h3 class="subtitle">Mission</h3>
        <p class="bodytext"><?php echo nl2br(h($user['mission'])); ?></p>
    <?php } elseif ($role === 0 && !empty($user['bio'])) { ?>
        <h3 class="subtitle">Bio</h3>
        <p class="bodytext"><?php echo nl2br(h($user['bio'])); ?></p>
    <?php } ?>
</div>

<?php if ($role === 1) {
    // An NGO's opportunities
    $opportunities = user_opportunities($id); ?>
    <div class="band"></div>
    <div class="section">
        <h2 class="sectiontitle">Opportunities (<?php echo count($opportunities); ?>)</h2>
        <?php if (!$opportunities) { ?>
            <p class="bodytext">None yet.</p>
        <?php } else { ?>
            <ul class="bullets">
                <?php foreach ($opportunities as $o) { ?>
                    <li><?php echo h($o['title']); ?> · <?php echo h(ucfirst((string) $o['status'])); ?>
                        · <?php echo (int) $o['applicants']; ?> applicants</li>
                <?php } ?>
            </ul>
        <?php } ?>
    </div>
<?php } elseif ($role === 0) {
    // A volunteer's applications
    $applications = user_applications($id); ?>
    <div class="band"></div>
    <div class="section">
        <h2 class="sectiontitle">Applications (<?php echo count($applications); ?>)</h2>
        <?php if (!$applications) { ?>
            <p class="bodytext">None yet.</p>
        <?php } else { ?>
            <ul class="bullets">
                <?php foreach ($applications as $a) { ?>
                    <li><?php echo h($a['title']); ?> at <?php echo h($a['org_name']); ?>
                        · <?php echo h(ucfirst($a['status'])); ?></li>
                <?php } ?>
            </ul>
        <?php } ?>
    </div>
<?php } ?>

<?php if ($is_admin) { ?>
    <!-- Admins cannot be changed -->
    <div class="band"></div>
    <div class="section">
        <p class="bodytext">This is an admin account. Admins cannot be changed or deleted.</p>
    </div>
<?php } else { ?>

    <div class="band"></div>

    <!-- Status -->
    <div class="section">
        <h2 class="sectiontitle">Status</h2>
        <form class="formbox" method="post" action="<?php echo h($here); ?>">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="status">
            <div class="formrow">
                <div class="formgroup">
                    <label class="formlabel" for="status">Status</label>
                    <select class="formfield formselect" id="status" name="status">
                        <?php foreach (status_choices($role) as $s) {
                            $picked = ($s === $user['status']) ? ' selected' : '';
                            echo '<option value="' . h($s) . '"' . $picked . '>' . h(status_name($role, $s)) . '</option>';
                        } ?>
                    </select>
                </div>
                <?php field('Reason (optional)', 'reason', '', 'text', ['maxlength' => 255]); ?>
            </div>
            <div class="formbuttons">
                <button class="btn" type="submit">Change status</button>
            </div>
        </form>
    </div>

    <?php if ($role === 1) { ?>
        <!-- Verified badge (NGOs only) -->
        <div class="section">
            <h2 class="sectiontitle">Verified badge</h2>
            <form class="formbox" method="post" action="<?php echo h($here); ?>">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="verify">
                <input type="hidden" name="verified" value="<?php echo (int) $user['verified'] === 1 ? '0' : '1'; ?>">
                <p class="bodytext">
                    <?php echo (int) $user['verified'] === 1
                        ? 'This NGO is verified. Volunteers see "Verified by Msaada" on its opportunities.'
                        : 'This NGO is not verified.'; ?>
                </p>
                <?php field('Reason (optional)', 'reason', '', 'text', ['maxlength' => 255]); ?>
                <div class="formbuttons">
                    <button class="btn" type="submit">
                        <?php echo (int) $user['verified'] === 1 ? 'Remove badge' : 'Verify this NGO'; ?>
                    </button>
                </div>
            </form>
        </div>
    <?php } ?>

    <!-- Private note -->
    <div class="section">
        <h2 class="sectiontitle">Admin note</h2>
        <form class="formbox" method="post" action="<?php echo h($here); ?>">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="note">
            <?php textarea_field('Only admins can see this', 'note', 4, $user['note'] ?? '', ['maxlength' => 2000]); ?>
            <div class="formbuttons">
                <button class="btn" type="submit">Save note</button>
            </div>
        </form>
    </div>
<?php } ?>

<div class="band"></div>

<!-- History of admin decisions -->
<div class="section">
    <h2 class="sectiontitle">History</h2>
    <?php if (!$history) { ?>
        <p class="bodytext">No changes yet.</p>
    <?php } else { ?>
        <ul class="bullets">
            <?php foreach ($history as $row) { ?>
                <li>
                    <?php echo h(format_date(substr($row['changed_at'], 0, 10))); ?> ·
                    <?php echo h($row['change_text']); ?>
                    · by <?php echo h($row['admin_email'] ?? 'a deleted admin'); ?>
                    <?php if ($row['reason'] !== '') { ?>
                        <br>Reason: <?php echo h($row['reason']); ?>
                    <?php } ?>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
</div>

<?php if (!$is_admin) { ?>
    <div class="band"></div>

    <!-- Delete: type the email to confirm -->
    <div class="section">
        <h2 class="sectiontitle">Delete account</h2>
        <form class="formbox" method="post" action="<?php echo h($here); ?>">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="delete">
            <p class="bodytext">
                This deletes the account and everything in it
                (<?php echo $role === 1 ? 'profile, opportunities and their applications' : 'profile, skills and applications'; ?>).
                It cannot be undone.
            </p>
            <?php field('Type ' . $user['email'] . ' to confirm', 'confirm', '', 'text', ['autocomplete' => 'off']); ?>
            <div class="formbuttons">
                <button class="btn btnoutline" type="submit">Delete forever</button>
            </div>
        </form>
    </div>
<?php } ?>
<?php
admin_page_end();
