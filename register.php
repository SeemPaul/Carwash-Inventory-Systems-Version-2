<?php
include 'config.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    if (empty($full_name) || empty($email) || empty($username) || empty($password) || empty($confirm_password)) {
        $error = "Please fill in all fields.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        $check = $conn->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        $check_result = $check->get_result();

        if ($check_result->num_rows > 0) {
            $error = "Username or email already exists.";
        } else {
            $role = "Staff";
            $status = "Pending";

            $stmt = $conn->prepare("
                INSERT INTO users (full_name, username, password, role, email, status)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt->bind_param("ssssss", $full_name, $username, $hashed_password, $role, $email, $status);

            if ($stmt->execute()) {
                $success = "Staff account registered successfully. Please wait for admin approval before logging in.";
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dodong Frankie | Staff Registration</title>
    <meta charset="UTF-8">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: linear-gradient(135deg, #07111f, #0f172a, #1e3a8a);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            padding: 20px;
        }

        .register-card {
            width: 460px;
            max-width: 100%;
            background: #ffffff;
            color: #0f172a;
            padding: 38px 34px;
            border-radius: 22px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.35);
            text-align: center;
        }

        .register-logo {
            width: 110px;
            margin-bottom: 10px;
        }

        .register-card h2 {
            margin: 6px 0;
            font-size: 28px;
            font-weight: 900;
        }

        .subtitle {
            color: #64748b;
            margin-bottom: 26px;
            font-size: 14px;
        }

        .input-group {
            position: relative;
            margin-bottom: 14px;
        }

        .input-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
        }

        .input-group input {
            width: 100%;
            padding: 13px 14px 13px 44px;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            font-size: 14px;
            outline: none;
        }

        .input-group input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.15);
        }

        .register-btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 12px;
            background: #2563eb;
            color: white;
            font-weight: bold;
            cursor: pointer;
            transition: 0.2s ease;
            font-size: 15px;
            margin-top: 8px;
        }

        .register-btn:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
        }

        .message-error {
            background: rgba(220,38,38,0.12);
            color: #dc2626;
            padding: 10px;
            border-radius: 10px;
            margin-bottom: 14px;
            font-size: 14px;
        }

        .message-success {
            background: rgba(22,163,74,0.12);
            color: #16a34a;
            padding: 10px;
            border-radius: 10px;
            margin-bottom: 14px;
            font-size: 14px;
        }

        .login-link {
            margin-top: 18px;
            font-size: 14px;
            color: #64748b;
        }

        .login-link a {
            color: #2563eb;
            font-weight: 700;
            text-decoration: none;
        }
        .password-group input {
    padding-right: 48px;
}

.toggle-password {
    position: absolute;
    right: 35px;
    top: 50%;
    transform: translateY(-50%);

    border: none;
    background: transparent;
    color: #64748b;
    cursor: pointer;
    font-size: 15px;
}
    </style>
    <?php include 'typography.php'; ?>
</head>

<script>
function togglePassword(inputId, button) {
    const input = document.getElementById(inputId);
    const icon = button.querySelector("i");

    if (input.type === "password") {
        input.type = "text";
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
    } else {
        input.type = "password";
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
    }
}
</script>
<body>

<div class="register-card">
    <img src="assets/Carwash Logo Circle.png" class="register-logo">

    <h2>Staff Registration</h2>
    <p class="subtitle">Create a staff account to access system</p>

    <?php if (!empty($error)): ?>
        <div class="message-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="message-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="input-group">
            <i class="fa-solid fa-user"></i>
            <input type="text" name="full_name" placeholder="Full Name" required>
        </div>

        <div class="input-group">
            <i class="fa-solid fa-envelope"></i>
            <input type="email" name="email" placeholder="Email Address" required>
        </div>

        <div class="input-group">
            <i class="fa-solid fa-id-badge"></i>
            <input type="text" name="username" placeholder="Username" required>
        </div>

        <div class="input-group password-group">
    <i class="fa-solid fa-lock"></i>
    <input type="password" name="password" id="registerPassword" placeholder="Password" required>

    <button type="button" class="toggle-password" onclick="togglePassword('registerPassword', this)">
        <i class="fa-solid fa-eye"></i>
    </button>
</div>

        <div class="input-group password-group">
    <i class="fa-solid fa-lock"></i>
    <input type="password" name="confirm_password" id="confirmPassword" placeholder="Confirm Password" required>

    <button type="button" class="toggle-password" onclick="togglePassword('confirmPassword', this)">
        <i class="fa-solid fa-eye"></i>
    </button>
</div>

        <button type="submit" class="register-btn">
            <i class="fa-solid fa-user-plus"></i> Register Account
        </button>
    </form>

    <div class="login-link">
        Already have an account?
        <a href="login.php">Login here</a>
    </div>
</div>

</body>
</html>
