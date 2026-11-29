# Fonctionnalités Dolipretix

Ce document décrit les fonctionnalités du module **Dolipretix** pour Dolibarr.
Module d'intégration avec la billetterie en ligne [Pretix](https://pretix.eu/), permettant de synchroniser les contacts issus des inscriptions vers Dolibarr et de les catégoriser automatiquement par événement.

---

## Synchronisation des contacts

### Import depuis Pretix

- Récupération des commandes payées (`status=p`) via l'API REST Pretix
- Extraction du contact principal de chaque commande : **email**, **nom**, **prénom**, **téléphone**
- Gestion automatique de la **pagination** de l'API Pretix (25 résultats par page)
- Les noms multilingues Pretix (`{"fr": "...", "en": "..."}`) sont gérés avec priorité au français

### Dédoublonnage et recherche

- L'unicité des contacts est assurée par l'**adresse email** (recherche insensible à la casse)
- Les commandes sans adresse email sont **ignorées** (erreur journalisée)
- Si un contact existe déjà dans Dolibarr, il est **mis à jour** selon les règles ci-dessous
- Si le contact n'existe pas, il est **créé** dans Dolibarr sans rattachement à un tiers (`socid = 0`)
- En création, un nom de famille vide est remplacé par `(inconnu)`

### Règles de mise à jour des données contact

Lors de la synchronisation, les champs d'un contact existant sont mis à jour selon ces règles :

| Champ | Règle de mise à jour |
|-------|---------------------|
| **email** | **Jamais modifié** — sert de clé d'identification immuable |
| **firstname** | Mis à jour uniquement si Pretix fournit une valeur **et** qu'elle diffère de la valeur actuelle |
| **lastname** | Mis à jour uniquement si Pretix fournit une valeur **et** qu'elle diffère de la valeur actuelle |
| **phone_pro** | Mis à jour uniquement si Pretix fournit une valeur **et** qu'elle diffère de la valeur actuelle |
| **pretix_company** (extrafield) | **Toujours écrasé** à chaque synchronisation, même si la valeur n'a pas changé |
| **socid** (rattachement tiers) | **Jamais modifié** — reste à sa valeur d'origine (0 en création) |

> **En résumé** : les données nominatives ne sont mises à jour que si Pretix fournit une valeur différente ; l'email et le rattachement tiers ne sont jamais touchés ; la société Pretix est systématiquement réécrite.

### Société Pretix (extrafield)

- La société est récupérée en priorité depuis les **positions** de la commande (`positions[0].company`, niveau participant), avec repli sur `invoice_address.company`
- Le champ est stocké dans un **extrafield** `pretix_company` sur la fiche contact
- Aucun tiers Dolibarr n'est créé (le champ société étant libre dans Pretix, cela génèrerait des doublons)
- L'extrafield est visible sur la fiche contact, de type texte (varchar 255)
- Créé automatiquement à l'**activation** du module, supprimé à la **désactivation**

### Règles de mise à jour des tags

Les tags (catégories de contact Dolibarr) suivent un modèle **additif** :

- Chaque événement Pretix peut être associé à un **tag global** de contact Dolibarr (catégorie de type contact)
- Chaque **item** (profil/type de billet) d'un événement peut également être associé à un **tag profil** distinct
- Un contact peut recevoir jusqu'à **2 tags** par événement : 1 tag global + 1 tag profil selon l'item acheté
- Les tags global et profil sont **tous deux optionnels** — un événement peut être configuré sans aucun tag

**Ajout de tags :**
- Un tag n'est ajouté que si le contact **ne le possède pas déjà** (vérification préalable en base)
- Un contact inscrit à **plusieurs événements** cumule les tags de chaque événement
- Les tags déjà présents sur le contact (qu'ils proviennent de Pretix ou d'une autre source) ne sont **jamais supprimés** par la synchronisation des commandes payées

**Retrait de tags (annulations) :**
- Les commandes au statut **annulé** (`status=c`) déclenchent le retrait des tags
- Le retrait n'a lieu que si le contact **n'apparaît dans aucune autre commande payée** du même événement
- Les tags global **et** profil de l'événement sont retirés
- Le contact lui-même n'est **jamais supprimé**

> **En résumé** : les tags sont ajoutés de manière cumulative et ne sont retirés que sur annulation, à condition que le contact n'ait pas d'autre commande payée pour le même événement.

---

## Pages d'administration

### Onglet Configuration API (`admin/setup.php`)

- Saisie de l'**URL** de l'instance Pretix (ex: `https://pretix.eu`)
- Saisie du **token API** (champ password, chiffré avant stockage)
- Saisie du **slug de l'organisateur** (ex: `acme`)
- Saisie de l'**email de notification** pour les erreurs CRON
- Bouton **Tester la connexion** (appel AJAX, vérifie la réponse de l'API)

### Onglet Événements (`admin/events.php`)

- Liste des événements récupérés en temps réel depuis l'API Pretix
- Pour chaque événement : **ligne événement** (fond bleu) avec nom, date, sélecteur de tag global optionnel
- **Sous-lignes items** (indentées) : une ligne par article/profil de l'événement avec sélecteur de tag profil optionnel
- Items récupérés via `PretixApi::getItems()` pour chaque événement
- Actions : **enregistrer** (tag global + tags items en une seule opération), **supprimer** (toutes les lignes de l'événement)
- Affichage de la date de dernière synchronisation par événement

---

## Page Outils — Synchronisation manuelle

- Accessible via le menu **Outils > Dolipretix** (`dolipretix_sync.php`)
- Tableau récapitulatif des associations configurées : événement, tag, dernière synchronisation
- Bouton **Synchroniser** par événement (appel AJAX non bloquant)
- Bouton **Tout synchroniser** (appel AJAX)
- Indicateur d'activité (spinner) pendant la synchronisation
- Affichage du compte-rendu : contacts créés, mis à jour, tags retirés, erreurs
- Permission requise : `dolipretix > sync`

---

## Tâches Cron

| Paramètre | Valeur |
|-----------|--------|
| **Classe** | `PretixSync` (`class/pretixsync.class.php`) |
| **Méthode** | `syncAll()` |
| **Fréquence** | Toutes les **heures** (3600 secondes) |
| **Statut initial** | Désactivé (à activer manuellement) |
| **Condition** | `isModEnabled("dolipretix")` |

- Synchronise **toutes** les associations événement/tag configurées
- Les contacts sont créés et modifiés au nom de l'**utilisateur d'exécution des tâches planifiées**
- Le résultat de la tâche indique le nombre de contacts créés, mis à jour et de tags retirés ; en cas d'échec, la raison y est enregistrée
- En cas d'erreur, envoie un **email de notification** à l'adresse configurée (`DOLIPRETIX_NOTIFY_EMAIL`)

---

## Configuration

### Constantes

| Constante | Description | Visible | Valeur par défaut |
|-----------|-------------|---------|-------------------|
| `DOLIPRETIX_PRETIX_URL` | URL de l'instance Pretix | Oui | _(vide)_ |
| `DOLIPRETIX_PRETIX_TOKEN` | Token API Pretix (chiffré) | Non | _(vide)_ |
| `DOLIPRETIX_PRETIX_ORGANIZER` | Slug de l'organisateur Pretix | Oui | _(vide)_ |
| `DOLIPRETIX_NOTIFY_EMAIL` | Email de notification en cas d'erreur CRON | Oui | _(vide)_ |

---

## Permissions

| ID | Code | Libellé | Par défaut |
|----|------|---------|------------|
| 163149011 | `dolipretix > read` | Lire les données Dolipretix | **Activé** |
| 163149012 | `dolipretix > sync` | Lancer une synchronisation Dolipretix | **Désactivé** |

---

## Menus

| Type | Titre | URL | Position |
|------|-------|-----|----------|
| `left` (sous Outils) | Synchronisation Dolipretix | `/dolipretix/dolipretix_sync.php` | Menu Outils |

---

## Extrafields

| Objet cible | Code | Label | Type | Taille |
|-------------|------|-------|------|--------|
| `socpeople` (contacts) | `pretix_company` | Société Pretix | `varchar` | 255 |

---

## Modèle de données

### Table `llx_dolipretix_events`

Stocke les associations entre événements Pretix et tags de contact Dolibarr.

| Colonne | Type | Description |
|---------|------|-------------|
| `rowid` | `int AUTO_INCREMENT` | Clé primaire |
| `pretix_event_slug` | `varchar(128)` | Slug de l'événement Pretix |
| `pretix_event_name` | `varchar(255)` | Nom de l'événement (cache local) |
| `pretix_item_id` | `int NULL` | ID de l'item Pretix (NULL = tag global) |
| `pretix_item_name` | `varchar(255) NULL` | Nom de l'item (cache local) |
| `fk_category` | `int` | ID de la catégorie Dolibarr (tag contact) |
| `last_sync` | `datetime` | Date de dernière synchronisation |
| `date_creation` | `datetime` | Date de création |
| `tms` | `timestamp` | Date de modification |
| `fk_user_creat` | `int` | Utilisateur créateur |

Index unique : `(pretix_event_slug, pretix_item_id)` — permet plusieurs lignes par événement (1 globale + N items).

---

## Classes métier

### `PretixApi` (`class/pretixapi.class.php`)

Client HTTP pour l'API REST Pretix.

- `getOrganizer()` — test de connexion, retourne les infos de l'organisateur
- `getEvents()` — liste de tous les événements (pagination automatique)
- `getOrders($eventSlug, $status)` — commandes d'un événement par statut (pagination automatique)
- `getItems($eventSlug)` — articles/profils d'un événement (pagination automatique)

### `PretixSync` (`class/pretixsync.class.php`)

Moteur de synchronisation contacts/tags.

- `syncEvent($eventSlug, $categoryId, $itemCategories)` — synchronise un événement avec tags global et profils (payées + annulées)
- `syncAll()` — synchronise toutes les associations configurées, regroupées par événement (utilisé par le CRON)

---

## Endpoints AJAX

| Endpoint | Rôle | Permission |
|----------|------|------------|
| `ajax/testconnection.php` | Test de connexion à l'API Pretix | `$user->admin` |
| `ajax/sync.php` | Synchronisation manuelle (un événement ou tous) | `dolipretix > sync` |

---

## Librairies (`lib/dolipretix.lib.php`)

### Fonctions utilitaires

- `dolipretixAdminPrepareHead()` — prépare les onglets de la page d'administration (Configuration API, Événements, À propos)

Le token API Pretix est chiffré et déchiffré par les fonctions du cœur `dolEncrypt()` / `dolDecrypt()`.

---

## Compatibilité

- **Dolibarr** : 18.0+
- **PHP** : 7.4 - 8.4
- Vérification SSL activée sur les appels API (`CURLOPT_SSL_VERIFYPEER`)
