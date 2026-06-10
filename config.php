<?php

define('DB_SERVER', 'sql208.infinityfree.com');
define('DB_USERNAME', 'if0_42148258');
define('DB_PASSWORD', '22001cs016');
define('DB_NAME', 'if0_42148258_attendance_db');

$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

if($conn === false){
    die("ERROR: Could not connect. " . mysqli_connect_error());
}
?>