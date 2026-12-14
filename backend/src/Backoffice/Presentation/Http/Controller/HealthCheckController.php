<?php

declare(strict_types=1);

namespace App\Backoffice\Presentation\Http\Controller;

use App\Shared\Infrastructure\Cache\RedisClient;
use App\Shared\Infrastructure\Persistence\PdoConnectionFactory;
use App\Shared\Infrastructure\Storage\CloudinaryClient;
use Throwable;

/**
 * Healthcheck endpoint for Railway liveness probes (/DAS/health) and dependency diagnostics (?check=deps).
 */
final class HealthCheckController
{
    public function __construct(
        private readonly PdoConnectionFactory $dbFactory,
        private readonly RedisClient $redis,
        private readonly CloudinaryClient $cloudinary
    ) {
    }

    public function __invoke(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        $payload = [
            'status' => 'ok',
            'app' => 'das',
            'storage' => $this->cloudinary->isConfigured() ? 'cloudinary' : 'local',
            'mailer' => (getenv('BREVO_API_KEY') !== false && trim((string) getenv('BREVO_API_KEY')) !== '') ? 'brevo' : 'smtp',
            'timestamp' => gmdate('c'),
        ];

        $deepCheck = (($_GET['check'] ?? '') === 'deps');
        if (!$deepCheck) {
            http_response_code(200);
            echo json_encode($payload);
            return;
        }

        $allHealthy = true;

        try {
            $pdo = $this->dbFactory->defaultConnection();
            $pdo->query('SELECT 1');
            $payload['database'] = 'ok';
            $payload['postgres'] = 'ok';

            $chatPdo = $this->dbFactory->chatConnection();
            $chatPdo->query('SELECT 1 FROM messages LIMIT 1');
            $payload['chat_table'] = 'ok';
        } catch (Throwable $e) {
            $allHealthy = false;
            $payload['database'] = 'error';
            $payload['postgres'] = 'error';
            error_log('Healthcheck PostgreSQL error: ' . $e->getMessage());
        }

        try {
            $payload['redis'] = $this->redis->ping() ? 'ok' : 'error';
            if ($payload['redis'] !== 'ok') {
                $allHealthy = false;
            }
        } catch (Throwable $e) {
            $allHealthy = false;
            $payload['redis'] = 'error';
            error_log('Healthcheck Redis error: ' . $e->getMessage());
        }

        if (!$allHealthy) {
            $payload['status'] = 'degraded';
            http_response_code(503);
        } else {
            http_response_code(200);
        }

        echo json_encode($payload);
    }
}
