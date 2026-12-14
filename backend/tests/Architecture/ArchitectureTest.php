<?php

declare(strict_types=1);

namespace Tests\Architecture;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

final class ArchitectureTest
{
    /** @var array<string, list<string>> */
    private const MODULE_TABLES = [
        'Chat' => ['messages'],
        'Notification' => [],
        'Directory' => ['hospitals', 'doctors', 'doctor_hospital'],
        'Emergency' => ['emergency_requests'],
        'Identity' => ['users', 'admins'],
        'Appointment' => ['booking', 'patients'],
        'Backoffice' => [],
    ];

    /** @var list<string> */
    private const ALL_TABLES = [
        'messages',
        'hospitals',
        'doctors',
        'doctor_hospital',
        'emergency_requests',
        'users',
        'admins',
        'booking',
        'patients',
    ];

    public static function run(string $srcDir): int
    {
        $violations = [];
        $fileCount = 0;

        if (is_dir($srcDir . '/Backoffice/Domain')) {
            $violations[] = '[Module Structure] Backoffice must not have a Domain layer';
        }

        $expectedModules = array_merge(['Shared'], array_keys(self::MODULE_TABLES));
        foreach ($expectedModules as $expectedModule) {
            if (!is_dir($srcDir . '/' . $expectedModule)) {
                $violations[] = "[Module Structure] Missing required module directory src/{$expectedModule}";
            }
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($srcDir, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $fullPath = str_replace('\\', '/', $file->getPathname());
            $normalizedSrc = rtrim(str_replace('\\', '/', $srcDir), '/') . '/';
            $relativePath = substr($fullPath, strlen($normalizedSrc));
            $contents = (string) file_get_contents($file->getPathname());

            $parts = explode('/', $relativePath);
            $module = $parts[0] ?? '';
            $layer = $parts[1] ?? '';

            if (str_contains($relativePath, '/Presentation/Http/View/')) {
                $violations[] = "[API-Only Presentation] Legacy HTML View template found in {$relativePath}";
                continue;
            }

            if (preg_match('/\$_SESSION\b|session_start\s*\(/', $contents) === 1) {
                $violations[] = "[Stateless Auth] PHP session usage found in {$relativePath}";
            }

            $fileCount++;
            $expectedNamespaceAndClass = 'App\\' . str_replace('/', '\\', substr($relativePath, 0, -4));

            // 1. Check PSR-4 Namespace + Class Name
            if (!preg_match('/^\s*namespace\s+([A-Za-z0-9_\\\\]+)\s*;/m', $contents, $nsMatch)) {
                $violations[] = "[PSR-4] Missing namespace in {$relativePath}";
                continue;
            }
            $namespace = $nsMatch[1];

            if (!preg_match('/^\s*(?:final\s+|abstract\s+|readonly\s+)*(?:class|interface|enum|trait)\s+([A-Za-z0-9_]+)/m', $contents, $classMatch)) {
                $violations[] = "[PSR-4] Missing class/interface declaration in {$relativePath}";
                continue;
            }
            $fqcn = $namespace . '\\' . $classMatch[1];
            if ($fqcn !== $expectedNamespaceAndClass) {
                $violations[] = "[PSR-4] Expected {$expectedNamespaceAndClass}, found {$fqcn} in {$relativePath}";
            }

            // 2. Collect use imports AND inline FQCN references to App\*
            preg_match_all('/^\s*use\s+([A-Za-z0-9_\\\\]+)(?:\s+as\s+[A-Za-z0-9_]+)?\s*;/m', $contents, $useMatches);
            preg_match_all('/\\\\?(App\\\\[A-Za-z0-9_]+\\\\[A-Za-z0-9_\\\\]+)/', $contents, $inlineMatches);
            $imports = array_values(array_unique(array_merge($useMatches[1] ?? [], $inlineMatches[1] ?? [])));

            foreach ($imports as $import) {
                // Rule A: Inward Dependencies Only for Domain
                if ($layer === 'Domain') {
                    if ($import === 'PDO' || $import === 'mysqli' || str_starts_with($import, 'PHPMailer\\')) {
                        $violations[] = "[Inward Dependency] Domain file {$relativePath} imports infrastructure type {$import}";
                    }
                    if (str_starts_with($import, 'App\\')) {
                        $importParts = explode('\\', $import);
                        $targetModule = $importParts[1] ?? '';
                        $targetLayer = $importParts[2] ?? '';
                        $allowed = ($targetModule === $module && $targetLayer === 'Domain')
                            || ($targetModule === 'Shared' && $targetLayer === 'Domain');
                        if (!$allowed) {
                            $violations[] = "[Inward Dependency] Domain file {$relativePath} cannot import {$import}";
                        }
                    }
                }

                // Rule B: Inward Dependencies Only for Application
                if ($layer === 'Application' && str_starts_with($import, 'App\\')) {
                    $importParts = explode('\\', $import);
                    $targetModule = $importParts[1] ?? '';
                    $targetLayer = $importParts[2] ?? '';
                    if ($targetLayer === 'Infrastructure' || $targetLayer === 'Presentation') {
                        $violations[] = "[Inward Dependency] Application file {$relativePath} cannot import {$targetLayer} class {$import}";
                    }
                }

                // Rule C: Module Isolation (never import another module's Domain, Infrastructure, or Presentation)
                if ($module !== 'Shared' && str_starts_with($import, 'App\\')) {
                    $importParts = explode('\\', $import);
                    $targetModule = $importParts[1] ?? '';
                    $targetLayer = $importParts[2] ?? '';
                    if ($targetModule !== $module && $targetModule !== 'Shared') {
                        if (in_array($targetLayer, ['Domain', 'Infrastructure', 'Presentation'], true)) {
                            $violations[] = "[Module Isolation] {$module} ({$relativePath}) cannot import {$targetModule}\\{$targetLayer} ({$import})";
                        }
                    }
                }
            }

            // 3. Check strict SQL table ownership inside Persistence adapters
            if ($module !== 'Shared' && isset(self::MODULE_TABLES[$module]) && str_contains($relativePath, '/Infrastructure/Persistence/')) {
                $ownedTables = self::MODULE_TABLES[$module];
                foreach (self::ALL_TABLES as $table) {
                    if (in_array($table, $ownedTables, true)) {
                        continue;
                    }
                    if (preg_match('/\b(?:FROM|INTO|UPDATE|JOIN|TABLE)\s+`?' . preg_quote($table, '/') . '`?\b/i', $contents)) {
                        $violations[] = "[Strict Table Ownership] {$module} repository {$relativePath} references table '{$table}' owned by another module";
                    }
                }
            }
        }

        if ($violations !== []) {
            throw new RuntimeException("Architectural boundary violations detected:\n - " . implode("\n - ", $violations));
        }

        return $fileCount;
    }
}
