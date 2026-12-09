<?php
require_once 'database.php';

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $email      = $_POST["email"];
    $password   = $_POST["password"];
    $role       = 0;   // this page only ever creates volunteers (NGOs sign up at ngo/signup.php)
    $first_name = $_POST["first_name"];
    $last_name  = $_POST["last_name"];
    $phone      = trim($_POST["phone"] ?? "");

    $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if($user == null){
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users(email, password, role) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $email, $hashed_password, $role);
        $stmt->execute();

        $user_id = $conn->insert_id;

        $stmt = $conn->prepare("INSERT INTO volunteer_profiles(id, first_name, last_name, email, phone) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $user_id, $first_name, $last_name, $email, $phone);
        $stmt->execute();

        header("Location: index.php");
        exit();
    }
    else{
        $error = "An account with that email already exists.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Volunteer sign up – Msaada</title>
        <link rel="stylesheet" href="css/style.css">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@600&family=Nunito:wght@400;500;700&display=swap" rel="stylesheet">
        <style>
            .pagemain { display: flex; justify-content: center; }
            .formbox  { max-width: 440px; width: 100%; }
            /* Let first and last name sit side by side inside the narrower box */
            .formrow .formgroup { flex-basis: 150px; }
        </style>
    </head>
    <body>
        <div class="page">

            <header class="header">
                <a class="logo" href="index.php">Msaada</a>
            </header>

            <main class="pagemain">
                <div class="formbox">

                    <div class="pagehead">
                        <h1 class="pagetitle">Sign up as a volunteer</h1>
                    </div>

                    <?php if(isset($error)): ?>
                        <p style="color: red; margin-bottom: 1rem;"><?php echo $error; ?></p>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="formrow">
                            <div class="formgroup">
                                <label class="formlabel" for="first_name">First name</label>
                                <input class="formfield" type="text" id="first_name" name="first_name" required>
                            </div>
                            <div class="formgroup">
                                <label class="formlabel" for="last_name">Last name</label>
                                <input class="formfield" type="text" id="last_name" name="last_name" required>
                            </div>
                        </div>
                        <div class="formgroup">
                            <label class="formlabel" for="email">Email</label>
                            <input class="formfield" type="email" id="email" name="email" required>
                        </div>
                        <div class="formgroup">
                            <label class="formlabel" for="phone">Phone number</label>
                            <input class="formfield" type="tel" id="phone" name="phone" maxlength="15" placeholder="+233241234567" required>
                        </div>
                        <div class="formgroup">
                            <label class="formlabel" for="password">Password</label>
                            <input class="formfield" type="password" id="password" name="password" required>
                        </div>
                        <div class="formbuttons">
                            <button class="btn" type="submit">Create account</button>
                        </div>
                    </form>

                    <p style="margin-top: 1.5rem; color: #595959;">
                        Already have an account? <a href="index.php">Log in</a><br>
                        Running an NGO? <a href="ngo/signup.php">Sign up as an NGO</a>
                    </p>

                </div>
            </main>

            <footer class="footer">
                <span>Msaada &copy; 2025</span>
            </footer>

        </div>
    </body>
</html>
