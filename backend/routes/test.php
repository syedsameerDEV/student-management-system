<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "Test endpoint working!";
$myObj->name = "John";
$myObj->age = 30;
$myObj->city = "New York";

$myJSON = json_encode($myObj);

echo $myJSON;
?>