# ColisTrak — Étape 4 : Cas d'utilisation / Use Cases

**Version:** 1.0  
**Statut:** Étape 4 sur 19 — Document de référence  
**Prérequis:** Étape 1 ✅ · Étape 2 ✅ · Étape 3 ✅

---

## 1. Introduction

Ce document décrit les cas d'utilisation (Use Cases) du système ColisTrak MVP. Chaque UC est identifié, rattaché à un ou plusieurs acteurs, et couvre les scénarios principal et alternatifs.

### 1.1 Acteurs

| ID | Acteur | Type | Description |
|----|--------|------|-------------|
| A1 | Super Admin | Primaire | Gouvernance système, paramètres globaux |
| A2 | Manager | Primaire | Supervision agence, validation, missions |
| A3 | Agent Agence | Primaire | Création colis, réception, scan entrepôt |
| A4 | Caissier | Primaire | Encaissement, reçus, factures |
| A5 | Chauffeur | Primaire | Exécution missions, livraison, preuves |
| A6 | Client | Primaire | Suivi public colis (anonyme) |
| A7 | Système | Secondaire | Automatisations (events, cron, notifications) |

### 1.2 Conventions

- **UC-XX-NNN** : identifiant (XX = domaine, NNN = numéro)
- **Préconditions / Postconditions** explicites
- **Extensions** : scénarios alternatifs et erreurs
- Priorité : **MVP** | **P1** | **P2**

---

## 2. Vue d'ensemble — Catalogue des Use Cases

| ID | Nom | Acteurs | Priorité |
|----|-----|---------|----------|
| UC-AU-001 | Se connecter (Web) | A1–A5 | MVP |
| UC-AU-002 | Se connecter (API JWT) | A5, Flutter P2 | MVP |
| UC-AU-003 | Se déconnecter | A1–A5 | MVP |
| UC-AU-004 | Réinitialiser mot de passe | A1–A5 | P1 |
| UC-US-001 | Créer utilisateur staff | A1, A2* | MVP |
| UC-US-002 | Modifier / désactiver utilisateur | A1, A2* | MVP |
| UC-US-003 | Gérer rôles et permissions | A1 | MVP |
| UC-AG-001 | Créer agence | A1 | MVP |
| UC-AG-002 | Configurer agence (pays, devise, seuils) | A1, A2* | MVP |
| UC-PCL-001 | Créer un colis | A3, A2 | MVP |
| UC-PCL-002 | Calculer tarif colis | A3, A7 | MVP |
| UC-PCL-003 | Imprimer étiquette (QR/Barcode) | A3 | MVP |
| UC-PCL-004 | Ajouter photo colis | A3, A5 | MVP |
| UC-PCL-005 | Valider colis (Manager) | A2 | MVP |
| UC-PCL-006 | Changer statut colis | A3, A2, A5 | MVP |
| UC-PCL-007 | Annuler colis | A2, A3* | MVP |
| UC-PCL-008 | Rechercher / lister colis | A1–A5 | MVP |
| UC-PAY-001 | Enregistrer paiement espèces | A4 | MVP |
| UC-PAY-002 | Enregistrer paiement Mobile Money | A4 | MVP |
| UC-PAY-003 | Générer reçu / facture PDF | A4, A2 | MVP |
| UC-PAY-004 | Rembourser paiement | A2 | P1 |
| UC-TRK-001 | Consulter historique tracking | A1–A5, A6 | MVP |
| UC-TRK-002 | Suivre colis (portail public) | A6 | MVP |
| UC-TRK-003 | Scanner QR colis | A3, A5 | MVP |
| UC-WH-001 | Gérer entrepôt / zones / slots | A1, A2 | MVP |
| UC-WH-002 | Affecter colis à un slot | A3* | MVP |
| UC-WH-003 | Consulter inventaire entrepôt | A2, A3* | MVP |
| UC-TRP-001 | Gérer véhicules | A1, A2 | MVP |
| UC-TRP-002 | Gérer chauffeurs | A1, A2 | MVP |
| UC-TRP-003 | Créer mission transport | A2 | MVP |
| UC-TRP-004 | Charger colis (manifest) | A5, A2 | MVP |
| UC-TRP-005 | Exécuter mission (PWA chauffeur) | A5 | MVP |
| UC-DLV-001 | Confirmer livraison (signature + photo) | A5 | MVP |
| UC-INC-001 | Déclarer incident | A3, A5, A2 | MVP |
| UC-INC-002 | Traiter incident | A2 | MVP |
| UC-NOT-001 | Recevoir notification interne | A1–A5 | MVP |
| UC-NOT-002 | Envoyer notification email | A7 | MVP |
| UC-RPT-001 | Consulter dashboard KPI | A1–A5 | MVP |
| UC-RPT-002 | Exporter rapport PDF/Excel/CSV | A1, A2 | MVP |
| UC-SET-001 | Configurer paramètres système | A1 | MVP |
| UC-AUD-001 | Consulter audit trail | A1, A2* | MVP |
| UC-MIG-001 | Migrer données legacy | A1, A7 | MVP |

\* Scope limité à l'agence assignée.

---

## 3. Use Cases détaillés — Authentification

### UC-AU-001 — Se connecter (Web)

| | |
|---|---|
| **Acteurs** | A1 Super Admin, A2 Manager, A3 Agent, A4 Caissier, A5 Chauffeur |
| **Priorité** | MVP |
| **Préconditions** | Compte actif ; navigateur compatible |
| **Postconditions** | Session créée ; redirection dashboard selon rôle |

**Scénario principal :**
1. L'utilisateur accède à `/login`
2. Saisit email et mot de passe
3. Le système vérifie identifiants (hash Argon2id)
4. Le système régénère l'ID de session
5. Le système charge permissions RBAC + scope agence
6. Redirection vers dashboard du rôle

**Extensions :**
- **3a.** Identifiants invalides → message générique, incrément compteur rate limit
- **3b.** Compte suspendu → message « Compte désactivé »
- **3c.** 5 échecs en 15 min → blocage temporaire IP

---

### UC-AU-002 — Se connecter (API JWT)

| | |
|---|---|
| **Acteurs** | A5 Chauffeur (PWA), App Flutter (P2) |
| **Priorité** | MVP |
| **Préconditions** | Compte actif avec permission API |
| **Postconditions** | JWT access_token retourné (TTL 15 min) |

**Scénario principal :**
1. Client envoie `POST /api/v1/auth/login` { email, password }
2. Système valide et génère JWT (sub, role, agency_id, permissions[])
3. Retourne `{ access_token, token_type, expires_in, user }`

**Extensions :**
- **2a.** Credentials invalides → 401 Unauthorized
- **2b.** Rate limit dépassé → 429 Too Many Requests

---

## 4. Use Cases détaillés — Colis

### UC-PCL-001 — Créer un colis

| | |
|---|---|
| **Acteurs** | A3 Agent Agence (principal), A2 Manager |
| **Priorité** | MVP |
| **Préconditions** | Agent authentifié ; agence origine assignée ; agences origine/destination actives |
| **Postconditions** | Colis créé statut `pending` ; tracking#, QR, barcode générés ; tarif calculé |

**Scénario principal :**
1. Agent ouvre « Nouveau colis »
2. Saisit : expéditeur (nom + téléphone, sans compte), destinataire (nom, téléphone, adresse), poids, dimensions optionnelles, type colis, valeur déclarée
3. Sélectionne agence origine (pré-remplie) et destination
4. Système calcule tarif via PricingService (UC-PCL-002)
5. Agent confirme création
6. Système génère tracking# unique, QR code, barcode
7. Système enregistre colis statut `pending`
8. Système émet event `ParcelCreated` → audit log
9. Affiche récap + option impression étiquette

**Extensions :**
- **4a.** Aucun tarif pour la zone → erreur « Tarif non configuré » ; création bloquée
- **2a.** Poids ≤ 0 → validation échoue
- **3a.** Origine = destination sans autorisation → avertissement paramètre agence

---

### UC-PCL-002 — Calculer tarif colis

| | |
|---|---|
| **Acteurs** | A3 Agent, A7 Système |
| **Priorité** | MVP |
| **Préconditions** | Grille tarifaire existante pour paire zones origine→destination |
| **Postconditions** | Montant affiché dans devise agence origine |

**Scénario principal :**
1. Système identifie zones géographiques des agences
2. Applique formule : base + (poids × €/kg) + (volume × €/m³) + surcharge type
3. Retourne montant + détail lignes tarifaires
4. Au paiement : snapshot immuable enregistré sur colis

---

### UC-PCL-005 — Valider colis (Manager)

| | |
|---|---|
| **Acteurs** | A2 Manager |
| **Priorité** | MVP |
| **Préconditions** | Colis en `processing` ; paiement confirmé ; seuil validation atteint (montant ou route internationale) |
| **Postconditions** | Colis prêt pour entrepôt ou assignation mission |

**Scénario principal :**
1. Manager consulte file « Colis en attente validation »
2. Ouvre fiche colis (détails, paiement, photo)
3. Clique « Valider »
4. Système enregistre validation + audit
5. Colis reste `processing` — prêt pour UC-WH-002 ou UC-TRP-003

**Extensions :**
- **3a.** Manager rejette → statut `cancelled` ou retour Agent avec motif
- **1a.** Seuil non atteint → validation automatique (skip UC)

---

### UC-PCL-006 — Changer statut colis

| | |
|---|---|
| **Acteurs** | A3 Agent, A2 Manager, A5 Chauffeur |
| **Priorité** | MVP |
| **Préconditions** | Transition autorisée par ParcelStateMachine |
| **Postconditions** | Nouveau statut ; entrée historique ; notification si configurée |

**Scénario principal :**
1. Acteur déclenche changement (scan QR, action UI, API)
2. Système vérifie transition via StateMachine
3. Système enregistre historique (statut, agence, user, geo optionnelle)
4. Système émet `ParcelStatusChanged`
5. NotificationService notifie parties concernées

**Extensions :**
- **2a.** Transition interdite → 422 « Transition non autorisée : {from} → {to} »
- **2b.** Colis `delivered` → aucune modification sauf incident Manager

**Matrice transitions (extrait) :**

| De | Vers | Acteur |
|----|------|--------|
| pending | received | Agent |
| received | processing | Système (post-paiement) |
| processing | in_warehouse | Agent |
| processing | assigned | Manager |
| assigned | in_transit | Chauffeur |
| in_transit | out_for_delivery | Chauffeur |
| out_for_delivery | delivered | Chauffeur |
| * | cancelled | Manager/Agent (avant in_transit) |
| * | lost/damaged | Manager |

---

## 5. Use Cases détaillés — Paiements

### UC-PAY-001 — Enregistrer paiement espèces

| | |
|---|---|
| **Acteurs** | A4 Caissier |
| **Priorité** | MVP |
| **Préconditions** | Colis `pending` ou `received` ; montant tarif connu |
| **Postconditions** | Paiement `paid` ; colis → `received` puis `processing` ; reçu disponible |

**Scénario principal :**
1. Caissier recherche colis par tracking# ou téléphone expéditeur
2. Vérifie montant dû (= snapshot tarif)
3. Confirme encaissement espèces
4. Système enregistre paiement (mode: cash, devise agence)
5. Système déclenche transition statut via PaymentService
6. Propose impression reçu PDF (UC-PAY-003)

**Extensions :**
- **3a.** Montant partiel → paiement `partial` ; colis reste `pending`
- **1a.** Colis déjà payé → message erreur

---

### UC-PAY-002 — Enregistrer paiement Mobile Money

| | |
|---|---|
| **Acteurs** | A4 Caissier |
| **Priorité** | MVP |
| **Préconditions** | Idem UC-PAY-001 |
| **Postconditions** | Idem ; référence transaction enregistrée |

**Scénario principal :**
1–2. Idem espèces
3. Caissier sélectionne opérateur (Orange, MTN, MoMo…)
4. Saisit référence transaction manuellement (MVP)
5. Confirme paiement
6–6. Idem UC-PAY-001

**Extensions (P2) :**
- Vérification automatique via API opérateur

---

## 6. Use Cases détaillés — Tracking

### UC-TRK-002 — Suivre colis (portail public)

| | |
|---|---|
| **Acteurs** | A6 Client (anonyme) |
| **Priorité** | MVP |
| **Préconditions** | Aucune authentification |
| **Postconditions** | Timeline statuts affichée (données non sensibles) |

**Scénario principal :**
1. Client accède à `/track`
2. Saisit tracking# + téléphone (expéditeur OU destinataire)
3. Système vérifie correspondance (rate limit 10 req/min/IP)
4. Affiche timeline : statuts, dates, agences (sans données staff internes)
5. Option : notification email si statut change (opt-in P2)

**Extensions :**
- **3a.** Téléphone ne correspond pas → « Colis introuvable » (message générique)
- **3b.** Colis `cancelled` → affichage statut sans détail interne

---

### UC-TRK-003 — Scanner QR colis

| | |
|---|---|
| **Acteurs** | A3 Agent, A5 Chauffeur |
| **Priorité** | MVP |
| **Préconditions** | Staff authentifié ; caméra/dispositif scan |
| **Postconditions** | Fiche colis ouverte ; action contextuelle proposée |

**Scénario principal :**
1. Utilisateur scanne QR via PWA ou UI web
2. Système résout tracking#
3. Affiche fiche avec actions selon rôle et statut actuel
4. Agent : réception, entrepôt ; Chauffeur : chargement, livraison

---

## 7. Use Cases détaillés — Entrepôt

### UC-WH-002 — Affecter colis à un slot

| | |
|---|---|
| **Acteurs** | A3 Agent (permission warehouse.manage) |
| **Priorité** | MVP |
| **Préconditions** | Colis `processing` ou `received` ; slot `available` |
| **Postconditions** | Colis `in_warehouse` ; slot `reserved` |

**Scénario principal :**
1. Agent scanne QR colis
2. Sélectionne entrepôt → zone → slot disponible
3. Confirme affectation
4. Système met à jour colis + slot
5. Transition statut → `in_warehouse`

**Extensions :**
- **2a.** Entrepôt plein → proposition slot alternatif ou alerte Manager
- **Skip** : Manager peut assigner mission sans passage entrepôt (UC-TRP-003)

---

## 8. Use Cases détaillés — Transport

### UC-TRP-003 — Créer mission transport

| | |
|---|---|
| **Acteurs** | A2 Manager |
| **Priorité** | MVP |
| **Préconditions** | Véhicule `available` ; chauffeur actif ; colis prêts |
| **Postconditions** | Mission `scheduled` ; colis `assigned` |

**Scénario principal :**
1. Manager crée mission : origine, destination, véhicule, chauffeur, date départ
2. Ajoute colis au manifest
3. Système vérifie capacité véhicule (poids + volume cumulés)
4. Système crée mission + lie colis
5. Notification chauffeur (UC-NOT-001)
6. Colis passent statut `assigned`

**Extensions :**
- **3a.** Capacité dépassée → erreur avec détail surplus kg/m³
- **2a.** Colis non validé → exclusion avec avertissement

---

### UC-TRP-005 — Exécuter mission (PWA chauffeur)

| | |
|---|---|
| **Acteurs** | A5 Chauffeur |
| **Priorité** | MVP |
| **Préconditions** | Mission `scheduled` ou `in_progress` ; JWT valide |
| **Postconditions** | Mission avance ; colis changent statut |

**Scénario principal :**
1. Chauffeur se connecte via PWA (UC-AU-002)
2. Consulte missions du jour
3. Démarre mission → statut `in_progress`
4. Pour chaque colis : scan QR → confirme chargement (UC-TRP-004)
5. En route : colis `in_transit`
6. En zone livraison : `out_for_delivery`
7. Livraison : UC-DLV-001
8. Termine mission → `completed`

---

### UC-DLV-001 — Confirmer livraison

| | |
|---|---|
| **Acteurs** | A5 Chauffeur |
| **Priorité** | MVP |
| **Préconditions** | Colis `out_for_delivery` |
| **Postconditions** | Colis `delivered` ; preuve enregistrée ; notification client |

**Scénario principal :**
1. Chauffeur ouvre colis dans PWA
2. Saisit nom réceptionnaire
3. Capture signature (canvas tactile)
4. Prend photo livraison
5. Système enregistre geo + timestamp
6. Transition → `delivered`
7. Notification email/SMS client (UC-NOT-002)

**Extensions :**
- **5a.** Destinataire absent → statut `returned` ou nouvelle tentative (paramètre agence)
- **4a.** Photo obligatoire non fournie → blocage si règle agence active

---

## 9. Use Cases détaillés — Incidents

### UC-INC-001 — Déclarer incident

| | |
|---|---|
| **Acteurs** | A3 Agent, A5 Chauffeur, A2 Manager |
| **Priorité** | MVP |
| **Préconditions** | Authentifié |
| **Postconditions** | Incident `open` ; lien colis/mission/véhicule ; alerte Manager si critical |

**Scénario principal :**
1. Acteur ouvre « Déclarer incident »
2. Sélectionne type (perte, avarie, retard, panne…)
3. Lie entité (colis, mission, véhicule)
4. Décrit incident + sévérité
5. Système crée incident référencé
6. Si colis lié + type perte/avarie → proposition statut `lost`/`damaged`

---

## 10. Use Cases détaillés — Rapports & Dashboard

### UC-RPT-001 — Consulter dashboard KPI

| | |
|---|---|
| **Acteurs** | A1–A5 (vue filtrée par rôle) |
| **Priorité** | MVP |
| **Préconditions** | Authentifié |
| **Postconditions** | KPIs et graphiques affichés (< 2 s) |

**KPIs par rôle :**

| Rôle | KPIs affichés |
|------|---------------|
| Super Admin | Colis/jour global, CA multi-devises, taux livraison, incidents ouverts |
| Manager | File validation, retards, CA agence, perf chauffeurs |
| Agent | Colis créés jour, attente paiement |
| Caissier | Encaissements jour, impayés |
| Chauffeur | Missions actives, colis restants |

---

## 11. Matrice Use Case × Rôle (MVP)

| Use Case | SA | Mgr | Agent | Caissier | Chauffeur | Client |
|----------|:--:|:---:|:-----:|:--------:|:---------:|:------:|
| UC-AU-001 Login Web | ✅ | ✅ | ✅ | ✅ | ✅ | — |
| UC-AU-002 Login API | ✅ | ✅ | — | — | ✅ | — |
| UC-US-001 Créer user | ✅ | ✅* | — | — | — | — |
| UC-US-003 Gérer RBAC | ✅ | — | — | — | — | — |
| UC-AG-001 Créer agence | ✅ | — | — | — | — | — |
| UC-AG-002 Config agence | ✅ | ✅* | — | — | — | — |
| UC-PCL-001 Créer colis | ✅ | ✅ | ✅ | — | — | — |
| UC-PCL-005 Valider colis | ✅ | ✅ | — | — | — | — |
| UC-PCL-006 Changer statut | ✅ | ✅ | ✅ | — | ✅* | — |
| UC-PAY-001/002 Paiement | ✅ | ✅ | — | ✅ | — | — |
| UC-TRK-002 Suivi public | — | — | — | — | — | ✅ |
| UC-TRK-003 Scan QR | ✅ | ✅ | ✅ | — | ✅ | — |
| UC-WH-002 Affecter slot | ✅ | ✅ | ✅* | — | — | — |
| UC-TRP-003 Créer mission | ✅ | ✅ | — | — | — | — |
| UC-TRP-005 Exécuter mission | ✅ | ✅ | — | — | ✅ | — |
| UC-DLV-001 Livraison | ✅ | ✅ | — | — | ✅ | — |
| UC-INC-001 Déclarer incident | ✅ | ✅ | ✅ | — | ✅ | — |
| UC-RPT-001 Dashboard | ✅ | ✅ | ✅* | ✅* | ✅* | — |
| UC-RPT-002 Export | ✅ | ✅ | — | ✅* | — | — |
| UC-SET-001 Paramètres | ✅ | — | — | — | — | — |
| UC-AUD-001 Audit trail | ✅ | ✅* | — | — | — | — |

---

## 12. Diagramme Use Case global (UML simplifié)

```mermaid
flowchart TB
    subgraph Staff
        SA[Super Admin]
        MG[Manager]
        AG[Agent]
        CA[Caissier]
        CH[Chauffeur]
    end
    CL[Client]

    subgraph Core["Colis Lifecycle"]
        UC1[UC-PCL-001 Créer colis]
        UC2[UC-PAY-001 Paiement]
        UC3[UC-PCL-005 Validation]
        UC4[UC-WH-002 Entrepôt]
        UC5[UC-TRP-003 Mission]
        UC6[UC-DLV-001 Livraison]
    end

    subgraph Support
        UC7[UC-TRK-002 Suivi public]
        UC8[UC-INC-001 Incidents]
        UC9[UC-RPT-001 Dashboard]
    end

    AG --> UC1
    CA --> UC2
    MG --> UC3
    AG --> UC4
    MG --> UC5
    CH --> UC6
    CL --> UC7
    AG --> UC8
    CH --> UC8
    SA --> UC9
    MG --> UC9
```

---

## 13. Cohérence inter-étapes

| Élément Étape 2 | Couverture UC |
|-----------------|---------------|
| Client anonyme | UC-PCL-001, UC-TRK-002 |
| Multi-devises | UC-PCL-002, UC-PAY-001/002 |
| 12 statuts | UC-PCL-006 StateMachine |
| Validation seuil Manager | UC-PCL-005 |
| Entrepôt optionnel | UC-WH-002 + skip via UC-TRP-003 |
| Migration legacy | UC-MIG-001 |
| RBAC 6 rôles | Matrice §11 |

---

## 14. Prochaine étape

**Étape 5 — User Flows** : parcours utilisateur détaillés (wireflow) pour chaque persona, écrans clés, points de friction, et chemins heureux/erreur.
