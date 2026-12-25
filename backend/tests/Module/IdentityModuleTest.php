<?php

declare(strict_types=1);

namespace Tests\Module;

use App\Directory\Domain\Entity\Doctor;
use App\Directory\Domain\Repository\DoctorRepositoryInterface;
use App\Directory\Infrastructure\Provider\DirectoryServiceProvider;
use App\Identity\Application\Command\AuthenticateCommand;
use App\Identity\Application\Command\RegisterPatientCommand;
use App\Identity\Application\Command\ResetPasswordCommand;
use App\Identity\Application\Command\UpdateProfileCommand;
use App\Identity\Domain\Entity\Admin;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Repository\AdminRepositoryInterface;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Identity\Infrastructure\Provider\IdentityServiceProvider;
use App\Notification\Domain\Service\MailerInterface;
use App\Notification\Infrastructure\Provider\NotificationServiceProvider;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\Kernel;
use RuntimeException;

final class IdentityModuleTest
{
    public static function run(): int
    {
        $kernel = new Kernel([
            NotificationServiceProvider::class,
            DirectoryServiceProvider::class,
            IdentityServiceProvider::class,
        ]);
        $container = $kernel->container();

        $userRepo = new class implements UserRepositoryInterface {
            /** @var array<string, User> */
            private array $byEmail = [];

            public function findById(int $userId): ?User
            {
                foreach ($this->byEmail as $u) {
                    if ($u->userId() === $userId) { return $u; }
                }
                return null;
            }
            public function findByEmail(string $email): ?User
            {
                return $this->byEmail[strtolower(trim($email))] ?? null;
            }
            public function create(string $username, string $email, string $passwordHash, string $status = 'verified'): ?int
            {
                $id = count($this->byEmail) + 1;
                $this->byEmail[strtolower(trim($email))] = new User($id, $username, $email, $passwordHash, $status);
                return $id;
            }
            public function resetPassword(string $email, string $passwordHash): bool
            {
                $key = strtolower(trim($email));
                $u = $this->byEmail[$key] ?? null;
                if ($u === null) { return false; }
                $this->byEmail[$key] = new User($u->userId(), $u->username(), $u->email(), $passwordHash, 'verified', $u->date(), $u->profileImage());
                return true;
            }
            public function updateProfile(int $userId, string $username, string $email): bool
            {
                foreach ($this->byEmail as $oldKey => $u) {
                    if ($u->userId() === $userId) {
                        unset($this->byEmail[$oldKey]);
                        $this->byEmail[strtolower(trim($email))] = new User($u->userId(), $username, $email, $u->passwordHash(), $u->status(), $u->date(), $u->profileImage());
                        return true;
                    }
                }
                return false;
            }
            public function updateProfileImage(int $userId, string $filename): bool { return true; }
        };

        $adminRepo = new class implements AdminRepositoryInterface {
            public function findByEmail(string $email): ?Admin
            {
                if (strtolower($email) === 'sys@das.local') {
                    return new Admin(1, 'SysAdmin', $email, password_hash('adminpass', PASSWORD_DEFAULT), 0, 'system');
                }
                return null;
            }
            public function create(string $adminName, string $email, string $passwordHash, ?int $hospitalId, string $role): bool { return true; }
        };

        $doctorRepo = new class implements DoctorRepositoryInterface {
            public function findById(int $doctorId): ?Doctor { return null; }
            public function findByIdsOrdered(array $doctorIds): array { return []; }
            public function findByEmail(string $email): ?Doctor
            {
                if (strtolower($email) === 'doc@das.local') {
                    return new Doctor(42, 'Dr. Doc', $email, password_hash('docpass123', PASSWORD_DEFAULT), 'General', 'MBBS', 'Male', 20000.0, 'P', 'img.jpg', '5');
                }
                return null;
            }
            public function findAll(): array { return []; }
            public function findPaginated(int $limit, int $offset): array { return []; }
            public function findDistinctJobTypes(): array { return []; }
            public function search(string $search): array { return []; }
            public function filter(string $jobType, string $gender): array { return []; }
            public function create(Doctor $doctor): bool { return true; }
            public function update(Doctor $doctor): bool { return true; }
            public function updateNameAndJobType(int $doctorId, string $name, string $jobType): bool { return true; }
            public function updateProfile(int $doctorId, string $name, string $jobType, string $gender, string $experience, float $consultationFee): bool { return true; }
            public function updateProfileImage(int $doctorId, string $profileImage): bool { return true; }
            public function delete(int $doctorId): bool { return true; }
        };

        $fakeMailer = new class implements MailerInterface {
            public int $count = 0;
            public function send(string $recipientEmail, string $subject, string $htmlBody): bool { $this->count++; return true; }
        };

        $container->instance(UserRepositoryInterface::class, $userRepo);
        $container->instance(AdminRepositoryInterface::class, $adminRepo);
        $container->instance(DoctorRepositoryInterface::class, $doctorRepo);
        $container->instance(MailerInterface::class, $fakeMailer);

        /** @var CommandBusInterface $commands */
        $commands = $container->get(CommandBusInterface::class);

        // 1. Registration immediately activates user as verified and dispatches welcome email without OTP
        $reg = $commands->dispatch(new RegisterPatientCommand('Alice', 'alice@example.com', 'password123'));
        if ($reg['status'] !== 'success' || $fakeMailer->count !== 1) {
            throw new RuntimeException('Patient registration failed');
        }
        $createdUser = $userRepo->findByEmail('alice@example.com');
        if ($createdUser === null || !$createdUser->isVerified()) {
            throw new RuntimeException('Newly registered patient must be immediately verified without OTP');
        }

        // Duplicate registration or collision with doctor/admin email is rejected
        $dupUser = $commands->dispatch(new RegisterPatientCommand('Alice 2', 'alice@example.com', 'password123'));
        $dupDoc = $commands->dispatch(new RegisterPatientCommand('Fake Doc', 'doc@das.local', 'password123'));
        if ($dupUser['status'] !== 'error' || $dupDoc['status'] !== 'error') {
            throw new RuntimeException('Duplicate email registration must be rejected');
        }

        // 2. Patient, Doctor (via Directory contract), Admin login checks work directly without OTP
        $patientAuth = $commands->dispatch(new AuthenticateCommand('alice@example.com', 'password123'));
        $doctorAuth = $commands->dispatch(new AuthenticateCommand('doc@das.local', 'docpass123'));
        $adminAuth = $commands->dispatch(new AuthenticateCommand('sys@das.local', 'adminpass'));

        if ($patientAuth->status !== 'user' || $doctorAuth->status !== 'doctor' || $doctorAuth->actorId !== 42 || $adminAuth->status !== 'system') {
            throw new RuntimeException('3-table authentication contract check failed');
        }

        // Legacy unverified accounts can also sign in directly without OTP
        $userRepo->create('Legacy Bob', 'bob@example.com', password_hash('bobpass123', PASSWORD_DEFAULT), 'unverified');
        $legacyAuth = $commands->dispatch(new AuthenticateCommand('bob@example.com', 'bobpass123'));
        if ($legacyAuth->status !== 'user') {
            throw new RuntimeException('Legacy unverified user should be able to sign in directly without OTP');
        }

        // 3. Direct password reset without OTP
        $missingReset = $commands->dispatch(new ResetPasswordCommand('nobody@example.com', 'NewPass123!'));
        if ($missingReset['status'] !== 'error') {
            throw new RuntimeException('Password reset for unknown email must be rejected');
        }
        $okReset = $commands->dispatch(new ResetPasswordCommand('alice@example.com', 'NewPass123!'));
        if ($okReset['status'] !== 'success') {
            throw new RuntimeException('Direct password reset failed');
        }
        $postResetAuth = $commands->dispatch(new AuthenticateCommand('alice@example.com', 'NewPass123!'));
        if ($postResetAuth->status !== 'user') {
            throw new RuntimeException('Authentication after password reset failed');
        }

        // 4. Profile edit: name-only and direct email change work without OTP
        $nameOnly = $commands->dispatch(new UpdateProfileCommand(1, 'Alice Updated', 'alice@example.com'));
        if (($nameOnly['status'] ?? '') !== 'success') {
            throw new RuntimeException('Name-only profile update should succeed');
        }

        // Changing to an email taken by a doctor/admin/other patient must still be rejected
        $dupEmailEdit = $commands->dispatch(new UpdateProfileCommand(1, 'Alice Updated', 'doc@das.local'));
        if (($dupEmailEdit['status'] ?? '') !== 'error' || $userRepo->findById(1)?->email() !== 'alice@example.com') {
            throw new RuntimeException('Duplicate email profile update must be rejected');
        }

        $directEmailEdit = $commands->dispatch(new UpdateProfileCommand(1, 'Alice New', 'alice.new@example.com'));
        if (($directEmailEdit['status'] ?? '') !== 'success' || $userRepo->findById(1)?->email() !== 'alice.new@example.com') {
            throw new RuntimeException('Direct email change failed to persist');
        }

        return 11;
    }
}
