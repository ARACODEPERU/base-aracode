<?php

namespace Modules\Emails\Support;

use RuntimeException;

/**
 * Cliente IMAP liviano por sockets (SSL / STARTTLS), sin depender de la
 * extensión imap de PHP.
 *
 * Soporta lo necesario para la pestaña Recibidos: iniciar sesión, listar los
 * últimos correos de una carpeta y abrir un correo con su HTML o texto.
 */
class ImapClient
{
    /** @var resource|null */
    private $socket = null;

    private int $tag = 0;

    /**
     * @param  array{host: string, port: int, encryption: string, username: string, password: string, folder: string}  $config
     */
    public function __construct(private array $config)
    {
    }

    /**
     * Lista los últimos correos (cabeceras y vista previa).
     *
     * @return array<int, array<string, mixed>>
     */
    public function messages(int $limit = 30): array
    {
        $this->connect();
        $this->login();
        $this->selectFolder();

        $response = $this->command('UID SEARCH ALL');
        $uids = [];

        if (preg_match('/^\* SEARCH(.*)$/mi', $response, $match)) {
            $uids = array_values(array_filter(array_map('intval', preg_split('/\s+/', trim($match[1])))));
        }

        $uids = array_slice($uids, -$limit);

        $messages = [];

        foreach (array_reverse($uids) as $uid) {
            try {
                $raw = $this->fetchRaw($uid, false);
                $parsed = $this->parseMessage($raw);
                $messages[] = [
                    'uid' => $uid,
                    'from' => $parsed['from'],
                    'to' => $parsed['to'],
                    'subject' => $parsed['subject'],
                    'date' => $parsed['date'],
                    'preview' => mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($parsed['text'] !== '' ? $parsed['text'] : $parsed['html']))), 0, 180),
                    'attachments' => $parsed['attachments'],
                ];
            } catch (\Throwable $exception) {
                continue;
            }
        }

        $this->logout();

        return $messages;
    }

    /**
     * Devuelve un correo completo por su UID.
     *
     * @return array<string, mixed>
     */
    public function message(int $uid): array
    {
        $this->connect();
        $this->login();
        $this->selectFolder();

        $raw = $this->fetchRaw($uid, true);
        $parsed = $this->parseMessage($raw);
        $this->logout();

        $parsed['uid'] = $uid;

        return $parsed;
    }

    /** Prueba la conexión y el inicio de sesión. */
    public function test(): void
    {
        $this->connect();
        $this->login();
        $this->selectFolder();
        $this->logout();
    }

    private function connect(): void
    {
        $host = $this->config['host'];
        $port = (int) $this->config['port'];
        $encryption = strtolower($this->config['encryption'] ?? 'ssl');

        $transport = $encryption === 'ssl' ? 'ssl://' : 'tcp://';
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $socket = @stream_socket_client(
            $transport . $host . ':' . $port,
            $errno,
            $errstr,
            15,
            STREAM_CLIENT_CONNECT,
            $context,
        );

        if (! $socket) {
            throw new RuntimeException('No se pudo conectar con el servidor IMAP: ' . ($errstr ?: 'error ' . $errno));
        }

        $this->socket = $socket;
        stream_set_timeout($this->socket, 20);

        $greeting = $this->readLine();

        if (! str_starts_with(strtoupper($greeting), '* OK')) {
            throw new RuntimeException('El servidor IMAP no respondió con OK.');
        }

        if ($encryption === 'starttls' || $encryption === 'tls') {
            $this->command('STARTTLS');
            $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT;

            if (! @stream_socket_enable_crypto($this->socket, true, $crypto)) {
                throw new RuntimeException('No se pudo iniciar TLS con el servidor IMAP.');
            }
        }
    }

    private function login(): void
    {
        $user = $this->quote($this->config['username']);
        $pass = $this->quote($this->config['password']);
        $response = $this->command("LOGIN {$user} {$pass}");

        if (! preg_match('/^' . preg_quote($this->lastTag(), '/') . ' OK\b/mi', $response)) {
            throw new RuntimeException('El servidor IMAP rechazó el usuario o la contraseña.');
        }
    }

    private function selectFolder(): void
    {
        $folder = $this->quote($this->config['folder'] ?: 'INBOX');
        $response = $this->command("SELECT {$folder}");

        if (! preg_match('/^' . preg_quote($this->lastTag(), '/') . ' OK\b/mi', $response)) {
            throw new RuntimeException('No se pudo abrir la carpeta IMAP ' . $this->config['folder'] . '.');
        }
    }

    /**
     * Descarga el mensaje. Si $full es false, solo cabeceras y tipo.
     */
    private function fetchRaw(int $uid, bool $full): string
    {
        $tag = $this->nextTag();
        $item = $full
            ? '(UID BODY.PEEK[])'
            : '(UID INTERNALDATE BODY.PEEK[HEADER.FIELDS (FROM TO SUBJECT DATE MESSAGE-ID)])';

        $this->write("{$tag} UID FETCH {$uid} {$item}");

        $buffer = '';
        $expectedLiteral = null;
        $inLiteral = false;

        while (true) {
            $line = fgets($this->socket, 8192);

            if ($line === false) {
                break;
            }

            if ($inLiteral && $expectedLiteral !== null) {
                $buffer .= $line;
                $expectedLiteral -= strlen($line);

                if ($expectedLiteral <= 0) {
                    $inLiteral = false;
                    $expectedLiteral = null;
                }

                continue;
            }

            if (preg_match('/\{(\d+)\}\r?\n$/', $line, $match)) {
                $expectedLiteral = (int) $match[1];
                $inLiteral = true;
                $line = preg_replace('/\{(\d+)\}\r?\n$/', '', $line);
            }

            $buffer .= $line;

            if (stripos(trim($line), $tag . ' ') === 0) {
                break;
            }
        }

        return $buffer;
    }

    private function command(string $command): string
    {
        $tag = $this->nextTag();
        $this->write("{$tag} {$command}");

        $response = '';
        $expectedLiteral = null;
        $inLiteral = false;

        while (true) {
            $line = fgets($this->socket, 8192);

            if ($line === false) {
                break;
            }

            if ($inLiteral && $expectedLiteral !== null) {
                $response .= $line;
                $expectedLiteral -= strlen($line);

                if ($expectedLiteral <= 0) {
                    $inLiteral = false;
                    $expectedLiteral = null;
                }

                continue;
            }

            if (preg_match('/\{(\d+)\}\r?\n$/', $line, $match)) {
                $expectedLiteral = (int) $match[1];
                $inLiteral = true;
                $line = preg_replace('/\{(\d+)\}\r?\n$/', '', $line);
            }

            $response .= $line;

            if (stripos(trim($line), $tag . ' ') === 0) {
                break;
            }
        }

        return $response;
    }

    private function readLine(): string
    {
        $line = fgets($this->socket, 8192);

        return $line === false ? '' : $line;
    }

    private function write(string $data): void
    {
        fwrite($this->socket, $data . "\r\n");
    }

    private function nextTag(): string
    {
        $this->tag += 1;

        return 'A' . $this->tag;
    }

    private function lastTag(): string
    {
        return 'A' . $this->tag;
    }

    private function quote(string $value): string
    {
        return '"' . addcslashes($value, "\\\"") . '"';
    }

    private function logout(): void
    {
        try {
            if ($this->socket) {
                $this->command('LOGOUT');
                fclose($this->socket);
            }
        } catch (\Throwable $exception) {
            // Se ignora el cierre.
        }

        $this->socket = null;
    }

    /**
     * Analiza un mensaje RFC 822 (cabeceras + cuerpo MIME) a un arreglo simple.
     *
     * @return array{from: string, to: string, subject: string, date: string, html: string, text: string, message_id: string, attachments: array<int, string>}
     */
    private function parseMessage(string $raw): array
    {
        // El FETCH de IMAP envuelve el mensaje en metadatos: nos quedamos con la
        // primera cabecera RFC (From/Subject/Date/Received) que siga a un salto.
        $raw = preg_replace('/^.*FETCH[^\r\n]*\r?\n/s', '', $raw) ?? $raw;
        $raw = preg_replace('/\)\r?\n?A\d+ OK.*$/s', '', $raw) ?? $raw;
        $raw = trim($raw, "\r\n ");

        [$headerBlock, $body] = array_pad(explode("\r\n\r\n", $raw, 2), 2, '');
        $headers = $this->parseHeaders($headerBlock);

        $subject = $this->decodeHeader($headers['subject'] ?? '');
        $from = $this->decodeHeader($headers['from'] ?? '');
        $to = $this->decodeHeader($headers['to'] ?? '');
        $date = $this->decodeHeader($headers['date'] ?? '');
        $contentType = $headers['content-type'] ?? 'text/plain; charset=UTF-8';

        $html = '';
        $text = '';
        $attachments = [];

        $this->extractParts($contentType, $headers['content-transfer-encoding'] ?? '', $body, $html, $text, $attachments);

        return [
            'from' => $from,
            'to' => $to,
            'subject' => $subject !== '' ? $subject : '(Sin asunto)',
            'date' => $date,
            'html' => $html,
            'text' => $text,
            'message_id' => $headers['message-id'] ?? '',
            'attachments' => $attachments,
        ];
    }

    /** @return array<string, string> */
    private function parseHeaders(string $block): array
    {
        $headers = [];
        $current = null;

        foreach (preg_split('/\r?\n/', $block) as $line) {
            if (preg_match('/^[ \t]/', $line) && $current !== null) {
                $headers[$current] .= ' ' . trim($line);

                continue;
            }

            if (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $current = strtolower(trim($name));
                $headers[$current] = trim($value);
            }
        }

        return $headers;
    }

    private function extractParts(string $contentType, string $encoding, string $body, string &$html, string &$text, array &$attachments): void
    {
        $type = strtolower(trim(explode(';', $contentType)[0]));
        $charset = preg_match('/charset="?([^";]+)"?/i', $contentType, $match) ? trim($match[1]) : 'UTF-8';

        if (str_starts_with($type, 'multipart/')) {
            $boundary = preg_match('/boundary="?([^";]+)"?/i', $contentType, $match) ? trim($match[1]) : '';

            if ($boundary === '') {
                return;
            }

            $parts = explode('--' . $boundary, $body);

            foreach ($parts as $part) {
                $part = ltrim($part, "\r\n");

                if ($part === '' || str_starts_with($part, '--')) {
                    continue;
                }

                [$partHeader, $partBody] = array_pad(explode("\r\n\r\n", $part, 2), 2, '');

                if ($partBody === '' && str_contains($part, "\n\n")) {
                    [$partHeader, $partBody] = array_pad(explode("\n\n", $part, 2), 2, '');
                }

                $partHeaders = $this->parseHeaders($partHeader);

                if (isset($partHeaders['content-disposition']) && stripos($partHeaders['content-disposition'], 'attachment') !== false) {
                    $name = $partHeaders['content-disposition'];

                    if (preg_match('/filename="?([^";]+)"?/i', $name, $m)) {
                        $attachments[] = $this->decodeHeader($m[1]);
                    }

                    continue;
                }

                $this->extractParts(
                    $partHeaders['content-type'] ?? 'text/plain; charset=UTF-8',
                    $partHeaders['content-transfer-encoding'] ?? '',
                    trim($partBody, "\r\n"),
                    $html,
                    $text,
                    $attachments,
                );
            }

            return;
        }

        $decoded = $this->decodeBody($body, $encoding);

        if ($type === 'text/html') {
            $html = $this->toUtf8($decoded, $charset);
        } elseif ($type === 'text/plain') {
            $text = $this->toUtf8($decoded, $charset);
        }
    }

    private function decodeBody(string $body, string $encoding): string
    {
        $encoding = strtolower(trim($encoding));

        if ($encoding === 'base64') {
            $decoded = base64_decode(preg_replace('/\s+/', '', $body), true);

            return $decoded === false ? '' : $decoded;
        }

        if ($encoding === 'quoted-printable') {
            return quoted_printable_decode($body);
        }

        return $body;
    }

    private function toUtf8(string $value, string $charset): string
    {
        $charset = strtoupper(trim($charset)) ?: 'UTF-8';

        if ($charset === 'UTF-8' || $charset === 'UTF8') {
            return $value;
        }

        $converted = @iconv($charset, 'UTF-8//IGNORE', $value);

        return $converted === false ? $value : $converted;
    }

    private function decodeHeader(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (function_exists('iconv_mime_decode')) {
            $decoded = @iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');

            if ($decoded !== false) {
                return $decoded;
            }
        }

        return $value;
    }
}
