# ColisTrak — Étape 7 : Architecture MVC détaillée

**Version:** 1.0  
**Statut:** Étape 7 sur 19  
**Prérequis:** Étapes 1–4 ✅ · Étape 3 ✅  
**Note:** Étapes 5 (User Flows) et 6 (Activity Diagrams) à compléter en parallèle si besoin UX.

---

## 1. Principes directeurs

| Principe | Application ColisTrak |
|----------|----------------------|
| **Thin Controllers** | Max ~30 lignes par action ; délégation aux Services |
| **Fat Services** | Toute logique métier dans `app/Services/` |
| **Dumb Views** | Affichage uniquement ; zéro SQL |
| **Rich Domain** | Models + State Machines + DTOs |
| **Repository** | Accès SQL isolé ; PDO prepared statements |
| **Single Entry** | `public/index.php` — Front Controller unique |
| **Dual Guard** | Web (Session+CSRF) / API (JWT) — même Services |

---

## 2. Vue d'ensemble des couches

```
HTTP Request
     │
     ▼
┌─────────────────────────────────────────────────────────────┐
│  ROUTER (app/Core/Router.php)                               │
│  Match route → Middleware stack → Controller@action         │
└────────────────────────────┬────────────────────────────────┘
                             ▼
┌─────────────────────────────────────────────────────────────┐
│  MIDDLEWARE (app/Middleware/)                               │
│  RequestId → RateLimit → Auth → RBAC → Locale → CSRF*       │
└────────────────────────────┬────────────────────────────────┘
                             ▼
┌─────────────────────────────────────────────────────────────┐
│  CONTROLLER (app/Controllers/Web|Api/)                      │
│  Request DTO → Service call → View | JsonResponse           │
└────────────────────────────┬────────────────────────────────┘
                             ▼
┌─────────────────────────────────────────────────────────────┐
│  VALIDATOR (app/Validators/)                                │
│  Règles input avant Service                                │
└────────────────────────────┬────────────────────────────────┘
                             ▼
┌─────────────────────────────────────────────────────────────┐
│  SERVICE (app/Services/)                                    │
│  Orchestration métier · Events · Transactions                │
└────────────────────────────┬────────────────────────────────┘
                             ▼
┌──────────────┬─────────────┴──────────────┬──────────────────┐
│  DOMAIN      │  REPOSITORY               │  INFRASTRUCTURE  │
│  Models      │  app/Repositories/        │  Mail, Storage,  │
│  StateMachine│  PDO queries              │  QR, PDF, JWT    │
│  DTOs        │                           │                  │
│  Events      │                           │                  │
└──────────────┴───────────────────────────┴──────────────────┘
                             ▼
                        MySQL 8.0
```

---

## 3. Cycle de vie d'une requête

### 3.1 Requête Web (ex: création colis)

```
1. POST /admin/parcels
2. Router → Web\ParcelController@store
3. Middleware: SessionAuth → Rbac(parcels.create) → Csrf → Locale
4. ParcelController@store:
     a. ParcelStoreRequest::from($_POST)  // Validator
     b. $parcel = $this->parcelService->create($dto, $user)
     c. return view('admin.parcels.show', compact('parcel'))
5. ParcelService::create():
     a. PricingService::calculate()
     b. TrackingNumberGenerator::generate()
     c. DB::transaction:
          - ParcelRepository::insert()
          - ParcelStatusHistoryRepository::insert()
          d. EventDispatcher::dispatch(ParcelCreated)
6. Listeners: AuditService, NotificationService (queue)
```

### 3.2 Requête API (ex: scan chauffeur)

```
1. PATCH /api/v1/parcels/{id}/status  + Authorization: Bearer {jwt}
2. Router → Api\V1\ParcelController@updateStatus
3. Middleware: JwtAuth → Rbac → RateLimit → JsonBody
4. Api Controller → ParcelService::transitionStatus()  // MÊME service que Web
5. JsonResponse::success($parcelDto)
```

---

## 4. Couche Router

**Fichier:** `app/Core/Router.php`  
**Config:** `routes/web.php`, `routes/api.php`

```php
// routes/web.php (conceptuel)
Router::group(['prefix' => '/admin', 'middleware' => ['web', 'auth']], function () {
    Router::get('/dashboard', [DashboardController::class, 'index'])
          ->permission('analytics.view');
    Router::resource('parcels', ParcelController::class);
});

// routes/api.php
Router::group(['prefix' => '/api/v1', 'middleware' => ['api']], function () {
    Router::post('/auth/login', [AuthController::class, 'login']);
    Router::group(['middleware' => ['jwt']], function () {
        Router::patch('/parcels/{id}/status', [ParcelController::class, 'updateStatus']);
    });
});
```

| Responsabilité | Router | Pas Router |
|----------------|--------|------------|
| Match URI + method | ✅ | |
| Charger middleware | ✅ | |
| Instancier controller | ✅ | |
| Logique métier | | ❌ |
| SQL | | ❌ |

---

## 5. Couche Middleware

**Namespace:** `App\Middleware\`

| Middleware | Canal | Rôle |
|------------|-------|------|
| `RequestIdMiddleware` | Web+API | Header `X-Request-Id` pour logs |
| `RateLimitMiddleware` | Web+API | Throttle par IP / token |
| `SessionAuthMiddleware` | Web | Vérifie `$_SESSION['user_id']` |
| `JwtAuthMiddleware` | API | Décode JWT, injecte `$request->user` |
| `RbacMiddleware` | Web+API | Vérifie permission + scope `agency_id` |
| `CsrfMiddleware` | Web | Token POST/PUT/DELETE |
| `LocaleMiddleware` | Web | `App::setLocale(session locale)` |
| `JsonBodyMiddleware` | API | Parse JSON, 400 si invalide |

**Interface:**

```php
interface MiddlewareInterface {
    public function handle(Request $request, callable $next): Response;
}
```

**Pipeline:**

```php
$middlewareStack = [
    RequestIdMiddleware::class,
    RateLimitMiddleware::class,
    SessionAuthMiddleware::class,  // ou JwtAuthMiddleware
    RbacMiddleware::class,
    CsrfMiddleware::class,         // Web only
];
return (new Pipeline())->through($middlewareStack)->then($controllerAction);
```

### RBAC Middleware — scope agence

```php
// Pseudo-logique
if (!$user->hasPermission($requiredPermission)) {
    throw new ForbiddenException();
}
if (!$user->isSuperAdmin() && $resource->agency_id !== $user->agency_id) {
    throw new ForbiddenException('Hors périmètre agence');
}
```

---

## 6. Couche Controller

**Namespace:**
- `App\Controllers\Web\Admin\` — Staff UI
- `App\Controllers\Web\Public\` — Portail tracking
- `App\Controllers\Api\V1\` — REST JSON

### 6.1 Base Controller

```php
abstract class BaseController {
    protected function view(string $template, array $data = []): Response;
    protected function redirect(string $url, ?string $flash = null): Response;
    protected function authorize(string $permission): void;
    protected function agencyScope(): ?int;
}
```

### 6.2 Exemple — Web ParcelController (thin)

```php
class ParcelController extends BaseController {
    public function __construct(
        private ParcelService $parcelService,
        private ParcelStoreValidator $validator
    ) {}

    public function store(Request $request): Response {
        $this->authorize('parcels.create');
        $dto = $this->validator->validate($request->all());
        $parcel = $this->parcelService->create($dto, auth()->user());
        return $this->redirect("/admin/parcels/{$parcel->id}", 'Colis créé.');
    }
}
```

### 6.3 Exemple — API ParcelController

```php
class ParcelController extends BaseController {
    public function updateStatus(Request $request, int $id): JsonResponse {
        $this->authorize('parcels.update_status');
        $dto = StatusUpdateValidator::validate($request->json());
        $parcel = $this->parcelService->transitionStatus($id, $dto, auth()->user());
        return JsonResponse::success(ParcelResource::make($parcel));
    }
}
```

| Controller DO | Controller DON'T |
|---------------|------------------|
| Valider via Validator | Écrire du SQL |
| Appeler 1 Service | Logique if/else métier complexe |
| Retourner View/JSON | Accéder à `$_POST` directement partout |
| HTTP status codes API | Générer QR / calcul tarif |

---

## 7. Couche Validator

**Namespace:** `App\Validators\`

Séparée des Controllers — réutilisable Web + API.

```php
class ParcelStoreValidator {
    public function validate(array $input): CreateParcelDTO {
        $v = new Validator($input);
        $v->required('sender_name', 'sender_phone', 'receiver_name', ...);
        $v->numeric('weight_kg', min: 0.01);
        $v->phone('sender_phone');
        $v->agencyExists('origin_agency_id', 'destination_agency_id');
        if ($v->fails()) throw new ValidationException($v->errors());
        return CreateParcelDTO::fromArray($v->validated());
    }
}
```

| Type | Exemple |
|------|---------|
| Form Validator | `ParcelStoreValidator` |
| API Validator | `StatusUpdateValidator` |
| Custom rules | `ValidStatusTransition` (délègue à StateMachine) |

---

## 8. Couche Service

**Namespace:** `App\Services\`

Cœur métier — **testable unitairement** sans HTTP.

### 8.1 Services par domaine

| Service | Responsabilités |
|---------|-----------------|
| `AuthService` | Login, JWT, password reset |
| `UserService` | CRUD users, role assignment |
| `AgencyService` | CRUD agences, config locale |
| `ParcelService` | CRUD colis, orchestration lifecycle |
| `ParcelStateMachine` | Transitions statut autorisées |
| `PricingService` | Calcul tarif, snapshot |
| `PaymentService` | Encaissement, gateways |
| `WarehouseService` | Slots, inventaire |
| `TransportService` | Missions, manifest, capacité |
| `DeliveryService` | Signature, photo, geo |
| `IncidentService` | CRUD incidents |
| `NotificationService` | Dispatch multi-canal |
| `ReportService` | KPIs, exports |
| `AuditService` | Logs immuables |
| `TrackingNumberService` | Génération CT-{CC}-{AG}-{DATE}-{SEQ} |

### 8.2 ParcelService — orchestration

```php
class ParcelService {
    public function create(CreateParcelDTO $dto, User $actor): Parcel {
        return $this->db->transaction(function () use ($dto, $actor) {
            $price = $this->pricingService->calculate($dto);
            $tracking = $this->trackingService->generate($dto->originAgencyId);
            $parcel = $this->parcelRepository->create([...]);
            $this->stateMachine->initialize($parcel, ParcelStatus::Pending);
            $this->qrService->generateForParcel($parcel);
            $this->eventDispatcher->dispatch(new ParcelCreated($parcel, $actor));
            return $parcel;
        });
    }

    public function transitionStatus(int $id, StatusTransitionDTO $dto, User $actor): Parcel {
        $parcel = $this->parcelRepository->findOrFail($id);
        $this->stateMachine->assertCanTransition($parcel->status, $dto->toStatus, $actor);
        // ... update + history + event
    }
}
```

### 8.3 ParcelStateMachine

```php
class ParcelStateMachine {
    private array $transitions = [
        'pending' => ['received', 'cancelled'],
        'received' => ['processing', 'cancelled'],
        'processing' => ['in_warehouse', 'assigned', 'cancelled'],
        // ...
    ];

    public function assertCanTransition(string $from, string $to, User $actor): void;
    public function allowedTransitions(Parcel $parcel, User $actor): array;
}
```

### 8.4 PaymentService — Gateway pattern

```php
interface PaymentGatewayInterface {
    public function process(PaymentDTO $dto): PaymentResult;
}

class PaymentService {
    public function __construct(
        private CashGateway $cash,
        private MobileMoneyGateway $mobileMoney,
        // CardGateway P2
    ) {}

    public function pay(Parcel $parcel, PaymentDTO $dto): Payment {
        $gateway = match($dto->method) {
            'cash' => $this->cash,
            'mobile_money' => $this->mobileMoney,
        };
        return $this->db->transaction(fn() => ...);
    }
}
```

---

## 9. Couche Repository

**Namespace:** `App\Repositories\`

Interface + implémentation PDO — **pas d'Eloquent**.

```php
interface ParcelRepositoryInterface {
    public function findById(int $id): ?Parcel;
    public function findByTracking(string $tracking): ?Parcel;
    public function create(array $data): Parcel;
    public function updateStatus(int $id, string $status): void;
    public function paginate(ParcelFilter $filter, int $page, int $perPage): PaginatedResult;
}

class ParcelRepository implements ParcelRepositoryInterface {
    public function __construct(private PDO $db) {}

    public function findByTracking(string $tracking): ?Parcel {
        $stmt = $this->db->prepare('SELECT * FROM parcels WHERE tracking_number = :t LIMIT 1');
        $stmt->execute(['t' => $tracking]);
        $row = $stmt->fetch();
        return $row ? Parcel::fromArray($row) : null;
    }
}
```

| Repository DO | Repository DON'T |
|---------------|------------------|
| CRUD + queries complexes | Règles métier |
| Prepared statements | Validation input |
| Retourner Models/arrays | Envoyer emails |
| Pagination, filtres | Gérer transactions (→ Service) |

### Repositories prévus

```
UserRepository          RoleRepository
AgencyRepository        PermissionRepository
ParcelRepository        ParcelStatusHistoryRepository
PaymentRepository       InvoiceRepository
WarehouseRepository     StorageSlotRepository
VehicleRepository       TransportMissionRepository
IncidentRepository      NotificationRepository
AuditLogRepository      PricingTariffRepository
JobRepository           ExchangeRateRepository
```

---

## 10. Couche Model / Domain

**Namespace:** `App\Models\` — POPOs (Plain Old PHP Objects)

```php
class Parcel {
    public function __construct(
        public readonly ?int $id,
        public readonly string $trackingNumber,
        public readonly string $status,
        public readonly int $originAgencyId,
        // ...
    ) {}

    public static function fromArray(array $row): self { ... }
    public function isDelivered(): bool { return $this->status === 'delivered'; }
}
```

**DTOs:** `App\DTOs\` — transfert entre couches (CreateParcelDTO, PaymentDTO…)

**Enums (PHP 8.1+):** `App\Enums\ParcelStatus`, `PaymentMethod`, `UserRole`

**Events:** `App\Events\ParcelCreated`, `ParcelStatusChanged`, `PaymentReceived`

**Resources (API):** `App\Http\Resources\ParcelResource` — transformation JSON

---

## 11. Couche View

**Chemin:** `app/Views/`

```
app/Views/
├── layouts/
│   ├── master.php          # Sidebar + topbar
│   ├── auth.php            # Login sans sidebar
│   └── public.php          # Portail tracking
├── partials/
│   ├── sidebar.php         # Navigation role-based
│   ├── flash.php
│   ├── pagination.php
│   └── modals/
├── admin/
│   ├── dashboard/
│   ├── parcels/
│   └── ...
├── public/
│   └── track.php
└── errors/
    ├── 403.php
    └── 404.php
```

### 11.1 View Engine (léger, sans Twig au MVP)

```php
// app/Core/View.php
class View {
    public static function render(string $template, array $data = []): string {
        extract($data);
        ob_start();
        require APP_PATH . "/Views/{$template}.php";
        return ob_get_clean();
    }
}
```

### 11.2 Conventions View

| Règle | Détail |
|-------|--------|
| Échappement | `e($var)` helper → htmlspecialchars |
| i18n | `__('parcels.create_title')` |
| Permissions UI | `@can('parcels.create')` helper |
| Zéro SQL | Interdit |
| Composants | Partials réutilisables (KPI card, stat badge) |

---

## 12. Infrastructure Layer

**Namespace:** `App\Infrastructure\`

| Classe | Rôle |
|--------|------|
| `Database` | PDO singleton, transaction helper |
| `FileStorage` | Upload photos/signatures hors webroot |
| `JwtManager` | Encode/decode JWT |
| `Mailer` | PHPMailer wrapper |
| `QrCodeGenerator` | endroid/qr-code |
| `BarcodeGenerator` | picqer |
| `PdfGenerator` | dompdf — factures, étiquettes |
| `ExcelExporter` | phpspreadsheet |

```php
// Database transaction helper
class Database {
    public function transaction(callable $callback): mixed {
        $this->pdo->beginTransaction();
        try {
            $result = $callback();
            $this->pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
```

---

## 13. Dependency Injection

**Fichier:** `app/Core/Container.php`

Container minimal au MVP (sans framework lourd) :

```php
class Container {
    private array $bindings = [];

    public function singleton(string $abstract, callable $factory): void;
    public function make(string $abstract): object;
}

// bootstrap/app.php
$container->singleton(PDO::class, fn() => Database::connect());
$container->singleton(ParcelRepositoryInterface::class, ParcelRepository::class);
$container->singleton(ParcelService::class, fn($c) => new ParcelService(
    $c->make(ParcelRepositoryInterface::class),
    $c->make(PricingService::class),
    // ...
));
```

Controllers résolus via Container au dispatch Router.

---

## 14. Gestion des erreurs

```
App\Exceptions\
├── ValidationException      → 422 + errors JSON / flash Web
├── ForbiddenException       → 403
├── NotFoundException        → 404
├── InvalidTransitionException → 422
└── AppException             → 500 (log, message générique prod)

app/Core/ExceptionHandler.php
  Web  → view errors/404.php ou flash redirect
  API  → JSON RFC 7807 Problem Details
```

---

## 15. Event System (Observer léger)

```php
// app/Core/EventDispatcher.php
class EventDispatcher {
    private array $listeners = [
        ParcelStatusChanged::class => [
            [AuditListener::class, 'handle'],
            [NotificationListener::class, 'handle'],
        ],
    ];
}
```

Pas de broker externe MVP — synchrone + queue table pour emails.

---

## 16. Séparation Web vs API

| Aspect | Web MVC | API MVC |
|--------|---------|---------|
| Entry | `routes/web.php` | `routes/api.php` |
| Controller NS | `Controllers\Web\` | `Controllers\Api\V1\` |
| Response | `View::render()` | `JsonResponse` |
| Auth | Session | JWT |
| CSRF | Oui | Non |
| Service layer | **Identique** | **Identique** |
| Repository | **Identique** | **Identique** |

---

## 17. Anti-patterns à éviter (existant legacy)

| Legacy (actuel) | Cible MVC |
|-----------------|-----------|
| `public/api/parcel_manager.php` — script monolithique | `Api\V1\ParcelController` + Service |
| SQL inline dans page PHP | Repository |
| `require_once database.php` partout | Container + autoload PSR-4 |
| Uploads dans `public/uploads/` | `storage/uploads/` hors webroot |
| Validation manuelle foreach | Validator classes |
| Pas de RBAC sur API | JwtAuth + RbacMiddleware |

---

## 18. Diagramme de classes simplifié (domaine Colis)

```mermaid
classDiagram
    class ParcelController {
        +store(Request)
        +show(int id)
    }
    class ParcelService {
        +create(CreateParcelDTO, User)
        +transitionStatus(int, DTO, User)
    }
    class ParcelStateMachine {
        +assertCanTransition(from, to, User)
    }
    class PricingService {
        +calculate(CreateParcelDTO)
    }
    class ParcelRepository {
        +findByTracking(string)
        +create(array)
    }
    class Parcel {
        +trackingNumber
        +status
        +fromArray(array)
    }

    ParcelController --> ParcelService
    ParcelService --> ParcelStateMachine
    ParcelService --> PricingService
    ParcelService --> ParcelRepository
    ParcelRepository --> Parcel
```

---

## 19. Tests — alignement MVC

| Couche | Type test | Exemple |
|--------|-----------|---------|
| StateMachine | Unit | `pending → delivered` = exception |
| PricingService | Unit | Calcul tarif zone CI→NG |
| ParcelService | Integration | Create + history + event |
| Repository | Integration | PDO sqlite test DB |
| Controller | Feature | POST /api/v1/parcels → 201 |
| Middleware | Unit | RBAC scope agence |

---

## 20. Cohérence inter-étapes

| Étape 3 (Architecture globale) | Étape 7 (MVC) |
|-------------------------------|---------------|
| Monolithe modulaire | Namespaces PSR-4 par couche |
| Dual auth Session/JWT | Middleware séparés, Services communs |
| Event-driven notifications | EventDispatcher + Listeners |
| Repository PDO | Interfaces + implémentations |
| RBAC scope agence | RbacMiddleware |

---

## 21. Prochaine étape

**Étape 8 — Structure des dossiers** : arborescence complète fichier par fichier, `composer.json` autoload, bootstrap, `.env`.
