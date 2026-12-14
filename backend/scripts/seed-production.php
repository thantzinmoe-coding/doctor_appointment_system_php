#!/usr/bin/env php
<?php

declare(strict_types=1);

use App\Shared\Infrastructure\Persistence\PdoConnectionFactory;
use App\Shared\Infrastructure\Storage\CloudinaryClient;

/**
 * Production Seeding & Cloudinary Asset Migration Script for DAS (Railway + PostgreSQL + Cloudinary).
 *
 * What it does:
 *  1. Reads ONLY `hospitals`, `admins`, `doctors`, and `doctor_hospital` from either:
 *     - Local Docker PostgreSQL (default: SOURCE_DB_HOST=127.0.0.1, SOURCE_DB_PORT=5432, SOURCE_DB_USER=postgres, SOURCE_DB_NAME=project), OR
 *     - SQL dump file (`--from-sql` -> default `database/local_seed_postgres.sql`, falling back to `database/project(1).sql`).
 *  2. Uploads every hospital image to Cloudinary folder `<CLOUDINARY_FOLDER>/hospitals` (default `das/hospitals`)
 *     and every doctor image to `<CLOUDINARY_FOLDER>/doctors` (default `das/doctors`) with deterministic public IDs
 *     so repeated runs are idempotent.
 *  3. Applies `database/production_schema.sql` (PostgreSQL single-DB schema with all 9 tables including `messages`)
 *     to target PostgreSQL (`DATABASE_URL` / `POSTGRES_URL` / `PG*` / `DB_*` + `DB_SSL_*`).
 *  4. Upserts `hospitals`, `admins`, `doctors`, and `doctor_hospital` into PostgreSQL and syncs identity sequences.
 *  5. Leaves `users`, `booking`, `patients`, `emergency_requests`, and `messages` empty for a clean launch.
 *
 * Usage:
 *   php backend/scripts/seed-production.php --dry-run
 *   php backend/scripts/seed-production.php --from-sql --dry-run
 *   php backend/scripts/seed-production.php --env-file=.env.production
 *   php backend/scripts/seed-production.php --from-sql --env-file=.env.production
 */

$backendDir = dirname(__DIR__);
$repoRoot = dirname(__DIR__, 2);
require $backendDir . '/vendor/autoload.php';

// ---------------------------------------------------------------------------
// 1. Parse CLI arguments
// ---------------------------------------------------------------------------
$dryRun = false;
$skipCloudinary = false;
$fromSql = false;
$sqlDumpPath = is_file($repoRoot . '/database/local_seed_postgres.sql')
    ? $repoRoot . '/database/local_seed_postgres.sql'
    : $repoRoot . '/database/project(1).sql';
$envFilePath = null;

foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--help' || $arg === '-h') {
        printUsage();
        exit(0);
    } elseif ($arg === '--dry-run') {
        $dryRun = true;
    } elseif ($arg === '--skip-cloudinary') {
        $skipCloudinary = true;
    } elseif ($arg === '--from-sql') {
        $fromSql = true;
    } elseif (str_starts_with($arg, '--from-sql=')) {
        $fromSql = true;
        $sqlDumpPath = resolvePath(substr($arg, strlen('--from-sql=')), $repoRoot);
    } elseif (str_starts_with($arg, '--env-file=')) {
        $envFilePath = resolvePath(substr($arg, strlen('--env-file=')), $repoRoot);
    } else {
        fwrite(STDERR, "[ERROR] Unknown option: {$arg}\n");
        printUsage();
        exit(1);
    }
}

if ($envFilePath !== null) {
    loadEnvFile($envFilePath);
}

$uploadsDir = $backendDir . '/public/uploads';
$schemaPath = $repoRoot . '/database/production_schema.sql';

if (!is_dir($uploadsDir)) {
    fwrite(STDERR, "[ERROR] Uploads directory not found: {$uploadsDir}\n");
    exit(1);
}
if (!is_file($schemaPath)) {
    fwrite(STDERR, "[ERROR] Production schema SQL not found: {$schemaPath}\n");
    exit(1);
}

echo "=================================================================\n";
echo " DAS Production Seeder (PostgreSQL + Cloudinary)\n";
echo " Mode: " . ($dryRun ? 'DRY RUN (no remote changes)' : 'LIVE EXECUTION') . "\n";
echo " Source: " . ($fromSql ? "SQL dump ({$sqlDumpPath})" : 'Local Docker PostgreSQL') . "\n";
echo "=================================================================\n\n";

// ---------------------------------------------------------------------------
// 2. Load source records (ONLY hospitals, admins, doctors, doctor_hospital)
// ---------------------------------------------------------------------------
try {
    if ($fromSql) {
        $sourceData = loadSourceDataFromSql($sqlDumpPath);
    } else {
        $sourceData = loadSourceDataFromDockerPostgres();
    }
} catch (Throwable $e) {
    fwrite(STDERR, "[ERROR] Failed to read source data: {$e->getMessage()}\n");
    if (!$fromSql) {
        fwrite(STDERR, "        Tip: Start local Docker PostgreSQL (`docker compose up -d db`) OR re-run with `--from-sql`.\n");
    }
    exit(1);
}

echo sprintf(
    "[SOURCE] Loaded rows: hospitals=%d, admins=%d, doctors=%d, doctor_hospital=%d\n",
    count($sourceData['hospitals']),
    count($sourceData['admins']),
    count($sourceData['doctors']),
    count($sourceData['doctor_hospital'])
);
echo "[SOURCE] Excluded (clean launch): users, booking, patients, emergency_requests, messages\n\n";

// ---------------------------------------------------------------------------
// 3. Plan / execute Cloudinary uploads (das/hospitals & das/doctors)
// ---------------------------------------------------------------------------
$cloudinary = CloudinaryClient::fromEnvironment();
$hospitalsFolder = $cloudinary->folderPath('hospitals');
$doctorsFolder = $cloudinary->folderPath('doctors');
$usersFolder = $cloudinary->folderPath('users');

echo "[CLOUDINARY] Target folders: hospitals={$hospitalsFolder}, doctors={$doctorsFolder}, users={$usersFolder} (runtime uploads)\n";

$missingAssets = [];
$hospitalPlans = [];
foreach ($sourceData['hospitals'] as $idx => $row) {
    $hospitalId = (int) $row['hospital_id'];
    $rawImage = trim((string) ($row['profile_image'] ?? ''));
    $plan = buildAssetPlan($rawImage, $uploadsDir, 'hospitals', 'hospital_' . $hospitalId);
    $hospitalPlans[$idx] = $plan;
    if ($plan['status'] === 'missing') {
        $missingAssets[] = "hospital #{$hospitalId}: {$rawImage}";
    }
}

$doctorPlans = [];
foreach ($sourceData['doctors'] as $idx => $row) {
    $doctorId = (int) $row['doctor_id'];
    $rawImage = trim((string) ($row['profile_image'] ?? ''));
    $plan = buildAssetPlan($rawImage, $uploadsDir, 'doctors', 'doctor_' . $doctorId);
    $doctorPlans[$idx] = $plan;
    if ($plan['status'] === 'missing') {
        $missingAssets[] = "doctor #{$doctorId}: {$rawImage}";
    }
}

$hospitalUploadCount = count(array_filter($hospitalPlans, static fn (array $p): bool => $p['status'] === 'upload'));
$doctorUploadCount = count(array_filter($doctorPlans, static fn (array $p): bool => $p['status'] === 'upload'));
$alreadyRemoteCount = count(array_filter(
    array_merge($hospitalPlans, $doctorPlans),
    static fn (array $p): bool => $p['status'] === 'remote'
));

echo sprintf(
    "[CLOUDINARY] Assets verified: hospitals_to_upload=%d, doctors_to_upload=%d, already_remote=%d, missing=%d\n",
    $hospitalUploadCount,
    $doctorUploadCount,
    $alreadyRemoteCount,
    count($missingAssets)
);

if ($missingAssets !== []) {
    fwrite(STDERR, "[WARNING] Missing local asset files:\n");
    foreach ($missingAssets as $missing) {
        fwrite(STDERR, "  - {$missing}\n");
    }
}

if ($dryRun) {
    $targetCfg = PdoConnectionFactory::parseConfigFromEnvironment();
    echo "\n[DRY RUN] Cloudinary configured: " . ($cloudinary->isConfigured() ? 'YES' : 'NO (set CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, CLOUDINARY_API_SECRET)') . "\n";
    echo sprintf(
        "[DRY RUN] Target PostgreSQL parsed: host=%s port=%d db=%s chat_db=%s ssl_mode=%s\n",
        $targetCfg['host'],
        $targetCfg['port'],
        $targetCfg['database'],
        $targetCfg['chat_database'],
        $targetCfg['ssl_mode'] !== '' ? $targetCfg['ssl_mode'] : '(none)'
    );

    if (isset($sourceData['hospitals'][0])) {
        $sampleH = $sourceData['hospitals'][0];
        $sampleHPlan = $hospitalPlans[0];
        echo sprintf(
            "[DRY RUN] Sample hospital #%d: '%s' -> %s/%s\n",
            (int) $sampleH['hospital_id'],
            (string) $sampleH['profile_image'],
            $hospitalsFolder,
            $sampleHPlan['public_id']
        );
    }
    if (isset($sourceData['doctors'][0])) {
        $sampleD = $sourceData['doctors'][0];
        $sampleDPlan = $doctorPlans[0];
        echo sprintf(
            "[DRY RUN] Sample doctor #%d: '%s' -> %s/%s\n",
            (int) $sampleD['doctor_id'],
            (string) $sampleD['profile_image'],
            $doctorsFolder,
            $sampleDPlan['public_id']
        );
    }

    echo "\n[DRY RUN] Completed without modifying Cloudinary or target PostgreSQL.\n";
    exit($missingAssets === [] ? 0 : 1);
}

if ($missingAssets !== []) {
    fwrite(STDERR, "[ERROR] Aborting live run because local image files are missing.\n");
    exit(1);
}

if (!$skipCloudinary) {
    if (!$cloudinary->isConfigured()) {
        fwrite(STDERR, "[ERROR] Cloudinary credentials are not configured.\n");
        fwrite(STDERR, "        Set CLOUDINARY_URL or CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, CLOUDINARY_API_SECRET (or pass --skip-cloudinary).\n");
        exit(1);
    }

    echo "\n[CLOUDINARY] Uploading hospital images to {$hospitalsFolder}...\n";
    $uploadedHospitals = 0;
    foreach ($sourceData['hospitals'] as $idx => &$hospital) {
        $plan = $hospitalPlans[$idx];
        if ($plan['status'] !== 'upload') {
            continue;
        }
        $secureUrl = $cloudinary->uploadImage(
            $plan['local_path'],
            'hospitals',
            $plan['public_id'],
            true,
            $plan['filename']
        );
        if ($secureUrl === null) {
            fwrite(STDERR, sprintf(
                "[ERROR] Failed uploading hospital #%d image (%s)\n",
                (int) $hospital['hospital_id'],
                $plan['filename']
            ));
            exit(1);
        }
        $hospital['profile_image'] = $secureUrl;
        $uploadedHospitals++;
        echo sprintf("  [%d/%d] hospital_%d -> %s\n", $uploadedHospitals, $hospitalUploadCount, (int) $hospital['hospital_id'], $secureUrl);
    }
    unset($hospital);

    echo "\n[CLOUDINARY] Uploading doctor images to {$doctorsFolder}...\n";
    $uploadedDoctors = 0;
    foreach ($sourceData['doctors'] as $idx => &$doctor) {
        $plan = $doctorPlans[$idx];
        if ($plan['status'] !== 'upload') {
            continue;
        }
        $secureUrl = $cloudinary->uploadImage(
            $plan['local_path'],
            'doctors',
            $plan['public_id'],
            true,
            $plan['filename']
        );
        if ($secureUrl === null) {
            fwrite(STDERR, sprintf(
                "[ERROR] Failed uploading doctor #%d image (%s)\n",
                (int) $doctor['doctor_id'],
                $plan['filename']
            ));
            exit(1);
        }
        $doctor['profile_image'] = $secureUrl;
        $uploadedDoctors++;
        echo sprintf("  [%d/%d] doctor_%d -> %s\n", $uploadedDoctors, $doctorUploadCount, (int) $doctor['doctor_id'], $secureUrl);
    }
    unset($doctor);
} else {
    if ($cloudinary->cloudName() !== '') {
        echo "\n[CLOUDINARY] Skipping uploads (--skip-cloudinary); mapping rows to existing Cloudinary delivery URLs...\n";
        $mappedHospitals = 0;
        foreach ($sourceData['hospitals'] as $idx => &$hospital) {
            $plan = $hospitalPlans[$idx];
            if ($plan['status'] !== 'upload') {
                continue;
            }
            $ext = strtolower((string) pathinfo($plan['filename'], PATHINFO_EXTENSION));
            $hospital['profile_image'] = $cloudinary->deliveryUrl('hospitals', $plan['public_id'], $ext);
            $mappedHospitals++;
        }
        unset($hospital);

        $mappedDoctors = 0;
        foreach ($sourceData['doctors'] as $idx => &$doctor) {
            $plan = $doctorPlans[$idx];
            if ($plan['status'] !== 'upload') {
                continue;
            }
            $ext = strtolower((string) pathinfo($plan['filename'], PATHINFO_EXTENSION));
            $doctor['profile_image'] = $cloudinary->deliveryUrl('doctors', $plan['public_id'], $ext);
            $mappedDoctors++;
        }
        unset($doctor);

        echo sprintf(
            "[CLOUDINARY] Mapped existing URLs without re-uploading: hospitals=%d (%s), doctors=%d (%s)\n",
            $mappedHospitals,
            $hospitalsFolder,
            $mappedDoctors,
            $doctorsFolder
        );
    } else {
        echo "\n[CLOUDINARY] Skipped (--skip-cloudinary; CLOUDINARY_CLOUD_NAME not set, keeping source image paths).\n";
    }
}

// ---------------------------------------------------------------------------
// 4. Connect to target PostgreSQL, apply production schema, and upsert data
// ---------------------------------------------------------------------------
$hasExplicitTarget = (getenv('DATABASE_URL') !== false && trim((string) getenv('DATABASE_URL')) !== '')
    || (getenv('POSTGRES_URL') !== false && trim((string) getenv('POSTGRES_URL')) !== '')
    || (getenv('POSTGRESQL_URL') !== false && trim((string) getenv('POSTGRESQL_URL')) !== '')
    || (getenv('AIVEN_POSTGRES_URL') !== false && trim((string) getenv('AIVEN_POSTGRES_URL')) !== '')
    || (getenv('PGHOST') !== false && trim((string) getenv('PGHOST')) !== '')
    || (getenv('DB_HOST') !== false && trim((string) getenv('DB_HOST')) !== '');

if (!$hasExplicitTarget) {
    fwrite(STDERR, "\n[ERROR] No target database configured. Set DATABASE_URL (PostgreSQL URI) or DB_HOST/DB_PORT/DB_USER/DB_PASS/DB_NAME.\n");
    exit(1);
}

$targetCfg = PdoConnectionFactory::parseConfigFromEnvironment();
echo sprintf(
    "\n[TARGET DB] Connecting to PostgreSQL %s:%d/%s (ssl_mode=%s)...\n",
    $targetCfg['host'],
    $targetCfg['port'],
    $targetCfg['database'],
    $targetCfg['ssl_mode'] !== '' ? $targetCfg['ssl_mode'] : 'default'
);

try {
    $factory = new PdoConnectionFactory();
    $targetPdo = $factory->defaultConnection();
} catch (Throwable $e) {
    fwrite(STDERR, "[ERROR] Could not connect to target PostgreSQL: {$e->getMessage()}\n");
    exit(1);
}

echo "[TARGET DB] Applying schema from database/production_schema.sql...\n";
try {
    $schemaSql = (string) file_get_contents($schemaPath);
    $statements = splitSqlStatements($schemaSql);
    foreach ($statements as $statement) {
        $targetPdo->exec($statement);
    }
    echo sprintf("[TARGET DB] Executed %d schema statements successfully.\n", count($statements));
} catch (Throwable $e) {
    fwrite(STDERR, "[ERROR] Schema application failed: {$e->getMessage()}\n");
    exit(1);
}

echo "[TARGET DB] Seeding hospitals, admins, doctors, and doctor_hospital...\n";
try {
    $targetPdo->beginTransaction();

    $hospitalStmt = $targetPdo->prepare(
        'INSERT INTO hospitals (hospital_id, name, location, specialty, contact, rating, emergency_services, profile_image)
         VALUES (:hospital_id, :name, :location, :specialty, :contact, :rating, :emergency_services, :profile_image)
         ON CONFLICT (hospital_id) DO UPDATE SET
           name = EXCLUDED.name,
           location = EXCLUDED.location,
           specialty = EXCLUDED.specialty,
           contact = EXCLUDED.contact,
           rating = EXCLUDED.rating,
           emergency_services = EXCLUDED.emergency_services,
           profile_image = EXCLUDED.profile_image'
    );
    foreach ($sourceData['hospitals'] as $row) {
        $hospitalStmt->execute([
            ':hospital_id' => (int) $row['hospital_id'],
            ':name' => (string) $row['name'],
            ':location' => (string) $row['location'],
            ':specialty' => $row['specialty'] !== null ? (string) $row['specialty'] : null,
            ':contact' => $row['contact'] !== null ? (string) $row['contact'] : null,
            ':rating' => $row['rating'] !== null ? (string) $row['rating'] : null,
            ':emergency_services' => $row['emergency_services'] !== null ? (int) $row['emergency_services'] : null,
            ':profile_image' => (string) $row['profile_image'],
        ]);
    }

    $adminStmt = $targetPdo->prepare(
        'INSERT INTO admins (adminid, adminname, email, password, hospital_id, role)
         VALUES (:adminid, :adminname, :email, :password, :hospital_id, :role)
         ON CONFLICT (adminid) DO UPDATE SET
           adminname = EXCLUDED.adminname,
           email = EXCLUDED.email,
           password = EXCLUDED.password,
           hospital_id = EXCLUDED.hospital_id,
           role = EXCLUDED.role'
    );
    foreach ($sourceData['admins'] as $row) {
        $adminId = $row['adminid'] ?? $row['adminID'];
        $adminName = $row['adminname'] ?? $row['adminName'];
        $adminStmt->execute([
            ':adminid' => (int) $adminId,
            ':adminname' => (string) $adminName,
            ':email' => (string) $row['email'],
            ':password' => (string) $row['password'],
            ':hospital_id' => $row['hospital_id'] !== null ? (int) $row['hospital_id'] : null,
            ':role' => (string) $row['role'],
        ]);
    }

    $doctorStmt = $targetPdo->prepare(
        'INSERT INTO doctors (doctor_id, name, email, password, job_type, credential, gender, consultation_fee, profile, profile_image, experience)
         VALUES (:doctor_id, :name, :email, :password, :job_type, :credential, :gender, :consultation_fee, :profile, :profile_image, :experience)
         ON CONFLICT (doctor_id) DO UPDATE SET
           name = EXCLUDED.name,
           email = EXCLUDED.email,
           password = EXCLUDED.password,
           job_type = EXCLUDED.job_type,
           credential = EXCLUDED.credential,
           gender = EXCLUDED.gender,
           consultation_fee = EXCLUDED.consultation_fee,
           profile = EXCLUDED.profile,
           profile_image = EXCLUDED.profile_image,
           experience = EXCLUDED.experience'
    );
    foreach ($sourceData['doctors'] as $row) {
        $doctorStmt->execute([
            ':doctor_id' => (int) $row['doctor_id'],
            ':name' => (string) $row['name'],
            ':email' => (string) $row['email'],
            ':password' => (string) $row['password'],
            ':job_type' => (string) $row['job_type'],
            ':credential' => (string) $row['credential'],
            ':gender' => (string) $row['gender'],
            ':consultation_fee' => (string) $row['consultation_fee'],
            ':profile' => (string) $row['profile'],
            ':profile_image' => (string) $row['profile_image'],
            ':experience' => (string) $row['experience'],
        ]);
    }

    $scheduleStmt = $targetPdo->prepare(
        'INSERT INTO doctor_hospital (id, doctor_id, hospital_id, available_day, available_time)
         VALUES (:id, :doctor_id, :hospital_id, :available_day, :available_time)
         ON CONFLICT (id) DO UPDATE SET
           doctor_id = EXCLUDED.doctor_id,
           hospital_id = EXCLUDED.hospital_id,
           available_day = EXCLUDED.available_day,
           available_time = EXCLUDED.available_time'
    );
    foreach ($sourceData['doctor_hospital'] as $row) {
        $scheduleStmt->execute([
            ':id' => (int) $row['id'],
            ':doctor_id' => (int) $row['doctor_id'],
            ':hospital_id' => (int) $row['hospital_id'],
            ':available_day' => (string) $row['available_day'],
            ':available_time' => (string) $row['available_time'],
        ]);
    }

    // Advance PostgreSQL identity sequences past explicit seeded IDs
    $sequencePairs = [
        ['hospitals', 'hospital_id'],
        ['admins', 'adminid'],
        ['doctors', 'doctor_id'],
        ['doctor_hospital', 'id'],
    ];
    foreach ($sequencePairs as [$tbl, $pkCol]) {
        $targetPdo->exec(
            "SELECT setval(pg_get_serial_sequence('{$tbl}', '{$pkCol}'), COALESCE((SELECT MAX({$pkCol}) FROM {$tbl}), 1), true)"
        );
    }

    $targetPdo->commit();
} catch (Throwable $e) {
    if ($targetPdo->inTransaction()) {
        $targetPdo->rollBack();
    }
    fwrite(STDERR, "[ERROR] Database seeding transaction failed: {$e->getMessage()}\n");
    exit(1);
}

// ---------------------------------------------------------------------------
// 5. Final Verification Summary
// ---------------------------------------------------------------------------
echo "\n[VERIFY] Target database row counts:\n";
$allTables = [
    'hospitals',
    'admins',
    'doctors',
    'doctor_hospital',
    'users',
    'booking',
    'patients',
    'emergency_requests',
    'messages',
];
foreach ($allTables as $table) {
    $count = (int) $targetPdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
    echo sprintf("  - %-20s %d\n", $table . ':', $count);
}

echo "\n[DONE] Production seeding completed cleanly!\n";
exit(0);

// ===========================================================================
// Helper Functions
// ===========================================================================

function printUsage(): void
{
    echo <<<'TXT'
DAS Production Seeder & Cloudinary Asset Migrator

Usage:
  php scripts/seed-production.php [options]

Options:
  --dry-run                Verify source data and local images without uploading or writing to target DB
  --from-sql[=PATH]        Read source data from SQL dump (default: database/project(1).sql) instead of Docker MySQL
  --skip-cloudinary        Skip uploading images to Cloudinary
  --env-file=PATH          Load environment variables from a local file (e.g. .env.production)
  --help, -h               Show this help message

Target Environment Variables:
  DATABASE_URL             PostgreSQL URI (e.g. postgresql://postgres:pass@host:5432/railway?sslmode=require)
  DB_SSL_CA / DB_SSL_CA_PEM Optional CA certificate path or PEM content
  CLOUDINARY_CLOUD_NAME    Cloudinary cloud name (or CLOUDINARY_URL)
  CLOUDINARY_API_KEY       Cloudinary API key
  CLOUDINARY_API_SECRET    Cloudinary API secret
  CLOUDINARY_FOLDER        Base folder in Cloudinary (default: das -> das/doctors, das/hospitals, das/users)

Source Docker PostgreSQL Environment Variables (when not using --from-sql):
  SOURCE_DB_HOST           Default: 127.0.0.1
  SOURCE_DB_PORT           Default: 5432
  SOURCE_DB_USER           Default: postgres
  SOURCE_DB_PASS           Default: das_root_pass
  SOURCE_DB_NAME           Default: project

TXT;
}

function resolvePath(string $path, string $rootDir): string
{
    if ($path === '') {
        return $rootDir;
    }
    if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1) {
        return $path;
    }
    return $rootDir . DIRECTORY_SEPARATOR . $path;
}

function loadEnvFile(string $path): void
{
    if (!is_file($path)) {
        fwrite(STDERR, "[ERROR] Env file not found: {$path}\n");
        exit(1);
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return;
    }

    $loadedKeys = [];
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $eqPos = strpos($trimmed, '=');
        if ($eqPos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $eqPos));
        $val = trim(substr($trimmed, $eqPos + 1));
        if ($key === '') {
            continue;
        }
        if (
            (str_starts_with($val, '"') && str_ends_with($val, '"'))
            || (str_starts_with($val, "'") && str_ends_with($val, "'"))
        ) {
            $val = substr($val, 1, -1);
        }
        putenv("{$key}={$val}");
        $_ENV[$key] = $val;
        $loadedKeys[$key] = true;
    }

    // If --env-file supplies DATABASE_URL without discrete DB_* overrides, clear inherited
    // Docker Compose DB_* vars so DATABASE_URL is not silently overridden by DB_HOST=db.
    $hasUrlInFile = isset($loadedKeys['DATABASE_URL'])
        || isset($loadedKeys['POSTGRES_URL'])
        || isset($loadedKeys['POSTGRESQL_URL'])
        || isset($loadedKeys['AIVEN_POSTGRES_URL']);
    if ($hasUrlInFile) {
        foreach (['DB_HOST', 'DB_PORT', 'DB_USER', 'DB_PASS', 'DB_NAME', 'CHAT_DB_NAME', 'PGHOST', 'PGPORT', 'PGUSER', 'PGPASSWORD', 'PGDATABASE'] as $discreteKey) {
            if (!isset($loadedKeys[$discreteKey])) {
                putenv($discreteKey);
                unset($_ENV[$discreteKey]);
            }
        }
    }
}

/**
 * @return array{status:string, filename:string, local_path:string, public_id:string, sub_folder:string}
 */
function buildAssetPlan(string $rawImage, string $uploadsDir, string $subFolder, string $publicId): array
{
    if ($rawImage === '') {
        return [
            'status' => 'empty',
            'filename' => '',
            'local_path' => '',
            'public_id' => $publicId,
            'sub_folder' => $subFolder,
        ];
    }

    if (str_starts_with($rawImage, 'https://') || str_starts_with($rawImage, 'http://')) {
        return [
            'status' => 'remote',
            'filename' => basename($rawImage),
            'local_path' => '',
            'public_id' => $publicId,
            'sub_folder' => $subFolder,
        ];
    }

    $normalized = str_replace('\\', '/', $rawImage);
    $fileName = basename($normalized);
    $localPath = $uploadsDir . DIRECTORY_SEPARATOR . $fileName;

    return [
        'status' => is_file($localPath) ? 'upload' : 'missing',
        'filename' => $fileName,
        'local_path' => $localPath,
        'public_id' => $publicId,
        'sub_folder' => $subFolder,
    ];
}

/**
 * @return array{
 *   hospitals:list<array<string,mixed>>,
 *   admins:list<array<string,mixed>>,
 *   doctors:list<array<string,mixed>>,
 *   doctor_hospital:list<array<string,mixed>>
 * }
 */
function loadSourceDataFromDockerPostgres(): array
{
    $host = getenv('SOURCE_DB_HOST') ?: '127.0.0.1';
    $port = (int) (getenv('SOURCE_DB_PORT') ?: '5432');
    $user = getenv('SOURCE_DB_USER') ?: 'postgres';
    $pass = getenv('SOURCE_DB_PASS') !== false ? (string) getenv('SOURCE_DB_PASS') : 'das_root_pass';
    $db = getenv('SOURCE_DB_NAME') ?: 'project';

    $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s', $host, $port, $db);
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    return [
        'hospitals' => $pdo->query(
            'SELECT hospital_id, name, location, specialty, contact, rating, emergency_services, profile_image FROM hospitals ORDER BY hospital_id ASC'
        )->fetchAll(),
        'admins' => $pdo->query(
            'SELECT adminid, adminname, email, password, hospital_id, role FROM admins ORDER BY adminid ASC'
        )->fetchAll(),
        'doctors' => $pdo->query(
            'SELECT doctor_id, name, email, password, job_type, credential, gender, consultation_fee, profile, profile_image, experience FROM doctors ORDER BY doctor_id ASC'
        )->fetchAll(),
        'doctor_hospital' => $pdo->query(
            'SELECT id, doctor_id, hospital_id, available_day, available_time FROM doctor_hospital ORDER BY id ASC'
        )->fetchAll(),
    ];
}

/**
 * Parses INSERT statements for `hospitals`, `admins`, `doctors`, and `doctor_hospital`
 * directly from a SQL dump file (PostgreSQL or MySQL format) without requiring a running local DB.
 *
 * @return array{
 *   hospitals:list<array<string,mixed>>,
 *   admins:list<array<string,mixed>>,
 *   doctors:list<array<string,mixed>>,
 *   doctor_hospital:list<array<string,mixed>>
 * }
 */
function loadSourceDataFromSql(string $sqlPath): array
{
    if (!is_file($sqlPath)) {
        throw new RuntimeException("SQL dump file not found: {$sqlPath}");
    }

    $sql = (string) file_get_contents($sqlPath);
    $allowedTables = ['hospitals', 'admins', 'doctors', 'doctor_hospital'];
    $result = [
        'hospitals' => [],
        'admins' => [],
        'doctors' => [],
        'doctor_hospital' => [],
    ];

    $statements = splitSqlStatements($sql);
    foreach ($statements as $stmt) {
        if (!preg_match('/^INSERT\s+INTO\s+[`"]?([A-Za-z0-9_]+)[`"]?\s*\(([^)]+)\)\s*VALUES\s*(.+)$/is', $stmt, $match)) {
            continue;
        }
        $table = strtolower($match[1]);
        if (!in_array($table, $allowedTables, true)) {
            continue;
        }

        $columns = array_map(
            static fn (string $c): string => strtolower(trim($c, " \t\n\r`\"")),
            explode(',', $match[2])
        );
        $valuesBody = preg_replace('/\s+ON\s+CONFLICT\b[\s\S]*$/i', '', $match[3]) ?? $match[3];
        $tuples = parseSqlValueTuples($valuesBody);
        foreach ($tuples as $tuple) {
            if (count($tuple) !== count($columns)) {
                throw new RuntimeException("Column count mismatch while parsing INSERT for table {$table}");
            }
            $row = [];
            foreach ($columns as $i => $colName) {
                $row[$colName] = $tuple[$i];
            }
            $result[$table][] = $row;
        }
    }

    return $result;
}

/**
 * Splits a SQL script into individual statements respecting single-quoted strings and comments.
 *
 * @return list<string>
 */
function splitSqlStatements(string $sql): array
{
    $statements = [];
    $buffer = '';
    $len = strlen($sql);
    $inSingleQuote = false;
    $inLineComment = false;
    $inBlockComment = false;

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

        if ($inLineComment) {
            if ($ch === "\n") {
                $inLineComment = false;
            }
            continue;
        }

        if ($inBlockComment) {
            if ($ch === '*' && $next === '/') {
                $inBlockComment = false;
                $i++;
            }
            continue;
        }

        if ($inSingleQuote) {
            $buffer .= $ch;
            if ($ch === '\\' && $next !== '') {
                $buffer .= $next;
                $i++;
            } elseif ($ch === "'" && $next === "'") {
                $buffer .= $next;
                $i++;
            } elseif ($ch === "'") {
                $inSingleQuote = false;
            }
            continue;
        }

        // Start of -- or # line comment
        if (($ch === '-' && $next === '-') || $ch === '#') {
            $inLineComment = true;
            continue;
        }

        // Start of /* ... */ block comment (skip /*! ... */ conditional comments too)
        if ($ch === '/' && $next === '*') {
            $inBlockComment = true;
            $i++;
            continue;
        }

        if ($ch === "'") {
            $inSingleQuote = true;
            $buffer .= $ch;
            continue;
        }

        if ($ch === ';') {
            $trimmed = trim($buffer);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $buffer = '';
            continue;
        }

        $buffer .= $ch;
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }

    return $statements;
}

/**
 * Parses MySQL VALUES tuples: `(1, 'abc', NULL), (2, 'd\'e', 4.5)` into PHP arrays.
 *
 * @return list<list<mixed>>
 */
function parseSqlValueTuples(string $valuesSql): array
{
    $rows = [];
    $len = strlen($valuesSql);
    $i = 0;

    while ($i < $len) {
        // Advance to next tuple opening '('
        while ($i < $len && $valuesSql[$i] !== '(') {
            $i++;
        }
        if ($i >= $len) {
            break;
        }
        $i++; // skip '('

        $tuple = [];
        while ($i < $len) {
            while ($i < $len && ctype_space($valuesSql[$i])) {
                $i++;
            }
            if ($i >= $len) {
                break;
            }

            if ($valuesSql[$i] === "'") {
                // Single-quoted string literal
                $i++;
                $str = '';
                while ($i < $len) {
                    $c = $valuesSql[$i];
                    $next = ($i + 1 < $len) ? $valuesSql[$i + 1] : '';
                    if ($c === '\\' && $next !== '') {
                        $str .= match ($next) {
                            'n' => "\n",
                            'r' => "\r",
                            't' => "\t",
                            '0' => "\0",
                            default => $next,
                        };
                        $i += 2;
                        continue;
                    }
                    if ($c === "'" && $next === "'") {
                        $str .= "'";
                        $i += 2;
                        continue;
                    }
                    if ($c === "'") {
                        $i++;
                        break;
                    }
                    $str .= $c;
                    $i++;
                }
                $tuple[] = $str;
            } else {
                // Unquoted token (NULL or numeric literal)
                $start = $i;
                while ($i < $len && $valuesSql[$i] !== ',' && $valuesSql[$i] !== ')') {
                    $i++;
                }
                $token = trim(substr($valuesSql, $start, $i - $start));
                if (strcasecmp($token, 'NULL') === 0) {
                    $tuple[] = null;
                } else {
                    $tuple[] = $token;
                }
            }

            while ($i < $len && ctype_space($valuesSql[$i])) {
                $i++;
            }
            if ($i < $len && $valuesSql[$i] === ',') {
                $i++;
                continue;
            }
            if ($i < $len && $valuesSql[$i] === ')') {
                $i++;
                break;
            }
        }

        if ($tuple !== []) {
            $rows[] = $tuple;
        }
    }

    return $rows;
}
