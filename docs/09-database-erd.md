# ColisTrak — Étape 9 : Base de données (ERD)

**Version:** 1.0  
**Statut:** Étape 9 sur 19  
**SGBD:** MySQL 8.0+ · InnoDB · utf8mb4_unicode_ci  
**Migrations:** `database/migrations/001` → `004`

---

## 1. Principes de conception

| Principe | Application |
|----------|-------------|
| **3NF** | Pas de redondance inutile ; snapshot tarif sur `parcels` = dénormalisation **intentionnelle** |
| **Multi-pays** | Table `countries` + FK sur `agencies` |
| **Multi-devises** | Table `currencies` + snapshot sur colis/paiements |
| **Client anonyme** | `sender_name` + `sender_phone` ; `sender_id` nullable |
| **12 statuts** | `VARCHAR(30)` + `CHECK` constraint |
| **Audit** | `audit_logs` JSON immuable + `parcel_status_history` |
| **Performance** | Index composites sur requêtes dashboard et tracking |
| **Migration** | Mapping legacy documenté §10 |

---

## 2. ERD global (vue domaines)

```mermaid
erDiagram
    countries ||--o{ agencies : "located_in"
    currencies ||--o{ agencies : "default_currency"
    currencies ||--o{ exchange_rates : "rates"
    agencies ||--o{ users : "employs"
    roles ||--o{ users : "has"
    roles ||--o{ role_permissions : ""
    permissions ||--o{ role_permissions : ""

    pricing_zones ||--o{ pricing_zone_agencies : ""
    agencies ||--o{ pricing_zone_agencies : ""
    pricing_zones ||--o{ pricing_tariffs : "origin"
    pricing_zones ||--o{ pricing_tariffs : "destination"
    parcel_types ||--o{ pricing_tariffs : ""
    currencies ||--o{ pricing_tariffs : ""

    agencies ||--o{ warehouses : ""
    warehouses ||--o{ storage_zones : ""
    storage_zones ||--o{ storage_slots : ""

    agencies ||--o{ parcels : "origin"
    agencies ||--o{ parcels : "destination"
    parcel_types ||--o{ parcels : ""
    users ||--o{ parcels : "created_by"
    parcels ||--o{ parcel_status_history : ""
    parcels ||--o{ parcel_photos : ""
    parcels ||--o| delivery_proofs : ""

    payments ||--o{ payment_items : ""
    parcels ||--o{ payment_items : ""
    payments ||--o{ invoices : ""

    agencies ||--o{ vehicles : ""
    vehicles ||--o{ transport_missions : ""
    users ||--o{ transport_missions : "driver"
    transport_missions ||--o{ mission_parcels : ""
    parcels ||--o{ mission_parcels : ""

    parcels ||--o{ incidents : ""
    users ||--o{ notifications : ""
    users ||--o{ audit_logs : ""
```

---

## 3. ERD détaillé — Domaine Colis

```mermaid
erDiagram
    parcels {
        bigint id PK
        varchar tracking_number UK
        varchar sender_name
        varchar sender_phone
        bigint sender_id FK_NULL
        varchar status
        decimal quoted_price
        tinyint quoted_currency_id FK
        json price_breakdown
        enum payment_status
        tinyint requires_manager_validation
    }

    parcel_status_history {
        bigint id PK
        bigint parcel_id FK
        varchar from_status
        varchar to_status
        bigint handled_by FK
        timestamp created_at
    }

    delivery_proofs {
        bigint id PK
        bigint parcel_id FK_UK
        varchar recipient_name
        varchar signature_path
        varchar photo_path
        decimal latitude
        decimal longitude
    }

    payment_items {
        bigint payment_id FK
        bigint parcel_id FK
        decimal amount
    }

    parcels ||--o{ parcel_status_history : "timeline"
    parcels ||--o| delivery_proofs : "proof"
    parcels ||--o{ payment_items : "paid_via"
```

---

## 4. Inventaire des tables (34 tables)

| # | Table | Domaine | Description |
|---|-------|---------|-------------|
| 1 | `countries` | Geo | Pays ISO (CI, NG, GH, US…) |
| 2 | `currencies` | Geo | Devises ISO 4217 (XOF, NGN, GHS, USD) |
| 3 | `exchange_rates` | Geo | Taux de change datés |
| 4 | `agencies` | Org | Agences multi-pays, hiérarchie hub/branch |
| 5 | `roles` | IAM | 6 rôles normés |
| 6 | `permissions` | IAM | Permissions granulaires |
| 7 | `role_permissions` | IAM | Pivot RBAC |
| 8 | `users` | IAM | Staff + clients optionnels |
| 9 | `system_settings` | Gov | Paramètres clé/valeur |
| 10 | `pricing_zones` | Pricing | Zones géographiques tarifaires |
| 11 | `pricing_zone_agencies` | Pricing | Agence ↔ zone |
| 12 | `parcel_types` | Pricing | standard, fragile, express… |
| 13 | `pricing_tariffs` | Pricing | Grille multicritère |
| 14 | `warehouses` | WMS | Entrepôts |
| 15 | `storage_zones` | WMS | Zones (transit, fragile…) |
| 16 | `storage_slots` | WMS | Emplacements |
| 17 | `tracking_sequences` | Parcels | Séquence N° tracking/jour/agence |
| 18 | `parcels` | Parcels | Entité centrale |
| 19 | `parcel_status_history` | Parcels | Historique immuable |
| 20 | `parcel_photos` | Parcels | Photos réception/transit |
| 21 | `delivery_proofs` | Parcels | Signature + photo livraison |
| 22 | `payments` | Commercial | Encaissements |
| 23 | `payment_items` | Commercial | Lien paiement ↔ colis (N:N) |
| 24 | `invoices` | Commercial | Factures PDF |
| 25 | `vehicles` | Transport | Flotte |
| 26 | `transport_missions` | Transport | Missions |
| 27 | `mission_parcels` | Transport | Manifest |
| 28 | `vehicle_locations` | Transport | GPS historique |
| 29 | `incidents` | Ops | Anomalies |
| 30 | `notifications` | Comms | Notifications internes + client |
| 31 | `notification_queue` | Comms | File async email/SMS |
| 32 | `audit_logs` | Gov | Audit trail JSON |
| 33 | `activity_logs` | Gov | Logs activité |
| 34 | `jobs` | Infra | Queue cron |

---

## 5. Description détaillée par table

### 5.1 `countries`

| Colonne | Type | Description |
|---------|------|-------------|
| `code` | CHAR(2) | ISO alpha-2 : `CI`, `NG`, `GH`, `US` |
| `code_alpha3` | CHAR(3) | ISO alpha-3 : `CIV`, `NGA`, `GHA`, `USA` |
| `phone_prefix` | VARCHAR | Ex: `+225`, `+234` |

**Données initiales MVP :** CI, NG, GH (+ US pour corridors USD).

---

### 5.2 `currencies`

| Code | Nom | Symbole |
|------|-----|---------|
| XOF | Franc CFA BCEAO | FCFA |
| NGN | Naira nigérian | ₦ |
| GHS | Cedi ghanéen | GH₵ |
| USD | Dollar US | $ |

Chaque agence a une `currency_id` par défaut (= devise du pays).

---

### 5.3 `agencies`

Extension majeure vs legacy :

| Colonne | Nouveau | Usage |
|---------|---------|-------|
| `country_id` | ✅ | Rattachement pays |
| `currency_id` | ✅ | Devise encaissement |
| `type` | ✅ | hub / branch / partner |
| `parent_agency_id` | ✅ | Hiérarchie |
| `timezone` | ✅ | Fuseau local |
| `validation_threshold` | ✅ | Seuil validation Manager |

---

### 5.4 `parcels` — Table centrale

**Changement clé vs legacy :** expéditeur anonyme.

| Legacy | Nouveau |
|--------|---------|
| `sender_id NOT NULL` | `sender_name` + `sender_phone` obligatoires |
| | `sender_id` nullable (compte client optionnel) |
| 8 statuts ENUM | 12 statuts VARCHAR + CHECK |
| Pas de tarif snapshot | `quoted_price`, `price_breakdown` JSON |
| `image_path` unique | `parcel_photos` (1:N) |
| Pas de validation Manager | `requires_manager_validation`, `manager_validated_*` |

**Statuts autorisés :**
```
pending | received | processing | in_warehouse | assigned
in_transit | out_for_delivery | delivered
returned | cancelled | lost | damaged
```

**Format tracking :** `CT-{CC}-{AGCODE}-{YYYYMMDD}-{SEQ5}`  
Ex: `CT-CI-AG-ABJ1-20250621-00042`

---

### 5.5 `pricing_tariffs`

Grille **dynamique multicritère** :

```
Prix = MAX(min_price,
           base_price
         + weight_kg × price_per_kg
         + volume_m3 × price_per_m3)
         × (1 + parcel_type.surcharge_pct/100)
```

Clé unique : `(origin_zone, destination_zone, parcel_type, currency)`.

---

### 5.6 `payments` + `payment_items`

- Un paiement peut couvrir **plusieurs colis** (`payment_items`)
- Méthodes : `cash`, `mobile_money`, `card`, `bank_transfer`
- `transaction_ref` pour Mobile Money (MVP manuel)
- `parcels.payment_status` synchronisé : `unpaid` → `paid`

---

### 5.7 `delivery_proofs`

Preuve de livraison **1:1** avec colis :

- Signature (fichier PNG/SVG)
- Photo livraison
- Géolocalisation + timestamp
- Nom réceptionnaire

---

### 5.8 `audit_logs`

| Colonne | Usage |
|---------|-------|
| `action` | `parcel.status_changed`, `payment.created` |
| `auditable_type/id` | Polymorphique |
| `old_values/new_values` | JSON diff |
| `ip_address` | Traçabilité sécurité |

Rétention recommandée : **24 mois** (paramètre `system_settings`).

---

## 6. Relations & contraintes FK

```mermaid
flowchart TB
    subgraph IAM
        roles --> users
        agencies --> users
    end

    subgraph ParcelFlow
        agencies --> parcels
        parcels --> parcel_status_history
        parcels --> delivery_proofs
        payments --> payment_items
        parcels --> payment_items
    end

    subgraph Transport
        vehicles --> transport_missions
        users -->|driver| transport_missions
        transport_missions --> mission_parcels
        parcels --> mission_parcels
    end
```

### Règles d'intégrité métier (applicatives + DB)

| Règle | Enforcement |
|-------|-------------|
| Poids > 0 | `CHECK chk_parcels_weight` |
| Statut valide | `CHECK chk_parcels_status` |
| 1 preuve livraison / colis | `UNIQUE uq_delivery_proofs_parcel` |
| Tracking unique | `UNIQUE uq_parcels_tracking` |
| Transition statut | `ParcelStateMachine` (app) |
| Scope agence | Middleware RBAC (app) |

---

## 7. Index & optimisation

### 7.1 Index critiques

| Table | Index | Requête ciblée |
|-------|-------|----------------|
| `parcels` | `(tracking_number)` UK | Portail public tracking |
| `parcels` | `(sender_phone)` | Recherche client anonyme |
| `parcels` | `(origin_agency_id, status, created_at)` | Dashboard Manager |
| `parcels` | `(payment_status)` | File impayés Caissier |
| `parcel_status_history` | `(parcel_id, created_at)` | Timeline tracking |
| `payments` | `(agency_id, created_at)` | Rapport caisse |
| `transport_missions` | `(driver_id, status)` | PWA chauffeur |
| `vehicle_locations` | `(vehicle_id, recorded_at)` | Live map |
| `audit_logs` | `(auditable_type, audifiable_id)` | Audit fiche colis |
| `notification_queue` | `(status, scheduled_at)` | Cron worker |

### 7.2 Estimations volume

| Table | Croissance | Stratégie |
|-------|------------|-----------|
| `parcels` | ~10k/jour | Partition par `created_at` (P2) |
| `parcel_status_history` | ~8× parcels | Archive > 24 mois |
| `vehicle_locations` | ~1 point/30s/véhicule | Purge > 90 jours |
| `audit_logs` | ~5× actions sensibles | Archive > 24 mois |

---

## 8. Normalisation

| Table | Forme | Note |
|-------|-------|------|
| `countries`, `currencies` | 3NF | Référentiels |
| `agencies` | 3NF | FK vers country/currency |
| `parcels` | 3NF + snapshot | `quoted_price` dénormalisé volontairement |
| `pricing_tariffs` | 3NF | Pas de redondance zone |
| `payment_items` | 3NF | Pivot N:N normalisé |
| `parcel_status_history` | 3NF | Historique append-only |

---

## 9. Diagramme statuts (référence DB)

```
pending ──► received ──► processing ──► in_warehouse ──► assigned
                              │                              │
                              └──────────► assigned ◄────────┘
                                              │
                                              ▼
                                        in_transit
                                              │
                              ┌───────────────┼───────────────┐
                              ▼               ▼               ▼
                      out_for_delivery    returned         lost/damaged
                              │
                              ▼
                          delivered

Branches depuis pending/processing : cancelled
```

Chaque flèche = 1 ligne dans `parcel_status_history`.

---

## 10. Migration legacy → v2

### 10.1 Mapping tables

| Legacy | Nouveau | Action |
|--------|---------|--------|
| `agencies` | `agencies` | + country_id, currency_id, type, parent |
| `users` | `users` | Remapper role_id |
| `roles` | `roles` | Recréer 6 slugs normés |
| `parcels` | `parcels` | Voir §10.2 |
| `parcel_tracking_history` | `parcel_status_history` | + from_status |
| `pricing_tariffs` | `pricing_tariffs` | Via pricing_zones |
| `warehouses`… | idem | Compatible |
| `transport_missions`… | idem | Compatible |
| `incidents` | `incidents` | + agency_id |
| `notifications` | `notifications` | + channel |

### 10.2 Mapping statuts

| Legacy | Nouveau v2 |
|--------|------------|
| `pending` | `pending` |
| `received_at_agency` | `received` |
| — | `processing` (nouveau — post-paiement) |
| — | `in_warehouse` (si slot assigné) |
| — | `assigned` (si mission) |
| `in_transit` | `in_transit` |
| `arrived_at_destination` | `processing` |
| `out_for_delivery` | `out_for_delivery` |
| `delivered` | `delivered` |
| `returned` | `returned` |
| `lost` | `lost` |
| — | `cancelled`, `damaged` |

### 10.3 Migration expéditeur anonyme

```sql
-- Pseudo migration
UPDATE parcels_v2 p
JOIN users u ON legacy.sender_id = u.id
SET p.sender_name  = CONCAT(u.first_name, ' ', u.last_name),
    p.sender_phone = COALESCE(u.phone, 'UNKNOWN'),
    p.sender_id    = u.id;
```

### 10.4 Script

Livrable Étape 19 : `database/legacy/migrate_from_legacy.php`  
Mode `--dry-run` obligatoire avant cutover.

---

## 11. Ordre d'exécution migrations

```bash
mysql colistrak_db < database/migrations/001_create_core_tables.sql
mysql colistrak_db < database/migrations/002_create_pricing_warehouse_tables.sql
mysql colistrak_db < database/migrations/003_create_parcel_payment_tables.sql
mysql colistrak_db < database/migrations/004_create_transport_audit_tables.sql
# Puis seeds (Étape 13)
mysql colistrak_db < database/seeds/001_reference_data.sql
```

---

## 12. Cohérence inter-étapes

| Exigence | Table / colonne |
|----------|-----------------|
| Multi-pays (Étape 1) | `countries`, `agencies.country_id` |
| Multi-devises | `currencies`, `exchange_rates`, snapshots |
| Client anonyme | `sender_name`, `sender_phone`, `sender_id NULL` |
| 12 statuts | `parcels.status` CHECK |
| Paiement cash/MM/carte | `payments.method` ENUM |
| Validation Manager | `requires_manager_validation` |
| QR + Barcode | `qr_code_path`, `barcode_value` |
| Signature livraison | `delivery_proofs` |
| RBAC | `roles`, `permissions`, `role_permissions` |
| Audit Trail | `audit_logs` |
| i18n | `users.locale` |
| API Flutter | Structure compatible JSON Resources |

---

## 13. Prochaine étape

**Étape 10 — API Design** : endpoints REST `/api/v1/` complets, payloads JSON, codes HTTP, pagination, auth JWT.
