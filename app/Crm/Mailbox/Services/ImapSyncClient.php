<?php

namespace App\Crm\Mailbox\Services;

use App\Crm\Mailbox\Models\CrmMailAccount;
use RuntimeException;

class ImapSyncClient
{
    /**
     * Test IMAP login connectivity for a connected mailbox account.
     *
     * @return array{ok: bool, message: string}
     */
    public function testConnection(CrmMailAccount $account): array
    {
        if (! $account->hasImapCredentials()) {
            return ['ok' => false, 'message' => 'IMAP host, username, and password are required.'];
        }

        try {
            $socket = $this->connect($account);
            $this->command($socket, 'A01', 'LOGIN "' . $this->escapeImap((string) $account->imap_username) . '" "' . $this->escapeImap((string) $account->imap_password) . '"');
            $this->command($socket, 'A02', 'SELECT INBOX');
            $this->command($socket, 'A03', 'LOGOUT');
            fclose($socket);

            return ['ok' => true, 'message' => 'IMAP connection & login verified cleanly.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Fetch new inbound email messages with UID strictly greater than $sinceUid.
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetchMessagesSinceUid(CrmMailAccount $account, int $sinceUid = 0, int $limit = 25): array
    {
        if (! $account->hasImapCredentials()) {
            return [];
        }

        $socket = $this->connect($account);
        $messages = [];

        try {
            $this->command($socket, 'A01', 'LOGIN "' . $this->escapeImap((string) $account->imap_username) . '" "' . $this->escapeImap((string) $account->imap_password) . '"');
            $this->command($socket, 'A02', 'SELECT INBOX');

            $searchStart = max(1, $sinceUid + 1);
            $searchLines = $this->command($socket, 'A03', "UID SEARCH UID {$searchStart}:*");
            $uids = $this->parseSearchUids($searchLines, $sinceUid);
            if (empty($uids)) {
                $this->command($socket, 'A99', 'LOGOUT');

                return [];
            }

            $uids = array_slice($uids, -$limit);

            foreach ($uids as $idx => $uid) {
                $tag = 'F' . ($idx + 1);
                $rawResponse = $this->commandRaw($socket, $tag, "UID FETCH {$uid} (BODY.PEEK[])");
                $rawEmail = $this->extractLiteralBody($rawResponse);
                if ($rawEmail === '') {
                    continue;
                }

                $parsed = $this->parseRfc822($rawEmail);
                $parsed['uid'] = $uid;
                $messages[] = $parsed;
            }

            $this->command($socket, 'A99', 'LOGOUT');
        } finally {
            if (is_resource($socket)) {
                @fclose($socket);
            }
        }

        return $messages;
    }

    /**
     * Parse raw RFC822 message text into normalized associative fields.
     *
     * @return array<string, mixed>
     */
    public function parseRfc822(string $raw): array
    {
        [$rawHeaders, $rawBody] = preg_split("/\r?\n\r?\n/", $raw, 2) + ['', ''];
        $unfoldedHeaders = preg_replace("/\r?\n[ \t]+/", ' ', (string) $rawHeaders);
        $headers = [];

        foreach (preg_split("/\r?\n/", (string) $unfoldedHeaders) as $line) {
            if (str_contains($line, ':')) {
                [$key, $val] = explode(':', $line, 2);
                $headers[strtolower(trim($key))] = $this->decodeHeaderValue(trim($val));
            }
        }

        $fromRaw = $headers['from'] ?? '';
        [$fromName, $fromEmail] = $this->parseAddress($fromRaw);
        $toEmails = $this->parseAddressList($headers['to'] ?? '');
        $subject = trim($headers['subject'] ?? '(No Subject)');
        $messageId = trim($headers['message-id'] ?? '');
        $inReplyTo = trim($headers['in-reply-to'] ?? '');
        $contentType = $headers['content-type'] ?? 'text/plain';
        $encoding = strtolower(trim($headers['content-transfer-encoding'] ?? ''));

        $body = $this->extractParts($rawBody, $contentType, $encoding);

        $receivedAt = now();
        if (! empty($headers['date'])) {
            try {
                $receivedAt = \Carbon\Carbon::parse($headers['date']);
            } catch (\Throwable) {
                $receivedAt = now();
            }
        }

        return [
            'message_id_header' => $messageId !== '' ? $messageId : ('imap-' . md5($raw)),
            'in_reply_to' => $inReplyTo !== '' ? $inReplyTo : null,
            'from_name' => $fromName,
            'from_email' => $fromEmail,
            'to_emails' => $toEmails,
            'subject' => $subject,
            'body_text' => $body['text'],
            'body_html' => $body['html'],
            'received_at' => $receivedAt,
        ];
    }

    protected function connect(CrmMailAccount $account)
    {
        $scheme = strtolower((string) $account->imap_encryption) === 'ssl' ? 'ssl://' : 'tcp://';
        $target = $scheme . $account->imap_host . ':' . ($account->imap_port ?: 993);

        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $socket = @stream_socket_client($target, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
        if (! $socket) {
            throw new RuntimeException("Unable to connect to IMAP ({$target}): {$errstr} ({$errno})");
        }

        stream_set_timeout($socket, 20);
        // Read initial greeting
        fgets($socket, 8192);

        if (strtolower((string) $account->imap_encryption) === 'tls') {
            $this->command($socket, 'A00', 'STARTTLS');
            stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        }

        return $socket;
    }

    /**
     * @return array<int, string>
     */
    protected function command($socket, string $tag, string $cmd): array
    {
        $raw = $this->commandRaw($socket, $tag, $cmd);

        return preg_split("/\r?\n/", $raw) ?: [];
    }

    protected function commandRaw($socket, string $tag, string $cmd): string
    {
        fwrite($socket, "{$tag} {$cmd}\r\n");
        $buffer = '';

        while (! feof($socket)) {
            $line = fgets($socket, 16384);
            if ($line === false) {
                break;
            }
            $buffer .= $line;
            if (preg_match('/^' . preg_quote($tag, '/') . '\s+(OK|NO|BAD)/i', $line, $m)) {
                if (strtoupper($m[1]) !== 'OK') {
                    throw new RuntimeException("IMAP command {$cmd} failed: " . trim($line));
                }
                break;
            }
        }

        return $buffer;
    }

    /**
     * @param  array<int, string>  $lines
     * @return array<int, int>
     */
    protected function parseSearchUids(array $lines, int $sinceUid): array
    {
        $uids = [];
        foreach ($lines as $line) {
            if (str_starts_with(strtoupper(trim($line)), '* SEARCH')) {
                $parts = preg_split('/\s+/', trim(substr(trim($line), 8))) ?: [];
                foreach ($parts as $part) {
                    $uid = (int) $part;
                    if ($uid > $sinceUid) {
                        $uids[] = $uid;
                    }
                }
            }
        }
        sort($uids);

        return array_values(array_unique($uids));
    }

    protected function extractLiteralBody(string $response): string
    {
        if (preg_match('/\{(\d+)\}\r?\n/', $response, $m, PREG_OFFSET_CAPTURE)) {
            $len = (int) $m[1][0];
            $start = $m[0][1] + strlen($m[0][0]);

            return substr($response, $start, $len);
        }

        return '';
    }

    /**
     * @return array{text: string, html: ?string}
     */
    protected function extractParts(string $body, string $contentType, string $encoding): array
    {
        if (preg_match('/boundary="?([^";\s]+)"?/i', $contentType, $m)) {
            $boundary = $m[1];
            $parts = explode('--' . $boundary, $body);
            $text = '';
            $html = null;

            foreach ($parts as $part) {
                $part = trim($part);
                if ($part === '' || $part === '--') {
                    continue;
                }
                [$pHeadersRaw, $pBody] = preg_split("/\r?\n\r?\n/", $part, 2) + ['', ''];
                $pHeaders = strtolower($pHeadersRaw);
                $pEncoding = '';
                if (preg_match('/content-transfer-encoding:\s*([^\r\n]+)/i', $pHeadersRaw, $em)) {
                    $pEncoding = strtolower(trim($em[1]));
                }
                $pType = 'text/plain';
                if (preg_match('/content-type:\s*([^\r\n]+)/i', $pHeadersRaw, $tm)) {
                    $pType = trim($tm[1]);
                }

                if (str_contains($pHeaders, 'multipart/')) {
                    $nested = $this->extractParts($pBody, $pType, $pEncoding);
                    $text = $text !== '' ? $text : $nested['text'];
                    $html ??= $nested['html'];
                } elseif (str_contains(strtolower($pType), 'text/html')) {
                    $html = $this->decodeBody($pBody, $pEncoding);
                } elseif (str_contains(strtolower($pType), 'text/plain')) {
                    $text = $this->decodeBody($pBody, $pEncoding);
                }
            }

            if ($text === '' && $html !== null) {
                $text = trim(strip_tags(preg_replace('/<(br|p|div)[^>]*>/i', "\n", $html)));
            }

            return ['text' => trim($text), 'html' => $html];
        }

        $decoded = $this->decodeBody($body, $encoding);
        if (str_contains(strtolower($contentType), 'text/html')) {
            return [
                'text' => trim(strip_tags(preg_replace('/<(br|p|div)[^>]*>/i', "\n", $decoded))),
                'html' => $decoded,
            ];
        }

        return ['text' => trim($decoded), 'html' => null];
    }

    protected function decodeBody(string $body, string $encoding): string
    {
        return match ($encoding) {
            'base64' => (string) base64_decode($body, true) ?: $body,
            'quoted-printable' => quoted_printable_decode($body),
            default => $body,
        };
    }

    protected function decodeHeaderValue(string $value): string
    {
        if (function_exists('mb_decode_mimeheader')) {
            return (string) mb_decode_mimeheader($value);
        }
        if (function_exists('iconv_mime_decode')) {
            return (string) (@iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8') ?: $value);
        }

        return $value;
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function parseAddress(string $raw): array
    {
        if (preg_match('/^(.*)<([^>]+)>$/', trim($raw), $m)) {
            return [trim($m[1], " \t\"'"), strtolower(trim($m[2]))];
        }

        $email = strtolower(trim($raw));

        return [$email, $email];
    }

    /**
     * @return array<int, string>
     */
    protected function parseAddressList(string $raw): array
    {
        $emails = [];
        foreach (explode(',', $raw) as $part) {
            [, $email] = $this->parseAddress($part);
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $emails[] = $email;
            }
        }

        return array_values(array_unique($emails));
    }

    protected function escapeImap(string $str): string
    {
        return str_replace(['\\', '"'], ['\\\\', '\\"'], $str);
    }
}
