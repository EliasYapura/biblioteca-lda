<?php
// Solo para generar hashes, borrarlo después
$password = "tupassword";
echo password_hash($password, PASSWORD_DEFAULT);
?>