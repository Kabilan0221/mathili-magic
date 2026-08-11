<?php
/**
 * Lightweight SMTP mailer — no composer/PHPMailer install venum.
 * Direct-ah socket mூலம் SMTP server-oda pேசி email anupidum (STARTTLS + AUTH LOGIN).
 * Gmail, Hostinger/cPanel email, Brevo etc ella SMTP provider-oduyum work aagum.
 */
class SimpleSMTPMailer
{
    private $host;
    private $port;
    private $username;
    private $password;
    private $fromEmail;
    private $fromName;
    private $socket;

    public function __construct($host, $port, $username, $password, $fromEmail, $fromName)
    {
        $this->host = $host;
        $this->port = $port;
        $this->username = $username;
        $this->password = $password;
        $this->fromEmail = $fromEmail;
        $this->fromName = $fromName;
    }

    private function readResponse($expectedCode = null)
    {
        $response = '';
        while ($line = fgets($this->socket, 515)) {
            $response .= $line;
            // Multi-line SMTP responses have a '-' after the code until the last line (which has a space)
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        if ($expectedCode !== null && strpos($response, (string) $expectedCode) !== 0) {
            throw new Exception("SMTP unexpected response: $response");
        }
        return $response;
    }

    private function command($cmd, $expectedCode = null)
    {
        fwrite($this->socket, $cmd . "\r\n");
        return $this->readResponse($expectedCode);
    }

    /**
     * @param string $toEmail
     * @param string $toName
     * @param string $subject
     * @param string $bodyHtml
     * @return bool
     * @throws Exception on any SMTP failure
     */
    public function send($toEmail, $toName, $subject, $bodyHtml)
    {
        $this->socket = @stream_socket_client(
            "tcp://{$this->host}:{$this->port}",
            $errno,
            $errstr,
            15
        );

        if (!$this->socket) {
            throw new Exception("SMTP connect failed: $errstr ($errno)");
        }

        $serverName = $_SERVER['SERVER_NAME'] ?? 'localhost';

        $this->readResponse('220');
        $this->command("EHLO {$serverName}", '250');

        if ((int) $this->port === 587) {
            $this->command('STARTTLS', '220');
            if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new Exception('STARTTLS failed — TLS enable pannamudiyala.');
            }
            $this->command("EHLO {$serverName}", '250');
        }

        $this->command('AUTH LOGIN', '334');
        $this->command(base64_encode($this->username), '334');
        $this->command(base64_encode($this->password), '235');

        $this->command("MAIL FROM:<{$this->fromEmail}>", '250');
        $this->command("RCPT TO:<{$toEmail}>", '250');
        $this->command('DATA', '354');

        $safeToName = str_replace(["\r", "\n"], '', $toName);
        $safeSubject = str_replace(["\r", "\n"], '', $subject);

        $headers  = "From: {$this->fromName} <{$this->fromEmail}>\r\n";
        $headers .= "To: {$safeToName} <{$toEmail}>\r\n";
        $headers .= "Subject: {$safeSubject}\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

        $data = $headers . "\r\n" . $bodyHtml . "\r\n.\r\n";
        fwrite($this->socket, $data);
        $this->readResponse('250');

        $this->command('QUIT');
        fclose($this->socket);

        return true;
    }
}

/**
 * OTP email anupura helper. functions.php la irundhu call aagum.
 */
function send_otp_email($toEmail, $toName, $otp)
{
    try {
        $mailer = new SimpleSMTPMailer(
            SMTP_HOST,
            SMTP_PORT,
            SMTP_USERNAME,
            SMTP_PASSWORD,
            SMTP_FROM_EMAIL,
            SMTP_FROM_NAME
        );

        $subject = 'Mythili Magic Makes - Password Reset OTP';
        $body = '
            <div style="font-family:Arial,sans-serif;max-width:480px;margin:0 auto;">
                <h2 style="color:#6b2d5c;">Mythili Magic Makes</h2>
                <p>Hi ' . htmlspecialchars($toName, ENT_QUOTES, 'UTF-8') . ',</p>
                <p>Use the OTP below to reset your password:</p>
                <p style="font-size:28px;font-weight:bold;letter-spacing:6px;color:#6b2d5c;">' . htmlspecialchars($otp, ENT_QUOTES, 'UTF-8') . '</p>
                <p>This OTP is valid for 10 minutes only.</p>
                <p style="color:#888;font-size:13px;">If you didn\'t request this, you can safely ignore this email.</p>
            </div>
        ';

        return $mailer->send($toEmail, $toName, $subject, $body);
    } catch (Exception $e) {
        error_log('OTP email send failed: ' . $e->getMessage());
        return false;
    }
}
