# Doliopi sur [DOLIBARR ERP CRM](https://dolibarr.org)

## Informations

- Numéro du module : 436304
- Dernière mise à jour : 17/12/2026
- Éditeur : [Evarisk](https://evarisk.com)
- Thème : Eldy Menu
- Licence : GPLv3
- Disponible sur : Windows - MacOS - Linux

## Version

- Version : 23.4.0
- PHP : 7.4.33
- Compatibilité : Dolibarr 23.0.0 - 24.0.0
- Saturne framework : 23.18.0

## Liens

- Support & Assistance : [Forum dolibarr.fr](https://dolibarr.fr) / Par mail à technique@evarisk.com
- Demo : [Demo Doliopi](https://demodoli.digirisk.com) - ID: demo - Password: demo
- Documentation : [Wiki Doliopi](https://wiki.dolibarr.org/index.php/Module_DoliMeet)
- Projet GitHub : [Projet Doliopi](https://github.com/Evarisk/dolimeet/projects?query=is%3Aopen)
- Saturne Framework : [Télécharger Saturne](https://dolistore.com/fr/modules/1906-Saturne.html)
- D'autres modules développés par Evarisk disponibles sur [DoliStore.com](https://dolistore.com)

## Fonctionnalités

- Réunions et compte-rendus
- Sessions de formation avec attestation de présence et certificat de réalisation
- Audits et compte-rendus

## Traductions

- Français
- Anglais

## Installation

### Méthode 1 :

- Depuis le menu "Déployer/Installer un module externe" de Dolibarr :
- Glisser l'archive ZIP 'module_doliopi-X.Y.Z' et cliquer sur "ENVOYER FICHIER"
- Glisser l'archive ZIP 'module_saturne-X.Y.Z' et cliquer sur "ENVOYER FICHIER"
- Activer le module dans la liste des Modules/Applications installés

### Méthode 2 :

- Dans le dossier "dolibarr/htdocs/custom" copier la ligne suivante :
``` 
git clone -b main https://github.com/Evarisk/dolimeet.git doliopi
git clone -b main https://github.com/Evarisk/saturne.git saturne
```
- Activer le module dans la liste des Modules/Applications installés

## Passer de DoliMeet à Doliopi

Doliopi est le nouveau nom de DoliMeet. Le numéro du module ne change pas, les droits déjà donnés aux utilisateurs et aux groupes restent en place.

- Sauvegarder la base de données et le dossier des documents
- Mettre à jour Saturne
- Dans "dolibarr/htdocs/custom", supprimer le dossier "dolimeet" et déposer le dossier "doliopi" : les deux ne doivent pas rester ensemble
- Activer Doliopi dans la liste des Modules/Applications installés, une seule fois même avec plusieurs entités

L'activation reprend les sessions, les réglages, les documents, les modèles, les signatures, les menus et les liens de DoliMeet. Si elle est refusée, le message indique ce qui bloque : corriger, puis activer de nouveau.

Les liens courts d'inscription et les liens de signature déjà envoyés continuent de fonctionner. Pour les liens longs, qui contiennent "/custom/dolimeet/", ajouter cette règle à la configuration d'Apache :

```
RedirectMatch 302 ^(.*)/custom/dolimeet/(.*)$ $1/custom/doliopi/$2
```
