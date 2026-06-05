<?php

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "housing_compass_db";

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die(json_encode([
        "status" => false,
        "message" => "Database connection failed"
    ]));
}
?>