# DOLIPRETIX FOR [DOLIBARR ERP CRM](https://www.dolibarr.org)

Module d'intégration entre la billetterie [Pretix](https://pretix.eu/) et Dolibarr. Synchronise automatiquement les contacts issus des inscriptions Pretix vers Dolibarr et les catégorise par événement via des tags.

## Fonctionnalités

- **Synchronisation des contacts** : import automatique des contacts depuis les commandes Pretix (nom, prénom, email, téléphone)
- **Dédoublonnage par email** : les contacts existants sont mis à jour, les nouveaux sont créés
- **Catégorisation par tags** : chaque événement Pretix est associé à un tag de contact Dolibarr, appliqué automatiquement
- **Gestion des annulations** : retrait automatique du tag lorsqu'une commande est annulée
- **Extrafield Société Pretix** : le champ société de Pretix est stocké dans un champ complémentaire sur la fiche contact (pas de création de tiers)
- **Synchronisation manuelle** : page dans le menu Outils avec exécution AJAX non bloquante et compte-rendu
- **Synchronisation automatique** : tâche CRON configurable (par défaut toutes les heures)
- **Notification d'erreurs** : email envoyé à l'administrateur en cas d'erreur lors du CRON
- **Sécurité** : token API chiffré en base via `dolEncrypt`/`dolDecrypt`

## Configuration

1. Activer le module dans **Accueil > Configuration > Modules**
2. Onglet **Configuration API** : renseigner l'URL Pretix, le token API et le slug de l'organisateur
3. Onglet **Événements** : associer un tag de contact à chaque événement Pretix
4. Menu **Outils > Dolipretix** : lancer une synchronisation manuelle

## Prérequis

- Dolibarr 18+
- PHP 7.4 — 8.4
- Un compte Pretix avec un token API (créé dans les paramètres d'équipe de l'organisateur)

## Installation

Cloner le dépôt dans le répertoire `htdocs/custom/` de votre installation Dolibarr :

```sh
cd htdocs/custom
git clone git@git.open-dsi.fr:dolibarr-extension/dolipretix.git dolipretix
```

## Licences

### Code

GPLv3 ou (au choix) toute version ultérieure. Voir le fichier COPYING.

### Documentation

Textes et documentation sous licence GFDL.
