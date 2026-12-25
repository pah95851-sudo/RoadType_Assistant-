<?php

require_once "config/session.php";
require_once "config/database.php";

// Check if trp ID is provided
if(!isset($_GET['id'])){
    header("Location: trip_history.php");
    exit();
}

$trip_id = intval(($_GET['id']));
$user_id = $_SESSION['user_id'];

//Delete only if the trip belongs to the logged-in user

$stmt = $conn->prepare("Delete FROM trips WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii",$trip_id,$user_id);

if($stmt->execute()){
    header("Location: trip_history.php?status=deleted");
}
else{
    header("Location: trip_history.php?status=error");
}

$stmt->close();
$conn->close();

exit();

?>