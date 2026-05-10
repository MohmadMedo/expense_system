<?php
session_start();
include "dbc.php";

if(isset($_SESSION['user_id'])){
    header("Location: dashboard.php");
    exit();
}

$form_error = "";
$name = "";
$email = "";

if(isset($_POST['register'])){
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if(empty($name) || empty($email) || empty($password)){
        $form_error = "Please fill in all fields.";
    } else {
        $check_sql = "SELECT * FROM users WHERE email='$email' LIMIT 1";
        $check_result = mysqli_query($conn, $check_sql);

        if($check_result && mysqli_num_rows($check_result) > 0){
            $form_error = "This email is already registered.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO users (name, email, password)
                    VALUES ('$name', '$email', '$hash')";

            if(mysqli_query($conn, $sql)){
                $_SESSION['success_message'] = "Account created successfully. You can login now.";
                header("Location: login.php");
                exit();
            } else {
                $form_error = "Something went wrong. Please try again.";
            }
        }
    }
}
?>

<?php $body_class = "auth-body"; ?>
<?php include "header.php"; ?>

<div class="auth-page">
    <div class="auth-card animate-zoom delay-1">

        <div class="form-header" style="text-align: center;">
            <h1 class="form-title">Register</h1>
            <p class="form-subtitle">Create your account to start managing your expenses.</p>
        </div>

        <?php if(!empty($form_error)): ?>
            <div class="flash-message error animate-fade-up delay-2">
                <span class="flash-icon">✖</span>
                <span><?php echo htmlspecialchars($form_error); ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" style="margin-bottom: 0; box-shadow: none; border: none; padding: 0; background: transparent;">
            <div class="input-group">
                <label for="name">Full Name</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    placeholder="Enter your full name"
                    value="<?php echo htmlspecialchars($name); ?>"
                    required
                >
            </div>

            <div class="input-group">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    value="<?php echo htmlspecialchars($email); ?>"
                    required
                >
            </div>

            <div class="input-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    required
                >
            </div>

            <div class="form-actions" style="margin-top: 20px;">
                <button type="submit" name="register" style="width: 100%;">Create Account</button>
            </div>

            <p class="form-note" style="text-align: center; margin-top: 18px;">
                Already have an account?
                <a href="login.php" style="background: none; color: var(--primary); box-shadow: none; padding: 0; display: inline;">Login here</a>
            </p>
        </form>

    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const flashMessages = document.querySelectorAll(".flash-message");

    flashMessages.forEach(message => {
        setTimeout(() => {
            message.classList.add("flash-hide");

            setTimeout(() => {
                message.remove();
            }, 450);
        }, 3000);
    });
});
</script>

<?php include "footer.php"; ?>