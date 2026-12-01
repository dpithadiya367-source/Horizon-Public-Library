<?php
/** Shared PHPMailer setup and email helper for Horizon Public Library. */

function hplMailConfig(): array
{
    static $config = null;
    if ($config === null) {
        $configPath = dirname(__DIR__) . '/config/mail.php';
        $loaded = is_file($configPath) ? require $configPath : [];
        $config = is_array($loaded) ? $loaded : [];
    }
    return $config;
}

/**
 * Send one email through configured SMTP. Returns true on success.
 * On failure, sets $error for local development troubleshooting.
 */
function hplSendEmail(
    string $toEmail,
    string $toName,
    string $subject,
    string $htmlBody,
    string $plainBody,
    ?string &$error = null
): bool {
    $error = null;
    $config = hplMailConfig();
    $root = dirname(__DIR__);

    // Support either Composer installation or a manually downloaded PHPMailer ZIP.
    $autoload = $root . '/vendor/autoload.php';
    $manualSrc = $root . '/PHPMailer/src';
    if (is_file($autoload)) {
        require_once $autoload;
    } elseif (is_file($manualSrc . '/PHPMailer.php')
        && is_file($manualSrc . '/SMTP.php')
        && is_file($manualSrc . '/Exception.php')) {
        require_once $manualSrc . '/Exception.php';
        require_once $manualSrc . '/PHPMailer.php';
        require_once $manualSrc . '/SMTP.php';
    } else {
        $error = 'PHPMailer is not installed. Install it with Composer or place its src folder at PHPMailer/src.';
        error_log('HPL mail error: ' . $error);
        return false;
    }

    $required = ['host', 'port', 'encryption', 'username', 'password', 'from_email', 'from_name'];
    foreach ($required as $key) {
        if (!isset($config[$key]) || trim((string)$config[$key]) === '') {
            $error = 'Missing mail setting: ' . $key;
            error_log('HPL mail error: ' . $error);
            return false;
        }
    }
    if (strpos((string)$config['username'], 'youraccount@gmail.com') !== false
        || strpos((string)$config['password'], 'PASTE_YOUR_16_CHARACTER_APP_PASSWORD_HERE') !== false) {
        $error = 'Open config/mail.php and enter your Gmail address and App Password.';
        error_log('HPL mail error: SMTP settings still contain placeholders.');
        return false;
    }

    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = (string)$config['host'];
        $mail->SMTPAuth = true;
        $mail->Username = (string)$config['username'];
        $mail->Password = (string)$config['password'];
	$mail->Port = (int)$config['port'];
	$mail->Timeout = 20;

	$mail->SMTPOptions = [
    	'ssl' => [
        	'cafile' => 'C:/xampp/php/extras/ssl/avast-mail-shield.cer',
        	'verify_peer' => true,
        	'verify_peer_name' => true,
    	],
	];

	$mail->SMTPDebug = 0;        if (strtolower((string)$config['encryption']) === 'ssl') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        }
        $mail->CharSet = 'UTF-8';
        $mail->setFrom((string)$config['from_email'], (string)$config['from_name']);
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlBody;
        $mail->AltBody = $plainBody;
        $mail->send();
        return true;
    } catch (\Throwable $exception) {
        $error = $exception->getMessage();
        error_log('HPL SMTP delivery failed: ' . $error);
        return false;
    }
}
