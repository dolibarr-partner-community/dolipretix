# Dolipretix

Module Dolibarr d'intégration avec la billetterie [Pretix](https://pretix.eu/). Synchronise les commandes, participants et paiements depuis l'API REST Pretix vers Dolibarr.

- **Dolibarr** : 18+
- **PHP** : 7.4 - 8.4
- **License** : GPLv3
- **Module ID** : 163149

See `htdocs/custom/CLAUDE.md` for standard module structure and skill references.

## Architecture

### API Pretix

- Base URL : `https://pretix.eu/api/v1/`
- Auth : `Authorization: Token <TOKEN>`
- Documentation complète : voir `PRETIX_API.md` à la racine

### Fichiers clés

| Fichier | Rôle |
|---------|------|
| `core/modules/modDolipretix.class.php` | Descripteur du module |
| `admin/setup.php` | Page de configuration (URL, token, organisateur) |
| `lib/dolipretix.lib.php` | Fonctions utilitaires |
| `langs/fr_FR/dolipretix.lang` | Traductions françaises |
| `class/` | Classes métier |

### Configuration

Le module stocke ses paramètres dans la table `llx_const` :

| Constante | Description |
|-----------|-------------|
| `DOLIPRETIX_PRETIX_URL` | URL de l'instance Pretix |
| `DOLIPRETIX_PRETIX_TOKEN` | Token API Pretix |
| `DOLIPRETIX_PRETIX_ORGANIZER` | Slug de l'organisateur |

### Mapping Pretix -> Dolibarr

| Pretix | Dolibarr |
|--------|----------|
| Event | Tag (catégorie de contact) |
| Order (email, nom, prénom, téléphone) | Contact (`llx_socpeople`) |
| invoice_address.company | Extrafield `pretix_company` sur le contact |

> **Note** : Aucun tiers Dolibarr n'est créé. Le champ société Pretix étant libre, il génèrerait trop de doublons. La société est stockée dans un extrafield dédié.

## Documentation externe (dépôt Wiki GitLab)

Les spécifications (`SPECS.md`) et le futur fichier `FEATURES.md` sont stockés à la racine du **dépôt git wiki** associé à ce projet (`dolipretix.wiki`), pas dans le dépôt du module.

> **Important** : Lors du développement sur ce module, demander à l'utilisateur le chemin local vers le clone du wiki.

## CI/CD

GitLab CI uses remote template from `opendsi/ci-templates:dolibarr/main.yml`.
