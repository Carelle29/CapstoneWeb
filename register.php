<?php
session_start();

if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: home.php");
    exit;
}

require_once "connection.php";

$first_name = $last_name = $email = $password = $confirm_password = $phone = $address = "";
$first_name_err = $last_name_err = $email_err = $password_err = $confirm_password_err = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate first name
    if (empty(trim($_POST["first_name"]))) {
        $first_name_err = "Please enter your first name.";
    } elseif (!preg_match("/^[a-zA-Z ]*$/", trim($_POST["first_name"]))) {
        $first_name_err = "First name can only contain letters and spaces.";
    } else {
        $first_name = trim($_POST["first_name"]);
    }

    // Validate last name
    if (empty(trim($_POST["last_name"]))) {
        $last_name_err = "Please enter your last name.";
    } elseif (!preg_match("/^[a-zA-Z ]*$/", trim($_POST["last_name"]))) {
        $last_name_err = "Last name can only contain letters and spaces.";
    } else {
        $last_name = trim($_POST["last_name"]);
    }

    // Validate email
    if (empty(trim($_POST["email"]))) {
        $email_err = "Please enter an email.";
    } elseif (!filter_var(trim($_POST["email"]), FILTER_VALIDATE_EMAIL)) {
        $email_err = "Please enter a valid email address.";
    } else {
        $sql = "SELECT id FROM users WHERE email = :email";
        if ($stmt = $pdo->prepare($sql)) {
            $stmt->bindParam(":email", $param_email, PDO::PARAM_STR);
            $param_email = trim($_POST["email"]);
            if ($stmt->execute()) {
                if ($stmt->rowCount() > 0) {
                    $email_err = "This email is already registered.";
                } else {
                    $email = trim($_POST["email"]);
                }
            } else {
                echo "Oops! Something went wrong. Please try again later.";
            }
            unset($stmt);
        }
    }

    // Validate password
    if (empty(trim($_POST["password"]))) {
        $password_err = "Please enter a password.";
    } elseif (strlen(trim($_POST["password"])) < 6) {
        $password_err = "Password must have at least 6 characters.";
    } else {
        $password = trim($_POST["password"]);
    }

    // Validate confirm password
    if (empty(trim($_POST["confirm_password"]))) {
        $confirm_password_err = "Please confirm password.";
    } else {
        $confirm_password = trim($_POST["confirm_password"]);
        if (empty($password_err) && ($password != $confirm_password)) {
            $confirm_password_err = "Password did not match.";
        }
    }

    // Optional fields
    $phone = trim($_POST["phone"]);
    $address = trim($_POST["address"]);

    // Check input errors before inserting in database
    if (empty($first_name_err) && empty($last_name_err) && empty($email_err) && empty($password_err) && empty($confirm_password_err)) {
        $sql = "INSERT INTO users (email, password, full_name, phone, address, role) VALUES (:email, :password, :full_name, :phone, :address, 'client')";
        
        if ($stmt = $pdo->prepare($sql)) {
            $stmt->bindParam(":email", $param_email);
            $stmt->bindParam(":password", $param_password);
            $stmt->bindParam(":full_name", $param_full_name);
            $stmt->bindParam(":phone", $param_phone);
            $stmt->bindParam(":address", $param_address);

            $param_email = $email;
            $param_password = password_hash($password, PASSWORD_DEFAULT);
            $param_full_name = $first_name . ' ' . $last_name;
            $param_phone = $phone;
            $param_address = $address;

            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Registration successful! Please login.";
                header("location: login.php");
                exit();
            } else {
                echo "Something went wrong. Please try again later.";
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
    <title>Create Account - ClearTrack</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background: url('assets/images/building-bg.jpg') no-repeat center center fixed;
            background-size: cover;
        }
        .container {
            display: flex;
            height: 100vh;
            width: 100%;
        }
        .left {
            flex: 1;
            display: flex;
            align-items: center;
            padding-left: 120px;
        }
        .left h1 {
            color: white;
            font-size: 72px;
            font-weight: 700;
            line-height: 1.1;
            text-shadow: 2px 2px 15px rgba(0,0,0,0.6),
                        4px 4px 20px rgba(0,0,0,0.4),
                        6px 6px 25px rgba(0,0,0,0.3),
                        8px 8px 30px rgba(0,0,0,0.2);
        }
        .right {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            backdrop-filter: blur(20px);
            background-color: rgba(255,255,255,0.5);
            padding: 40px;
            border-radius: 16px;
            margin-right: 80px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            max-width: 500px;
        }
        form {
            width: 100%;
            max-width: 500px;
            padding-top: 40px;
        }
        .input-group {
            display: flex;
            gap: 12px;
            margin-bottom: 8px;
        }
        .input-group > div {
            flex: 1;
        }
        .form-label {
            display: block;
            font-size: 14px;
            color: #1f2937;
            margin-bottom: 4px;
            font-weight: 500;
        }
        input[type="text"], 
        input[type="email"], 
        input[type="password"], 
        input[type="tel"],
        textarea {
            width: 100%;
            padding: 10px 16px;
            margin-bottom: 8px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            outline: none;
            background-color: white;
            transition: all 0.3s ease;
        }
        input[type="text"]:focus, 
        input[type="email"]:focus, 
        input[type="password"]:focus,
        input[type="tel"]:focus,
        textarea:focus {
            border-color: #00cc66;
            box-shadow: 0 0 0 2px rgba(0,204,102,0.1);
        }
        .show-password {
            position: relative;
            margin-bottom: 8px;
        }
        .toggle-password {
            position: absolute;
            right: 16px;
            top: 32px;
            transform: translateY(0);
            cursor: pointer;
            color: #666;
            background: none;
            border: none;
            padding: 0;
            font-size: 16px;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 2;
        }
        .toggle-password i {
            line-height: 1;
        }
        .toggle-password:hover {
            color: #333;
        }
        .terms {
            font-size: 13px;
            margin: 8px 0 12px;
            color: #666;
        }
        .terms a {
            color: #00cc66;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        .terms a:hover {
            color: #00b85c;
        }
        .btn-submit {
            width: auto;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            background-color: #00cc66;
            color: white;
            font-size: 15px;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.3s ease;
            float: right;
            margin-top: -8px;
        }
        .btn-submit:hover {
            background-color: #00b85c;
        }
        .back-btn {
            position: absolute;
            top: 20px;
            right: 30px;
            background-color: white;
            border: none;
            border-radius: 30px;
            padding: 8px 20px;
            font-weight: bold;
            cursor: pointer;
        }
        .error {
            color: #dc2626;
            font-size: 12px;
            margin-top: -12px;
            margin-bottom: 12px;
            background-color: #fee2e2;
            padding: 4px 12px;
            border-radius: 4px;
            border: 1px solid #fca5a5;
        }
        div:not(.input-group) > input[type="text"],
        div:not(.input-group) > input[type="email"],
        div:not(.input-group) > input[type="tel"] {
            margin-bottom: 8px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="left">
            <h1>Create<br>Account</h1>
        </div>
        <div class="right">
            <form method="post" action="">
                <button type="button" class="back-btn" onclick="window.location.href='index.php'">Back</button>

                <div class="input-group">
                    <div>
                        <label class="form-label" for="first_name">First Name</label>
                        <input type="text" name="first_name" id="first_name" placeholder="Enter your first name" value="<?= $first_name; ?>">
                        <?php if ($first_name_err) echo "<div class='error'>$first_name_err</div>"; ?>
                    </div>
                    <div>
                        <label class="form-label" for="last_name">Last Name</label>
                        <input type="text" name="last_name" id="last_name" placeholder="Enter your last name" value="<?= $last_name; ?>">
                        <?php if ($last_name_err) echo "<div class='error'>$last_name_err</div>"; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Phone Number </label>
                    <input type="tel" name="phone" class="form-control" value="<?php echo $phone; ?>" placeholder="Enter your phone number">
                </div>

                <div class="form-group">
                    <label class="form-label">Address </label>
                    <textarea name="address" class="form-control" rows="1" placeholder="Enter your address"><?php echo $address; ?></textarea>
                </div>

                <div>
                    <label class="form-label" for="email">Email</label>
                    <input type="email" name="email" id="email" placeholder="Enter your email address" value="<?= $email; ?>">
                    <?php if ($email_err) echo "<div class='error'>$email_err</div>"; ?>
                </div>

                <div class="show-password">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" name="password" id="password" placeholder="Enter your password">
                    <button type="button" class="toggle-password" onclick="togglePassword('password')">
                        <i class="far fa-eye" id="password-toggle-icon"></i>
                    </button>
                    <?php if ($password_err) echo "<div class='error'>$password_err</div>"; ?>
                </div>

                <div class="show-password">
                    <label class="form-label" for="confirm_password">Confirm Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm your password">
                    <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">
                        <i class="far fa-eye" id="confirm-password-toggle-icon"></i>
                    </button>
                    <?php if ($confirm_password_err) echo "<div class='error'>$confirm_password_err</div>"; ?>
                </div>

                <div class="terms">
                    <input type="checkbox" required id="terms"> 
                    <label for="terms">I accept the <a href="#">Terms</a> and <a href="#">Privacy Policy</a>.</label>
                </div>

                <button class="btn-submit" type="submit">Register</button>
                <div style="clear: both;"></div>
            </form>
        </div>
    </div>

    <script>
        function togglePassword(id) {
            const input = document.getElementById(id);
            const icon = document.getElementById(id + '-toggle-icon');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>
