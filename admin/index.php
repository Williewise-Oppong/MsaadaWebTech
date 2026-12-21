<?php
// admin/index.php
// The list of users, with tabs (Needs review, NGOs ...) and a search box.
//
// @author Ewurakua Amoah

require_once __DIR__ . '/includes/init.php';

// Which tab? Unknown tabs fall back to "Needs review".
$tabs = user_tabs();
$tab  = form_value($_GET, 'tab');
if (!isset($tabs[$tab])) {
    $tab = 'review';
}

// The search text (names or emails)
$search = cut(form_value($_GET, 'q'), 100);

$users  = list_users($tab, $search);
$counts = tab_counts();

admin_page_start('Users', 'users', $admin_id);
?>
<div class="pagehead">
    <h1 class="pagetitle">Users</h1>
</div>

<!-- Search: keeps the current tab -->
<form class="searchbar" method="get" action="index.php" role="search">
    <input type="hidden" name="tab" value="<?php echo h($tab); ?>">
    <label class="searchfield">
        <span class="visuallyhidden">Search by name or email</span>
        <input class="searchinput" type="search" name="q" value="<?php echo h($search); ?>" placeholder="Search by name or email">
    </label>
    <button class="btn" type="submit">Search</button>
</form>

<!-- The tabs, each with a count -->
<nav class="chips" aria-label="User groups">
    <?php foreach ($tabs as $key => $info) {
        $class = ($key === $tab) ? 'chiplabel chipon' : 'chiplabel';
        $link  = 'index.php?tab=' . urlencode($key) . ($search !== '' ? '&q=' . urlencode($search) : '');
        $here  = ($key === $tab) ? ' aria-current="page"' : '';
        echo '<a class="' . $class . '" href="' . h($link) . '"' . $here . '>'
            . h($info[0]) . ' <span class="chipcount">' . $counts[$key] . '</span></a>';
    } ?>
</nav>

<div class="section">
    <?php if (!$users) { ?>
        <p class="bodytext">No users here.</p>
    <?php } ?>

    <?php foreach ($users as $user) {
        // Name, or the email if there is no profile yet
        $name   = $user['name'] !== '' ? $user['name'] : $user['email'];
        $joined = $user['created_at'] ? format_date(substr($user['created_at'], 0, 10)) : 'Unknown';
        ?>
        <a class="oppcard" href="user.php?id=<?php echo (int) $user['user_id']; ?>">
            <span>
                <span class="oppname"><?php echo h($name); ?></span>
                <span class="oppmeta"><?php echo h($user['email']); ?> · Joined <?php echo h($joined); ?></span>
            </span>
            <span class="tags">
                <span class="tag"><?php echo h(role_name($user['role'])); ?></span>
                <?php if ((int) $user['role'] !== 2) { ?>
                    <span class="tag"><?php echo h(status_name($user['role'], $user['status'])); ?></span>
                <?php } ?>
                <?php if ((int) $user['role'] === 1 && (int) $user['verified'] === 1) { ?>
                    <span class="tag tagmatch">Verified</span>
                <?php } ?>
            </span>
        </a>
    <?php } ?>
</div>
<?php
admin_page_end();
