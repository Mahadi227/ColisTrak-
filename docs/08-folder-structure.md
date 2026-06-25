# ColisTrak — Étape 8 : Structure des dossiers

**Version:** 1.0  
**Statut:** Étape 8 sur 19  
**Prérequis:** Étape 7 (Architecture MVC) ✅

---

## 1. Principes d'organisation

| Règle | Description |
|-------|-------------|
| **Hors webroot** | Tout sauf `public/` est inaccessible via HTTP |
| **PSR-4** | Namespace `App\` → dossier `app/` |
| **Séparation legacy** | Ancien code conservé sous `public/legacy/` le temps de la migration |
| **Convention nommage** | PascalCase classes · snake_case fichiers config · kebab URLs |
| **Une responsabilité par dossier** | Aligné sur couches MVC (Étape 7) |

---

## 2. Arborescence complète

```
ColisTrak/
│
├── app/                              # Application (HORS webroot)
│   ├── Controllers/
│   │   ├── Web/
│   │   │   ├── Admin/                # Staff UI (dashboard, CRUD)
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── ParcelController.php
│   │   │   │   ├── PaymentController.php
│   │   │   │   ├── WarehouseController.php
│   │   │   │   ├── TransportController.php
│   │   │   │   ├── UserController.php
│   │   │   │   ├── AgencyController.php
│   │   │   │   ├── IncidentController.php
│   │   │   │   ├── ReportController.php
│   │   │   │   └── SettingController.php
│   │   │   ├── Auth/
│   │   │   │   ├── LoginController.php
│   │   │   │   └── LogoutController.php
│   │   │   └── Public/
│   │   │       └── TrackingController.php
│   │   └── Api/
│   │       └── V1/
│   │           ├── AuthController.php
│   │           ├── ParcelController.php
│   │           ├── MissionController.php
│   │           ├── DeliveryController.php
│   │           ├── GpsController.php
│   │           └── NotificationController.php
│   │
│   ├── Core/                         # Noyau framework minimal
│   │   ├── Application.php           # Bootstrap app
│   │   ├── Router.php
│   │   ├── Container.php               # DI container
│   │   ├── Pipeline.php              # Middleware chain
│   │   ├── Request.php
│   │   ├── Response.php
│   │   ├── JsonResponse.php
│   │   ├── View.php
│   │   ├── Session.php
│   │   ├── EventDispatcher.php
│   │   ├── ExceptionHandler.php
│   │   └── helpers.php               # e(), __(), auth(), can()
│   │
│   ├── Middleware/
│   │   ├── MiddlewareInterface.php
│   │   ├── RequestIdMiddleware.php
│   │   ├── RateLimitMiddleware.php
│   │   ├── SessionAuthMiddleware.php
│   │   ├── JwtAuthMiddleware.php
│   │   ├── RbacMiddleware.php
│   │   ├── CsrfMiddleware.php
│   │   ├── LocaleMiddleware.php
│   │   └── JsonBodyMiddleware.php
│   │
│   ├── Services/
│   │   ├── AuthService.php
│   │   ├── UserService.php
│   │   ├── AgencyService.php
│   │   ├── ParcelService.php
│   │   ├── ParcelStateMachine.php
│   │   ├── PricingService.php
│   │   ├── PaymentService.php
│   │   ├── WarehouseService.php
│   │   ├── TransportService.php
│   │   ├── DeliveryService.php
│   │   ├── IncidentService.php
│   │   ├── NotificationService.php
│   │   ├── ReportService.php
│   │   ├── AuditService.php
│   │   └── TrackingNumberService.php
│   │
│   ├── Repositories/
│   │   ├── Contracts/                # Interfaces
│   │   │   ├── ParcelRepositoryInterface.php
│   │   │   ├── UserRepositoryInterface.php
│   │   │   └── ...
│   │   ├── ParcelRepository.php
│   │   ├── UserRepository.php
│   │   └── ...
│   │
│   ├── Models/
│   │   ├── User.php
│   │   ├── Parcel.php
│   │   ├── Agency.php
│   │   └── ...
│   │
│   ├── DTOs/
│   │   ├── CreateParcelDTO.php
│   │   ├── PaymentDTO.php
│   │   ├── StatusTransitionDTO.php
│   │   └── ...
│   │
│   ├── Enums/
│   │   ├── ParcelStatus.php
│   │   ├── PaymentMethod.php
│   │   ├── UserRole.php
│   │   └── MissionStatus.php
│   │
│   ├── Validators/
│   │   ├── ParcelStoreValidator.php
│   │   ├── PaymentValidator.php
│   │   └── ...
│   │
│   ├── Events/
│   │   ├── ParcelCreated.php
│   │   ├── ParcelStatusChanged.php
│   │   └── PaymentReceived.php
│   │
│   ├── Listeners/
│   │   ├── AuditListener.php
│   │   └── NotificationListener.php
│   │
│   ├── Http/
│   │   └── Resources/                # Transformers JSON API
│   │       ├── ParcelResource.php
│   │       └── UserResource.php
│   │
│   ├── Infrastructure/
│   │   ├── Database.php
│   │   ├── JwtManager.php
│   │   ├── FileStorage.php
│   │   ├── Mailer.php
│   │   ├── QrCodeGenerator.php
│   │   ├── BarcodeGenerator.php
│   │   ├── PdfGenerator.php
│   │   └── ExcelExporter.php
│   │
│   ├── Exceptions/
│   │   ├── ValidationException.php
│   │   ├── ForbiddenException.php
│   │   ├── NotFoundException.php
│   │   └── InvalidTransitionException.php
│   │
│   └── Views/
│       ├── layouts/
│       │   ├── master.php
│       │   ├── auth.php
│       │   └── public.php
│       ├── partials/
│       │   ├── sidebar.php
│       │   ├── topbar.php
│       │   ├── flash.php
│       │   ├── pagination.php
│       │   └── components/
│       │       ├── kpi-card.php
│       │       └── status-badge.php
│       ├── admin/
│       │   ├── dashboard/
│       │   ├── parcels/
│       │   ├── payments/
│       │   ├── warehouse/
│       │   ├── transport/
│       │   ├── users/
│       │   ├── agencies/
│       │   ├── incidents/
│       │   └── reports/
│       ├── auth/
│       │   └── login.php
│       ├── public/
│       │   └── track.php
│       └── errors/
│           ├── 403.php
│           ├── 404.php
│           └── 500.php
│
├── bootstrap/
│   └── app.php                       # Charge env, container, routes
│
├── config/
│   ├── app.php                       # Nom app, locale, timezone
│   ├── database.php                  # Connexion MySQL (via .env)
│   ├── auth.php                      # JWT TTL, session lifetime
│   ├── mail.php                      # SMTP
│   ├── filesystem.php                # Storage paths
│   └── permissions.php               # Matrice rôle → permissions
│
├── database/
│   ├── migrations/                   # Scripts SQL versionnés
│   │   ├── 001_create_core_tables.sql
│   │   ├── 002_create_parcel_tables.sql
│   │   └── ...
│   ├── seeds/                        # Données initiales
│   │   ├── RolesSeeder.php
│   │   ├── PermissionsSeeder.php
│   │   └── DemoDataSeeder.php
│   ├── legacy/                       # Ancien schema + scripts migration
│   │   ├── schema.sql
│   │   └── migrate_from_legacy.php
│   └── seed_data.php                 # (legacy — à migrer vers seeds/)
│
├── docs/                             # Documentation projet (étapes 1–19)
│   ├── 04-use-cases.md
│   ├── 07-mvc-architecture.md
│   └── 08-folder-structure.md
│
├── lang/
│   ├── fr/
│   │   ├── auth.php
│   │   ├── parcels.php
│   │   ├── payments.php
│   │   └── common.php
│   └── en/
│       ├── auth.php
│       ├── parcels.php
│       └── common.php
│
├── public/                           # SEUL dossier exposé HTTP
│   ├── index.php                     # Front Controller UNIQUE
│   ├── .htaccess                     # Rewrite → index.php
│   ├── assets/
│   │   ├── css/
│   │   │   ├── app.css               # Design system ColisTrak
│   │   │   └── vendor/               # Bootstrap (local)
│   │   ├── js/
│   │   │   ├── app.js
│   │   │   ├── charts.js
│   │   │   └── datatables.js
│   │   └── img/
│   │       └── logo.svg
│   ├── legacy/                       # Ancien code (coexistence temporaire)
│   │   ├── admin/
│   │   ├── api/
│   │   ├── driver/
│   │   ├── login.php
│   │   └── register.php
│   └── driver/                       # PWA chauffeur (refactor progressif)
│       ├── index.php
│       ├── app.js
│       ├── sw.js
│       └── manifest.json
│
├── routes/
│   ├── web.php                       # Routes staff + portail public
│   └── api.php                       # Routes /api/v1/*
│
├── storage/                          # HORS webroot (via symlink ou parent)
│   ├── cache/
│   ├── logs/
│   │   ├── app.log
│   │   ├── audit.log
│   │   └── api.log
│   ├── uploads/                      # Fichiers sensibles
│   │   ├── parcels/
│   │   ├── deliveries/
│   │   ├── signatures/
│   │   ├── qrcodes/
│   │   └── temp/
│   ├── exports/                      # PDF/Excel générés
│   └── sessions/                     # Sessions fichier (MVP)
│
├── tests/
│   ├── Unit/
│   │   ├── ParcelStateMachineTest.php
│   │   └── PricingServiceTest.php
│   ├── Integration/
│   │   └── ParcelRepositoryTest.php
│   ├── Feature/
│   │   └── ApiParcelTest.php
│   └── bootstrap.php
│
├── vendor/                           # Composer (gitignored)
│
├── .env                              # Config locale (gitignored)
├── .env.example                      # Template
├── .gitignore
├── composer.json
└── phpunit.xml                       # Config tests (Phase 16)
```

---

## 3. Rôle de chaque dossier racine

| Dossier | Accessible HTTP | Rôle |
|---------|:---------------:|------|
| `app/` | ❌ | Code application — MVC complet |
| `bootstrap/` | ❌ | Initialisation (env, autoload, container) |
| `config/` | ❌ | Fichiers configuration PHP |
| `database/` | ❌ | Migrations, seeds, scripts migration legacy |
| `docs/` | ❌ | Spécifications et architecture |
| `lang/` | ❌ | Traductions i18n FR/EN |
| `public/` | ✅ | Point d'entrée web + assets statiques |
| `routes/` | ❌ | Définition routes Web et API |
| `storage/` | ❌ | Logs, cache, uploads, exports |
| `tests/` | ❌ | Tests automatisés |
| `vendor/` | ❌ | Dépendances Composer |

---

## 4. Namespace PSR-4 (composer.json)

```json
{
  "autoload": {
    "psr-4": {
      "App\\": "app/"
    },
    "files": [
      "app/Core/helpers.php"
    ]
  },
  "autoload-dev": {
    "psr-4": {
      "Tests\\": "tests/"
    }
  }
}
```

| Namespace | Dossier |
|-----------|---------|
| `App\Controllers\Web\Admin\` | `app/Controllers/Web/Admin/` |
| `App\Controllers\Api\V1\` | `app/Controllers/Api/V1/` |
| `App\Services\` | `app/Services/` |
| `App\Repositories\` | `app/Repositories/` |
| `App\Repositories\Contracts\` | `app/Repositories/Contracts/` |
| `App\Infrastructure\` | `app/Infrastructure/` |
| `Tests\Unit\` | `tests/Unit/` |

---

## 5. Front Controller & routing Apache

### public/index.php

Point d'entrée unique — charge `bootstrap/app.php`, dispatch Router.

### public/.htaccess (XAMPP / Apache)

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [QSA,L]
```

**URLs :**
- `/admin/dashboard` → `DashboardController@index`
- `/track` → `TrackingController@index`
- `/api/v1/parcels` → `Api\V1\ParcelController`
- `/assets/css/app.css` → fichier statique direct
- `/legacy/admin/dashboard.php` → ancien code (temporaire)

---

## 6. Fichiers de configuration

### .env.example

```dotenv
APP_NAME=ColisTrak
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost/dashboard/workstation/ColisTrak/public
APP_LOCALE=fr
APP_FALLBACK_LOCALE=en

DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=colistrak_db
DB_USERNAME=root
DB_PASSWORD=

JWT_SECRET=change-me-to-random-64-chars
JWT_TTL=900

SESSION_LIFETIME=7200

MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM=noreply@colistrak.local

STORAGE_PATH=../storage
```

### config/app.php — clés principales

| Clé | Usage |
|-----|-------|
| `name` | ColisTrak |
| `locale` | `fr` |
| `fallback_locale` | `en` |
| `timezone` | `Africa/Abidjan` |
| `debug` | `true` en dev |

---

## 7. Stratégie coexistence legacy

```
Phase actuelle (Étape 8):
  public/legacy/     ← ancien admin, api, login (inchangé fonctionnellement)
  public/index.php   ← nouveau Front Controller (routes vides → 404)

Phase développement (Étapes 13–15):
  Module par module : legacy/admin/parcels.php → app/Controllers/Web/Admin/ParcelController

Phase bascule:
  Supprimer public/legacy/ quand 100 % modules migrés
```

**Migration données :** `database/legacy/migrate_from_legacy.php` — dry-run documenté Étape 19.

---

## 8. Storage — sécurité fichiers

```
storage/uploads/          ← HORS public/
    │
    ├── Servi via        app/Infrastructure/FileStorage.php
    │                    → route authentifiée /files/{token}
    │
    └── Jamais dans      public/uploads/  ❌ (faille legacy)
```

---

## 9. Conventions de nommage fichiers

| Type | Convention | Exemple |
|------|------------|---------|
| Controller | `{Entity}Controller.php` | `ParcelController.php` |
| Service | `{Entity}Service.php` | `ParcelService.php` |
| Repository | `{Entity}Repository.php` | `ParcelRepository.php` |
| Interface | `{Entity}RepositoryInterface.php` | Contracts/ |
| Model | `{Entity}.php` | `Parcel.php` |
| DTO | `{Action}{Entity}DTO.php` | `CreateParcelDTO.php` |
| Validator | `{Action}Validator.php` | `ParcelStoreValidator.php` |
| Migration | `{NNN}_{description}.sql` | `001_create_core_tables.sql` |
| View | `{action}.php` | `admin/parcels/index.php` |
| Lang | `{domain}.php` | `lang/fr/parcels.php` |

---

## 10. Mapping Module → Dossiers

| Module métier | Controller | Service | Repository | Views |
|---------------|------------|---------|------------|-------|
| Auth | `Web/Auth/` | `AuthService` | `UserRepository` | `auth/` |
| Colis | `Admin/ParcelController` | `ParcelService` | `ParcelRepository` | `admin/parcels/` |
| Paiements | `Admin/PaymentController` | `PaymentService` | `PaymentRepository` | `admin/payments/` |
| Entrepôt | `Admin/WarehouseController` | `WarehouseService` | `WarehouseRepository` | `admin/warehouse/` |
| Transport | `Admin/TransportController` | `TransportService` | `TransportMissionRepository` | `admin/transport/` |
| Tracking public | `Public/TrackingController` | `ParcelService` | `ParcelRepository` | `public/track.php` |
| API mobile | `Api/V1/*` | *(mêmes Services)* | *(mêmes Repos)* | — |

---

## 11. Cohérence Étape 7 → Étape 8

| Couche MVC (Étape 7) | Dossier (Étape 8) |
|------------------------|-------------------|
| Router, Container, Pipeline | `app/Core/` |
| Middleware | `app/Middleware/` |
| Controllers Web | `app/Controllers/Web/` |
| Controllers API | `app/Controllers/Api/V1/` |
| Services | `app/Services/` |
| Repositories | `app/Repositories/` |
| Models, DTOs, Enums | `app/Models/`, `DTOs/`, `Enums/` |
| Validators | `app/Validators/` |
| Views | `app/Views/` |
| Infrastructure | `app/Infrastructure/` |
| Events / Listeners | `app/Events/`, `Listeners/` |

---

## 12. Prochaine étape

**Étape 9 — Base de données (ERD)** : schéma complet multi-pays, multi-devises, client anonyme, audit trail, index, contraintes FK.
