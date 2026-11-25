<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence;

use PDO;

/**
 * Creates PDO MySQL connections supporting local Docker, Railway, and Aiven Managed MySQL
 * (including DATABASE_URL parsing, custom ports, SSL/TLS CA certificates, and single-database mode).
 */
final class PdoConnectionFactory
{
    private ?PDO $defaultConnection = null;
    private ?PDO $chatConnection = null;

    /**
     * Parses MySQL configuration from DATABASE_URL/MYSQL_URL or discrete DB_* environment variables.
     *
     * @return array{
     *   host:string,
     *   port:int,
     *   user:string,
     *   password:string,
     *   database:string,
     *   chat_database:string,
     *   ssl_mode:string,
     *   ssl_ca:?string,
     *   ssl_verify_cert:bool
     * }
     */
    public static function parseConfigFromEnvironment(): array
    {
        $host = 'localhost';
        $port = 3306;
        $user = 'root';
        $password = '';
        $database = 'project';
        $sslMode = '';

        $url = self::env('DATABASE_URL') ?? self::env('MYSQL_URL') ?? self::env('AIVEN_MYSQL_URL');
        if ($url !== null) {
            // Normalize accidental JDBC prefixes such as "jdbc:mysql://" or ":mysql://"
            $normalizedUrl = preg_replace('/^(?:jdbc)?:/i', '', $url) ?? $url;
            $parsed = parse_url($normalizedUrl);
            if (is_array($parsed)) {
                if (!empty($parsed['host'])) {
                    $host = (string) $parsed['host'];
                }
                if (!empty($parsed['port'])) {
                    $port = (int) $parsed['port'];
                }
                if (isset($parsed['user'])) {
                    $user = rawurldecode((string) $parsed['user']);
                }
                if (isset($parsed['pass'])) {
                    $password = rawurldecode((string) $parsed['pass']);
                }
                if (!empty($parsed['path'])) {
                    $dbPath = ltrim((string) $parsed['path'], '/');
                    if ($dbPath !== '') {
                        $database = $dbPath;
                    }
                }
                if (!empty($parsed['query'])) {
                    $queryParams = [];
                    parse_str((string) $parsed['query'], $queryParams);
                    $queryParams = array_change_key_case($queryParams, CASE_LOWER);
                    $mode = $queryParams['ssl-mode'] ?? $queryParams['sslmode'] ?? '';
                    if (is_string($mode) && $mode !== '') {
                        $sslMode = strtolower(trim($mode));
                    }
                }
            }
        }

        // Discrete DB_* variables override URL values when explicitly provided
        $envHost = self::env('DB_HOST');
        if ($envHost !== null) {
            $host = $envHost;
        }
        $envPort = self::env('DB_PORT');
        if ($envPort !== null && is_numeric($envPort)) {
            $port = (int) $envPort;
        }
        $envUser = self::env('DB_USER');
        if ($envUser !== null) {
            $user = $envUser;
        }
        $envPass = getenv('DB_PASS');
        if ($envPass !== false && ($envPass !== '' || $url === null)) {
            $password = (string) $envPass;
        }
        $envDb = self::env('DB_NAME');
        if ($envDb !== null) {
            $database = $envDb;
        }

        // Single-database cloud default: CHAT_DB_NAME defaults to main DB_NAME unless explicitly overridden
        $chatDatabase = self::env('CHAT_DB_NAME') ?? $database;

        $envSslMode = self::env('DB_SSL_MODE');
        if ($envSslMode !== null) {
            $sslMode = strtolower($envSslMode);
        }

        $sslCa = self::resolveSslCaPath();
        $envVerify = self::env('DB_SSL_VERIFY_CERT');
        if ($envVerify !== null) {
            $sslVerifyCert = in_array(strtolower($envVerify), ['1', 'true', 'yes', 'on'], true);
        } else {
            // Verify certificate strictly when an explicit CA certificate is provided
            $sslVerifyCert = $sslCa !== null;
        }

        return [
            'host' => $host,
            'port' => $port,
            'user' => $user,
            'password' => $password,
            'database' => $database,
            'chat_database' => $chatDatabase,
            'ssl_mode' => $sslMode,
            'ssl_ca' => $sslCa,
            'ssl_verify_cert' => $sslVerifyCert,
        ];
    }

    public static function host(): string
    {
        return self::parseConfigFromEnvironment()['host'];
    }

    public static function port(): int
    {
        return self::parseConfigFromEnvironment()['port'];
    }

    public static function user(): string
    {
        return self::parseConfigFromEnvironment()['user'];
    }

    public static function password(): string
    {
        return self::parseConfigFromEnvironment()['password'];
    }

    public static function databaseName(): string
    {
        return self::parseConfigFromEnvironment()['database'];
    }

    public static function chatDatabaseName(): string
    {
        return self::parseConfigFromEnvironment()['chat_database'];
    }

    public function defaultConnection(): PDO
    {
        if ($this->defaultConnection === null) {
            $this->defaultConnection = $this->createConnection(self::databaseName());
        }
        return $this->defaultConnection;
    }

    public function chatConnection(): PDO
    {
        if ($this->chatConnection === null) {
            $cfg = self::parseConfigFromEnvironment();
            if ($cfg['chat_database'] === $cfg['database']) {
                $this->chatConnection = $this->defaultConnection();
            } else {
                $this->chatConnection = $this->createConnection($cfg['chat_database']);
            }
        }
        return $this->chatConnection;
    }

    private function createConnection(string $dbName): PDO
    {
        $cfg = self::parseConfigFromEnvironment();
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $cfg['host'],
            $cfg['port'],
            $dbName
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];

        $sslRequired = in_array($cfg['ssl_mode'], ['required', 'verify_ca', 'verify_identity', 'true', '1'], true);
        if ($cfg['ssl_ca'] !== null) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $cfg['ssl_ca'];
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = $cfg['ssl_verify_cert'];
        } elseif ($sslRequired) {
            if (is_file('/etc/ssl/certs/ca-certificates.crt')) {
                $options[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
            } else {
                $options[PDO::MYSQL_ATTR_SSL_CIPHER] = 'DEFAULT';
            }
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = $cfg['ssl_verify_cert'];
        }

        return new PDO($dsn, $cfg['user'], $cfg['password'], $options);
    }

    private static function resolveSslCaPath(): ?string
    {
        $caFile = self::env('DB_SSL_CA');
        if ($caFile !== null && is_file($caFile)) {
            return $caFile;
        }

        $caPem = self::env('DB_SSL_CA_PEM');
        if ($caPem === null) {
            return null;
        }

        // Allow passing either literal PEM (with real or escaped \n newlines) or base64-encoded PEM
        $pemText = str_contains($caPem, 'BEGIN CERTIFICATE')
            ? str_replace('\n', "\n", $caPem)
            : (string) base64_decode($caPem, true);

        if (!str_contains($pemText, 'BEGIN CERTIFICATE')) {
            return null;
        }

        $targetPath = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'das-db-ca.pem';
        if (!is_file($targetPath) || @file_get_contents($targetPath) !== $pemText) {
            @file_put_contents($targetPath, $pemText);
            @chmod($targetPath, 0600);
        }

        return is_file($targetPath) ? $targetPath : null;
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
