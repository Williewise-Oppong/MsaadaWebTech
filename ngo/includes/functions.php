<?php
// functions.php
// Small helpers and SAMPLE DATA.
// The sample functions return plain arrays. Replace their insides with
// database queries and keep the same array keys, and every page keeps working.

// Make text safe to print inside HTML. Use it on every value from the database.
function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// BACKEND: the name of the logged-in NGO.
function current_ngo_name()
{
    return 'Healthy Villages Ghana';
}

// BACKEND: all opportunities posted by this NGO.
// status is one of: open, paused, closed
function get_opportunities()// add database
{
    return [//structure, should just returfn an array from database
        ['id' => 1, 'title' => 'Community Health Outreach Volunteer', 'location' => 'Accra, Ghana', 'commitment' => 'Part-time',
         'posted' => '12 Nov 2026', 'status' => 'open', 'applicants' => 14, 'new' => 5],
        ['id' => 2, 'title' => 'Weekend Literacy Tutor', 'location' => 'Kumasi, Ghana', 'commitment' => 'Weekends',
         'posted' => '20 Nov 2026', 'status' => 'open', 'applicants' => 6, 'new' => 2],
        ['id' => 3, 'title' => 'Social Media Volunteer', 'location' => 'Remote', 'commitment' => '',
         'posted' => '2 Nov 2026', 'status' => 'paused', 'applicants' => 3, 'new' => 0],
        ['id' => 4, 'title' => 'Tree Planting Day Coordinator', 'location' => 'Takoradi, Ghana', 'commitment' => 'One-time',
         'posted' => '1 Oct 2026', 'status' => 'closed', 'applicants' => 21, 'new' => 0],
    ];
}

// BACKEND: one opportunity with its full details, or null if it does not exist.
function get_opportunity($id) // add database
{
    foreach (get_opportunities() as $opportunity) {
        if ($opportunity['id'] === (int) $id) { //structure, should just returfn an array from database
            // Extra detail fields (sample text, the same for every opportunity)
            $opportunity['venue']     = 'Kumasi Community School, Kumasi, Ghana';
            $opportunity['hours']     = 'Weekends, 9am to 12pm';
            $opportunity['needed']    = 5;
            $opportunity['deadline']  = '30 December 2026';
            $opportunity['overview']  = 'We are looking for patient, friendly volunteers to support primary school children with reading and writing every Saturday morning.';
            $opportunity['duties']    = ['Read aloud with children and listen to them read', 'Help with spelling and handwriting', 'Keep the group calm, kind and encouraging'];
            $opportunity['needs']     = ['Patient and good with children', 'Able to commit to at least four Saturdays'];
            return $opportunity;
        }
    }
    return null;
}

// BACKEND: everyone who applied to one opportunity, newest first.
// status is one of: new, seen, accepted, rejected
function get_applicants($opportunity_id) // add database
{
    return [ //structure, should just returfn an array from database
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
    ];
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
