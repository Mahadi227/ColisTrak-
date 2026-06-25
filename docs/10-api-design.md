# ColisTrak — Étape 10 : API Design (REST v1)

**Version:** 1.0  
**Statut:** Étape 10 sur 19  
**Base URL:** `{APP_URL}/api/v1`  
**Format:** JSON UTF-8  
**Auth:** JWT Bearer (staff) · Public endpoints (tracking)

---

## 1. Conventions REST

### 1.1 Principes

| Règle | Standard ColisTrak |
|-------|-------------------|
| Versioning | URL prefix `/api/v1/` |
| Ressources | Pluriel, kebab-case : `/parcels`, `/transport-missions` |
| Verbes HTTP | GET (read), POST (create/action), PUT (replace), PATCH (partial), DELETE |
| Idempotence | GET, PUT, DELETE idempotents ; POST non idempotent |
| Statuts HTTP | Sémantiques strictes (voir §2) |
| Dates | ISO 8601 UTC : `2026-06-21T14:30:00Z` |
| Devises | Code ISO 4217 dans JSON : `"currency": "XOF"` |
| Téléphones | Format E.164 recommandé : `+2250700000000` |

### 1.2 Headers obligatoires

**Requête :**
```http
Content-Type: application/json
Accept: application/json
Accept-Language: fr
Authorization: Bearer {access_token}   # sauf endpoints publics
X-Request-Id: {uuid}                   # optionnel, recommandé
```

**Réponse :**
```http
Content-Type: application/json; charset=utf-8
X-Request-Id: {uuid}
X-API-Version: 1.0
X-RateLimit-Limit: 60
X-RateLimit-Remaining: 59
X-Total-Count: 150          # listes paginées
X-Total-Pages: 6
```

### 1.3 Enveloppe de réponse

**Succès (single resource) :**
```json
{
  "success": true,
  "data": { },
  "meta": {
    "request_id": "550e8400-e29b-41d4-a716-446655440000"
  }
}
```

**Succès (collection paginée) :**
```json
{
  "success": true,
  "data": [ ],
  "meta": {
    "request_id": "...",
    "pagination": {
      "page": 1,
      "per_page": 25,
      "total": 150,
      "total_pages": 6
    }
  }
}
```

**Erreur (RFC 7807 Problem Details) :**
```json
{
  "success": false,
  "error": {
    "type": "https://colistrak.local/errors/validation",
    "title": "Validation Failed",
    "status": 422,
    "detail": "One or more fields are invalid.",
    "instance": "/api/v1/parcels",
    "errors": {
      "weight_kg": ["Must be greater than 0"]
    }
  },
  "meta": {
    "request_id": "..."
  }
}
```

### 1.4 Codes HTTP

| Code | Usage |
|------|-------|
| 200 | GET, PATCH, action réussie |
| 201 | POST création |
| 204 | DELETE sans corps |
| 400 | Requête mal formée |
| 401 | JWT absent/invalide/expiré |
| 403 | RBAC — permission ou scope agence |
| 404 | Ressource introuvable |
| 409 | Conflit (tracking duplicate, statut) |
| 422 | Validation métier / transition statut |
| 429 | Rate limit dépassé |
| 500 | Erreur serveur |

### 1.5 Pagination & filtres

```
GET /api/v1/parcels?page=1&per_page=25&sort=-created_at&status=in_transit&agency_id=3
```

| Param | Défaut | Max |
|-------|--------|-----|
| `page` | 1 | — |
| `per_page` | 25 | 100 |
| `sort` | `-created_at` | prefix `-` = DESC |

---

## 2. Authentification JWT

### 2.1 POST `/auth/login`

**Auth:** Public  
**Permission:** —  
**Rate limit:** 5 req / 15 min / IP

**Request:**
```json
{
  "email": "chauffeur@colistrak.ci",
  "password": "secret"
}
```

**Response 200:**
```json
{
  "success": true,
  "data": {
    "access_token": "eyJhbGciOiJIUzI1NiIs...",
    "token_type": "Bearer",
    "expires_in": 900,
    "user": {
      "id": 12,
      "first_name": "Kouadio",
      "last_name": "Yao",
      "email": "chauffeur@colistrak.ci",
      "phone": "+2250700000001",
      "locale": "fr",
      "role": {
        "slug": "driver",
        "name": "Chauffeur"
      },
      "agency": {
        "id": 3,
        "code": "AG-ABJ1",
        "name": "Abidjan Main Hub",
        "country_code": "CI",
        "currency": "XOF"
      },
      "permissions": [
        "missions.execute",
        "parcels.view",
        "parcels.update_status",
        "delivery.confirm"
      ]
    }
  }
}
```

**JWT Payload (claims) :**
```json
{
  "sub": "12",
  "iat": 1718971200,
  "exp": 1718972100,
  "role": "driver",
  "agency_id": 3,
  "permissions": ["missions.execute", "parcels.view", "..."]
}
```

### 2.2 POST `/auth/logout`

**Auth:** JWT  
**Action:** Blacklist token (table `revoked_tokens` P2) · MVP : client-side discard

**Response 200:**
```json
{ "success": true, "data": { "message": "Logged out successfully." } }
```

### 2.3 POST `/auth/refresh` — Phase 2

**Request:** `{ "refresh_token": "..." }`  
**Response:** Nouveau `access_token`

### 2.4 GET `/auth/me`

**Auth:** JWT  
**Response:** Objet `user` identique au login

---

## 3. Endpoints publics (sans JWT)

### 3.1 POST `/public/track`

**UC:** UC-TRK-002  
**Rate limit:** 10 req / min / IP

**Request:**
```json
{
  "tracking_number": "CT-CI-AG-ABJ1-20250621-00042",
  "phone": "+2250700000000"
}
```

**Response 200:**
```json
{
  "success": true,
  "data": {
    "tracking_number": "CT-CI-AG-ABJ1-20250621-00042",
    "status": "in_transit",
    "status_label": "En transit",
    "origin": { "city": "Abidjan", "country_code": "CI" },
    "destination": { "city": "Lagos", "country_code": "NG" },
    "estimated_delivery": null,
    "timeline": [
      {
        "status": "pending",
        "status_label": "En attente",
        "location": "Abidjan Main Hub",
        "occurred_at": "2026-06-21T08:00:00Z"
      },
      {
        "status": "in_transit",
        "status_label": "En transit",
        "location": "En route vers Lagos",
        "occurred_at": "2026-06-21T14:00:00Z"
      }
    ]
  }
}
```

**Response 404 :** Message générique — « Colis introuvable »

### 3.2 POST `/public/quote`

**Calcul tarif sans création colis**

**Request:**
```json
{
  "origin_agency_id": 3,
  "destination_agency_id": 8,
  "parcel_type": "standard",
  "weight_kg": 2.5,
  "length_cm": 30,
  "width_cm": 20,
  "height_cm": 15
}
```

**Response 200:**
```json
{
  "success": true,
  "data": {
    "quoted_price": 12500.00,
    "currency": "XOF",
    "breakdown": {
      "base_price": 5000.00,
      "weight_charge": 5000.00,
      "volume_charge": 2500.00,
      "type_surcharge": 0.00
    }
  }
}
```

---

## 4. Catalogue complet des endpoints

### Légende permissions

| Symbole | Signification |
|---------|---------------|
| 🔓 | Public |
| 🔐 | JWT requis |
| SA | super_admin |
| M | manager |
| A | agent |
| C | cashier |
| D | driver |

---

### 4.1 Auth

| Method | Endpoint | Auth | Permission | Priorité |
|--------|----------|------|------------|----------|
| POST | `/auth/login` | 🔓 | — | MVP |
| POST | `/auth/logout` | 🔐 | — | MVP |
| GET | `/auth/me` | 🔐 | — | MVP |
| POST | `/auth/refresh` | 🔐 | — | P2 |
| POST | `/auth/forgot-password` | 🔓 | — | P1 |

---

### 4.2 Users

| Method | Endpoint | Permission | Rôles |
|--------|----------|------------|-------|
| GET | `/users` | `users.manage` | SA, M* |
| POST | `/users` | `users.manage` | SA, M* |
| GET | `/users/{id}` | `users.manage` | SA, M* |
| PUT | `/users/{id}` | `users.manage` | SA, M* |
| PATCH | `/users/{id}/status` | `users.manage` | SA, M* |
| GET | `/users/{id}/permissions` | `users.manage` | SA |

**POST `/users` — Request:**
```json
{
  "first_name": "Awa",
  "last_name": "Diallo",
  "email": "agent@colistrak.ci",
  "phone": "+2250700000002",
  "password": "TempPass123!",
  "role_slug": "agent",
  "agency_id": 3,
  "locale": "fr"
}
```

---

### 4.3 Roles & Permissions — SA only

| Method | Endpoint | Permission |
|--------|----------|------------|
| GET | `/roles` | `roles.manage` |
| GET | `/roles/{id}/permissions` | `roles.manage` |
| PUT | `/roles/{id}/permissions` | `roles.manage` |
| GET | `/permissions` | `roles.manage` |

---

### 4.4 Agencies

| Method | Endpoint | Permission | Rôles |
|--------|----------|------------|-------|
| GET | `/agencies` | `agencies.view` | All staff |
| POST | `/agencies` | `agencies.manage` | SA |
| GET | `/agencies/{id}` | `agencies.view` | All staff |
| PUT | `/agencies/{id}` | `agencies.manage` | SA, M* |
| GET | `/agencies/{id}/stats` | `analytics.view` | SA, M |

**Resource `Agency`:**
```json
{
  "id": 3,
  "code": "AG-ABJ1",
  "name": "Abidjan Main Hub",
  "type": "hub",
  "country": { "code": "CI", "name": "Côte d'Ivoire" },
  "currency": { "code": "XOF", "symbol": "FCFA" },
  "timezone": "Africa/Abidjan",
  "validation_threshold": 500000.00,
  "is_active": true
}
```

---

### 4.5 Parcels — cœur métier

| Method | Endpoint | Permission | Rôles |
|--------|----------|------------|-------|
| GET | `/parcels` | `parcels.view` | Staff |
| POST | `/parcels` | `parcels.create` | A, M |
| GET | `/parcels/{id}` | `parcels.view` | Staff |
| GET | `/parcels/tracking/{tracking_number}` | `parcels.view` | Staff |
| PATCH | `/parcels/{id}` | `parcels.create` | A, M |
| PATCH | `/parcels/{id}/status` | `parcels.update_status` | A, M, D* |
| POST | `/parcels/{id}/validate` | `parcels.validate` | M |
| POST | `/parcels/{id}/cancel` | `parcels.create` | A, M |
| GET | `/parcels/{id}/history` | `parcels.view` | Staff |
| POST | `/parcels/{id}/photos` | `parcels.create` | A, D |
| GET | `/parcels/{id}/label` | `parcels.create` | A |
| POST | `/parcels/scan` | `parcels.view` | A, D |

**POST `/parcels` — Request:**
```json
{
  "sender_name": "Jean Kouassi",
  "sender_phone": "+2250700000000",
  "receiver_name": "Amaka Okafor",
  "receiver_phone": "+2348012345678",
  "receiver_address": "12 Marina Road, Lagos",
  "receiver_city": "Lagos",
  "origin_agency_id": 3,
  "destination_agency_id": 8,
  "parcel_type": "standard",
  "weight_kg": 2.5,
  "length_cm": 30,
  "width_cm": 20,
  "height_cm": 15,
  "declared_value": 50000.00,
  "declared_currency": "XOF",
  "notes": "Handle with care"
}
```

**Response 201:**
```json
{
  "success": true,
  "data": {
    "id": 1001,
    "tracking_number": "CT-CI-AG-ABJ1-20250621-00042",
    "barcode_value": "CTCI2025062100042",
    "status": "pending",
    "payment_status": "unpaid",
    "quoted_price": 12500.00,
    "currency": "XOF",
    "requires_manager_validation": false,
    "qr_code_url": "/api/v1/files/qrcodes/1001.png",
    "label_url": "/api/v1/parcels/1001/label",
    "created_at": "2026-06-21T08:00:00Z"
  }
}
```

**PATCH `/parcels/{id}/status` — Request:**
```json
{
  "to_status": "in_transit",
  "notes": "Colis chargé dans le camion",
  "latitude": 5.3599517,
  "longitude": -4.0082563
}
```

**Response 422 (transition invalide):**
```json
{
  "success": false,
  "error": {
    "type": "https://colistrak.local/errors/invalid-transition",
    "title": "Invalid Status Transition",
    "status": 422,
    "detail": "Cannot transition from pending to in_transit.",
    "errors": {
      "to_status": ["Allowed: received, cancelled"]
    }
  }
}
```

**POST `/parcels/scan` — Request (QR/barcode):**
```json
{ "code": "CT-CI-AG-ABJ1-20250621-00042" }
```

**Response:** Fiche colis + `allowed_actions[]` selon rôle/statut (Flutter/PWA).

---

### 4.6 Pricing

| Method | Endpoint | Permission | Rôles |
|--------|----------|------------|-------|
| GET | `/pricing/tariffs` | `agencies.manage` | SA, M |
| POST | `/pricing/tariffs` | `agencies.manage` | SA |
| PUT | `/pricing/tariffs/{id}` | `agencies.manage` | SA |
| GET | `/pricing/zones` | `agencies.view` | Staff |
| POST | `/pricing/calculate` | `parcels.create` | A, M |

---

### 4.7 Payments

| Method | Endpoint | Permission | Rôles |
|--------|----------|------------|-------|
| GET | `/payments` | `payments.view` | C, M |
| POST | `/payments` | `payments.create` | C |
| GET | `/payments/{id}` | `payments.view` | C, M |
| GET | `/payments/{id}/receipt` | `payments.view` | C |
| POST | `/payments/{id}/refund` | `payments.create` | M |

**POST `/payments` — Request:**
```json
{
  "parcel_ids": [1001, 1002],
  "method": "mobile_money",
  "mobile_operator": "Orange",
  "transaction_ref": "OM-20250621-XYZ789",
  "amount": 25000.00,
  "notes": "Paiement groupé"
}
```

**Response 201:**
```json
{
  "success": true,
  "data": {
    "id": 501,
    "reference": "PAY-AG-ABJ1-20250621-001",
    "status": "completed",
    "method": "mobile_money",
    "amount": 25000.00,
    "currency": "XOF",
    "parcels_updated": [
      { "id": 1001, "status": "processing", "payment_status": "paid" },
      { "id": 1002, "status": "processing", "payment_status": "paid" }
    ],
    "receipt_url": "/api/v1/payments/501/receipt"
  }
}
```

---

### 4.8 Warehouses

| Method | Endpoint | Permission |
|--------|----------|------------|
| GET | `/warehouses` | `warehouse.manage` |
| POST | `/warehouses` | `warehouse.manage` |
| GET | `/warehouses/{id}` | `warehouse.manage` |
| GET | `/warehouses/{id}/inventory` | `warehouse.manage` |
| GET | `/warehouses/{id}/zones` | `warehouse.manage` |
| POST | `/warehouses/{id}/zones` | `warehouse.manage` |
| GET | `/zones/{id}/slots` | `warehouse.manage` |
| POST | `/parcels/{id}/assign-slot` | `warehouse.manage` |

**POST `/parcels/{id}/assign-slot`:**
```json
{
  "warehouse_id": 2,
  "zone_id": 5,
  "slot_id": 42
}
```

---

### 4.9 Transport & Missions

| Method | Endpoint | Permission | Rôles |
|--------|----------|------------|-------|
| GET | `/vehicles` | `transport.manage` | M |
| POST | `/vehicles` | `transport.manage` | M |
| GET | `/transport-missions` | `transport.manage` | M, D* |
| POST | `/transport-missions` | `transport.manage` | M |
| GET | `/transport-missions/{id}` | `missions.execute` | M, D* |
| PATCH | `/transport-missions/{id}/start` | `missions.execute` | D |
| PATCH | `/transport-missions/{id}/complete` | `missions.execute` | D |
| POST | `/transport-missions/{id}/parcels` | `transport.manage` | M |
| PATCH | `/transport-missions/{id}/parcels/{parcel_id}/load` | `missions.execute` | D |
| PATCH | `/transport-missions/{id}/parcels/{parcel_id}/unload` | `missions.execute` | D |
| GET | `/drivers/me/missions` | `missions.execute` | D |
| POST | `/vehicles/{id}/location` | `missions.execute` | D |
| GET | `/vehicles/{id}/locations` | `transport.manage` | M |

**POST `/transport-missions` — Request:**
```json
{
  "vehicle_id": 5,
  "driver_id": 12,
  "origin_agency_id": 3,
  "destination_agency_id": 8,
  "departure_time": "2026-06-22T06:00:00Z",
  "parcel_ids": [1001, 1002, 1003]
}
```

**GET `/drivers/me/missions?status=in_progress`** — PWA Chauffeur / Flutter

---

### 4.10 Delivery

| Method | Endpoint | Permission | Rôles |
|--------|----------|------------|-------|
| POST | `/parcels/{id}/deliver` | `delivery.confirm` | D |

**Content-Type:** `multipart/form-data`

| Field | Type | Required |
|-------|------|----------|
| `recipient_name` | string | ✅ |
| `signature` | file (PNG) | ✅ |
| `photo` | file (JPEG) | ✅* |
| `latitude` | float | ✅ |
| `longitude` | float | ✅ |
| `notes` | string | — |

**Response 200:**
```json
{
  "success": true,
  "data": {
    "parcel_id": 1001,
    "status": "delivered",
    "delivered_at": "2026-06-22T16:30:00Z",
    "delivery_proof": {
      "recipient_name": "Amaka Okafor",
      "signature_url": "/api/v1/files/signatures/1001.png",
      "photo_url": "/api/v1/files/deliveries/1001.jpg"
    }
  }
}
```

---

### 4.11 Incidents

| Method | Endpoint | Permission |
|--------|----------|------------|
| GET | `/incidents` | `incidents.manage` |
| POST | `/incidents` | `incidents.manage` |
| GET | `/incidents/{id}` | `incidents.manage` |
| PATCH | `/incidents/{id}` | `incidents.manage` |

**POST `/incidents`:**
```json
{
  "incident_type": "damaged_parcel",
  "severity": "high",
  "parcel_id": 1001,
  "mission_id": null,
  "description": "Carton écrasé côté gauche"
}
```

---

### 4.12 Notifications

| Method | Endpoint | Permission |
|--------|----------|------------|
| GET | `/notifications` | `notifications.view` |
| PATCH | `/notifications/{id}/read` | `notifications.view` |
| PATCH | `/notifications/read-all` | `notifications.view` |
| GET | `/notifications/unread-count` | `notifications.view` |

---

### 4.13 Reports & Analytics

| Method | Endpoint | Permission |
|--------|----------|------------|
| GET | `/dashboard/kpis` | `analytics.view` |
| GET | `/reports/parcels` | `reports.export` |
| GET | `/reports/payments` | `reports.export` |
| GET | `/reports/export` | `reports.export` |

**Query export :** `?format=pdf|xlsx|csv&from=2026-06-01&to=2026-06-30&agency_id=3`

**GET `/dashboard/kpis` — Response:**
```json
{
  "success": true,
  "data": {
    "parcels_today": 142,
    "parcels_in_transit": 38,
    "delivery_rate_pct": 94.5,
    "revenue_today": [
      { "currency": "XOF", "amount": 1250000.00 },
      { "currency": "NGN", "amount": 850000.00 }
    ],
    "pending_validations": 5,
    "open_incidents": 2
  }
}
```

---

### 4.14 Settings & Audit — SA / Manager

| Method | Endpoint | Permission |
|--------|----------|------------|
| GET | `/settings` | `system.settings` |
| PUT | `/settings/{key}` | `system.settings` |
| GET | `/audit-logs` | `audit.view` |
| GET | `/currencies` | `agencies.view` |
| GET | `/exchange-rates` | `agencies.view` |
| POST | `/exchange-rates` | `system.settings` |

---

### 4.15 Files (uploads sécurisés)

| Method | Endpoint | Permission |
|--------|----------|------------|
| GET | `/files/{type}/{filename}` | JWT + ownership check |

`type` : `parcels`, `deliveries`, `signatures`, `qrcodes`, `invoices`

---

## 5. Matrice endpoint × rôle (MVP critique)

| Endpoint | SA | M | A | C | D |
|----------|:--:|:-:|:-:|:-:|:-:|
| POST `/parcels` | ✅ | ✅ | ✅ | — | — |
| PATCH `/parcels/{id}/status` | ✅ | ✅ | ✅ | — | ✅* |
| POST `/payments` | ✅ | ✅ | — | ✅ | — |
| POST `/parcels/{id}/validate` | ✅ | ✅ | — | — | — |
| POST `/transport-missions` | ✅ | ✅ | — | — | — |
| GET `/drivers/me/missions` | ✅ | ✅ | — | — | ✅ |
| POST `/parcels/{id}/deliver` | ✅ | ✅ | — | — | ✅ |
| POST `/public/track` | 🔓 | 🔓 | 🔓 | 🔓 | 🔓 |

\* Scope agence / mission assignée.

---

## 6. Préparation Flutter

### 6.1 Endpoints prioritaires Flutter (Phase 2)

| Priorité | Endpoint | Écran Flutter |
|----------|----------|---------------|
| P0 | POST `/auth/login` | Login |
| P0 | GET `/auth/me` | Profil |
| P0 | POST `/public/track` | Suivi client |
| P0 | GET `/drivers/me/missions` | Missions chauffeur |
| P0 | POST `/parcels/scan` | Scan QR |
| P0 | POST `/parcels/{id}/deliver` | Livraison |
| P1 | POST `/vehicles/{id}/location` | GPS background |
| P1 | GET `/notifications` | Cloche |
| P2 | POST `/parcels` | Création colis mobile |

### 6.2 Recommandations mobile

| Sujet | Décision |
|-------|----------|
| Token storage | Flutter Secure Storage |
| Refresh token | Phase 2 — `/auth/refresh` |
| Offline | Cache missions + sync statuts (P2) |
| Upload livraison | `multipart/form-data` + compression image |
| GPS | POST location toutes les 30s en mission active |
| Deep link tracking | `colistrak://track/{tracking_number}` |

### 6.3 Versioning Flutter

```dart
// Headers recommandés
{
  'Authorization': 'Bearer $token',
  'Accept': 'application/json',
  'Accept-Language': 'fr',
  'X-Client-Platform': 'flutter',
  'X-Client-Version': '1.0.0',
}
```

---

## 7. Sécurité API

| Mesure | Détail |
|--------|--------|
| HTTPS | Obligatoire production |
| JWT TTL | 15 min (900 s) |
| Rate limit global | 60 req/min/token |
| Rate limit login | 5 req/15 min/IP |
| Rate limit public track | 10 req/min/IP |
| CORS | Whitelist domaines connus |
| Scope agence | Filtrage automatique sauf SA |
| Mass assignment | Whitelist champs par endpoint |
| File upload | Max 5 MB · MIME whitelist |
| Idempotency | Header `Idempotency-Key` sur POST `/payments` (P2) |

---

## 8. Mapping Controller MVC (Étape 7)

| Endpoint prefix | Controller |
|-----------------|------------|
| `/auth/*` | `Api\V1\AuthController` |
| `/parcels/*` | `Api\V1\ParcelController` |
| `/payments/*` | `Api\V1\PaymentController` |
| `/transport-missions/*` | `Api\V1\MissionController` |
| `/warehouses/*` | `Api\V1\WarehouseController` |
| `/public/*` | `Api\V1\PublicController` |
| `/dashboard/*` | `Api\V1\DashboardController` |

Tous délèguent aux **Services** identiques au Web.

---

## 9. OpenAPI / Documentation

Livrable Étape 18 : fichier `docs/openapi.yaml` généré depuis cette spec.

Structure :
```
openapi: 3.0.3
info:
  title: ColisTrak API
  version: 1.0.0
servers:
  - url: /api/v1
paths:
  /auth/login: ...
```

---

## 10. Cohérence inter-étapes

| Étape | Couverture API |
|-------|----------------|
| Étape 2 (Cahier des charges) | Tous modules MVP couverts |
| Étape 4 (Use Cases) | 1 endpoint ↔ 1 UC minimum |
| Étape 7 (MVC) | Controllers Api\V1 + Services partagés |
| Étape 9 (ERD) | Resources JSON alignées sur tables |

---

## 11. Prochaine étape

**Étape 11 — Wireframes** : maquettes fil de fer par rôle (dashboard, création colis, caisse, PWA chauffeur, portail tracking).

**Note :** Étapes 5–6 (User Flows, Activity Diagrams) restent recommandées avant wireframes pour cohérence UX.
