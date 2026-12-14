<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Cache;

use RuntimeException;

/**
 * Lightweight, zero-dependency RESP2 TCP/TLS client for local Redis and Redis Cloud
 * (supports REDIS_URL, rediss:// TLS, and Redis 6+ ACL username + password authentication).
 */
final class RedisClient
{
    /** @var resource|null */
    private $socket = null;

    public function __construct(
        private readonly string $host = 'redis',
        private readonly int $port = 6379,
        private readonly string $password = '',
        private readonly int $database = 0,
        private readonly float $timeoutSeconds = 3.0,
        private readonly string $username = '',
        private readonly bool $useTls = false,
        private readonly bool $verifyTlsPeer = true
    ) {
    }

    /**
     * Parses Redis connection parameters from REDIS_URL or discrete REDIS_* environment variables.
     *
     * @return array{
     *   host:string,
     *   port:int,
     *   username:string,
     *   password:string,
     *   database:int,
     *   tls:bool,
     *   verify_tls:bool
     * }
     */
    public static function parseConfigFromEnvironment(): array
    {
        $host = 'redis';
        $port = 6379;
        $username = '';
        $password = '';
        $db = 0;
        $tls = false;

        $url = self::env('REDIS_URL');
        if ($url !== null) {
            $parsed = parse_url($url);
            if (is_array($parsed)) {
                $scheme = strtolower((string) ($parsed['scheme'] ?? 'redis'));
                $tls = $scheme === 'rediss' || $scheme === 'tls';
                if (!empty($parsed['host'])) {
                    $host = (string) $parsed['host'];
                }
                if (!empty($parsed['port'])) {
                    $port = (int) $parsed['port'];
                }
                if (isset($parsed['user']) && $parsed['user'] !== '') {
                    $username = rawurldecode((string) $parsed['user']);
                }
                if (isset($parsed['pass']) && $parsed['pass'] !== '') {
                    $password = rawurldecode((string) $parsed['pass']);
                }
                if (!empty($parsed['path'])) {
                    $dbSegment = ltrim((string) $parsed['path'], '/');
                    if ($dbSegment !== '' && is_numeric($dbSegment)) {
                        $db = (int) $dbSegment;
                    }
                }
            }
        }

        $envHost = self::env('REDIS_HOST');
        if ($envHost !== null) {
            $host = $envHost;
        }
        $envPort = self::env('REDIS_PORT');
        if ($envPort !== null && is_numeric($envPort)) {
            $port = (int) $envPort;
        }
        $envUser = self::env('REDIS_USERNAME');
        if ($envUser !== null) {
            $username = $envUser;
        }
        $envPass = self::env('REDIS_PASSWORD');
        if ($envPass !== null) {
            $password = $envPass;
        }
        $envDb = self::env('REDIS_DB');
        if ($envDb !== null && is_numeric($envDb)) {
            $db = (int) $envDb;
        }
        $envTls = self::env('REDIS_TLS');
        if ($envTls !== null) {
            $tls = in_array(strtolower($envTls), ['1', 'true', 'yes', 'on'], true);
        }

        $envVerify = self::env('REDIS_TLS_VERIFY');
        $verifyTls = $envVerify === null
            ? true
            : in_array(strtolower($envVerify), ['1', 'true', 'yes', 'on'], true);

        return [
            'host' => $host,
            'port' => $port,
            'username' => $username,
            'password' => $password,
            'database' => $db,
            'tls' => $tls,
            'verify_tls' => $verifyTls,
        ];
    }

    public static function fromEnvironment(): self
    {
        $cfg = self::parseConfigFromEnvironment();
        return new self(
            $cfg['host'],
            $cfg['port'],
            $cfg['password'],
            $cfg['database'],
            3.0,
            $cfg['username'],
            $cfg['tls'],
            $cfg['verify_tls']
        );
    }

    public function ping(): bool
    {
        return $this->command(['PING']) === 'PONG';
    }

    public function get(string $key): ?string
    {
        $res = $this->command(['GET', $key]);
        return is_string($res) ? $res : null;
    }

    public function setEx(string $key, int $ttlSeconds, string $value): bool
    {
        $ttl = max(1, $ttlSeconds);
        return $this->command(['SET', $key, $value, 'EX', (string) $ttl]) === 'OK';
    }

    public function del(string ...$keys): int
    {
        if ($keys === []) {
            return 0;
        }
        $res = $this->command(array_merge(['DEL'], array_values($keys)));
        return is_int($res) ? $res : 0;
    }

    public function ttl(string $key): int
    {
        $res = $this->command(['TTL', $key]);
        return is_int($res) ? $res : -2;
    }

    public function exists(string $key): bool
    {
        $res = $this->command(['EXISTS', $key]);
        return is_int($res) && $res > 0;
    }

    /**
     * Execute a raw RESP2 command and return its parsed reply.
     *
     * @param list<string> $args
     * @return string|int|array<int, mixed>|null
     */
    public function command(array $args): string|int|array|null
    {
        $this->ensureConnected();
        $payload = $this->encodeCommand($args);
        $this->writeAll($payload);
        return $this->readReply();
    }

    public function close(): void
    {
        if (is_resource($this->socket)) {
            @fclose($this->socket);
        }
        $this->socket = null;
    }

    public function __destruct()
    {
        $this->close();
    }

    private function ensureConnected(): void
    {
        if (is_resource($this->socket) && !feof($this->socket)) {
            return;
        }

        $scheme = $this->useTls ? 'tls' : 'tcp';
        $remote = sprintf('%s://%s:%d', $scheme, $this->host, $this->port);
        $contextOptions = [];
        if ($this->useTls) {
            $contextOptions['ssl'] = [
                'verify_peer' => $this->verifyTlsPeer,
                'verify_peer_name' => $this->verifyTlsPeer,
                'allow_self_signed' => !$this->verifyTlsPeer,
                'SNI_enabled' => true,
                'peer_name' => $this->host,
            ];
        }
        $context = stream_context_create($contextOptions);

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            $remote,
            $errno,
            $errstr,
            $this->timeoutSeconds,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (!is_resource($socket)) {
            throw new RuntimeException(sprintf('Unable to connect to Redis at %s (%s)', $remote, $errstr));
        }

        stream_set_timeout($socket, (int) $this->timeoutSeconds, (int) (($this->timeoutSeconds - floor($this->timeoutSeconds)) * 1000000));
        $this->socket = $socket;

        if ($this->password !== '') {
            $authArgs = $this->username !== ''
                ? ['AUTH', $this->username, $this->password]
                : ['AUTH', $this->password];
            $this->writeAll($this->encodeCommand($authArgs));
            $this->readReply();
        }

        if ($this->database > 0) {
            $this->writeAll($this->encodeCommand(['SELECT', (string) $this->database]));
            $this->readReply();
        }
    }

    /** @param list<string> $args */
    private function encodeCommand(array $args): string
    {
        $buf = '*' . count($args) . "\r\n";
        foreach ($args as $arg) {
            $buf .= '$' . strlen($arg) . "\r\n" . $arg . "\r\n";
        }
        return $buf;
    }

    private function writeAll(string $data): void
    {
        if (!is_resource($this->socket)) {
            throw new RuntimeException('Redis socket is not connected.');
        }

        $total = strlen($data);
        $written = 0;
        while ($written < $total) {
            $chunk = @fwrite($this->socket, substr($data, $written));
            if ($chunk === false || $chunk === 0) {
                $this->close();
                throw new RuntimeException('Failed writing command to Redis.');
            }
            $written += $chunk;
        }
    }

    /** @return string|int|array<int, mixed>|null */
    private function readReply(): string|int|array|null
    {
        $line = $this->readLine();
        if ($line === '') {
            throw new RuntimeException('Empty response from Redis.');
        }

        $prefix = $line[0];
        $body = substr($line, 1);

        if ($prefix === '+') {
            return $body;
        }

        if ($prefix === '-') {
            throw new RuntimeException('Redis error: ' . $body);
        }

        if ($prefix === ':') {
            return (int) $body;
        }

        if ($prefix === '$') {
            $length = (int) $body;
            if ($length < 0) {
                return null;
            }
            $data = $this->readExact($length);
            $this->readExact(2); // trailing CRLF
            return $data;
        }

        if ($prefix === '*') {
            $count = (int) $body;
            if ($count < 0) {
                return null;
            }
            $items = [];
            for ($i = 0; $i < $count; $i++) {
                $items[] = $this->readReply();
            }
            return $items;
        }

        throw new RuntimeException('Unexpected Redis protocol prefix: ' . $prefix);
    }

    private function readLine(): string
    {
        if (!is_resource($this->socket)) {
            throw new RuntimeException('Redis socket is not connected.');
        }

        $line = fgets($this->socket);
        if ($line === false) {
            $this->close();
            throw new RuntimeException('Failed reading line from Redis.');
        }

        return rtrim($line, "\r\n");
    }

    private function readExact(int $length): string
    {
        if (!is_resource($this->socket)) {
            throw new RuntimeException('Redis socket is not connected.');
        }

        $buffer = '';
        $remaining = $length;
        while ($remaining > 0) {
            $chunk = fread($this->socket, $remaining);
            if ($chunk === false || $chunk === '') {
                $this->close();
                throw new RuntimeException('Unexpected EOF while reading from Redis.');
            }
            $buffer .= $chunk;
            $remaining -= strlen($chunk);
        }

        return $buffer;
    }

    private static function env(string $key): ?string
    {
        $val = getenv($key);
        if ($val === false) {
            return null;
        }
        $trimmed = trim((string) $val);
        return $trimmed !== '' ? $trimmed : null;
    }
}
