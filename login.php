<?php 
session_start();

require_once "config/database.php";

if(isset($_SESSION['user_id'])){
    header("Location: dashboard.php");
    exit();
}

$message = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    if(empty($email) || empty($password)){
        $message = "<div class='alert alert-danger'>
                        Please Enter Email and Password.
                    </div>";
    }   
    else{
        $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
        $stmt->bind_param("s",$email);
        $stmt->execute();

        $result = $stmt->get_result();

        if($result->num_rows == 1){
            $user = $result->fetch_assoc();

            if(password_verify($password, $user['password']) || $password == $user['password']){
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];

                header("Location: dashboard.php");
                exit();
            }
            else {
                $message = "<div class='alert alert-danger'>
                                Invalid Password.
                            </div>";
            }
        }
        else{
            $message = "<div class='alert alert-danger'>
                            User not Found.
                        </div>";
        }
        $stmt->close();
    }
}

include "includes/header.php";
?>

<div class="container">
    <div class="login-box">
        <h2>Login</h2>
        <?php echo $message; ?>

        <form method="post">
            <div class="mb-3">
                <label class="form-label">
                    Email
                </label>
                <input
                    type="email"
                    name="email"
                    class="form-control"
                    required>
            </div>

            <div class="mb-3">
                <label class="form-label">
                    Password
                </label>
                <input type="password" name="password" class="form-control"required>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                Login
            </button>
        </form>

        <hr>

        <p class="tet-center">
            Don't have an Account?

            <a href="register.php">
                Create Account
            </a>
        </p>
    </div>
</div>

<?php include "includes/footer.php"; ?>