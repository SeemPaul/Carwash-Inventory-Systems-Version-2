<?php

function system_email_enabled(): bool
{
    $config = require __DIR__ . '/email_config.php';
    return !empty($config['enabled']);
}

function send_system_email(string $recipient, string $subject, string $message): bool
{
    if (!system_email_enabled() || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $config = require __DIR__ . '/email_config.php';
    $from = $config['from_address'] ?? 'no-reply@example.com';
    $from_name = $config['from_name'] ?? 'Dodong Frankie Inventory System';
    $headers = [
        'From: ' . $from_name . ' <' . $from . '>',
        'Content-Type: text/plain; charset=UTF-8',
        'X-Mailer: PHP/' . PHP_VERSION,
    ];

    return @mail($recipient, $subject, $message, implode("\r\n", $headers));
}

function send_password_request_email(string $email, string $name): bool
{
    $message = "Hello {$name},\n\n"
        . "A password change request was submitted for your Dodong Frankie Inventory System account. "
        . "Your current password remains active until an administrator reviews and approves the request.\n\n"
        . "If you did not make this request, contact an administrator immediately.\n";

    return send_system_email($email, 'Password change request received', $message);
}

function send_password_decision_email(
    string $email,
    string $name,
    string $decision
): bool {
    if ($decision === 'Approved') {
        $message = "Hello {$name},\n\n"
            . "Your password change request was approved. You can now sign in using the new password "
            . "you entered when you submitted the request.\n";
        $subject = 'Password change approved';
    } else {
        $message = "Hello {$name},\n\n"
            . "Your password change request was not approved. Your existing password has not been changed. "
            . "Contact an administrator if you need assistance.\n";
        $subject = 'Password change request update';
    }

    return send_system_email($email, $subject, $message);
}
?>
