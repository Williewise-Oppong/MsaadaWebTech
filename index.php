<?php
session_start();
require_once 'database.php';
if($_SERVER["REQUEST_METHOD"] == "POST"){
    $email = $_POST["email"];
    $password = $_POST["password"];
    
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s",$email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if($user != null){
        if(password_verify($password,$user["password"])){
            // Remember who is logged in, so every other page knows.
            session_regenerate_id(true);
            $_SESSION["user_id"] = (int)$user["user_id"];
            $_SESSION["role"] = (int)$user["role"];

            // role 1 = NGO, role 0 = volunteer
            if($_SESSION["role"] === 1){
                //header("Location: ngo/index.php");
            } else {
                //header("Location: volunteer_dashboard.php");
            }
            exit();
        }
        echo"Invalid email or password";
    }
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Msaada</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <h1>LOGIN</h1>
    <form method="post">
    <label>Email: </label>
    <input type="text" name="email"><br>
    <label>Password: </label>
    <input type="password" name="password"><br>
    <input type="submit" value="Login">
    </form>
    <a href="register.php">Don't have an account? Sign up</a>
</body>
</html>