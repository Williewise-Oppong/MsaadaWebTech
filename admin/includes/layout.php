<?php
// admin/includes/layout.php
// The top bar and bottom bar of every admin page.
//
// @author Ewurakua Amoah

// Opens the page. $current is 'users' or 'new_admin' (the green underline).
function admin_page_start($title, $current, $admin_id)
{
    $links = [
        'users'     => ['Users', 'index.php'],
        'new_admin' => ['New admin', 'new_admin.php'],
    ];
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo h($title); ?> | Msaada admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@500;600&family=Nunito:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/extra.css">
</head>
<body>
<div class="page">
    <a class="skiplink" href="#content">Skip to the main content</a>
    <header class="header">
        <a class="logo" href="index.php">Msaada admin</a>
        <nav class="mainnav" aria-label="Main">
            <?php foreach ($links as $key => $link) {
                $class = ($key === $current) ? 'navlink navactive' : 'navlink';
                echo '<a class="' . $class . '" href="' . h($link[1]) . '">' . h($link[0]) . '</a>';
            } ?>
        </nav>
        <div class="account">
            <span><?php echo h(admin_email($admin_id)); ?></span>
            <span class="accountdivider"></span>
            <a class="navlink" href="../logout.php">Log out</a>
        </div>
    </header>
    <main class="pagemain narrow" id="content">
    <?php
    // A message left by the page before (e.g. "Status changed")
    $flash = take_flash();
    if ($flash !== null) {
        notice($flash['type'], $flash['message']);
    }
}

// Closes the page.
function admin_page_end()
{
    ?>
    </main>
    <footer class="footer">
        <span>© 2026 Msaada</span>
        <span>Admin</span>
    </footer>
</div>
</body>
</html>
    <?php
}
