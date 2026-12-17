<?php
// includes/public_layout.php
// The page frame for the pages anybody can open: log in, sign up (volunteer and NGO) and About.
// It looks like the NGO and volunteer pages: same header, same footer, same fonts.
// $base is the way back to the project root: '' for pages in the root folder, '../' for ngo/signup.php.
//
// @author King Kwabenna, Ewurakua Amoah (admin role)

require_once __DIR__ . '/common.php';
require_once __DIR__ . '/forms.php';

// The accounts people can try on the demo site (see setup/demo_accounts.sql).
function demo_accounts()
{
    return [
        ['Volunteer', 'demo.volunteer@msaada.test', 'MsaadaDemo26'],
        ['NGO',       'demo.ngo@msaada.test',       'MsaadaDemo26'],
    ];
}

// The demo accounts as a short list. Prints nothing unless "show_demo_accounts" is switched on in config.local.php.
function demo_accounts_box()
{
    if (!app_setting('show_demo_accounts')) {
        return;
    }
    echo '<section class="demobox" aria-labelledby="demotitle">';
    echo '<h2 class="demotitle" id="demotitle">Try Msaada with a demo account</h2>';
    echo '<ul class="demolist">';
    foreach (demo_accounts() as $account) {
        echo '<li class="demoitem"><span class="demorole">' . h($account[0]) . '</span>'
            . '<span class="demofield">Email <code>' . h($account[1]) . '</code></span>'
            . '<span class="demofield">Password <code>' . h($account[2]) . '</code></span></li>';
    }
    echo '</ul></section>';
}

// The top bar. $current marks the menu link that gets the green underline ('about' or '').
function public_header($base, $current = '')
{
    $role = isset($_SESSION['user_id']) ? ($_SESSION['role'] ?? null) : null;
    $logged_in = in_array($role, [0, 1, 2], true);   // volunteer, NGO or admin
    ?>
    <header class="header">
        <a class="logo" href="<?php echo h($base); ?>index.php">Msaada</a>

        <nav class="mainnav" aria-label="Main">
            <a class="navlink<?php echo $current === 'about' ? ' navactive' : ''; ?>"<?php echo $current === 'about' ? ' aria-current="page"' : ''; ?> href="<?php echo h($base); ?>about.php">About</a>
        </nav>

        <div class="account">
            <?php if ($logged_in) { ?>
                <a class="navlink" href="<?php echo h(home_page($role, $base)); ?>">My dashboard</a>
                <span class="accountdivider"></span>
                <a class="navlink" href="<?php echo h($base); ?>logout.php">Log out</a>
            <?php } else { ?>
                <a class="navlink<?php echo $current === 'login' ? ' navactive' : ''; ?>" href="<?php echo h($base); ?>index.php">Log in</a>
                <span class="accountdivider"></span>
                <a class="navlink<?php echo $current === 'signup' ? ' navactive' : ''; ?>" href="<?php echo h($base); ?>register.php">Sign up</a>
            <?php } ?>
        </div>
    </header>
    <?php
}

// The bottom bar.
function public_footer($base)
{
    ?>
    <footer class="footer">
        <span>© 2026 Msaada</span>
        <a class="footerlink" href="<?php echo h($base); ?>about.php">About</a>
        <span>Privacy</span>
        <span>Accessibility</span>
        <span>Terms</span>
    </footer>
    <?php
}

// Opens the HTML page. Call this first on every public page.
// $main_class is 'authmain' (a centred form) or 'narrow' / 'wide' (an ordinary column).
function public_page_start($title, $base = '', $current = '', $main_class = 'authmain')
{
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo h($title); ?> | Msaada</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@500;600&family=Nunito:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo h($base); ?>css/style.css">
    <link rel="stylesheet" href="<?php echo h($base); ?>css/extra.css">
</head>
<body>
<div class="page">
    <a class="skiplink" href="#content">Skip to the main content</a>
    <?php public_header($base, $current); ?>
    <main class="pagemain <?php echo h($main_class); ?>" id="content">
    <?php
}

// Closes the HTML page. Call this last on every public page.
function public_page_end($base = '')
{
    ?>
    </main>
    <?php public_footer($base); ?>
</div>
</body>
</html>
    <?php
}
