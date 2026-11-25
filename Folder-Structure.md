# Role & Objective
Act as a Principal PHP Software Architect. Your objective is to refactor and migrate this existing PHP codebase into a **Modular Monolith using Domain-Driven Design (DDD) and Hexagonal (Ports & Adapters) Architecture**.

Do NOT modify or move any files yet. You must execute this refactoring strictly across 4 sequential phases, pausing for my approval after Phase 1 and Phase 2.

---

# Target Architecture Specification

Every business capability (Bounded Context) must live in its own top-level module under `src/<ModuleName>/`, plus a `src/Shared/` kernel for cross-cutting primitives:

```text
src/
├── <ModuleName>/                    # e.g., Identity, Catalog, Ordering, Analytics, etc.
│   ├── Domain/                      # Pure business logic (ZERO framework or ORM imports)
│   │   ├── Entity/
│   │   ├── ValueObject/
│   │   ├── Event/
│   │   ├── Exception/
│   │   ├── Repository/              # Interfaces (Ports) ONLY
│   │   └── Service/
│   ├── Application/                 # Use-case orchestration
│   │   ├── Command/                 # Write operations (Command + Handler)
│   │   ├── Query/                   # Read operations (Query + Handler)
│   │   ├── DTO/
│   │   └── EventListener/           # Internal/cross-module domain event subscribers
│   ├── Infrastructure/              # Framework & external implementations (Adapters)
│   │   ├── Persistence/             # Eloquent/Doctrine models, mappings, concrete Repositories
│   │   ├── Http/                    # External API clients
│   │   ├── Messaging/               # Queue/Bus adapters
│   │   └── Provider/                # Module ServiceProvider / DI container wiring
│   └── Presentation/                # Delivery mechanisms (Entry points)
│       ├── Http/
│       │   ├── Controller/          # Thin controllers / Single-Action ADR controllers
│       │   ├── Request/             # Validation / FormRequests
│       │   └── Resource/            # API transformers / serializers
│       ├── Cli/                     # Console commands
│       └── Webhook/
└── Shared/                          # Shared Kernel (minimal universal primitives)
    ├── Domain/                      # Base ValueObjects (Uuid, Money), DomainEvent interfaces
    ├── Application/                 # CommandBus / QueryBus / EventBus interfaces
    └── Infrastructure/              # Bus implementations, base persistence helpers