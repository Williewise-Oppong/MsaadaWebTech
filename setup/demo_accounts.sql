-- setup/demo_accounts.sql
-- @author King Kwabenna
--
-- Two accounts that anybody can use to try Msaada, as the project guide asks for the demo website:
--
--     Volunteer   demo.volunteer@msaada.test   password: MsaadaDemo26
--     NGO         demo.ngo@msaada.test         password: MsaadaDemo26
--
-- Plus one admin for the markers (section 5). It is NOT shown on the site.
-- Give its log in to the teaching staff privately:
--     Admin       demo.admin@msaada.test       password: MsaadaAdmin26
--
-- HOW TO USE IT
--   1. Import the team database first.
--   2. Select the msaada database in phpMyAdmin, open the Import tab and choose this file.
--      (Or, in a terminal:  mysql -u root msaada < setup/demo_accounts.sql)
--   3. To show the accounts on the log in page and the About page, set 'show_demo_accounts' => true
--      in config.local.php (see config.sample.php). Leave it out on a site that is not a demo.
--
-- WHAT IT ADDS
--   * the two log ins above, with a profile each (the passwords are stored as bcrypt hashes, the
--     same way the sign up pages store them, so they are not readable in the table)
--   * two skills for the volunteer
--   * two open opportunities for the demo NGO
--   * one pending application from the demo volunteer, so the demo NGO has someone to accept
--
-- RUNNING IT AGAIN IS SAFE. Anything that already exists is left alone, nothing is duplicated, and the
-- demo application goes back to "pending" (handy before showing the accept step to the class).
--
-- It never touches the other accounts in the database.

-- 1. The two log ins (role 1 = NGO, role 0 = volunteer) ---------------------------------------------

INSERT INTO Users (email, password, role)
SELECT 'demo.ngo@msaada.test', '$2y$10$MxuHDyXnuODcBLRENewxPOR/yFMSJegMHfGsBmNEd8BVKvhlgXEGa', 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM Users WHERE email = 'demo.ngo@msaada.test');

INSERT INTO Users (email, password, role)
SELECT 'demo.volunteer@msaada.test', '$2y$10$MxuHDyXnuODcBLRENewxPOR/yFMSJegMHfGsBmNEd8BVKvhlgXEGa', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM Users WHERE email = 'demo.volunteer@msaada.test');

-- The ids the database gave them (they depend on how many users were there before).
SET @demo_ngo       = (SELECT user_id FROM Users WHERE email = 'demo.ngo@msaada.test');
SET @demo_volunteer = (SELECT user_id FROM Users WHERE email = 'demo.volunteer@msaada.test');

-- 2. Their profiles ---------------------------------------------------------------------------------

INSERT INTO NGO_Profiles (user_id, org_name, mission, location, focus_area, company_size)
SELECT @demo_ngo, 'Msaada Demo Foundation',
       'A practice organisation. Log in as this NGO to post opportunities and answer applications.',
       'Accra', 'Education', '11-50 employees'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM NGO_Profiles WHERE user_id = @demo_ngo);

INSERT INTO Volunteer_Profiles (id, first_name, last_name, bio, location, email, phone)
SELECT @demo_volunteer, 'Demo', 'Volunteer',
       'A practice account. Log in as this volunteer to search opportunities and apply.',
       'Accra', 'demo.volunteer@msaada.test', '0241234567'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM Volunteer_Profiles WHERE id = @demo_volunteer);

INSERT INTO Volunteer_Skills (user_id, skill)
SELECT @demo_volunteer, s.skill
FROM (SELECT 'Tutoring' AS skill UNION ALL SELECT 'Event planning') AS s
WHERE NOT EXISTS (SELECT 1 FROM Volunteer_Skills v WHERE v.user_id = @demo_volunteer AND v.skill = s.skill);

-- 3. Two open opportunities for the demo NGO --------------------------------------------------------
-- Each opportunity is stored in two tables, exactly like the NGO side does it when an NGO posts one:
-- Opportunities (the short version used in lists) and opportunities_dets (the full details).
-- The deadlines are worked out from today, so they are always in the future when the file is imported.

INSERT INTO Opportunities (ngo_id, title, description, location, deadline, status, applicants, new, posted, commitment)
SELECT @demo_ngo, 'Weekend Reading Buddy',
       'Read with a child for an hour at our Saturday library club.',
       'Accra', CURDATE() + INTERVAL 90 DAY, 'open', 0, 0, CURDATE(), 'Weekends'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM Opportunities WHERE ngo_id = @demo_ngo AND title = 'Weekend Reading Buddy');

INSERT INTO Opportunities (ngo_id, title, description, location, deadline, status, applicants, new, posted, commitment)
SELECT @demo_ngo, 'Community Garden Helper',
       'Help us plant, water and harvest vegetables at a community garden.',
       'Accra', CURDATE() + INTERVAL 120 DAY, 'open', 0, 0, CURDATE(), 'Part-time'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM Opportunities WHERE ngo_id = @demo_ngo AND title = 'Community Garden Helper');

INSERT INTO opportunities_dets (id, venue, hours, needed, deadline, overview, duties, needs)
SELECT o.id, 'Demo Library, Osu, Accra', 'Saturdays, 10am to 12pm', 3, o.deadline, o.description,
       'Read aloud with a small group of children\nHelp children choose books\nTidy the reading corner',
       'Patience with children\nAvailable on Saturday mornings'
FROM Opportunities o
WHERE o.ngo_id = @demo_ngo AND o.title = 'Weekend Reading Buddy'
  AND NOT EXISTS (SELECT 1 FROM opportunities_dets d WHERE d.id = o.id);

INSERT INTO opportunities_dets (id, venue, hours, needed, deadline, overview, duties, needs)
SELECT o.id, 'Labone Community Garden, Accra', 'Two afternoons a week', 5, o.deadline, o.description,
       'Prepare the beds and plant seedlings\nWater and weed the plots\nHarvest and share the vegetables',
       'Comfortable working outdoors\nAble to lift light tools and watering cans'
FROM Opportunities o
WHERE o.ngo_id = @demo_ngo AND o.title = 'Community Garden Helper'
  AND NOT EXISTS (SELECT 1 FROM opportunities_dets d WHERE d.id = o.id);

INSERT INTO Opportunity_Skills (opportunity_id, skill)
SELECT o.id, 'Tutoring'
FROM Opportunities o
WHERE o.ngo_id = @demo_ngo AND o.title = 'Weekend Reading Buddy'
  AND NOT EXISTS (SELECT 1 FROM Opportunity_Skills s WHERE s.opportunity_id = o.id AND s.skill = 'Tutoring');

INSERT INTO Opportunity_Skills (opportunity_id, skill)
SELECT o.id, 'Gardening'
FROM Opportunities o
WHERE o.ngo_id = @demo_ngo AND o.title = 'Community Garden Helper'
  AND NOT EXISTS (SELECT 1 FROM Opportunity_Skills s WHERE s.opportunity_id = o.id AND s.skill = 'Gardening');

-- 4. One application, waiting for the demo NGO to answer -------------------------------------------

INSERT INTO Applications (opportunity_id, volunteer_id, message, status, experience, phone, availability)
SELECT o.id, @demo_volunteer,
       'Hello! I would love to help with the reading club.',
       'pending',
       'I read with my younger cousins every week.',
       '0241234567',
       'Saturday mornings'
FROM Opportunities o
WHERE o.ngo_id = @demo_ngo AND o.title = 'Weekend Reading Buddy'
  AND NOT EXISTS (SELECT 1 FROM Applications a WHERE a.opportunity_id = o.id AND a.volunteer_id = @demo_volunteer);

-- Put the demo application back to "pending", so the accept / decline step can be shown again.
UPDATE Applications
SET status = 'pending'
WHERE volunteer_id = @demo_volunteer
  AND opportunity_id IN (SELECT id FROM Opportunities WHERE ngo_id = @demo_ngo AND title = 'Weekend Reading Buddy');

-- 5. A demo admin for the markers (not shown on the site) ------------------------------------------
-- @author Ewurakua Amoah

INSERT INTO Users (email, password, role, status, created_at)
SELECT 'demo.admin@msaada.test', '$2y$10$sxjJ6xNiYEZTHiSAy.qi..7NrA0izjMTgx6ti7ZApuT5vRAtpUF1C', 2, 'allowed', NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM Users WHERE email = 'demo.admin@msaada.test');
