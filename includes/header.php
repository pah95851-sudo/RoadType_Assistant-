<?php
if(session_status() == PHP_SESSION_NONE){
    include "config/session.php";
}
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
        <meta http-equiv="Pragma" content="no-cache">
        <meta http-equiv="Expires" content="0">
        <title>Smart Road Type Assistant</title>

        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
        <link rel="stylesheet" href="assets/css/style.css?v=<?php echo time(); ?>">
        <link rel="stylesheet" href="assets/css/chatbot.css?v=<?php echo time(); ?>">

        <style>
            body {
                background: #f4f6f9;
            }
            .navbar-brand {
                font-weight: bold;
            }
            .card {
                border-radius: 15px;
            }
            .btn {
                border-radius: 8px;
            }
        </style>
    </head>
    <body>