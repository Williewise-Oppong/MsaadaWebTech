<?php
require_once 'database.php';

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $email = $_POST["email"];
    $password = $_POST["password"];
    $role = (int)$_POST["role"];
    $first_name = $_POST["first_name"];
    $last_name = $_POST["last_name"];

    $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
    $stmt->bind_param("s",$email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if($user == null){
        if($role == 0){
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users(email,password,role) VALUES (?,?,?)");
            $stmt->bind_param("ssi",$email,$hashed_password,$role);
            $stmt->execute();
            
            $user_id = $conn->insert_id;
            
            $stmt = $conn->prepare("INSERT INTO volunteer_profiles(user_id,first_name,last_name) VALUES (?,?,?)");
            $stmt->bind_param("iss",$user_id,$first_name,$last_name);
            $stmt->execute();

            header("Location: index.php");
            exit();
        }
    }
    else{
        echo"Email already exists";
    }
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Msaada</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <h1>SIGN UP</h1>
    <form method="post">
    <label>Email: </label>
    <input type="text" name="email"><br>
    <label>Password: </label>
    <input type="password" name="password"><br>
    <select name="role">
        <option value="0">volunteer</option>
        <option value="1">NGO</option>
    </select><br>
    <label>First Name: </label>
    <input type="text" name="first_name"><br>
    <label>Last Name: </label>
    <input type="text" name="last_name"><br>
    <input type="submit" value="Signup">
    </form>
    <a href="index.php">Already have an account? Login</a>

</body>
</html>