<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence;

use PDO;

/**
 * Creates PDO PostgreSQL connections supporting local Docker, Railway PostgreSQL,
 * Neon, Supabase, and Aiven Managed PostgreSQL (including DATABASE_URL parsing,
 * PG* variables, custom ports, SSL/TLS CA certificates, and single-database mode).
 */
final class PdoConnectionFactory
{
    private ?PDO $defaultConnection = null;
    private ?PDO $chatConnection = null;

    /**
     * Parses PostgreSQL configuration from DATABASE_URL/POSTGRES_URL, PG* variables,
     * or discrete DB_* environment variables.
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
        $port = 5432;
        $user = 'postgres';
        $password = '';
        $database = 'project';
        $sslMode = '';

        $url = self::env('DATABASE_URL')
            ?? self::env('POSTGRES_URL')
            ?? self::env('POSTGRESQL_URL')
            ?? self::env('AIVEN_POSTGRES_URL');

        if ($url !== null) {
            // Normalize accidental JDBC prefixes such as "jdbc:postgresql://" or ":postgres://"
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
                    $mode = $queryParams['sslmode'] ?? $queryParams['ssl-mode'] ?? '';
                    if (is_string($mode) && $mode !== '') {
                        $sslMode = self::normalizeSslMode($mode);
                    }
                }
            }
        }

        // Standard libpq / Railway PostgreSQL PG* variables (used when URL is absent or overridden)
        if ($url === null) {
            $pgHost = self::env('PGHOST');
            if ($pgHost !== null) {
                $host = $pgHost;
            }
            $pgPort = self::env('PGPORT');
            if ($pgPort !== null && is_numeric($pgPort)) {
                $port = (int) $pgPort;
            }
            $pgUser = self::env('PGUSER');
            if ($pgUser !== null) {
                $user = $pgUser;
            }
            $pgPass = getenv('PGPASSWORD');
            if ($pgPass !== false && $pgPass !== '') {
                $password = (string) $pgPass;
            }
            $pgDb = self::env('PGDATABASE');
            if ($pgDb !== null) {
                $database = $pgDb;
            }
            $pgSslMode = self::env('PGSSLMODE');
            if ($pgSslMode !== null) {
                $sslMode = self::normalizeSslMode($pgSslMode);
            }
        }

        // Discrete DB_* variables override URL/PG* values when explicitly provided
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
            $sslMode = self::normalizeSslMode($envSslMode);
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
            'pgsql:host=%s;port=%d;dbname=%s',
            $cfg['host'],
            $cfg['port'],
            $dbName
        );

        $sslMode = $cfg['ssl_mode'];
        if ($cfg['ssl_ca'] !== null) {
            if ($sslMode === '' || ($cfg['ssl_verify_cert'] && $sslMode === 'require')) {
                $sslMode = $cfg['ssl_verify_cert'] ? 'verify-ca' : 'require';
            }
            $dsn .= ';sslmode=' . $sslMode . ';sslrootcert=' . $cfg['ssl_ca'];
        } elseif ($sslMode !== '') {
            $dsn .= ';sslmode=' . $sslMode;
            if (in_array($sslMode, ['verify-ca', 'verify-full'], true) && is_file('/etc/ssl/certs/ca-certificates.crt')) {
                $dsn .= ';sslrootcert=/etc/ssl/certs/ca-certificates.crt';
            }
        }

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];

        $pdo = new PDO($dsn, $cfg['user'], $cfg['password'], $options);
        $pdo->exec("SET NAMES 'UTF8'");
        return $pdo;
    }

    private static function normalizeSslMode(string $mode): string
    {
        $normalized = strtolower(trim($mode));
        return match ($normalized) {
            'required', 'true', '1' => 'require',
            'verify_ca' => 'verify-ca',
            'verify_identity', 'verify_full' => 'verify-full',
            'disabled', 'false', '0' => 'disable',
            default => $normalized,
        };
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
