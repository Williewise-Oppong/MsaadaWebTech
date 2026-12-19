<?php
// tests/e2e.php
// An end-to-end test for the whole Msaada website. It plays three people one after the other
// (a visitor, a volunteer and an NGO), clicks through the real pages over HTTP, and checks what
// comes back and what ends up in the database.
//
// How to run it (from the project folder, with XAMPP's Apache and MySQL started):
//     php tests/e2e.php http://localhost/FinalProjectWebTech
// On Windows with XAMPP the PHP program is C:\xampp\php\php.exe, for example:
//     C:\xampp\php\php.exe tests\e2e.php http://localhost/FinalProjectWebTech
//
// It creates its own test accounts and test opportunities (names start with "e2e." or "E2E"),
// and deletes them again at the end, so the real data is left as it was.
// The script needs the same database settings as the site (database.php / config.local.php),
// so run it on the computer that can reach the site's database.
//
// Each line says PASS or FAIL. At the end it prints the totals. The exit code is 1 when anything failed.
//
// @author King Kwabenna, Ewurakua Amoah (CSRF token, pending NGO checks)

if (PHP_SAPI !== 'cli') {
    exit("Run this from the command line: php tests/e2e.php http://localhost/FinalProjectWebTech\n");
}
if (!function_exists('curl_init')) {
    exit("PHP's curl extension is not switched on. In XAMPP, open php.ini and remove the ; before extension=curl.\n");
}

$base = rtrim($argv[1] ?? 'http://localhost/FinalProjectWebTech', '/');
require __DIR__ . '/../database.php';   // gives us $conn, to check and clean up the data

// ---------------------------------------------------------------------------------------------
// A tiny test toolkit
// ---------------------------------------------------------------------------------------------
$passed   = 0;
$failures = [];

function section($title)
{
    echo "\n== $title ==\n";
}

// Prints PASS or FAIL for one check.
function check($name, $ok, $detail = '')
{
    global $passed, $failures;
    if ($ok) {
        $passed++;
        echo "  PASS  $name\n";
    } else {
        $failures[] = $name;
        echo "  FAIL  $name" . ($detail !== '' ? "  ($detail)" : '') . "\n";
    }
}

function has($body, $text)
{
    return strpos($body, $text) !== false;
}

// True when the page contains one of PHP's own error messages.
function php_error_in($body)
{
    return preg_match('~<b>(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Fatal error|Parse error): ~', $body) === 1;
}

// The first line of a PHP error message on the page, to help find what went wrong.
function php_error_line($body)
{
    return preg_match('~(<b>(?:Warning|Notice|Deprecated|Fatal error|Parse error)</b>:?.{0,160})~s', strip_tags($body, '<b>'), $m) ? trim(strip_tags($m[1])) : '';
}

// A web browser in miniature: it keeps cookies between requests, like a real one.
class Browser
{
    private $jar;
    private $base;

    public function __construct($base)
    {
        $this->base = $base;
        $this->jar  = tempnam(sys_get_temp_dir(), 'msaada_e2e_');
    }

    public function __destruct()
    {
        @unlink($this->jar);
    }

    // One request. It does NOT follow redirects, so a test can look at the redirect itself.
    public function request($method, $path, $fields = [])
    {
        $url  = (strpos($path, 'http') === 0) ? $path : $this->base . '/' . ltrim($path, '/');
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR      => $this->jar,
            CURLOPT_COOKIEFILE     => $this->jar,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_USERAGENT      => 'msaada-e2e-test',
        ]);
        if ($method === 'POST') {
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($fields));
        }
        $raw = curl_exec($curl);
        if ($raw === false) {
            exit("\nCould not reach $url: " . curl_error($curl) . "\nIs the site running at $this->base ?\n");
        }
        $head_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
        $code      = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        $head = substr($raw, 0, $head_size);
        preg_match('/^Location:\s*(.+)$/mi', $head, $location);
        return [
            'code'     => $code,
            'headers'  => $head,
            'body'     => substr($raw, $head_size),
            'location' => trim($location[1] ?? ''),
            'url'      => $url,
        ];
    }

    public function get($path)
    {
        return $this->request('GET', $path);
    }

    public function post($path, $fields)
    {
        return $this->request('POST', $path, $fields);
    }

    // Open a page and follow redirects like a browser does (up to 5 hops).
    public function open($path)
    {
        $response = $this->get($path);
        for ($hop = 0; $hop < 5 && $response['location'] !== ''; $hop++) {
            $response = $this->get($this->resolve($response['url'], $response['location']));
        }
        return $response;
    }

    // Follow the redirect of a response that was just received.
    public function follow($response)
    {
        return $response['location'] === '' ? $response : $this->open($this->resolve($response['url'], $response['location']));
    }

    // "volunteer/index.php" seen from "http://site/ngo/post.php" -> "http://site/ngo/volunteer/index.php"
    private function resolve($from, $to)
    {
        if (preg_match('~^https?://~', $to)) {
            return $to;
        }
        $parts = parse_url($from);
        $root  = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        if ($to[0] === '/') {
            return $root . $to;
        }
        $folder = preg_replace('~/[^/]*$~', '', $parts['path']);
        $path   = $folder . '/' . $to;
        // collapse "../" and "./"
        $out = [];
        foreach (explode('/', $path) as $piece) {
            if ($piece === '..') {
                array_pop($out);
            } elseif ($piece !== '.') {
                $out[] = $piece;
            }
        }
        return $root . implode('/', $out);
    }
}

// The hidden security code of the first form on a page.
function csrf_from($body)
{
    return preg_match('/name="csrf" value="([0-9a-f]+)"/', $body, $m) ? $m[1] : '';
}

// The number after id= in a redirect address.
function id_from($location)
{
    return preg_match('/id=(\d+)/', $location, $m) ? (int) $m[1] : 0;
}

// One value from the database (the first column of the first row), or null.
function db_one($sql, $types = '', ...$params)
{
    global $conn;
    $statement = $conn->prepare($sql);
    if ($types !== '') {
        $statement->bind_param($types, ...$params);
    }
    $statement->execute();
    $row = $statement->get_result()->fetch_row();
    return $row ? $row[0] : null;
}

// Run an INSERT / UPDATE / DELETE.
function db_run($sql, $types = '', ...$params)
{
    global $conn;
    $statement = $conn->prepare($sql);
    if ($types !== '') {
        $statement->bind_param($types, ...$params);
    }
    $statement->execute();
}

// "17 opportunities open now" -> 17
function result_count($body)
{
    return preg_match('/(\d+) opportunit(?:y|ies) (?:open now|match)/', $body, $m) ? (int) $m[1] : -1;
}

// ---------------------------------------------------------------------------------------------
// Test data (everything is deleted again at the end)
// ---------------------------------------------------------------------------------------------
$run       = substr(md5(uniqid('', true)), 0, 8);
$password  = 'test-pass-' . $run;
$v1_email  = "e2e.v1.$run@example.test";
$v2_email  = "e2e.v2.$run@example.test";
$ngo_email = "e2e.ngo.$run@example.test";
$org       = "E2E Wildlife Trust $run";
$word      = "quokka$run";             // a made-up word, so a search finds only our own test data
$deadline  = date('Y-m-d', strtotime('+30 days'));

// Delete everything the test created. It also runs if the script stops half way.
function clean_up()
{
    global $conn, $v1_email, $v2_email, $ngo_email;
    $marks  = "'" . $conn->real_escape_string($v1_email) . "','" . $conn->real_escape_string($v2_email) . "','"
            . $conn->real_escape_string($ngo_email) . "'";
    $users  = "SELECT user_id FROM Users WHERE email IN ($marks)";
    $opps   = "SELECT id FROM Opportunities WHERE ngo_id IN ($users)";
    $conn->query("DELETE FROM Applications WHERE volunteer_id IN ($users) OR opportunity_id IN ($opps)");
    $conn->query("DELETE FROM Opportunity_Skills WHERE opportunity_id IN ($opps)");
    $conn->query("DELETE FROM opportunities_dets WHERE id IN ($opps)");
    $conn->query("DELETE FROM Opportunities WHERE ngo_id IN ($users)");
    $conn->query("DELETE FROM Volunteer_Skills WHERE user_id IN ($users)");
    $conn->query("DELETE FROM Volunteer_Profiles WHERE id IN ($users)");
    $conn->query("DELETE FROM NGO_Profiles WHERE user_id IN ($users)");
    $conn->query("DELETE FROM Admin_History WHERE user_id IN ($users)");
    $conn->query("DELETE FROM Users WHERE email IN ($marks)");
}
register_shutdown_function('clean_up');

$visitor = new Browser($base);
$vol     = new Browser($base);   // volunteer 1
$vol2    = new Browser($base);   // volunteer 2
$ngo     = new Browser($base);

echo "Msaada end-to-end test\nSite: $base\nRun id: $run\n";

// ---------------------------------------------------------------------------------------------
section('1. Public pages');
// ---------------------------------------------------------------------------------------------
$pages = [
    'index.php'      => 'Log in',
    'register.php'   => 'Volunteer sign up',
    'ngo/signup.php' => 'Register your NGO',
    'about.php'      => 'About Msaada',
];
foreach ($pages as $path => $title) {
    $r = $visitor->get($path);
    check("$path opens", $r['code'] === 200 && has($r['body'], $title), 'HTTP ' . $r['code']);
    check("$path shows no PHP error", !php_error_in($r['body']), php_error_line($r['body']));
}
$r = $visitor->get('about.php');
check('The About page names an SDG', has($r['body'], 'Sustainable Development Goal'));

// ---------------------------------------------------------------------------------------------
section('2. A visitor who is not logged in');
// ---------------------------------------------------------------------------------------------
$protected = [
    'volunteer/index.php', 'volunteer/applications.php', 'volunteer/profile.php',
    'volunteer/opportunity.php?id=1', 'volunteer/apply.php?id=1', 'ngo/index.php', 'ngo/post.php',
];
foreach ($protected as $path) {
    $r = $visitor->get($path);
    check("$path sends a visitor to the log in page", $r['code'] === 302 && has($r['location'], 'index.php'), 'HTTP ' . $r['code'] . ' ' . $r['location']);
}
$r = $visitor->get('volunteer/index.php?partial=1');
check('The live search answers a visitor with HTTP 401', $r['code'] === 401, 'HTTP ' . $r['code']);

// ---------------------------------------------------------------------------------------------
section('3. Volunteer sign up');
// ---------------------------------------------------------------------------------------------
$good = ['first_name' => 'Ama', 'last_name' => 'Mensah', 'email' => $v1_email, 'phone' => '024 123 4567', 'password' => $password];
$bad_forms = [
    'an email that is not an email'    => [['email' => 'not-an-email'], 'valid email'],
    'a password under 8 characters'    => [['password' => 'short'], 'at least 8'],
    'a password over 72 characters'    => [['password' => str_repeat('a', 73)], '72 characters'],
    'a phone number with letters'      => [['phone' => 'call me maybe'], 'phone number'],
    'a missing first name'             => [['first_name' => ''], 'every field'],
    'a first name over 100 characters' => [['first_name' => str_repeat('a', 101)], '100 characters'],
    'an email over 50 characters'      => [['email' => 'e2e.' . str_repeat('x', 50) . "@example.test"], '50 characters'],
];
foreach ($bad_forms as $label => $case) {
    $r = $visitor->post('register.php', $case[0] + $good);
    check("Sign up refuses $label", $r['code'] === 200 && has($r['body'], $case[1]), 'HTTP ' . $r['code']);
}
check('Nothing was saved by the refused forms', (int) db_one("SELECT COUNT(*) FROM Users WHERE email = ?", 's', $v1_email) === 0);

$r = $visitor->post('register.php', $good);
check('Sign up with good details redirects to the log in page', $r['code'] === 302 && has($r['location'], 'registered=1'), 'HTTP ' . $r['code']);
$r = $visitor->follow($r);
check('The log in page says the account is ready', has($r['body'], 'Your account is ready'));
$user = (int) db_one("SELECT user_id FROM Users WHERE email = ?", 's', $v1_email);
$v1   = $user;
check('A Users row was created with role 0 (volunteer)', $user > 0 && (int) db_one("SELECT role FROM Users WHERE user_id = ?", 'i', $user) === 0);
check('A Volunteer_Profiles row has the same id', (int) db_one("SELECT COUNT(*) FROM Volunteer_Profiles WHERE id = ?", 'i', $user) === 1);
$stored = (string) db_one("SELECT password FROM Users WHERE user_id = ?", 'i', $user);
check('The password is stored as a hash, not as text', $stored !== $password && password_verify($password, $stored));
$r = $visitor->post('register.php', $good);
check('Signing up twice with the same email is refused', $r['code'] === 200 && has($r['body'], 'already exists'));
check('...and there is still only one account', (int) db_one("SELECT COUNT(*) FROM Users WHERE email = ?", 's', $v1_email) === 1);
$r = $visitor->post('register.php', ['email' => strtoupper($v1_email)] + $good);
check('The same email in capital letters is also refused', has($r['body'], 'already exists'));

// A second volunteer, used later to check that one volunteer cannot touch another one's data.
$visitor->post('register.php', ['first_name' => 'Kofi', 'last_name' => 'Boateng', 'email' => $v2_email, 'phone' => '+233201234567', 'password' => $password]);
$v2 = (int) db_one("SELECT user_id FROM Users WHERE email = ?", 's', $v2_email);
check('A second volunteer exists', $v2 > 0);

// ---------------------------------------------------------------------------------------------
section('4. Log in and out, and who may see what');
// ---------------------------------------------------------------------------------------------
$r = $vol->post('index.php', ['email' => $v1_email, 'password' => 'wrong-password']);
check('A wrong password is refused', $r['code'] === 200 && has($r['body'], 'Invalid email or password'));
$r2 = $vol->post('index.php', ['email' => "nobody.$run@example.test", 'password' => 'whatever-123']);
check('An unknown email gets the same message (nothing is leaked)', has($r2['body'], 'Invalid email or password'));
$r = $vol->post('index.php', ['email' => $v1_email, 'password' => $password]);
check('The volunteer logs in and is sent to volunteer/index.php', $r['code'] === 302 && has($r['location'], 'volunteer/index.php'), $r['location']);
check('The session cookie is HttpOnly', (bool) preg_match('/Set-Cookie:[^\r\n]*HttpOnly/i', $r['headers']));
check('The session cookie is SameSite', (bool) preg_match('/Set-Cookie:[^\r\n]*SameSite=(Lax|Strict)/i', $r['headers']));
$r = $vol->get('index.php');
check('A logged-in volunteer opening the log in page is sent on', $r['code'] === 302);
foreach (['ngo/index.php', 'ngo/post.php', 'ngo/profile.php'] as $path) {
    $r = $vol->get($path);
    check("A volunteer cannot open $path", $r['code'] === 302, 'HTTP ' . $r['code']);
}
$vol2->post('index.php', ['email' => $v2_email, 'password' => $password]);

// ---------------------------------------------------------------------------------------------
section('5. NGO sign up, log in and posting opportunities');
// ---------------------------------------------------------------------------------------------
$ngo_form = [
    'org_name' => $org, 'email' => $ngo_email, 'password' => $password, 'mission' => 'We look after quokkas.',
    'location' => 'Accra', 'focus_area' => 'Environment', 'company_size' => '1-10 employees',
];
$r = $visitor->post('ngo/signup.php', ['focus_area' => 'Pirates'] + $ngo_form);
check('NGO sign up refuses a focus area that is not in the list', $r['code'] === 200 && has($r['body'], 'focus area'));
$r = $visitor->post('ngo/signup.php', ['password' => 'short'] + $ngo_form);
check('NGO sign up refuses a short password', has($r['body'], 'at least 8'));
$r = $visitor->post('ngo/signup.php', $ngo_form);
check('NGO sign up with good details redirects to the log in page', $r['code'] === 302 && has($r['location'], 'registered=1'), 'HTTP ' . $r['code']);
$ngo_id = (int) db_one("SELECT user_id FROM Users WHERE email = ?", 's', $ngo_email);
check('A Users row with role 1 and an NGO_Profiles row were created',
    $ngo_id > 0 && (int) db_one("SELECT role FROM Users WHERE user_id = ?", 'i', $ngo_id) === 1
    && (int) db_one("SELECT COUNT(*) FROM NGO_Profiles WHERE user_id = ?", 'i', $ngo_id) === 1);
$r = $visitor->post('ngo/signup.php', $ngo_form);
check('Registering the same NGO email twice is refused', has($r['body'], 'already exists'));

$r = $ngo->post('index.php', ['email' => $ngo_email, 'password' => $password]);
check('The NGO logs in and is sent to ngo/index.php', $r['code'] === 302 && has($r['location'], 'ngo/index.php'), $r['location']);
foreach (['volunteer/index.php', 'volunteer/applications.php', 'volunteer/profile.php'] as $path) {
    $r = $ngo->get($path);
    check("An NGO cannot open $path", $r['code'] === 302 && has($r['location'], 'ngo/index.php'), 'HTTP ' . $r['code'] . ' ' . $r['location']);
}

function post_opportunity($ngo, $title, $save, $deadline)
{
    global $word;
    $token = csrf_from($ngo->get('ngo/post.php')['body']);   // secret code
    $r = $ngo->post('ngo/post.php', [
        'csrf' => $token,
        'title' => $title, 'location' => 'Accra', 'commitment' => 'Weekends', 'cause' => 'Environment', 'needed' => 3,
        'deadline' => $deadline, 'overview' => "Look after the $word colony.",
        'description' => "Water the plants\nFeed the animals\nClean the enclosure", 'requirements' => "Patience\nComfortable outdoors",
        'save' => $save,
    ]);
    return $r;
}
$r   = post_opportunity($ngo, "Keeper of $word", 'publish', $deadline);
$opp = id_from($r['location']);
check('The NGO publishes an opportunity', $r['code'] === 302 && $opp > 0, 'HTTP ' . $r['code'] . ' ' . substr(php_error_line($r['body']), 0, 100));
$r     = post_opportunity($ngo, "Draft of $word", 'draft', $deadline);
$draft = id_from($r['location']);
$r    = post_opportunity($ngo, "Second keeper of $word", 'publish', $deadline);
$opp2 = id_from($r['location']);
$r    = post_opportunity($ngo, "Expiring keeper of $word", 'publish', $deadline);
$opp3 = id_from($r['location']);
check('The NGO can also save a draft and publish two more', $draft > 0 && $opp2 > 0 && $opp3 > 0);
// The NGO form does not set skills yet, so add one the way the sample data has them.
if ($opp > 0) {
    db_run("INSERT INTO Opportunity_Skills (opportunity_id, skill) VALUES (?, 'Gardening')", 'i', $opp);
}

// A new NGO starts pending, so volunteers can't see its posts yet.
check('A new NGO starts as pending', db_one("SELECT status FROM Users WHERE user_id = ?", 'i', $ngo_id) === 'pending');
$r = $vol->get('volunteer/index.php?keywords=' . urlencode($word));
check('A pending NGO\'s opportunities are hidden from volunteers', has($r['body'], 'No opportunities match'));
// An admin allows it (done here in the database)
db_run("UPDATE Users SET status = 'allowed' WHERE user_id = ?", 'i', $ngo_id);

// ---------------------------------------------------------------------------------------------
section('6. A volunteer looks for an opportunity');
// ---------------------------------------------------------------------------------------------
$total_all = result_count($vol->get('volunteer/index.php')['body']);
check('The opportunities page lists open opportunities', $total_all >= 3, "count $total_all");

$r = $vol->get('volunteer/index.php?keywords=' . urlencode($word));
check('A search by a word in the title finds the opportunities', has($r['body'], "Keeper of $word") && result_count($r['body']) === 3, 'count ' . result_count($r['body']));
check('A draft is not shown to volunteers', !has($r['body'], "Draft of $word"));
check('The organisation name is shown on the card', has($r['body'], $org));

$r = $vol->get('volunteer/index.php?partial=1&keywords=' . urlencode($word));
check('The live search fragment is only the list, not a whole page', $r['code'] === 200 && !has($r['body'], '<html') && has($r['body'], "Keeper of $word"));

$r = $vol->get('volunteer/index.php?keywords=' . urlencode("$word wildlife"));
check('Several words must all match (title + organisation name)', result_count($r['body']) === 3);
$r = $vol->get('volunteer/index.php?keywords=' . urlencode("$word zzzznothing"));
check('A word that matches nothing gives an empty result', has($r['body'], 'No opportunities match'));

$r = $vol->get('volunteer/index.php?keywords=' . urlencode($word) . '&commitment=Weekends');
check('The commitment filter keeps matching opportunities', result_count($r['body']) === 3);
$r = $vol->get('volunteer/index.php?keywords=' . urlencode($word) . '&commitment=Remote');
check('The commitment filter removes the others', has($r['body'], 'No opportunities match'));
$r = $vol->get('volunteer/index.php?keywords=' . urlencode($word) . '&place=Accra');
check('The place filter keeps matching opportunities', result_count($r['body']) === 3);
$r = $vol->get('volunteer/index.php?keywords=' . urlencode($word) . '&place=Tamale');
check('The place filter removes the others', has($r['body'], 'No opportunities match'));

$r = $vol->get('volunteer/index.php?keywords=' . urlencode($word) . '&sort=title');
$a = strpos($r['body'], "Expiring keeper of $word");
$b = strpos($r['body'], "Keeper of $word");
$c = strpos($r['body'], "Second keeper of $word");
check('Sorting by title puts them in A to Z order', $a !== false && $a < $b && $b < $c);

$r = $vol->get('volunteer/index.php');
if (preg_match('/Page 1 of (\d+)/', $r['body'], $m) && (int) $m[1] > 1) {
    $last = (int) $m[1];
    $r2 = $vol->get('volunteer/index.php?page=' . ($last + 50));
    check('A page number that is too high shows the last page', has($r2['body'], "Page $last of $last"));
} else {
    check('The list fits on one page (nothing to page through)', true);
}

$hostile = ["' OR '1'='1", '"; DROP TABLE Users; --', '%', '_', '\\', "<script>alert(1)</script>", str_repeat('a', 400)];
foreach ($hostile as $text) {
    $r = $vol->get('volunteer/index.php?keywords=' . urlencode($text) . '&place=' . urlencode($text));
    $label = 'Search survives ' . (strlen($text) > 40 ? 'a 400 character text' : $text);
    check($label, $r['code'] === 200 && !php_error_in($r['body']) && !has($r['body'], 'Something went wrong') && !has($r['body'], '<script>alert(1)</script>'),
        'HTTP ' . $r['code'] . ' ' . php_error_line($r['body']));
}
check('The Users table is still there after those searches', (int) db_one("SELECT COUNT(*) FROM Users") > 0);
$percent = result_count($vol->get('volunteer/index.php?keywords=%25')['body']);
check('A % typed in the search box is a plain character, not a wildcard', $percent < $total_all, "$percent of $total_all");

// ---------------------------------------------------------------------------------------------
section('7. Opportunity details');
// ---------------------------------------------------------------------------------------------
$r = $vol->get("volunteer/opportunity.php?id=$opp");
check('The details page opens', $r['code'] === 200 && has($r['body'], "Keeper of $word") && has($r['body'], $org), 'HTTP ' . $r['code']);
check('It lists the duties and the requirements', has($r['body'], 'Water the plants') && has($r['body'], 'Comfortable outdoors'));
check('It has an Apply now button', has($r['body'], "apply.php?id=$opp"));
check('No PHP error on the details page', !php_error_in($r['body']), php_error_line($r['body']));
$r = $vol->get("volunteer/opportunity.php?id=$draft");
check('A draft cannot be opened by a volunteer', $r['code'] === 302);
foreach (['99999999', 'abc', '-5', '0'] as $bad_id) {
    $r = $vol->get("volunteer/opportunity.php?id=$bad_id");
    check("An opportunity id of '$bad_id' is handled calmly", $r['code'] === 302 && !php_error_in($r['body']), 'HTTP ' . $r['code']);
}
$r = $vol->get('volunteer/opportunity.php?id=' . urlencode("$opp OR 1=1"));
check('An SQL trick in the id is treated as plain text', in_array($r['code'], [200, 302], true) && !php_error_in($r['body']));

// ---------------------------------------------------------------------------------------------
section('8. Applying');
// ---------------------------------------------------------------------------------------------
$r = $vol->get("volunteer/apply.php?id=$opp");
check('The apply form opens with the phone number filled in', $r['code'] === 200 && has($r['body'], '024 123 4567') && has($r['body'], 'Send application'));
$token  = csrf_from($r['body']);
check('The form carries a security code', strlen($token) >= 32);
$fields = [
    'phone' => '024 123 4567', 'availability' => 'Saturdays 9am to 12pm',
    'experience' => 'I help at my church <b>every week</b>.', 'message' => "Hello <script>alert('x')</script> team",
];
$count = function () use ($opp, $v1) {
    return (int) db_one("SELECT COUNT(*) FROM Applications WHERE opportunity_id = ? AND volunteer_id = ?", 'ii', $opp, $v1);
};

$r = $vol->post("volunteer/apply.php?id=$opp", $fields);   // no security code
check('An application without the security code is refused', $r['code'] === 200 && has($r['body'], 'expired') && $count() === 0);
$r = $vol->post("volunteer/apply.php?id=$opp", ['csrf' => 'wrong'] + $fields);
check('An application with a wrong security code is refused', has($r['body'], 'expired') && $count() === 0);
$r = $vol->post("volunteer/apply.php?id=$opp", ['csrf' => $token, 'experience' => ''] + $fields);
check('An application without experience is refused', has($r['body'], 'fill in') && $count() === 0);
$r = $vol->post("volunteer/apply.php?id=$opp", ['csrf' => $token, 'phone' => 'abc'] + $fields);
check('An application with a bad phone number is refused', has($r['body'], 'phone number') && $count() === 0);
$r = $vol->post("volunteer/apply.php?id=$opp", ['csrf' => $token, 'experience' => str_repeat('x', 1001)] + $fields);
check('An application with a 1001 character experience is refused', has($r['body'], '1000') && $count() === 0);
check('The form keeps what was typed after a mistake', has($r['body'], 'Saturdays 9am to 12pm'));

$r = $vol->post("volunteer/apply.php?id=$opp", ['csrf' => $token] + $fields);
check('A good application redirects to My applications', $r['code'] === 302 && has($r['location'], 'applications.php'), 'HTTP ' . $r['code'] . ' ' . php_error_line($r['body']));
$r = $vol->follow($r);
check('My applications confirms it and lists it as Pending', has($r['body'], "Your application was sent to $org") && has($r['body'], "Keeper of $word") && has($r['body'], 'Pending'));
check('The volunteer text is shown escaped, never as HTML', !has($r['body'], "<script>alert('x')</script>") && has($r['body'], '&lt;script&gt;'));
check('Exactly one application was saved, with status pending', $count() === 1 && db_one("SELECT status FROM Applications WHERE opportunity_id = ? AND volunteer_id = ?", 'ii', $opp, $v1) === 'pending');

$r = $vol->post("volunteer/apply.php?id=$opp", ['csrf' => $token] + $fields);
check('Applying a second time is stopped', $r['code'] === 302 && $count() === 1);
$r = $vol->get("volunteer/apply.php?id=$opp");
check('The apply page of an opportunity already applied for goes back to its details', $r['code'] === 302 && has($r['location'], 'opportunity.php'));
$r = $vol->get("volunteer/opportunity.php?id=$opp");
check('The details page now says Applied', has($r['body'], 'Applied'));
$r = $vol->get('volunteer/index.php?keywords=' . urlencode($word));
check('The list shows the Applied badge on the card', has($r['body'], 'Applied'));

$r = $vol->get("volunteer/apply.php?id=$draft");
check('A draft cannot be applied for', $r['code'] === 302);
$r = $vol2->get('volunteer/applications.php');
check("A second volunteer does not see the first volunteer's application", !has($r['body'], "Keeper of $word"));

// ---------------------------------------------------------------------------------------------
section('9. The NGO answers (this uses the NGO side that lolo built)');
// ---------------------------------------------------------------------------------------------
$r = $ngo->get("ngo/opportunity.php?id=$opp");
check('The NGO sees the volunteer in its applicant list', $r['code'] === 200 && has($r['body'], 'Ama Mensah'), 'HTTP ' . $r['code'] . ' ' . php_error_line($r['body']));
check('...with the availability and phone number from the form', has($r['body'], 'Saturdays 9am to 12pm') && has($r['body'], '024 123 4567'));
check('...and the volunteer text is escaped on the NGO page too', !has($r['body'], "<script>alert('x')</script>"));

$app = (int) db_one("SELECT application_id FROM Applications WHERE opportunity_id = ? AND volunteer_id = ?", 'ii', $opp, $v1);
$ngo_token = csrf_from($ngo->get("ngo/opportunity.php?id=$opp")['body']);   // secret code
$r   = $ngo->post("ngo/opportunity.php?id=$opp&applicant=$app", ['csrf' => $ngo_token, 'decision' => 'accepted']);
$ok  = has($r['body'], 'You accepted') && db_one("SELECT status FROM Applications WHERE application_id = ?", 'i', $app) === 'accepted';
check('The NGO accepts the application', $ok, php_error_line($r['body']) ?: 'HTTP ' . $r['code']);
if (!$ok) {
    // Keep going: record the decision directly, so the volunteer side can still be tested.
    db_run("UPDATE Applications SET status = 'accepted' WHERE application_id = ?", 'i', $app);
    echo "        (the accepted status was written straight to the database so the next checks can run)\n";
}

$r = $vol->get('volunteer/applications.php');
check('The volunteer sees Accepted', has($r['body'], 'Accepted') && has($r['body'], 'You were accepted'));
check("...and the NGO's email address to get in touch", has($r['body'], 'mailto:' . $ngo_email));
$r = $vol->get('volunteer/applications.php?status=accepted');
check('The Accepted filter shows it', has($r['body'], "Keeper of $word"));
$r = $vol->get('volunteer/applications.php?status=pending');
check('The Pending filter does not', !has($r['body'], "Keeper of $word"));
$r = $vol->get('volunteer/index.php');
check('The numbers at the top of the opportunities page count the application', has($r['body'], 'Accepted'));

$token = csrf_from($vol->get('volunteer/profile.php')['body']);   // any page with a form carries the code
$r = $vol->post('volunteer/applications.php', ['csrf' => $token, 'action' => 'withdraw', 'application_id' => $app]);
$r = $vol->follow($r);
check('An accepted application cannot be withdrawn', $count() === 1 && has($r['body'], 'could not be withdrawn'));

// A second application, rejected by the NGO.
$page   = $vol->get("volunteer/apply.php?id=$opp2");
$token  = csrf_from($page['body']);
$vol->post("volunteer/apply.php?id=$opp2", ['csrf' => $token] + $fields);
$app2 = (int) db_one("SELECT application_id FROM Applications WHERE opportunity_id = ? AND volunteer_id = ?", 'ii', $opp2, $v1);
check('A second application was sent', $app2 > 0);
$ngo->post("ngo/opportunity.php?id=$opp2&applicant=$app2", ['csrf' => $ngo_token, 'decision' => 'rejected']);
if (db_one("SELECT status FROM Applications WHERE application_id = ?", 'i', $app2) !== 'rejected') {
    db_run("UPDATE Applications SET status = 'rejected' WHERE application_id = ?", 'i', $app2);
}
$r = $vol->get('volunteer/applications.php');
check('A rejected application shows as Not selected', has($r['body'], 'Not selected'));
$r = $vol->get('volunteer/applications.php?status=rejected');
check('The Not selected filter shows it', has($r['body'], "Second keeper of $word"));

// ---------------------------------------------------------------------------------------------
section('10. Withdrawing, and protecting other volunteers');
// ---------------------------------------------------------------------------------------------
$page  = $vol->get("volunteer/apply.php?id=$opp3");
$token = csrf_from($page['body']);
$vol->post("volunteer/apply.php?id=$opp3", ['csrf' => $token] + $fields);
$app3 = (int) db_one("SELECT application_id FROM Applications WHERE opportunity_id = ? AND volunteer_id = ?", 'ii', $opp3, $v1);
check('A third application is pending', $app3 > 0 && db_one("SELECT status FROM Applications WHERE application_id = ?", 'i', $app3) === 'pending');

$token2 = csrf_from($vol2->get('volunteer/profile.php')['body']);
$vol2->post('volunteer/applications.php', ['csrf' => $token2, 'action' => 'withdraw', 'application_id' => $app3]);
check("Another volunteer cannot withdraw someone else's application", (int) db_one("SELECT COUNT(*) FROM Applications WHERE application_id = ?", 'i', $app3) === 1);
$vol->post('volunteer/applications.php', ['action' => 'withdraw', 'application_id' => $app3]);
check('Withdrawing without the security code does nothing', (int) db_one("SELECT COUNT(*) FROM Applications WHERE application_id = ?", 'i', $app3) === 1);
$token = csrf_from($vol->get('volunteer/applications.php')['body']);
$r = $vol->post('volunteer/applications.php', ['csrf' => $token, 'action' => 'withdraw', 'application_id' => $app3]);
$r = $vol->follow($r);
check('The volunteer withdraws a pending application', (int) db_one("SELECT COUNT(*) FROM Applications WHERE application_id = ?", 'i', $app3) === 0 && has($r['body'], 'was withdrawn'));
$r = $ngo->get("ngo/opportunity.php?id=$opp3");
check('...and the NGO no longer sees it', !has($r['body'], 'Ama Mensah'));

// ---------------------------------------------------------------------------------------------
section('11. Deadlines');
// ---------------------------------------------------------------------------------------------
db_run("UPDATE Opportunities SET deadline = DATE_SUB(CURDATE(), INTERVAL 1 DAY) WHERE id = ?", 'i', $opp3);
$r = $vol->get("volunteer/opportunity.php?id=$opp3");
check('An opportunity whose deadline passed says applications are closed', has($r['body'], 'deadline') && !has($r['body'], "apply.php?id=$opp3"));
$r = $vol->get('volunteer/index.php?keywords=' . urlencode($word));
check('...and it is no longer in the list', !has($r['body'], "Expiring keeper of $word") && result_count($r['body']) === 2);
$r = $vol->get("volunteer/apply.php?id=$opp3");
check('...and its apply page redirects', $r['code'] === 302);
$vol->post("volunteer/apply.php?id=$opp3", ['csrf' => $token] + $fields);
check('...and an application sent straight to it is not saved', (int) db_one("SELECT COUNT(*) FROM Applications WHERE opportunity_id = ? AND volunteer_id = ?", 'ii', $opp3, $v1) === 0);

db_run("UPDATE Opportunities SET deadline = CURDATE() WHERE id = ?", 'i', $opp3);
$r = $vol->get("volunteer/opportunity.php?id=$opp3");
check('On the day of the deadline it is still open ("Closes today")', has($r['body'], 'Closes today') && has($r['body'], "apply.php?id=$opp3"));

// ---------------------------------------------------------------------------------------------
section('12. Profile, skills and password');
// ---------------------------------------------------------------------------------------------
$r = $vol->get('volunteer/profile.php');
check('The profile page opens with the details filled in', $r['code'] === 200 && has($r['body'], 'value="Ama"') && has($r['body'], $v1_email));
check('No PHP error on the profile page', !php_error_in($r['body']), php_error_line($r['body']));
$token = csrf_from($r['body']);
$profile = ['action' => 'save_profile', 'first_name' => 'Ama', 'last_name' => 'Mensah', 'location' => 'Takoradi', 'phone' => '+233241234567', 'bio' => 'I like <i>quokkas</i>.'];

$r = $vol->post('volunteer/profile.php', $profile);
check('Saving the profile without the security code is refused', has($r['body'], 'expired') && db_one("SELECT location FROM Volunteer_Profiles WHERE id = ?", 'i', $v1) !== 'Takoradi');
$r = $vol->post('volunteer/profile.php', ['csrf' => $token, 'phone' => 'abc'] + $profile);
check('A bad phone number is refused and what was typed is kept', has($r['body'], 'phone number') && has($r['body'], 'Takoradi'));
$r = $vol->post('volunteer/profile.php', ['csrf' => $token, 'email' => 'hacker@example.test'] + $profile);
check('A good profile redirects back to the profile page', $r['code'] === 302);
$r = $vol->follow($r);
check('...with a "Profile saved" message', has($r['body'], 'Profile saved'));
check('...and the details are in the database', db_one("SELECT location FROM Volunteer_Profiles WHERE id = ?", 'i', $v1) === 'Takoradi');
check('The log in email cannot be changed from the profile form', db_one("SELECT email FROM Users WHERE user_id = ?", 'i', $v1) === $v1_email
    && db_one("SELECT email FROM Volunteer_Profiles WHERE id = ?", 'i', $v1) === $v1_email);
check('Text in the bio is shown escaped', !has($r['body'], 'I like <i>quokkas</i>') );

$token = csrf_from($vol->get('volunteer/profile.php')['body']);
$vol->post('volunteer/profile.php', ['csrf' => $token, 'action' => 'add_skill', 'skill' => 'Gardening']);
$r = $vol->get('volunteer/profile.php');
check('A skill can be added', has($r['body'], 'Gardening') && (int) db_one("SELECT COUNT(*) FROM Volunteer_Skills WHERE user_id = ?", 'i', $v1) === 1);
$vol->post('volunteer/profile.php', ['csrf' => $token, 'action' => 'add_skill', 'skill' => 'gardening  ']);
$vol->post('volunteer/profile.php', ['csrf' => $token, 'action' => 'add_skill', 'skill' => 'Gardening']);
check('The same skill is not added twice', (int) db_one("SELECT COUNT(*) FROM Volunteer_Skills WHERE user_id = ?", 'i', $v1) === 1);
$vol->post('volunteer/profile.php', ['csrf' => $token, 'action' => 'add_skill', 'skill' => str_repeat('s', 51)]);
$vol->post('volunteer/profile.php', ['csrf' => $token, 'action' => 'add_skill', 'skill' => 'x']);
check('Skills that are too long or too short are refused', (int) db_one("SELECT COUNT(*) FROM Volunteer_Skills WHERE user_id = ?", 'i', $v1) === 1);

$r = $vol->get('volunteer/index.php?skills=1&keywords=' . urlencode($word));
check('"Matches my skills" keeps only opportunities that ask for a skill the volunteer has', result_count($r['body']) === 1 && has($r['body'], "Keeper of $word"));
$r = $vol->get('volunteer/index.php?sort=match&keywords=' . urlencode($word));
check('Sorting by skill match puts the matching opportunity first', strpos($r['body'], "Keeper of $word") < strpos($r['body'], "Second keeper of $word"));
$r = $vol->get("volunteer/opportunity.php?id=$opp");
check('The details page marks the skill the volunteer has', has($r['body'], 'tagmatch'));

$vol->post('volunteer/profile.php', ['csrf' => $token, 'action' => 'remove_skill', 'skill' => 'Gardening']);
check('A skill can be removed', (int) db_one("SELECT COUNT(*) FROM Volunteer_Skills WHERE user_id = ?", 'i', $v1) === 0);
$vol2->post('volunteer/profile.php', ['csrf' => $token2, 'action' => 'remove_skill', 'skill' => 'Gardening']);   // nothing to remove: must not touch volunteer 1

// Password
$token = csrf_from($vol->get('volunteer/profile.php')['body']);
$change = ['csrf' => $token, 'action' => 'change_password', 'current_password' => $password, 'new_password' => 'brand-new-pass-1', 'new_password_again' => 'brand-new-pass-1'];
$r = $vol->follow($vol->post('volunteer/profile.php', ['current_password' => 'not-my-password'] + $change));
check('A wrong current password is refused', has($r['body'], 'not correct'));
$r = $vol->follow($vol->post('volunteer/profile.php', ['new_password_again' => 'different-pass-2'] + $change));
check('Two different new passwords are refused', has($r['body'], 'not the same'));
$r = $vol->follow($vol->post('volunteer/profile.php', ['new_password' => 'short', 'new_password_again' => 'short'] + $change));
check('A short new password is refused', has($r['body'], 'at least 8'));
$r = $vol->follow($vol->post('volunteer/profile.php', $change));
check('A good password change works', has($r['body'], 'password was changed'));
$r = $vol->get('volunteer/index.php');
check('The volunteer stays logged in after changing the password', $r['code'] === 200);
$fresh = new Browser($base);
$r = $fresh->post('index.php', ['email' => $v1_email, 'password' => $password]);
check('The old password no longer works', $r['code'] === 200 && has($r['body'], 'Invalid email or password'));
$r = $fresh->post('index.php', ['email' => $v1_email, 'password' => 'brand-new-pass-1']);
check('The new password works', $r['code'] === 302);

// ---------------------------------------------------------------------------------------------
section('13. Log out and old addresses');
// ---------------------------------------------------------------------------------------------
$r = $vol->get('logout.php');
check('Log out redirects to the log in page', $r['code'] === 302 && has($r['location'], 'loggedout=1'));
$r = $vol->get('volunteer/index.php');
check('After logging out the volunteer pages are closed again', $r['code'] === 302);
$r = $vol->open('index.php?loggedout=1');
check('The log in page says the person was logged out', has($r['body'], 'You have been logged out'));
$r = $ngo->get('logout.php');
$r = $ngo->get('ngo/index.php');
check('After logging out the NGO pages are closed again', $r['code'] === 302);

$r = $visitor->get('volunteer_dashboard.php');
check('The old volunteer_dashboard.php address redirects', $r['code'] === 302 && has($r['location'], 'volunteer/index.php'));
$r = $visitor->get('applications.php');
check('The old applications.php address redirects', $r['code'] === 302 && has($r['location'], 'volunteer/applications.php'));
$r = $visitor->get('applications.php?opportunity_id=3');
check('The old applications.php?opportunity_id=3 address redirects to the details page', $r['code'] === 302 && has($r['location'], 'opportunity.php?id=3'));

// ---------------------------------------------------------------------------------------------
clean_up();
$left = (int) db_one("SELECT COUNT(*) FROM Users WHERE email LIKE 'e2e.%@example.test'");
check('The test data was cleaned up', $left === 0, "$left test users left");

$failed = count($failures);
echo "\n----------------------------------------\n";
echo "$passed passed, $failed failed\n";
if ($failed > 0) {
    echo "Failed checks:\n";
    foreach ($failures as $name) {
        echo "  - $name\n";
    }
}
exit($failed > 0 ? 1 : 0);
