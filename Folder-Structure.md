# Folder Structure & Architectural Boundaries

The Doctor Appointment System (`DAS`) is organized as a **Modular Monolith** using **Domain-Driven Design (DDD)** and **Hexagonal (Ports & Adapters)** architecture. Only `public/` is exposed as the Apache webroot; all application code, database schemas, scripts, and tests sit outside the webroot.

---

## Workspace Directory Tree

```text
Doctor_appointment_system/
├── public/                              # Apache /DAS webroot (ONLY web-exposed directory)
│   ├── index.php                        # Front controller (boots Kernel & dispatches Router)
│   ├── .htaccess                        # Rewrites non-file/non-dir paths under /DAS/ to index.php
│   ├── assets/
│   │   ├── css/
│   │   │   ├── das-design-system.css    # Core responsive design system
│   │   │   └── chat.css                 # Live chat stylesheet
│   │   ├── js/
│   │   │   ├── das-ui.js                # Shared UI helpers, EN/MY i18n, profile upload binder
│   │   │   ├── booking-doctor.js        # Doctor booking page logic
│   │   │   ├── booking-hospital.js      # Hospital booking page logic
│   │   │   ├── chat.js                  # Live chat polling & submission script
│   │   │   └── vendor/
│   │   │       └── jquery.min.js
│   │   └── images/                      # Static UI illustrations & seed reference images
│   └── uploads/                         # Local runtime upload fallback & default avatars (bx-user-circle.svg)
│
├── src/                                 # PSR-4 root (`App\` -> `src/`)
│   ├── Appointment/                     # Bookings, tokens, rescheduling, doctor history (`booking`, `patients`)
│   ├── Backoffice/                      # Home page, Hospital/System dashboards, `/DAS/health` (no Domain layer)
│   ├── Chat/                            # Community/support live chat (`messages`)
│   ├── Directory/                       # Hospitals, doctors & schedules (`hospitals`, `doctors`, `doctor_hospital`)
│   ├── Emergency/                       # Emergency intake & hospital alerts (`emergency_requests`)
│   ├── Identity/                        # Auth, JWT refresh store, profile, admins (`users`, `admins`, `das:refresh:*`)
│   ├── Notification/                    # Event-driven email rendering & delivery (Brevo REST API / PHPMailer SMTP)
│   └── Shared/                          # Cross-cutting kernel (Buses, Container, Router, PDO, Redis, Cloudinary)
│
├── database/
│   ├── production_schema.sql            # Clean single-DB InnoDB schema for Aiven MySQL 8 (all 9 tables)
│   ├── project(1).sql                   # Full local development seed dump (`project` database)
│   └── *.sql                            # Legacy per-table reference dumps
│
├── docker/
│   ├── apache-das.conf                  # Exposes `/var/www/das/public` at `/DAS` + legacy upload alias
│   ├── entrypoint.sh                    # Enforces single `mpm_prefork` MPM & binds dynamic Railway `$PORT`
│   ├── php.ini                          # Production PHP ini overrides (upload limits, error handling)
│   └── mysql-init/
│       └── 02-chat-db.sql               # Initializes local `chat_db.messages` table for Docker Compose
│
├── scripts/
│   └── seed-production.php              # Idempotent CLI tool: Cloudinary asset upload + Aiven MySQL clean seed
│
├── tests/                               # PSR-4 dev root (`Tests\` -> `tests/`)
│   ├── run.php                          # Syntax linter + ArchitectureTest + Module test runner
│   ├── Architecture/
│   │   └── ArchitectureTest.php         # Verifies PSR-4, inward dependencies, module isolation & SQL ownership
│   └── Module/
│       ├── AppointmentModuleTest.php
│       ├── BackofficeModuleTest.php
│       ├── ChatModuleTest.php
│       ├── DirectoryModuleTest.php
│       ├── EmergencyModuleTest.php
│       ├── IdentityModuleTest.php
│       ├── NotificationModuleTest.php
│       └── SharedInfrastructureTest.php
│
├── vendor/                              # Composer dependencies (`phpmailer/phpmailer`) & optimized autoloader
├── .dockerignore                        # Excludes `.git`, `.env*`, and raw SQL dumps (retains `production_schema.sql`)
├── .env.example                         # Documented template for Local Docker, Aiven, Redis Cloud, Cloudinary & Brevo
├── composer.json
├── composer.lock
├── deptrac.yaml                         # Static layer dependency ruleset
├── Dockerfile                           # Production/local PHP 8.2 + Apache image definition
├── docker-compose.yml                   # Local 3-service stack (`das-mysql`, `das-redis`, `das-web`)
└── railway.toml                         # Railway Dockerfile build & `/DAS/health` healthcheck configuration
```

---

## Internal Module Anatomy (`src/<Module>/`)

Each domain module follows the same four-layer structure (`Backoffice` intentionally omits `Domain/`, and `Notification` omits `Presentation/`):

```text
src/<Module>/
├── Domain/                              # Pure business rules (ZERO PDO, cURL, session, or framework imports)
│   ├── Entity/                          # Domain entities
│   ├── ValueObject/                     # Typed value objects
│   ├── Repository/                      # Repository interfaces (Ports)
│   └── Service/                         # Domain service ports (e.g., RefreshTokenStoreInterface, MailerInterface)
├── Application/                         # Use-case orchestration
│   ├── Command/                         # Write Commands + Handlers
│   ├── Query/                           # Read Queries + Handlers
│   ├── DTO/                             # Immutable data transfer objects shared across module contracts
│   ├── Service/                         # Application-level coordinators (e.g., ProfileImageUploadService)
│   └── EventListener/                   # Domain event subscribers (e.g., SyncUserEmailHandler)
├── Infrastructure/                      # Technical adapters
│   ├── Persistence/                     # PDO repositories (strictly scoped to the module's owned tables)
│   ├── Cache/                           # Redis adapters (e.g., RedisRefreshTokenStore)
│   ├── Storage/                         # Cloudinary & local filesystem adapters
│   ├── Mail/ | Template/                # BrevoApiMailer, PhpMailerMailer, HTML email templates
│   └── Provider/                        # <Module>ServiceProvider (DI bindings, bus handlers, HTTP routes)
└── Presentation/                        # HTTP delivery layer
    └── Http/
        ├── Controller/                  # Thin single-action controllers
        ├── Support/                     # HTTP response helpers
        └── View/                        # Server-rendered PHP/HTML templates
```

---

## Enforced Architectural Rules

`tests/Architecture/ArchitectureTest.php` and `deptrac.yaml` enforce four strict rules on every test run:

1. **PSR-4 Parity:** Every non-view PHP file under `src/` must declare the exact namespace and class/interface matching its path (`App\<Module>\<Layer>\...`).
2. **Inward Dependency Rule:**
   - `Domain` may only depend on its own `Domain` and `Shared\Domain` (never `PDO`, `mysqli`, `PHPMailer`, `Application`, `Infrastructure`, or `Presentation`).
   - `Application` may only depend on `Domain`, `Shared\Domain`, and `Shared\Application`.
3. **Module Isolation:** A module may never import another module's `Domain`, `Infrastructure`, or `Presentation` classes. Cross-module calls use `Application` Commands, Queries, DTOs, or `Shared\Domain\Event\*` events.
4. **Strict SQL Table Ownership:** Repositories in `src/<Module>/Infrastructure/Persistence/` may only reference SQL tables owned by `<Module>`.
