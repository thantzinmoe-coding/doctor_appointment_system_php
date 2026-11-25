<?php

declare(strict_types=1);

namespace Tests\Module;

use App\Shared\Application\Support\MediaUrl;
use App\Shared\Infrastructure\Cache\RedisClient;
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
            '/DAS/uploads/hospital1.jpg',
            MediaUrl::resolve('hospital1.jpg'),
            'MediaUrl::resolve prefixes legacy local filenames with /DAS/uploads/'
        );
        self::assertSame(
            '/DAS/uploads/custom-fallback.svg',
            MediaUrl::resolve('   ', '/DAS/uploads/custom-fallback.svg'),
            'MediaUrl::resolve returns fallback for blank paths'
        );
        self::assertSame(
            'https://res.cloudinary.com/demo/image/upload/v1/das/users/u1.png',
            MediaUrl::withCacheBuster('https://res.cloudinary.com/demo/image/upload/v1/das/users/u1.png'),
            'MediaUrl::withCacheBuster leaves remote HTTPS URLs unmodified'
        );
        $busted = MediaUrl::withCacheBuster('/DAS/uploads/avatar.jpg');
        if (!str_starts_with($busted, '/DAS/uploads/avatar.jpg?t=')) {
            throw new RuntimeException('Expected cache buster query string on local path');
        }
        $assertions += 5;

        // 2. PdoConnectionFactory Aiven DATABASE_URL + single-database mode parsing
        $dbEnvKeys = [
            'DATABASE_URL', 'MYSQL_URL', 'AIVEN_MYSQL_URL',
            'DB_HOST', 'DB_PORT', 'DB_USER', 'DB_PASS', 'DB_NAME', 'CHAT_DB_NAME',
            'DB_SSL_MODE', 'DB_SSL_CA', 'DB_SSL_CA_PEM', 'DB_SSL_VERIFY_CERT',
        ];
        $savedDbEnv = self::snapshotEnv($dbEnvKeys);
        try {
            self::clearEnv($dbEnvKeys);
            putenv('DATABASE_URL=mysql://avnadmin:p%40ssword@mysql-das.aivencloud.com:21432/defaultdb?ssl-mode=REQUIRED');
            $cfg = PdoConnectionFactory::parseConfigFromEnvironment();
            self::assertSame('mysql-das.aivencloud.com', $cfg['host'], 'Parsed Aiven host');
            self::assertSame(21432, $cfg['port'], 'Parsed Aiven custom port');
            self::assertSame('avnadmin', $cfg['user'], 'Parsed Aiven user');
            self::assertSame('p@ssword', $cfg['password'], 'Parsed URL-decoded Aiven password');
            self::assertSame('defaultdb', $cfg['database'], 'Parsed Aiven database');
            self::assertSame('defaultdb', $cfg['chat_database'], 'Single-database mode defaults chat_database to database');
            self::assertSame('required', $cfg['ssl_mode'], 'Parsed Aiven ssl-mode=REQUIRED');

            putenv('CHAT_DB_NAME=chat_db');
            $cfgLocalChat = PdoConnectionFactory::parseConfigFromEnvironment();
            self::assertSame('chat_db', $cfgLocalChat['chat_database'], 'Explicit CHAT_DB_NAME overrides single-db default');

            // Verify camelCase sslMode and jdbc: prefix compatibility
            putenv('CHAT_DB_NAME');
            putenv('DATABASE_URL=jdbc:mysql://avnadmin:secret@mysql-das.aivencloud.com:27965/doctor_appointment_system_db?sslMode=REQUIRED');
            $cfgJdbc = PdoConnectionFactory::parseConfigFromEnvironment();
            self::assertSame('mysql-das.aivencloud.com', $cfgJdbc['host'], 'Normalized jdbc:mysql host');
            self::assertSame('required', $cfgJdbc['ssl_mode'], 'Parsed camelCase sslMode=REQUIRED');
        } finally {
            self::restoreEnv($savedDbEnv);
        }
        $assertions += 10;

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
