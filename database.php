<?php
$conn = new mysqli("localhost","root","","msaada");
if($conn->connect_error != null){
die($conn->connect_error);
}
?>