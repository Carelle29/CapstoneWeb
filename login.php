<?php
session_start();

// Check if the user is already logged in
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    header("location: home.php");
    exit;
}

require_once "connection.php";

$email = $password = "";
$email_err = $password_err = $login_err = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    // Validate email
    if(empty(trim($_POST["email"]))){
        $email_err = "Please enter email.";
    } else{
        $email = trim($_POST["email"]);
    }
    
    // Validate password
    if(empty(trim($_POST["password"]))){
        $password_err = "Please enter your password.";
    } else{
        $password = trim($_POST["password"]);
    }
    
    // Verify reCAPTCHA
    if(empty($_POST['g-recaptcha-response'])) {
        $login_err = "Please complete the reCAPTCHA verification.";
    } else {
        // Using test keys from Google's reCAPTCHA documentation
        $secret_key = "6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe";
        $response = $_POST['g-recaptcha-response'];
        $verify = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret={$secret_key}&response={$response}");
        $captcha_success = json_decode($verify);
        
        if (!$captcha_success->success) {
            $login_err = "reCAPTCHA verification failed. Please try again.";
        }
    }
    
    // Validate credentials
    if(empty($email_err) && empty($password_err) && empty($login_err)){
        $sql = "SELECT id, email, password, role FROM users WHERE email = :email";
        
        if($stmt = $pdo->prepare($sql)){
            $stmt->bindParam(":email", $param_email, PDO::PARAM_STR);
            $param_email = trim($_POST["email"]);
            
            if($stmt->execute()){
                if($stmt->rowCount() == 1){
                    if($row = $stmt->fetch()){
                        $id = $row["id"];
                        $email = $row["email"];
                        $hashed_password = $row["password"];
                        $role = $row["role"];
                        if(password_verify($password, $hashed_password)){
                            session_start();
                            
                            $_SESSION["loggedin"] = true;
                            $_SESSION["id"] = $id;
                            $_SESSION["email"] = $email;
                            $_SESSION["role"] = $role;
                            
                            // Redirect user based on role
                            if($role === "admin"){
                                header("location: dashboard.php");
                            } else {
                                header("location: home.php");
                            }
                        } else{
                            $login_err = "Invalid email or password.";
                        }
                    }
                } else{
                    $login_err = "Invalid email or password.";
                }
            } else{
                echo "Oops! Something went wrong. Please try again later.";
            }

            unset($stmt);
        }
    }
    
    unset($pdo);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - ClearTrack</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    </head>
    <body class="min-h-screen overflow-hidden font-sans">
    <!-- Background container with image -->
    <div class="login-container relative w-full h-screen flex items-center px-20">
  <img src="assets/images/building-bg.jpg" 
       alt="Background" 
       class="absolute inset-0 w-full h-full object-cover -z-10" />
        <!-- Back button -->
        <a href="index.php" 
           class="absolute top-6 right-6 bg-white py-2 px-5 rounded-full text-gray-800 font-medium text-base hover:bg-gray-100 transition duration-300">
            Back
        </a>

        <!-- Left text -->
        <div class="text-white font-bold leading-tight max-w-[600px] mr-auto">
            <h1 class="text-5xl sm:text-6xl md:text-7xl leading-tight" style="text-shadow: 2px 2px 15px rgba(0,0,0,0.6),
                         4px 4px 20px rgba(0,0,0,0.4),
                         6px 6px 25px rgba(0,0,0,0.3),
                         8px 8px 30px rgba(0,0,0,0.2);">
                Beyond <span class="text-[#00cc66]">your</span><br>Imagination
            </h1>
        </div>

    
        <!-- Login Card -->
<div class="w-full max-w-[370px] bg-white/50 backdrop-blur-md p-8 rounded-2xl shadow-lg mr-16">
            <?php 
            if (!empty($login_err)) {
                echo '<div class="mb-6 p-3 rounded-lg bg-red-100 text-red-700 border border-red-300 text-sm">' . $login_err . '</div>';
            }
            ?>
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" class="space-y-5">
                <!-- Email -->
                <div>
                    <label class="block text-sm font-medium text-[#1f2937] mb-1">Email</label>
                    <input 
                        type="email" 
                        name="email" 
                        placeholder="Enter your email"
                        class="w-full px-4 py-2.5 rounded-md border border-gray-300 bg-white text-sm placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-[#00cc66] <?php echo (!empty($email_err)) ? 'border-red-500' : ''; ?>" 
                        value="<?php echo $email; ?>"
                    >
                    <?php if (!empty($email_err)): ?>
                        <p class="mt-1 text-xs text-red-600"><?php echo $email_err; ?></p>
                    <?php endif; ?>
                </div>

                <!-- Password -->
                <div>
                    <label class="block text-sm font-medium text-[#1f2937] mb-1">Password</label>
                    <div class="relative">
                        <input 
                            type="password" 
                            name="password" 
                            id="password" 
                            placeholder="Enter your password"
                            class="w-full px-4 py-2.5 rounded-md border border-gray-300 bg-white text-sm placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-[#00cc66] <?php echo (!empty($password_err)) ? 'border-red-500' : ''; ?>"
                        >
                        <button type="button" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700" onclick="togglePassword()">
                            <i class="far fa-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                    <?php if (!empty($password_err)): ?>
                        <p class="mt-1 text-xs text-red-600"><?php echo $password_err; ?></p>
                    <?php endif; ?>
                </div>

                <!-- Forgot Password -->
                <div class="text-right">
                    <a href="forgot-password.php" class="text-sm text-gray-600 hover:text-[#00cc66] transition-colors">Forgot Password?</a>
                </div>

                <!-- reCAPTCHA -->
                <div class="mb-4">
                    <div class="g-recaptcha" data-sitekey="6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI"></div>
                </div>

                <!-- Login Button -->
                <button 
                    type="submit" 
                    class="w-full py-3 bg-[#00cc66] text-white rounded-md font-medium text-base hover:bg-[#00b85c] transition-colors"
                >
                    Login
                </button>

                <!-- Register Link -->
                <div class="text-center text-sm text-gray-600">
                    Don't have an account?
                    <a href="register.php" class="text-[#00cc66] font-medium hover:underline ml-1">Register</a>
                </div>
            </form>
        </div>
    </div>
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html> 