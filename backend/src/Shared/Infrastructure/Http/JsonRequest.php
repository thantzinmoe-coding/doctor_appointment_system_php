<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

/**
 * Unified HTTP request accessor supporting JSON payloads, multipart forms, query params,
 * Bearer JWT headers, and cookies.
 */
final class JsonRequest
{
    /** @var array<string, mixed>|null */
    private ?array $parsedBody = null;

    public function method(): string
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    /** @return array<string, mixed> */
    public function body(): array
    {
        if ($this->parsedBody !== null) {
            return $this->parsedBody;
        }

        if ($_POST !== []) {
            $this->parsedBody = $_POST;
            return $this->parsedBody;
        }

        $raw = (string) file_get_contents('php://input');
        if (trim($raw) === '') {
            $this->parsedBody = [];
            return $this->parsedBody;
        }

        $decoded = json_decode($raw, true);
        $this->parsedBody = is_array($decoded) ? $decoded : [];
        return $this->parsedBody;
    }

    public function has(string $key): bool
    {
        $body = $this->body();
        return array_key_exists($key, $body);
    }

    public function string(string $key, string $default = ''): string
    {
        $body = $this->body();
        if (!array_key_exists($key, $body) || $body[$key] === null) {
            return $default;
        }
        return is_scalar($body[$key]) ? (string) $body[$key] : $default;
    }

    public function trimmed(string $key, string $default = ''): string
    {
        return trim($this->string($key, $default));
    }

    public function int(string $key, int $default = 0): int
    {
        $body = $this->body();
        if (!array_key_exists($key, $body) || $body[$key] === null || $body[$key] === '') {
            return $default;
        }
        return is_numeric($body[$key]) ? (int) $body[$key] : $default;
    }

    public function nullableInt(string $key): ?int
    {
        $body = $this->body();
        if (!array_key_exists($key, $body) || $body[$key] === null || $body[$key] === '') {
            return null;
        }
        return is_numeric($body[$key]) ? (int) $body[$key] : null;
    }

    public function float(string $key, float $default = 0.0): float
    {
        $body = $this->body();
        if (!array_key_exists($key, $body) || $body[$key] === null || $body[$key] === '') {
            return $default;
        }
        return is_numeric($body[$key]) ? (float) $body[$key] : $default;
    }

    public function nullableFloat(string $key): ?float
    {
        $body = $this->body();
        if (!array_key_exists($key, $body) || $body[$key] === null || $body[$key] === '') {
            return null;
        }
        return is_numeric($body[$key]) ? (float) $body[$key] : null;
    }

    public function boolInt(string $key, int $default = 0): int
    {
        $body = $this->body();
        if (!array_key_exists($key, $body) || $body[$key] === null) {
            return $default;
        }
        $val = $body[$key];
        if (is_bool($val)) {
            return $val ? 1 : 0;
        }
        if (is_numeric($val)) {
            return ((int) $val) !== 0 ? 1 : 0;
        }
        if (is_string($val)) {
            return in_array(strtolower(trim($val)), ['1', 'true', 'yes', 'on'], true) ? 1 : 0;
        }
        return $default;
    }

    /** @return list<string> */
    public function stringList(string $key): array
    {
        $body = $this->body();
        $val = $body[$key] ?? null;
        if (!is_array($val)) {
            return [];
        }
        $result = [];
        foreach ($val as $item) {
            if (is_scalar($item)) {
                $str = trim((string) $item);
                if ($str !== '') {
                    $result[] = $str;
                }
            }
        }
        return $result;
    }

    public function queryString(string $key, string $default = ''): string
    {
        if (!isset($_GET[$key]) || !is_scalar($_GET[$key])) {
            return $default;
        }
        return (string) $_GET[$key];
    }

    public function queryInt(string $key, int $default = 0): int
    {
        if (!isset($_GET[$key]) || !is_numeric($_GET[$key])) {
            return $default;
        }
        return (int) $_GET[$key];
    }

    public function nullableQueryInt(string $key): ?int
    {
        if (!isset($_GET[$key]) || $_GET[$key] === '' || !is_numeric($_GET[$key])) {
            return null;
        }
        return (int) $_GET[$key];
    }

    public function bearerToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';

        if ($header === '' && function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers)) {
                foreach ($headers as $name => $value) {
                    if (strtolower((string) $name) === 'authorization') {
                        $header = (string) $value;
                        break;
                    }
                }
            }
        }

        if ($header !== '' && preg_match('/^\s*Bearer\s+(.+)\s*$/i', $header, $matches) === 1) {
            return trim($matches[1]);
        }

        return null;
    }

    public function cookie(string $key): ?string
    {
        $val = $_COOKIE[$key] ?? null;
        return is_string($val) && $val !== '' ? $val : null;
    }

    public function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }
}
