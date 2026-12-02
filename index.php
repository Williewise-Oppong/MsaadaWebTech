<?php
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
            header("Location: volunteer_dashboard.php");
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