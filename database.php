<?php
$conn = new mysqli("localhost","root","","msaada");
if($conn->connect_error != null){
die($conn->connect_error);
}

// Make text safe to print inside HTML. Use it on every value from the database or the user.
function h($text){
        return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

?>