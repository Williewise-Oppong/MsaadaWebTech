<?php
// layout.php
// The parts that wrap every page: header at the top, footer at the bottom.
//
// @author Ewurakua Amoah

// The top bar. $current_page decides which menu link gets the green underline.
// Use 'opportunities', 'post' or 'profile'.
function formheader($current_page, $id)
{
    $links = [
        'opportunities' => ['Opportunities', 'index.php'],
        'post'          => ['Post an opportunity', 'post.php'],
        'profile'       => ['Profile', 'profile.php'],
    ];
    ?>
    <header class="header">
        <a class="logo" href="index.php">Msaada</a>

        <nav class="mainnav" aria-label="Main">
            <?php foreach ($links as $key => $link) {
                $class = ($key === $current_page) ? 'navlink navactive' : 'navlink';
                echo '<a class="' . $class . '" href="' . e($link[1]) . '">' . e($link[0]) . '</a>';
            } ?>
        </nav>

        <div class="account">
            <?php echo icon('person'); ?>
            <span class="accountdivider"></span>
            <span><?php echo e(current_ngo_name($id)); ?></span>
            <span class="accountdivider"></span>
            <!-- logout.php is in the project root, one folder up -->
            <a class="navlink" href="../logout.php">Log out</a>
        </div>
    </header>
    <?php
}

// The bottom bar: one plain line of text.
function formfooter()
{
    ?>
    <footer class="footer">
        <span>© 2026 Msaada</span>
        <span>Privacy</span>
        <span>Accessibility</span>
        <span>Terms</span>
    </footer>
    <?php
}

// Opens the HTML page. Call this first on every page.
// $width is 'wide' (1100px) or 'narrow' (760px).
function formpage_start($title, $current_page, $id, $width = 'wide')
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
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="page">
    <?php formheader($current_page, $id); ?>
    <main class="pagemain <?php echo e($width); ?>">
    <?php
}

// Closes the HTML page. Call this last on every page.
function formpage_end()
{
    ?>
    </main>
    <?php formfooter(); ?>
</div>
</body>
</html>
    <?php
}
