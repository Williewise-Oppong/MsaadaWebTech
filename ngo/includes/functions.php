<?php
// functions.php
// Small helpers and SAMPLE DATA.
// The sample functions return plain arrays. Replace their insides with
// database queries and keep the same array keys, and every page keeps working.
require_once __DIR__ . '/../../database.php'; // the main database.php in the project root
// Make text safe to print inside HTML. Use it on every value from the database.
function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// The id of the logged-in NGO (saved in the session at login).
function current_ngo_id()
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

// The name of the logged-in NGO. If no id is given, uses the logged-in one.
function current_ngo_name($id = null)
{
    global $conn;
    $id = $id ?? current_ngo_id();

    $statement = $conn->prepare("SELECT org_name FROM NGO_Profiles WHERE user_id = ?");
    $statement->bind_param("i", $id);   // "i" means the value is an integer
    $statement->execute();//execute sql
    $row = $statement->get_result()->fetch_assoc(); // one row, or null

    return $row['org_name'] ?? '';
}

// The NGO's profile row, or null if it has none.
function get_profile($id)
{
    global $conn;

    $statement = $conn->prepare("SELECT * FROM NGO_Profiles WHERE user_id = ?");
    $statement->bind_param("i", $id);
    $statement->execute();
    return $statement->get_result()->fetch_assoc();
}

// Save changes to the NGO's profile.
function save_profile($id, $p)
{
    global $conn;

    $statement = $conn->prepare(
        "UPDATE NGO_Profiles
         SET org_name = ?, mission = ?, location = ?, focus_area = ?, company_size = ?
         WHERE user_id = ?"
    );
    // 5 strings, then the id (an integer) for the WHERE
    $statement->bind_param("sssssi", $p['org_name'], $p['mission'], $p['location'], $p['focus_area'], $p['company_size'], $id);
    $statement->execute();
}

// Save a new opportunity from the "Post an opportunity" form.
// It goes into two tables: Opportunities (the summary card) and
// opportunities_dets (the full details page). Returns the new id.
function create_opportunity($ngo_id, $data)
{
    global $conn;

    $conn->begin_transaction(); // both inserts succeed, or neither does
    try {
        $statement = $conn->prepare(
            "INSERT INTO Opportunities
                (ngo_id, title, description, location, deadline, status, applicants, new, posted, commitment)
             VALUES (?, ?, ?, ?, ?, ?, 0, 0, CURDATE(), ?)"
        );
        $statement->bind_param(
            "issssss",
            $ngo_id,
            $data['title'],
            $data['overview'],
            $data['location'],
            $data['deadline'],
            $data['status'],
            $data['commitment']
        );
        $statement->execute();
        $new_id = $conn->insert_id;

        $statement = $conn->prepare(
            "INSERT INTO opportunities_dets (id, venue, hours, needed, deadline, overview, duties, needs)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $statement->bind_param(
            "ississss",
            $new_id,
            $data['location'],
            $data['commitment'],
            $data['needed'],
            $data['deadline'],
            $data['overview'],
            $data['description'],
            $data['requirements']
        );
        $statement->execute();

        $conn->commit();
        return $new_id;
    } catch (Throwable $error) {
        $conn->rollback();
        throw $error;
    }
}

// BACKEND: all opportunities posted by this NGO.
// status is one of: open, paused, closed
function get_opportunities($id)// add database
{
    global $conn;

    $statement = $conn->prepare("SELECT * FROM Opportunities WHERE ngo_id = ?");
    $statement->bind_param("i", $id);   // "s" means the value is an string
    $statement->execute(); //execute sql
    $result = $statement->get_result();
    $opportunity = [];
    while ($row = $result->fetch_assoc()) {
        $opportunity[] = $row;
    }
    return $opportunity;
}
function get_opportunitiesplace($id,$place) // add database
{
    global $conn;

    $statement = $conn->prepare("SELECT * FROM Opportunities WHERE ngo_id=? and location Like ?");
    $search= '%'.$place.'%';
    $statement->bind_param("is", $id, $search);   // "s" means the value is an string
    $statement->execute(); //execute sql
    $result = $statement->get_result();
    $opportunity = [];
    while ($row = $result->fetch_assoc()) {
        $opportunity[] = $row;
    }
    return $opportunity;
}
function get_opportunitieskeyword($id, $keyword) // add database
{
    global $conn;

    $statement = $conn->prepare("SELECT o.* FROM Opportunities o inner join opportunities_dets d on d.id=o.id WHERE ngo_id=? and (o.title Like ? or o.description like ? or d.needs like ?)");
    $search = '%' . $keyword . '%';
    $statement->bind_param("isss", $id, $search, $search, $search);   // "s" means the value is an string
    $statement->execute(); //execute sql
    $result = $statement->get_result();
    $opportunity = [];
    while ($row = $result->fetch_assoc()) {
        $opportunity[] = $row;
    }
    return $opportunity;
}
function get_opportunitiessearch($id, $keyword="",$place="", ){
    $keyword= trim($keyword);
    $place=trim($place);
    if ($keyword=='' and $place!=""){
        return get_opportunitiesplace($id, $place);
    }
    if ($keyword != '' and $place == "") {
        return get_opportunitieskeyword($id, $keyword);
    }
    if ($keyword == '' and $place == "") {
        return get_opportunities($id);
    }
    if ($keyword != '' and $place != "") {
        global $conn;

        // 6 placeholders: ngo_id, 4 keyword checks, 1 place check
        $statement = $conn->prepare("SELECT o.* FROM Opportunities o inner join opportunities_dets d on d.id=o.id WHERE o.ngo_id=? and (o.title Like ? or o.description like ? or d.needs like ? or d.duties like ?) and o.location like ?");
        $searchk = '%' . $keyword . '%';
        $searchp= '%' . $place . '%';
        // "i" = integer (the id), "s" = string. One letter per placeholder, in order.
        $statement->bind_param("isssss", $id, $searchk, $searchk, $searchk, $searchk, $searchp);
        $statement->execute(); //execute sql
        $result = $statement->get_result();
        $opportunity = [];
        while ($row = $result->fetch_assoc()) {
            $opportunity[] = $row;
        }
        return $opportunity;
    }
    
}

// BACKEND: one opportunity with its full details, or null if it does not exist.
// Joins Opportunities with opportunities_dets. Only returns opportunities
// that belong to the logged-in NGO.
function get_opportunity($id)
{
    global $conn;
    $ngo_id = current_ngo_id();

    $statement = $conn->prepare(
        "SELECT o.*, d.venue, d.hours, d.needed, d.overview, d.duties, d.needs
         FROM Opportunities o
         LEFT JOIN opportunities_dets d ON d.id = o.id
         WHERE o.id = ? AND o.ngo_id = ?"
    );
    $statement->bind_param("ii", $id, $ngo_id);
    $statement->execute(); //execute sql
    return $statement->get_result()->fetch_assoc(); // one row, or null if not found
}

// BACKEND: everyone who applied to one opportunity, newest first.
// status is one of: new, seen, accepted, rejected
function get_applicants($opportunity_id) // add database
{   global $conn;
    $statement = $conn->prepare("SELECT a.application_id, a.message, a.status, a.experience, a.phone, p.first_name, p.last_name, p.email, p.bio, s.skill  FROM applications a inner join volunteer_profiles p on  a.volunteer_id= p.id inner join volunteer_skills s on s.volunteer_id= p.user_id WHERE application_id = ?");
    $statement->bind_param("i", $id);   // "s" means the value is an string
    $statement->execute(); //execute sql
    $result = $statement->get_result();
    $applicant = [];
    while ($row = $result->fetch_assoc()) {
        $applicant[] = $row;
    }
    return $applicant;
    /*return [ //structure, should just returfn an array from database
        ['id' => 1, 'name' => 'Ama Mensah', 'location' => 'Kumasi, Ghana', 'applied' => '2 days ago', 'status' => 'new',
         'email' => 'ama.mensah@example.com', 'phone' => '+233 24 123 4567', 'availability' => 'Saturdays, 9am to 12pm',
         'experience' => 'Two years as a volunteer tutor at a church Saturday school', 'skills' => 'Reading support, patience, Twi and English',
         'message' => 'I have tutored at a church Saturday school for two years and would love to help children read.'],
        ['id' => 2, 'name' => 'Kwame Boateng', 'location' => 'Accra, Ghana', 'applied' => '3 days ago', 'status' => 'new',
         'email' => 'kwame.boateng@example.com', 'phone' => '+233 20 555 0182', 'availability' => 'Weekends during the semester break',
         'experience' => 'Final-year education student at the University of Ghana', 'skills' => 'Teaching, storytelling, English',
         'message' => 'I am a final-year education student and can travel to Kumasi every weekend during the semester break.'],
        ['id' => 3, 'name' => 'Esi Owusu', 'location' => 'Kumasi, Ghana', 'applied' => '5 days ago', 'status' => 'seen',
         'email' => 'esi.owusu@example.com', 'phone' => '+233 24 998 7741', 'availability' => 'Most Saturdays',
         'experience' => 'Retired primary school teacher with thirty years of experience', 'skills' => 'Classroom management, phonics, Twi and English',
         'message' => 'I taught primary school for thirty years and miss working with children. I am free most Saturdays.'],
        ['id' => 4, 'name' => 'Yaw Asante', 'location' => 'Obuasi, Ghana', 'applied' => '1 week ago', 'status' => 'accepted',
         'email' => 'yaw.asante@example.com', 'phone' => '+233 27 310 4456', 'availability' => 'Saturdays, can travel from Obuasi',
         'experience' => 'Volunteered with a community reading club for one year', 'skills' => 'Reading aloud, organising activities',
         'message' => 'I volunteered with a reading club in my community and would be happy to bring storybooks to share.'],
        ['id' => 5, 'name' => 'Abena Frimpong', 'location' => 'Kumasi, Ghana', 'applied' => '1 week ago', 'status' => 'seen',
         'email' => 'abena.frimpong@example.com', 'phone' => '+233 50 221 9083', 'availability' => 'Saturdays',
         'experience' => 'Teaching assistant at a junior high school', 'skills' => 'Maths and English support, first aid',
         'message' => 'I work as a teaching assistant during the week and would like to give something back on Saturdays.'],
        ['id' => 6, 'name' => 'Kofi Adjei', 'location' => 'Tema, Ghana', 'applied' => '2 weeks ago', 'status' => 'rejected',
         'email' => 'kofi.adjei@example.com', 'phone' => '+233 55 432 0019', 'availability' => 'Alternate Saturdays',
         'experience' => 'Youth mentor at a local football academy', 'skills' => 'Mentoring, sports, Ga and English',
         'message' => 'I mentor teenagers at a football academy and would like to work with younger children too.'],
    ];*/
}

// Pick one applicant out of a list by id. If no id is given, return the first one.
function pick_applicant($applicants, $id) // add database
{
    foreach ($applicants as $applicant) {
        if ($applicant['id'] === (int) $id) {
            return $applicant;
        }
    }
    return $applicants[0] ?? null;
}

// The small word shown after "Applied 2 days ago". Seen applicants show nothing.
function status_word($status) // add database?
{
    $words = ['new' => 'New', 'accepted' => 'Accepted', 'rejected' => 'Rejected'];
    return $words[$status] ?? '';
}
