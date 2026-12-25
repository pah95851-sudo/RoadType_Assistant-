<?php

include "config/session.php";

$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : "Guest";

?>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">

    <div class="container">
        <a class="navbar-brand" href="dashboard.php">
            <i class="fas fa-road">
                Smart Road Assistant
            </i>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">
                        <i class="fas fa-home">
                        </i>
                         dashboard
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="map.php">
                        <i class="fas fa-map-marked-alt"></i>
                        Live Map
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="chatbot.php">
                        <i class="fas fa-robot text-warning"></i>
                        AI Assistant
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="trip_history.php">
                        <i class="fas fa-route"></i>
                        Trip History
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="profile.php">
                        <i class="fas fa-user"></i>
                        Profile
                    </a>
                </li>

            </ul>

            <ul class="navbar-nav">
                <li class="nav-item">
                    <span class="navbar-text me-3">
                        <i class="fas fa-user-circle"></i>
                        <?php echo htmlspecialchars($user_name); ?>
                    </span>
                </li>

                <li class="nav-item">
                    <a class="btn btn-danger btn-sm" href="logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>