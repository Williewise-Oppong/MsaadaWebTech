<?php
// about.php - what Msaada is, how it works, and which UN Sustainable Development Goal it serves.
// Anybody can open this page, logged in or not.
require_once __DIR__ . '/includes/common.php';
start_session();
require_once __DIR__ . '/includes/accounts.php';
require_once __DIR__ . '/includes/public_layout.php';

$sdg = [
    'number' => 17,
    'title'  => 'Partnerships for the Goals',
    'target' => '17.17',
    'target_text' => 'Encourage effective partnerships between governments, businesses and civil society.',
];

$numbers = site_numbers();

public_page_start('About', '', 'about', 'narrow');
?>
    <div class="pagehead"><h1 class="pagetitle">About Msaada</h1></div>
    <p class="aboutlead">Msaada is the Swahili word for help. It is a place where NGOs post the help they need and volunteers find the opportunities that suit their skills and their time.</p>

    <section class="section" aria-labelledby="howtitle">
        <h2 class="sectiontitle" id="howtitle">How it works</h2>
        <div class="aboutgrid">
            <div class="aboutcard">
                <h3 class="sectiontitle">For volunteers</h3>
                <ol class="stepslist">
                    <li>Sign up and add your skills to your profile.</li>
                    <li>Search the open opportunities by keyword, place or time commitment.</li>
                    <li>Apply with your availability and a short message.</li>
                    <li>Follow your application until the NGO answers.</li>
                </ol>
            </div>
            <div class="aboutcard">
                <h3 class="sectiontitle">For NGOs</h3>
                <ol class="stepslist">
                    <li>Register your organisation and describe its mission.</li>
                    <li>Post an opportunity: what you need, when and where.</li>
                    <li>Review the volunteers who apply, with their skills and availability.</li>
                    <li>Accept or decline each application.</li>
                </ol>
            </div>
        </div>
    </section>

    <section class="section" aria-labelledby="sdgtitle">
        <h2 class="sectiontitle" id="sdgtitle">The goal we work towards</h2>
        <div class="sdgcard">
            <p class="sdgnumber">UN Sustainable Development Goal <?php echo (int) $sdg['number']; ?></p>
            <p class="sdgtitle"><?php echo h($sdg['title']); ?></p>
            <p class="bodytext">Target <?php echo h($sdg['target']); ?>: <?php echo h($sdg['target_text']); ?></p>
            <p class="bodytext">Many small NGOs need skilled helpers but have no easy way to find them, and many people would volunteer if they knew who needed them. Msaada puts both in one place, so a partnership between a civil society group and a volunteer can start with a single application.</p>
        </div>
    </section>

    <section class="section" aria-labelledby="numbertitle">
        <h2 class="sectiontitle" id="numbertitle">Msaada in numbers</h2>
        <p class="bodytext">This is how we can tell whether the site is helping: more open opportunities, more applications, and more of them ending in an accepted volunteer.</p>
        <div class="stats">
            <?php
            $stats = [
                ['ngos', 'NGOs'],
                ['volunteers', 'Volunteers'],
                ['open_opportunities', 'Open opportunities'],
                ['applications', 'Applications'],
                ['accepted', 'Accepted'],
            ];
            foreach ($stats as $stat) {
                echo '<div class="statitem"><span class="statnum">' . (int) $numbers[$stat[0]] . '</span><span class="statlabel">' . h($stat[1]) . '</span></div>';
            }
            ?>
        </div>
    </section>

    <?php demo_accounts_box(); ?>
<?php
public_page_end();
