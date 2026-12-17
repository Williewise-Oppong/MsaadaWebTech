<?php
// layout.php
// The parts that wrap every volunteer page: header at the top, footer at the bottom.
// Same look as the NGO side (ngo/includes/layout.php): logo, menu, account, plain footer.
//
// @author King Kwabenna

// The top bar. $current_page decides which menu link gets the green underline.
// Use 'opportunities', 'applications' or 'profile'.
function volunteer_header($current_page, $id)
{
    $links = [
        'opportunities' => ['Opportunities', 'index.php'],
        'applications'  => ['My applications', 'applications.php'],
        'profile'       => ['Profile', 'profile.php'],
    ];
    ?>
    <header class="header">
        <a class="logo" href="index.php">Msaada</a>

        <nav class="mainnav" aria-label="Main">
            <?php foreach ($links as $key => $link) {
                $class = ($key === $current_page) ? 'navlink navactive' : 'navlink';
                echo '<a class="' . $class . '"' . ($key === $current_page ? ' aria-current="page"' : '')
                    . ' href="' . e($link[1]) . '">' . e($link[0]) . '</a>';
            } ?>
        </nav>

        <div class="account">
            <?php echo icon('person'); ?>
            <span class="accountdivider"></span>
            <a class="navlink" href="profile.php"><?php echo e(current_volunteer_name($id)); ?></a>
            <span class="accountdivider"></span>
            <!-- logout.php is in the project root, one folder up -->
            <a class="navlink" href="../logout.php">Log out</a>
        </div>
    </header>
    <?php
}

// The bottom bar: one plain line of text, plus a link to the About page.
function volunteer_footer()
{
    ?>
    <footer class="footer">
        <span>© 2026 Msaada</span>
        <a class="footerlink" href="../about.php">About</a>
        <span>Privacy</span>
        <span>Accessibility</span>
        <span>Terms</span>
    </footer>
    <?php
}

// Opens the HTML page. Call this first on every page.
// $width is 'wide' (1100px) or 'narrow' (880px).
// A one-time message left by the page before (for example "Application sent") is shown at the top.
function volunteer_page_start($title, $current_page, $id, $width = 'wide')
{
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($title); ?> | Msaada</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@500;600&family=Nunito:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/extra.css">
    <link rel="stylesheet" href="css/volunteer.css">
</head>
<body>
<div class="page">
    <a class="skiplink" href="#content">Skip to the main content</a>
    <?php volunteer_header($current_page, $id); ?>
    <main class="pagemain <?php echo e($width); ?>" id="content">
    <?php
    $flash = take_flash();
    if ($flash !== null) {
        notice($flash['type'], $flash['message']);
    }
}

// Closes the HTML page. Call this last on every page.
function volunteer_page_end()
{
    ?>
    </main>
    <?php volunteer_footer(); ?>
</div>
<script src="js/volunteer.js" defer></script>
</body>
</html>
    <?php
}
