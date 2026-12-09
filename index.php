<?php
session_start();
require_once 'database.php';

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $email = $_POST["email"];
    $password = $_POST["password"];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if($user != null){
        if(password_verify($password, $user["password"])){
<<<<<<< HEAD
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['user_id'];
            $_SESSION['role']    = (int)$user['role'];

            if($_SESSION['role'] === 1){
                header("Location: ngo/index.php");
                exit();
            } else {
                header("Location: volunteer_dashboard.php");
                exit();
            }
=======
            // Remember who is logged in, so every other page knows.
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['user_id'];
            $_SESSION['role'] = (int)$user['role'];   // ngo/includes/init.php checks this

            if($user["role"] == 0){
                header("Location: volunteer_dashboard.php");
                exit();
            }
            else if($user["role"] == 1){
                header("Location: ngo/index.php");   // the NGO dashboard
                exit();
            }
>>>>>>> 5ccafe7bdcd5e7a0ffb0939e76f2211dcb39d7ea
        }
        $error = "Invalid email or password.";
    }
    else{
        $error = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Log in - Msaada</title>
        <link rel="stylesheet" href="css/style.css">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@600&family=Nunito:wght@400;500;700&display=swap" rel="stylesheet">
        <style>
            /* Centre the form on the page */
            .pagemain { display: flex; justify-content: center; }
            .formbox  { max-width: 440px; width: 100%; }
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
                        <h1 class="pagetitle">Log in</h1>
                    </div>

                    <?php if(isset($error)): ?>
                        <p style="color: red; margin-bottom: 1rem;"><?php echo $error; ?></p>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="formgroup">
                            <label class="formlabel" for="email">Email</label>
                            <input class="formfield" type="email" id="email" name="email" required>
                        </div>
                        <div class="formgroup">
                            <label class="formlabel" for="password">Password</label>
                            <input class="formfield" type="password" id="password" name="password" required>
                        </div>
                        <div class="formbuttons">
                            <button class="btn" type="submit">Log in</button>
                        </div>
                    </form>

                    <p style="margin-top: 1.5rem; color: #595959;">
                        No account yet? <a href="register.php">Sign up as a volunteer</a><br>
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
