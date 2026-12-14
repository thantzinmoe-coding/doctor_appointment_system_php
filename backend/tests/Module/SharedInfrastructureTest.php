<?php

declare(strict_types=1);

namespace Tests\Module;

use App\Shared\Application\Support\MediaUrl;
use App\Shared\Infrastructure\Cache\RedisClient;
use App\Shared\Infrastructure\Http\CorsPolicy;
use App\Shared\Infrastructure\Http\JwtService;
use App\Shared\Infrastructure\Http\Router;
use App\Shared\Infrastructure\Persistence\PdoConnectionFactory;
use App\Shared\Infrastructure\Storage\CloudinaryClient;
use RuntimeException;

final class SharedInfrastructureTest
{
    public static function run(): int
    {
        $assertions = 0;

        // 1. MediaUrl resolution and cache-busting behavior
        self::assertSame(
            'https://res.cloudinary.com/demo/image/upload/v1/das/doctors/doctor_65.jpg',
            MediaUrl::resolve('https://res.cloudinary.com/demo/image/upload/v1/das/doctors/doctor_65.jpg'),
            'MediaUrl::resolve keeps HTTPS CDN URLs unchanged'
        );
        self::assertSame(
            '/uploads/hospital1.jpg',
            MediaUrl::resolve('hospital1.jpg'),
            'MediaUrl::resolve prefixes legacy local filenames with /uploads/'
        );
        self::assertSame(
            '/uploads/doctor_1.jpg',
            MediaUrl::resolve('/DAS/uploads/doctor_1.jpg'),
            'MediaUrl::resolve normalizes legacy /DAS/uploads/ paths to /uploads/'
        );
        self::assertSame(
            '/uploads/custom-fallback.svg',
            MediaUrl::resolve('   ', '/uploads/custom-fallback.svg'),
            'MediaUrl::resolve returns fallback for blank paths'
        );
        self::assertSame(
            'https://res.cloudinary.com/demo/image/upload/v1/das/users/u1.png',
            MediaUrl::withCacheBuster('https://res.cloudinary.com/demo/image/upload/v1/das/users/u1.png'),
            'MediaUrl::withCacheBuster leaves remote HTTPS URLs unmodified'
        );
        $busted = MediaUrl::withCacheBuster('/uploads/avatar.jpg');
        if (!str_starts_with($busted, '/uploads/avatar.jpg?t=')) {
            throw new RuntimeException('Expected cache buster query string on local path');
        }
        $assertions += 6;

        // 2. PdoConnectionFactory PostgreSQL DATABASE_URL + PG* + single-database mode parsing
        $dbEnvKeys = [
            'DATABASE_URL', 'POSTGRES_URL', 'POSTGRESQL_URL', 'AIVEN_POSTGRES_URL',
            'PGHOST', 'PGPORT', 'PGUSER', 'PGPASSWORD', 'PGDATABASE', 'PGSSLMODE',
            'DB_HOST', 'DB_PORT', 'DB_USER', 'DB_PASS', 'DB_NAME', 'CHAT_DB_NAME',
            'DB_SSL_MODE', 'DB_SSL_CA', 'DB_SSL_CA_PEM', 'DB_SSL_VERIFY_CERT',
        ];
        $savedDbEnv = self::snapshotEnv($dbEnvKeys);
        try {
            self::clearEnv($dbEnvKeys);
            putenv('DATABASE_URL=postgresql://postgres:p%40ssword@pg-das.railway.internal:5432/railway?sslmode=require');
            $cfg = PdoConnectionFactory::parseConfigFromEnvironment();
            self::assertSame('pg-das.railway.internal', $cfg['host'], 'Parsed PostgreSQL host');
            self::assertSame(5432, $cfg['port'], 'Parsed PostgreSQL port');
            self::assertSame('postgres', $cfg['user'], 'Parsed PostgreSQL user');
            self::assertSame('p@ssword', $cfg['password'], 'Parsed URL-decoded PostgreSQL password');
            self::assertSame('railway', $cfg['database'], 'Parsed PostgreSQL database');
            self::assertSame('railway', $cfg['chat_database'], 'Single-database mode defaults chat_database to database');
            self::assertSame('require', $cfg['ssl_mode'], 'Parsed PostgreSQL sslmode=require');

            putenv('CHAT_DB_NAME=chat_db');
            $cfgLocalChat = PdoConnectionFactory::parseConfigFromEnvironment();
            self::assertSame('chat_db', $cfgLocalChat['chat_database'], 'Explicit CHAT_DB_NAME overrides single-db default');

            // Verify jdbc:postgresql:// prefix and ssl-mode=REQUIRED normalization
            putenv('CHAT_DB_NAME');
            putenv('DATABASE_URL=jdbc:postgresql://avnadmin:secret@pg-das.aivencloud.com:27965/defaultdb?ssl-mode=REQUIRED');
            $cfgJdbc = PdoConnectionFactory::parseConfigFromEnvironment();
            self::assertSame('pg-das.aivencloud.com', $cfgJdbc['host'], 'Normalized jdbc:postgresql host');
            self::assertSame(27965, $cfgJdbc['port'], 'Parsed custom PostgreSQL port');
            self::assertSame('require', $cfgJdbc['ssl_mode'], 'Normalized ssl-mode=REQUIRED to require');

            // Verify Railway PG* fallback when DATABASE_URL is absent
            putenv('DATABASE_URL');
            putenv('PGHOST=postgres.railway.internal');
            putenv('PGPORT=5432');
            putenv('PGUSER=postgres');
            putenv('PGPASSWORD=pgsecret');
            putenv('PGDATABASE=railway');
            $cfgPg = PdoConnectionFactory::parseConfigFromEnvironment();
            self::assertSame('postgres.railway.internal', $cfgPg['host'], 'Parsed Railway PGHOST');
            self::assertSame('railway', $cfgPg['database'], 'Parsed Railway PGDATABASE');
        } finally {
            self::restoreEnv($savedDbEnv);
        }
        $assertions += 13;

        // 3. RedisClient Redis Cloud rediss:// + ACL parsing
        $redisEnvKeys = [
            'REDIS_URL', 'REDIS_HOST', 'REDIS_PORT', 'REDIS_USERNAME',
            'REDIS_PASSWORD', 'REDIS_DB', 'REDIS_TLS', 'REDIS_TLS_VERIFY',
        ];
        $savedRedisEnv = self::snapshotEnv($redisEnvKeys);
        try {
            self::clearEnv($redisEnvKeys);
            putenv('REDIS_URL=rediss://default:s3cr%40t@redis-12345.cloud.redislabs.com:16379/2');
            $rcfg = RedisClient::parseConfigFromEnvironment();
            self::assertSame('redis-12345.cloud.redislabs.com', $rcfg['host'], 'Parsed Redis Cloud host');
            self::assertSame(16379, $rcfg['port'], 'Parsed Redis Cloud port');
            self::assertSame('default', $rcfg['username'], 'Parsed Redis Cloud ACL username');
            self::assertSame('s3cr@t', $rcfg['password'], 'Parsed Redis Cloud ACL password');
            self::assertSame(2, $rcfg['database'], 'Parsed Redis Cloud DB index');
            self::assertSame(true, $rcfg['tls'], 'rediss:// enables TLS');
        } finally {
            self::restoreEnv($savedRedisEnv);
        }
        $assertions += 6;

        // 4. CloudinaryClient folder routing and SHA-1 upload signature
        $cloudinary = new CloudinaryClient('demo-cloud', 'api-key-123', 'my-secret', 'das');
        if (!$cloudinary->isConfigured()) {
            throw new RuntimeException('Configured CloudinaryClient must return isConfigured() === true');
        }
        self::assertSame('das/doctors', $cloudinary->folderPath('doctors'), 'Doctors folder path');
        self::assertSame('das/hospitals', $cloudinary->folderPath('hospitals'), 'Hospitals folder path');
        self::assertSame('das/users', $cloudinary->folderPath('users'), 'Users folder path');
        self::assertSame(
            'https://res.cloudinary.com/demo-cloud/image/upload/das/hospitals/hospital_1.jpg',
            $cloudinary->deliveryUrl('hospitals', 'hospital_1', 'jpeg'),
            'Cloudinary deliveryUrl formats deterministic HTTPS URL'
        );

        $expectedSig = sha1('folder=das/doctors&overwrite=true&public_id=doctor_65&timestamp=1700000000my-secret');
        $actualSig = $cloudinary->buildSignature([
            'timestamp' => '1700000000',
            'public_id' => 'doctor_65',
            'folder' => 'das/doctors',
            'overwrite' => 'true',
        ]);
        self::assertSame($expectedSig, $actualSig, 'Cloudinary SHA-1 signature matches specification');
        $assertions += 6;

        // 5. HS256 JwtService signing, verification, tamper rejection, and type isolation
        $jwt = new JwtService('unit-test-secret-key-minimum-32-bytes', 900, 3600);
        $accessToken = $jwt->issueAccessToken([
            'actorId' => 42,
            'role' => 'doctor',
            'email' => 'doc@das.mm',
            'hospitalId' => null,
        ]);
        $verifiedAccess = $jwt->verify($accessToken, 'access');
        if ($verifiedAccess === null || (int) $verifiedAccess['sub'] !== 42 || $verifiedAccess['role'] !== 'doctor') {
            throw new RuntimeException('Expected valid access token claims');
        }
        self::assertSame(null, $jwt->verify($accessToken, 'refresh'), 'Access token rejected when refresh type expected');
        self::assertSame(null, $jwt->verify($accessToken . 'tampered', 'access'), 'Tampered JWT rejected');

        $refreshInfo = $jwt->issueRefreshToken([
            'actorId' => 7,
            'role' => 'hospital',
            'email' => 'admin@hosp.mm',
            'hospitalId' => 12,
        ]);
        $verifiedRefresh = $jwt->verify($refreshInfo['token'], 'refresh');
        if ($verifiedRefresh === null || (int) $verifiedRefresh['hospitalId'] !== 12) {
            throw new RuntimeException('Expected valid refresh token claims with hospitalId');
        }
        $assertions += 4;

        // 6. Method-aware Router with dynamic path parameters
        $router = new Router();
        $capturedId = null;
        $router->get('/api/doctors/{id}', static function (array $params) use (&$capturedId): void {
            $capturedId = $params['id'] ?? null;
        });
        $dispatched = $router->dispatch('GET', '/api/doctors/99');
        self::assertSame(true, $dispatched, 'Router matches parameterized GET route');
        self::assertSame('99', $capturedId, 'Router extracts {id} route parameter');
        self::assertSame(false, $router->dispatch('GET', '/api/unknown'), 'Router returns false on unmatched route');
        $assertions += 3;

        // 7. CorsPolicy origin matching (exact, trailing-slash normalization, subdomain wildcards)
        $cors = new CorsPolicy([
            'http://localhost:5173',
            'https://das-healthcare.example.com',
            'https://*.workers.dev',
        ]);
        self::assertSame(true, $cors->isOriginAllowed('http://localhost:5173'), 'CorsPolicy allows exact local origin');
        self::assertSame(true, $cors->isOriginAllowed('https://das-healthcare.example.com/'), 'CorsPolicy normalizes trailing slash');
        self::assertSame(true, $cors->isOriginAllowed('https://das.myteam.workers.dev'), 'CorsPolicy allows wildcard subdomain');
        self::assertSame(false, $cors->isOriginAllowed('https://evilworkers.dev'), 'CorsPolicy rejects spoofed domain suffix');
        self::assertSame(false, $cors->isOriginAllowed('https://attacker.com'), 'CorsPolicy rejects untrusted origin');
        $assertions += 5;

        return $assertions;
    }

    /**
     * @param list<string> $keys
     * @return array<string, string|false>
     */
    private static function snapshotEnv(array $keys): array
    {
        $saved = [];
        foreach ($keys as $k) {
            $saved[$k] = getenv($k);
        }
        return $saved;
    }

    /**
     * @param list<string> $keys
     */
    private static function clearEnv(array $keys): void
    {
        foreach ($keys as $k) {
            putenv($k);
        }
    }

    /**
     * @param array<string, string|false> $saved
     */
    private static function restoreEnv(array $saved): void
    {
        foreach ($saved as $k => $v) {
            putenv($v === false ? $k : "{$k}={$v}");
        }
    }

    private static function assertSame(mixed $expected, mixed $actual, string $message): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException(sprintf(
                'Assertion failed (%s): expected %s, got %s',
                $message,
                var_export($expected, true),
                var_export($actual, true)
            ));
        }
    }
}
