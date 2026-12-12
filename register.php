<?php
// register.php - volunteer sign-up. NGOs register on ngo/signup.php.
require_once 'database.php';

$first_name = '';
$last_name  = '';
$email      = '';
$phone      = '';

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $first_name = trim($_POST["first_name"] ?? '');
    $last_name  = trim($_POST["last_name"] ?? '');
    $email      = trim($_POST["email"] ?? '');
    $phone      = trim($_POST["phone"] ?? '');
    $password   = $_POST["password"] ?? '';

    if($first_name === '' || $last_name === '' || $email === '' || $phone === '' || $password === ''){
        $error = "Please fill in all fields.";
    }
    else if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $error = "Please enter a valid email address.";
    }
    else if(strlen($phone) > 15){
        $error = "Phone number must be 15 characters or fewer.";
    }
    else if(strlen($password) < 8){
        $error = "Password must contain at least 8 characters.";
    }
    else{
        $stmt = $conn->prepare("SELECT user_id FROM Users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();

        if($existing != null){
            $error = "An account with that email already exists.";
        }
        else{
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $role = 0;

            // Both rows are saved, or neither is.
            $conn->begin_transaction();
            try{
                $stmt = $conn->prepare("INSERT INTO Users(email, password, role) VALUES (?, ?, ?)");
                $stmt->bind_param("ssi", $email, $hashed_password, $role);
                $stmt->execute();

                $user_id = $conn->insert_id;

                // Volunteer_Profiles.id is the same number as Users.user_id
                $stmt = $conn->prepare("INSERT INTO Volunteer_Profiles(id, first_name, last_name, email, phone) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("issss", $user_id, $first_name, $last_name, $email, $phone);
                $stmt->execute();

                $conn->commit();
                header("Location: index.php");
                exit();
            }
            catch(Exception $e){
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
        <title>Sign up – Msaada</title>
        <link rel="stylesheet" href="css/style.css">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@600&family=Nunito:wght@400;500;700&display=swap" rel="stylesheet">
        <style>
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
                        <h1 class="pagetitle">Volunteer sign up</h1>
                    </div>

                    <?php if(isset($error)): ?>
                        <p style="color: red; margin-bottom: 1rem;"><?php echo h($error); ?></p>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="formrow">
                            <div class="formgroup">
                                <label class="formlabel" for="first_name">First name</label>
                                <input class="formfield" type="text" id="first_name" name="first_name" maxlength="100" value="<?php echo h($first_name); ?>" required>
                            </div>
                            <div class="formgroup">
                                <label class="formlabel" for="last_name">Last name</label>
                                <input class="formfield" type="text" id="last_name" name="last_name" maxlength="100" value="<?php echo h($last_name); ?>" required>
                            </div>
                        </div>
                        <div class="formgroup">
                            <label class="formlabel" for="email">Email</label>
                            <input class="formfield" type="email" id="email" name="email" maxlength="50" value="<?php echo h($email); ?>" required>
                        </div>
                        <div class="formgroup">
                            <label class="formlabel" for="phone">Phone</label>
                            <input class="formfield" type="tel" id="phone" name="phone" maxlength="15" value="<?php echo h($phone); ?>" required>
                        </div>
                        <div class="formgroup">
                            <label class="formlabel" for="password">Password</label>
                            <input class="formfield" type="password" id="password" name="password" minlength="8" required>
                        </div>
                        <div class="formbuttons">
                            <button class="btn" type="submit">Create account</button>
                        </div>
                    </form>

                    <p style="margin-top: 1.5rem; color: #595959;">
                        Registering an organisation? <a href="ngo/signup.php">Sign up as an NGO</a>
                    </p>
                    <p style="margin-top: 0.5rem; color: #595959;">
                        Already have an account? <a href="index.php">Log in</a>
                    </p>

                </div>
            </main>

            <footer class="footer">
                <span>Msaada &copy; 2025</span>
            </footer>

        </div>
    </body>
</html>
