<?php
$phpMailerSrc = __DIR__ . '/PHPMailer/src';
if (!is_dir($phpMailerSrc)) {
    $phpMailerSrc = __DIR__ . '/../PHPMailer/src';
}

require_once $phpMailerSrc . '/PHPMailer.php';
require_once $phpMailerSrc . '/SMTP.php';
require_once $phpMailerSrc . '/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function send_2fa_code($to_email, $user_name, $code) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'emenikechukwuka65@gmail.com'; // ← CHANGE THIS
        $mail->Password   = 'check your own page'; // ← CHANGE THIS (16-char app password)
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        $mail->SMTPDebug  = 0; // Change to 2 for debugging

        $mail->setFrom('emenikechukwuka65@gmail.com', 'User Management System');
        $mail->addAddress($to_email, $user_name);

        $mail->isHTML(true);
        $mail->Subject = 'Your 2FA Verification Code';
        $mail->Body    = "
            <html>
            <body style='font-family: Arial, sans-serif;'>
                <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; color: white; text-align: center;'>
                    <h2>Two-Factor Authentication</h2>
                </div>
                <div style='padding: 30px; background: #f4f4f4;'>
                    <h3>Hello $user_name,</h3>
                    <p>Your verification code is:</p>
                    <div style='background: white; padding: 20px; text-align: center; font-size: 32px; font-weight: bold; letter-spacing: 5px; color: #667eea; border-radius: 10px;'>
                        $code
                    </div>
                    <p style='margin-top: 20px;'>This code will expire in 10 minutes.</p>
                    <p>If you didn't request this code, please ignore this email.</p>
                </div>
            </body>
            </html>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email Error: {$mail->ErrorInfo}");
        return false;
    }
}

function send_password_reset($to_email, $user_name, $reset_link) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'emenikechukwuka65@gmail.com'; // ← CHANGE THIS
        $mail->Password   = 'pin check account'; // ← CHANGE THIS
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;

        $mail->setFrom('emenikechukwuka65@gmail.com', 'User Management System');
        $mail->addAddress($to_email, $user_name);

        $mail->isHTML(true);
        $mail->Subject = 'Password Reset Request';
        $mail->Body    = "
            <html>
            <body style='font-family: Arial, sans-serif;'>
                <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; color: white; text-align: center;'>
                    <h2>Password Reset Request</h2>
                </div>
                <div style='padding: 30px; background: #f4f4f4;'>
                    <h3>Hello $user_name,</h3>
                    <p>You requested to reset your password. Click the button below to reset it:</p>
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='$reset_link' style='background: #667eea; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                            Reset Password
                        </a>
                    </div>
                    <p>Or copy this link: <a href='$reset_link'>$reset_link</a></p>
                    <p>This link will expire in 1 hour.</p>
                    <p>If you didn't request this, please ignore this email.</p>
                </div>
            </body>
            </html>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email Error: {$mail->ErrorInfo}");
        return false;
    }
}
?>