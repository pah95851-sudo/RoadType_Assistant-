<?php 
require_once "config/session.php";
require_once "config/database.php";

if($_SERVER["REQUEST_METHOD"] != "POST"){
    exit("Invalid Request");
}

$user_id = $_SESSION["user_id"];

$start_location = trim($_POST["start_location"] ?? "");
$end_location = trim($_POST["end_location"] ?? "");
$distance = trim($_POST["distance"] ?? "");
$average_speed = trim($_POST["average_speed"] ?? "");
$road_type = trim($_POST["road_type"] ?? "");

if($start_location == "" || $end_location == ""){
    exit("Location data is missing...");
}

//Remove "km/h" if present

$average_speed = str_replace("km/h","",$average_speed);

$stmt = $conn->prepare("INSERT INTO trips(user_id,start_location,end_location,distance,average_speed,road_type)VALUES(?,?,?,?,?,?)");

$stmt->bind_param("issdds",$user_id,$start_location,$end_location,$distance,$average_speed,$road_type);

if($stmt->execute()){
    echo "Trip Saved Succeddfully.";
}
else{
    echo "Error: ". $stmt->error;
}

$stmt->close();
$conn->close();
?>