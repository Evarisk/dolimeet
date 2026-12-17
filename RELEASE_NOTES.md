# [DoliMeet] [23.4.0] - Participants de la convention en un coup d'œil

Description : sur la fiche d'une convention de formation, les participants sont rangés en deux groupes et ce qui manque saute aux yeux. Les boutons à confirmation des fiches marchent aussi dans DoliDroid.

## Nouvelles fonctionnalités et innovations

### Participants de la convention

* Sur la fiche d'une convention de formation, les participants sont regroupés en deux blocs : « Participants » (formateur, stagiaires, lien d'inscription des stagiaires) et « Administratif » (commanditaire, client).
* Un rôle encore vide s'affiche en rouge avec son bouton d'ajout (« Ajouter un formateur », « Ajouter le contact facturation »…), et chaque bloc annonce combien de rôles restent à compléter.
* Le nombre de personnes par rôle est affiché à côté du rôle ; le lien d'inscription des stagiaires s'ouvre ou se copie en un clic.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolimeet/refs/heads/assets/release-23.4.0/participants-convention.png" alt="Fiche d'une convention : bloc Participants avec un formateur et deux stagiaires, bloc Administratif avec commanditaire et client en rouge, 2 à compléter">

## Améliorations & corrections

### DoliDroid

* Sur la fiche d'une réunion, d'une session de formation ou d'un audit, les boutons Valider, Réouvrir, Verrouiller et Cloner ouvrent leur confirmation dans DoliDroid et dans un navigateur sans JavaScript. Ils restaient sans effet.

## Testez les nouveautés maintenant

**Allez ouvrir une convention de formation sur la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.3.0](https://github.com/Evarisk/dolimeet/compare/23.3.0...23.4.0) et 23.4.0

* [#1098] [CI] add: contrôle du jeton CSRF dans l'intégration continue [`ff60a263`](https://github.com/Evarisk/dolimeet/commit/ff60a263)
* [#1095] [Card] fix: DoliDroid, Valider, Réouvrir, Verrouiller et Cloner ouvrent leur confirmation [`3bc60816`](https://github.com/Evarisk/dolimeet/commit/3bc60816)
* [#1093] [Contrat] feat: participants de la convention en deux groupes, rôles vides en rouge [`d514f489`](https://github.com/Evarisk/dolimeet/commit/d514f489)
