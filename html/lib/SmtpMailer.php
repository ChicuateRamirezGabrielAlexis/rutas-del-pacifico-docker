<?php
declare(strict_types=1);

/**
 * Cliente SMTP ligero en PHP 8.2 (STARTTLS / SSL + AUTH LOGIN)
 * Utiliza stream_socket_client() y OpenSSL integrados en php:8.2.7-apache.
 */
final class SmtpMailer
{
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function isConfigured(): bool
    {
        $host = trim((string)($this->config['host'] ?? ''));
        $user = trim((string)($this->config['username'] ?? ''));
        $pass = trim((string)($this->config['password'] ?? ''));

        if ($host === '' || $user === '' || $pass === '') {
            return false;
        }

        foreach ([$host, $user, $pass] as $val) {
            if (str_contains($val, '<SMTP_')) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array{sent: bool, detail: string}
     */
    public function sendHtml(string $toEmail, string $toName, string $subject, string $htmlBody): array
    {
        if (!$this->isConfigured()) {
            return [
                'sent' => false,
                'detail' => 'SMTP pendiente de configurar en html/config/mail.php (cotización guardada en MySQL).'
            ];
        }

        $host       = (string)$this->config['host'];
        $port       = (int)($this->config['port'] ?? 587);
        $encryption = strtolower((string)($this->config['encryption'] ?? 'tls'));
        $username   = trim((string)$this->config['username']);
        $password   = (string)$this->config['password'];
        if (str_contains(strtolower($host), 'gmail.com')) {
            $password = str_replace(' ', '', $password);
        }
        $fromEmail  = trim((string)($this->config['from_email'] ?: $username));
        $fromName   = (string)($this->config['from_name'] ?: 'Rutas del Pacífico');

        $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);

        $fp = @stream_socket_client($remote, $errno, $errstr, 12, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            return ['sent' => false, 'detail' => "No se pudo conectar al servidor SMTP ({$errno}): {$errstr}"];
        }

        stream_set_timeout($fp, 12);

        try {
            $this->expect($fp, 220);
            $ehloHost = $_SERVER['SERVER_NAME'] ?? 'rutas-pacifico.local';
            $this->cmd($fp, "EHLO {$ehloHost}", 250);

            if ($encryption === 'tls') {
                $this->cmd($fp, 'STARTTLS', 220);
                if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('No fue posible negociar cifrado STARTTLS.');
                }
                $this->cmd($fp, "EHLO {$ehloHost}", 250);
            }

            $this->cmd($fp, 'AUTH LOGIN', 334);
            $this->cmd($fp, base64_encode($username), 334);
            $this->cmd($fp, base64_encode($password), 235);

            $this->cmd($fp, "MAIL FROM:<{$fromEmail}>", 250);
            $this->cmd($fp, "RCPT TO:<{$toEmail}>", [250, 251]);
            $this->cmd($fp, 'DATA', 354);

            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $encodedFrom    = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
            $encodedTo      = '=?UTF-8?B?' . base64_encode($toName) . '?=';

            $headers = [
                "Date: " . date(DATE_RFC2822),
                "From: {$encodedFrom} <{$fromEmail}>",
                "To: {$encodedTo} <{$toEmail}>",
                "Subject: {$encodedSubject}",
                "MIME-Version: 1.0",
                "Content-Type: text/html; charset=UTF-8",
                "Content-Transfer-Encoding: base64",
            ];

            $payload = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody)) . "\r\n.\r\n";
            fwrite($fp, $payload);
            $this->expect($fp, 250);

            $this->cmd($fp, 'QUIT', 221);
            fclose($fp);

            return ['sent' => true, 'detail' => 'Correo de cotización enviado vía SMTP correctamente.'];
        } catch (Throwable $ex) {
            if (is_resource($fp)) {
                fclose($fp);
            }
            return ['sent' => false, 'detail' => 'Error SMTP: ' . $ex->getMessage()];
        }
    }

    private function cmd($fp, string $command, int|array $expected): string
    {
        fwrite($fp, $command . "\r\n");
        return $this->expect($fp, $expected);
    }

    private function expect($fp, int|array $expected): string
    {
        $expectedCodes = is_array($expected) ? $expected : [$expected];
        $response = '';
        while (($line = fgets($fp, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $code = (int)substr($response, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            throw new RuntimeException("Respuesta inesperada ({$code}): " . trim($response));
        }
        return $response;
    }
}
