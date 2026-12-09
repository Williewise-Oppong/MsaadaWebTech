<?php
require_once '../database.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $org_name = trim($_POST["org_name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $mission = trim($_POST["mission"]);
    $location = trim($_POST["location"]);
    $focus_area = trim($_POST["focus_area"]);
    $company_size = trim($_POST["company_size"]);

    if (
        empty($org_name) || empty($email) ||
        empty($password) || empty($mission) ||
        empty($location) || empty($focus_area) ||
        empty($company_size)
    ) {
        $error = "Please fill in all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";

    } elseif (strlen($password) < 8) {
        $error = "Password must contain at least 8 characters.";

    } else {

        $stmt = $conn->prepare(
            "SELECT user_id FROM Users WHERE email = ?"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows > 0) {

            $error = "An account with this email already exists.";

        } else {

            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $role = 1;

            $conn->begin_transaction();

            try {

                // Create NGO user account
                $stmt = $conn->prepare(
                    "INSERT INTO Users (email, password, role)
                     VALUES (?, ?, ?)"
                );

                $stmt->bind_param(
                    "ssi",
                    $email,
                    $hashed_password,
                    $role
                );

                $stmt->execute();

                $user_id = $conn->insert_id;

                // Create NGO profile
                $stmt = $conn->prepare(
                    "INSERT INTO NGO_Profiles
                    (user_id, org_name, mission, location, focus_area, company_size)
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "isssss",
                    $user_id,
                    $org_name,
                    $mission,
                    $location,
                    $focus_area,
                    $company_size
                );

                $stmt->execute();

                $conn->commit();

                header("Location: ../index.php");
                exit();

            } catch (Exception $e) {

                $conn->rollback();

                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>NGO Sign Up - Msaada</title>

    <link rel="stylesheet" href="../css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@600&family=Nunito:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        /* Same centred form as the log in and volunteer sign-up pages */
        .pagemain { display: flex; justify-content: center; }
        .formbox  { max-width: 440px; width: 100%; }
    </style>

</head>

<body>

<div class="page">

    <header class="header">
        <a class="logo" href="../index.php">Msaada</a>
    </header>

    <main class="pagemain">

        <div class="formbox">

            <div class="pagehead">
                <h1 class="pagetitle">Register Your NGO</h1>
                <p>Join Msaada and connect with volunteers.</p>
            </div>

            <?php if (!empty($error)): ?>
                <p style="color: red; margin-bottom: 1rem;">
                    <?php echo htmlspecialchars($error); ?>
                </p>
            <?php endif; ?>

            <form method="POST">

                <div class="formgroup">
                    <label class="formlabel">Organisation Name</label>
                    <input class="formfield"
                           type="text"
                           name="org_name"
                           required>
                </div>

                <div class="formgroup">
                    <label class="formlabel">Email Address</label>
                    <input class="formfield"
                           type="email"
                           name="email"
                           required>
                </div>

                <div class="formgroup">
                    <label class="formlabel">Password</label>
                    <input class="formfield"
                           type="password"
                           name="password"
                           minlength="8"
                           required>
                </div>

                <div class="formgroup">
                    <label class="formlabel">Organisation Mission</label>
                    <textarea class="formfield"
                              name="mission"
                              rows="4"
                              required></textarea>
                </div>

                <div class="formgroup">
                    <label class="formlabel">Location</label>
                    <input class="formfield"
                           type="text"
                           name="location"
                           required>
                </div>

                <div class="formgroup">
                    <label class="formlabel">Focus Area</label>
                    <select class="formfield formselect"
                            name="focus_area"
                            required>

                        <option value="">Select focus area</option>
                        <option value="Education">Education</option>
                        <option value="Health">Healthcare</option>
                        <option value="Environment">Environment</option>
                        <option value="Poverty Alleviation">Poverty Alleviation</option>
                        <option value="Human Rights">Human Rights</option>
                        <option value="Community">Community Development</option>
                        <option value="Other">Other</option>

                    </select>
                </div>

                <div class="formgroup">
                    <label class="formlabel">Organisation Size</label>
                    <select class="formfield formselect"
                            name="company_size"
                            required>

                        <option value="">Select organisation size</option>
                        <option value="1-10">1-10 employees</option>
                        <option value="11-50">11-50 employees</option>
                        <option value="51-200">51-200 employees</option>
                        <option value="200+">200+ employees</option>

                    </select>
                </div>

                <div class="formbuttons">
                    <button class="btn" type="submit">
                        Register NGO
                    </button>
                </div>

            </form>

            <p style="margin-top: 1.5rem; color: #595959;">
                Already registered? <a href="../index.php">Log in</a><br>
                Want to volunteer instead? <a href="../register.php">Sign up as a volunteer</a>
            </p>

        </div>

    </main>

    <footer class="footer">
        <span>Msaada &copy; 2025</span>
    </footer>

</div>

</body>
</html>