<?php
session_start();
include 'config.php';
include 'csrf.php';
include 'password_reset_helper.php';
include 'email_notifications.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';

ensure_password_reset_table($conn);
expire_password_reset_requests($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();

    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($username === '' || $email === '' || $new_password === '' || $confirm_password === '') {
        $error = 'Please complete every field.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'The new passwords do not match.';
    } elseif (!password_meets_requirements($new_password)) {
        $error = 'Use at least 8 characters with at least one letter and one number.';
    } else {
        $can_submit = empty($_SESSION['password_reset_last_request'])
            || (time() - (int)$_SESSION['password_reset_last_request']) >= 60;

        if ($can_submit) {
            $stmt = $conn->prepare("
                SELECT user_id, full_name, email
                FROM users
                WHERE username = ?
                  AND email = ?
                  AND status = 'Active'
                LIMIT 1
            ");
            $stmt->bind_param('ss', $username, $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            if ($user) {
                $pending = $conn->prepare("
                    SELECT request_id
                    FROM password_reset_requests
                    WHERE user_id = ?
                      AND status = 'Pending'
                    LIMIT 1
                ");
                $pending->bind_param('i', $user['user_id']);
                $pending->execute();
                $pending_result = $pending->get_result();
                $has_pending_request = $pending_result && $pending_result->num_rows > 0;
                $pending->close();

                if (!$has_pending_request) {
                    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $request_ip = substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45);
                    $user_agent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);

                    $insert = $conn->prepare("
                        INSERT INTO password_reset_requests (
                            user_id,
                            requested_password_hash,
                            request_ip,
                            user_agent
                        )
                        VALUES (?, ?, ?, ?)
                    ");
                    $insert->bind_param(
                        'isss',
                        $user['user_id'],
                        $password_hash,
                        $request_ip,
                        $user_agent
                    );

                    if ($insert->execute()) {
                        $request_id = $insert->insert_id;
                        $email_sent = send_password_request_email(
                            $user['email'],
                            $user['full_name'] ?: $username
                        );

                        if ($email_sent) {
                            $email_update = $conn->prepare("
                                UPDATE password_reset_requests
                                SET requested_email_sent_at = NOW()
                                WHERE request_id = ?
                            ");
                            $email_update->bind_param('i', $request_id);
                            $email_update->execute();
                            $email_update->close();
                        }
                    }

                    $insert->close();
                }
            }

            $_SESSION['password_reset_last_request'] = time();
        }

        $success = 'If the username and email match an active account, the password change request has been sent for administrator review.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dodong Frankie | Request Password Change</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 20px;
            background: linear-gradient(135deg, #07111f, #0f172a, #1e3a8a);
            color: #0f172a;
            overflow-x: hidden;
        }

        .reset-card {
            width: min(480px, calc(100vw - 40px));
            min-width: 0;
            padding: 36px 34px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.35);
        }

        .reset-card h1 {
            margin: 0 0 8px;
            font-size: 26px;
            text-align: center;
        }

        .subtitle {
            margin: 0 0 24px;
            color: #64748b;
            text-align: center;
            line-height: 1.5;
        }

        .input-group {
            position: relative;
            margin-bottom: 14px;
        }

        .input-group > i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
        }

        .input-group input {
            width: 100%;
            padding: 13px 44px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 14px;
            outline: none;
        }

        .input-group input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .toggle-password {
            position: absolute;
            right: 8px;
            top: 50%;
            width: 36px;
            height: 36px;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: #64748b;
            cursor: pointer;
        }

        .submit-btn {
            width: 100%;
            padding: 13px;
            border: 0;
            border-radius: 10px;
            background: #2563eb;
            color: #ffffff;
            font-weight: 800;
            cursor: pointer;
        }

        .message {
            margin-bottom: 16px;
            padding: 11px 12px;
            border-radius: 8px;
            font-size: 14px;
            line-height: 1.4;
        }

        .message-error {
            background: #fee2e2;
            color: #b91c1c;
        }

        .message-success {
            background: #dcfce7;
            color: #166534;
        }

        .back-link {
            display: block;
            margin-top: 18px;
            color: #2563eb;
            text-align: center;
            font-weight: 700;
            text-decoration: none;
        }
    </style>
    <?php include 'typography.php'; ?>
</head>
<body>
    <main class="reset-card">
        <h1>Request Password Change</h1>
        <p class="subtitle">
            Enter the account username and email, then create a new password.
            Your current password stays active until its approved.
        </p>

        <?php if ($error !== ''): ?>
            <div class="message message-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="message message-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST">
            <?php echo csrf_field(); ?>

            <div class="input-group">
                <i class="fa-solid fa-user"></i>
                <input type="text" name="username" placeholder="Username" autocomplete="username" required>
            </div>

            <div class="input-group">
                <i class="fa-solid fa-envelope"></i>
                <input type="email" name="email" placeholder="Account email" autocomplete="email" required>
            </div>

            <div class="input-group">
                <i class="fa-solid fa-lock"></i>
                <input type="password" name="new_password" id="newPassword" placeholder="New password" autocomplete="new-password" required>
                <button type="button" class="toggle-password" data-target="newPassword" title="Show password" aria-label="Show password">
                    <i class="fa-solid fa-eye"></i>
                </button>
            </div>

            <div class="input-group">
                <i class="fa-solid fa-lock"></i>
                <input type="password" name="confirm_password" id="confirmPassword" placeholder="Confirm new password" autocomplete="new-password" required>
                <button type="button" class="toggle-password" data-target="confirmPassword" title="Show password" aria-label="Show password">
                    <i class="fa-solid fa-eye"></i>
                </button>
            </div>

            <button type="submit" class="submit-btn">
                <i class="fa-solid fa-paper-plane"></i> Request Change
            </button>
        </form>

        <a class="back-link" href="login.php">Return to login</a>
    </main>

    <script>
        document.querySelectorAll('.toggle-password').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.target);
                const icon = button.querySelector('i');
                const show = input.type === 'password';

                input.type = show ? 'text' : 'password';
                icon.classList.toggle('fa-eye', !show);
                icon.classList.toggle('fa-eye-slash', show);
                button.title = show ? 'Hide password' : 'Show password';
                button.setAttribute('aria-label', button.title);
            });
        });
    </script>
</body>
</html>
