<?php 
session_start();

require_once "config/database.php";

if(isset($_SESSION['user_id'])){
    header("Location: dashboard.php");
    exit();
}

$message = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $password = trim($_POST["password"]);
    $confirm_password = trim($_POST["confirm_password"]);

    // Validation
    if(empty($name) || empty($email) || empty($phone) || empty($password) || empty($confirm_password)){
        $message = "<div class='alert alert-danger'>
                        All Fields are Required.
                    </div>";
    }
    elseif($password != $confirm_password){
        $message = "<div class='alert alert-danger'>
                        Passwords do not Match.
                    </div>";
    }
    else{
        // Check Email
        $check = $conn->prepare("SELECT id FROM users WHERE email=?");
        $check->bind_param("s",$email);
        $check->execute();
        $result = $check->get_result();

        if($result->num_rows > 0){
            $message = "<div class='alert alert-warning'>
                            Emaail alreay exists.
                        </div>";
        }
        else{
            $hashPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("INSERT INTO users(name,email,phone,password)VALUES(?,?,?,?)");

            $stmt->bind_param("ssss",$name,$email,$phone,$hashPassword);

            if($stmt->Execute()){
                $_SESSION["success"] = "Registration Successful. Please Login.";

                header("Location: login.php");
                exit();
            }
            else{
                $message = "<div class='alert alert-danger'>
                                Registration Failed.
                            </div>";
            }
            $stmt->close();
        }

        $check->close();

    }
}

include "includes/header.php"
?>

<div class="container">
    <div class="register-box">
        <h2>Create Account</h2>

        <?php echo $message; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label">
                    Full Name
                </label>
                <input type="text" name="name" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">
                    Email
                </label>
                <input type="email" name="email" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">
                    Mobile Number
                </label>
                <input type="text" name="phone" class="form-control" maxlength="10" required>
            </div>

            <div class="mb-3">
                <label class="form-label">
                    Password
                </label>
                <input type="password" name="password" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">
                    Confirm Password
                </label>
                <input type="password" name="confirm_password" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-success w-100">
                Register
            </button>
        </form>
        <hr>

        <p class="text-center">
            Already have an Account?

            <a href="login.php">
                login
            </a>
        </p>
    </div>
</div>

<?php include "includes/footer.php"; ?>