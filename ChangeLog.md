# Changelog pour DOLIPRETIX, module pour [DOLIBARR ERP CRM](https://www.dolibarr.org)

Le format du fichier est basé sur [Tenez un ChangeLog](http://keepachangelog.com/fr/1.0.0/).

## [Non Distribué]

## [18.0.1] - 29-11-2026

### Modifié
- Exemple de slug d'organisateur neutre dans la configuration du module et la documentation (#26)

**Mise à jour depuis 18.0.0** : remplacer les fichiers du module. Ni le schéma, ni les menus, ni les réglages ne changent : aucune réactivation n'est nécessaire.

## [18.0.0] - 12-10-2026

### Modifié
- Version minimale de Dolibarr relevée de 14 à 18 : le module ne s'activait pas sous Dolibarr 14 et les actions d'administration n'y étaient pas protégées contre les requêtes falsifiées. La numérotation du module suit désormais la version minimale de Dolibarr (#20)
- Version minimale de PHP alignée sur 7.4 dans le descripteur du module (#20)

### Supprimé
- Fonctions de compatibilité Dolibarr 14 à 16 devenues inutiles, et copie locale de la classe de formulaire de configuration, jamais chargée (#20)

### Corrigé
- Tâche planifiée de synchronisation Pretix en erreur fatale (erreur 500 au lancement manuel, arrêt du passage des tâches planifiées) : la synchronisation s'exécute avec l'utilisateur des tâches planifiées, et le résultat (contacts créés, mis à jour, tags retirés) ou la raison de l'échec est enregistré sur la tâche (#19)
- Installation neuve : la table des associations d'événements n'était pas créée à l'activation du module, la page Événements et la synchronisation échouaient ; une activation dont les tables n'ont pas pu être créées est désormais refusée avec un message (#22)

### Sécurité
- Le token API Pretix est toujours enregistré chiffré : le repli sur un encodage réversible, utilisé sous Dolibarr antérieur à 17, est retiré (#20)
- Les actions d'administration (configuration, enregistrement et suppression d'une association d'événement) vérifient elles-mêmes le jeton anti-falsification, y compris sur une instance dont la protection du cœur est désactivée, cas d'une instance installée à l'origine sous Dolibarr 14 (#20)

**Mise à jour depuis 14.x** : remplacer les fichiers du module, puis dans Accueil > Configuration > Modules **désactiver et réactiver Dolipretix**. Une instance qui a fonctionné sous Dolibarr antérieur à 17 doit ressaisir le token API Pretix dans la configuration du module.

## [14.1.0] - 12-04-2026

### Ajouté
- Sous-lignes items (profils Pretix) sur la page admin Événements avec sélecteur de tag par profil (#16)
- Méthode `PretixApi::getItems()` pour récupérer les articles d'un événement Pretix (#15)
- Tags profils dans le moteur de synchronisation : un contact peut recevoir un tag global + un tag par profil (#16)
- Affichage des profils configurés sur la page de synchronisation manuelle (#16)
- Colonnes `pretix_item_id` et `pretix_item_name` dans `llx_dolipretix_events` (#15)
- Migration SQL `llx_dolipretix_events_add_item.sql` (#15)

### Modifié
- L'action Enregistrer (admin événements) sauvegarde le tag global et les tags items en une seule opération (#16)
- L'action Supprimer (admin événements) supprime toutes les lignes de l'événement (#16)
- Les tags global et profil sont désormais optionnels (#16)
- Fichier `FEATURES.md` documentant les fonctionnalités du module

### Corrigé
- Récupération de la société depuis les positions Pretix (niveau participant) avec repli sur `invoice_address.company`
- Compatibilité Dolibarr V14 : polyfills `getDolGlobalString()`, `getDolGlobalInt()`, `isModEnabled()`, `newToken()`, `currentToken()` et gestion cURL
- Correction de l'erreur "Invalid CSRF token" sur Dolibarr V14
- Compatibilité du chiffrement du token API avec Dolibarr < 17 (repli sur `dol_encode`/`dol_decode`)
- Correction de la version minimale Dolibarr requise (19 → 14) dans le descripteur du module
- Correction de la création de l'extrafield `pretix_company` à l'activation du module
- Compatibilité V14 pour `isModEnabled()`, `hasRight()` et la condition d'activation de l'extrafield
- Lecture de la version du module depuis le fichier `VERSION` (convention OpenDSI)

## [14.0.0] - 04-04-2026

### Ajouté
- Client HTTP pour l'API REST Pretix avec gestion automatique de la pagination (`class/pretixapi.class.php`) (#4)
- Moteur de synchronisation des contacts Pretix vers Dolibarr (`class/pretixsync.class.php`) (#5)
- Dédoublonnage des contacts par adresse email
- Catégorisation automatique des contacts par tags (catégories de contact) associés aux événements Pretix (#5)
- Gestion des commandes annulées : retrait automatique du tag sur le contact (#5)
- Extrafield `pretix_company` sur les contacts pour stocker la société Pretix (#6)
- Page d'administration Configuration API avec test de connexion AJAX (`admin/setup.php`) (#7, #8)
- Page d'administration Événements pour associer tags et événements Pretix (`admin/events.php`) (#9)
- Page Outils > Dolipretix pour la synchronisation manuelle en AJAX (`dolipretix_sync.php`) (#11)
- Endpoint AJAX de synchronisation (`ajax/sync.php`) (#10)
- Tâche CRON de synchronisation automatique toutes les heures (#6)
- Notification email à l'administrateur en cas d'erreur CRON (#5)
- Table `llx_dolipretix_events` pour stocker les associations événement/tag (#1)
- Traductions françaises et anglaises complètes (#2)
- Permissions : lecture des données et lancement de synchronisation (#6)
- Menu Outils > Dolipretix (#6)

### Sécurité
- Token API Pretix chiffré en base via `dolEncrypt`/`dolDecrypt`
- Vérification du token CSRF sur tous les endpoints AJAX

[Non Distribué]: https://git.open-dsi.fr/dolibarr-extension/dolipretix/compare/18.0.1...HEAD
[18.0.1]: https://git.open-dsi.fr/dolibarr-extension/dolipretix/compare/18.0.0...18.0.1
[18.0.0]: https://git.open-dsi.fr/dolibarr-extension/dolipretix/compare/14.1.0...18.0.0
[14.1.0]: https://git.open-dsi.fr/dolibarr-extension/dolipretix/compare/14.0.0...14.1.0
[14.0.0]: https://git.open-dsi.fr/dolibarr-extension/dolipretix/commits/14.0.0
