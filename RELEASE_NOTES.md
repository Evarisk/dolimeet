# [DoliMeet] [23.3.0] - Lien court d'inscription des stagiaires - Programme de formation Qualiopi en PDF

Description : Le client inscrit lui-même ses stagiaires par un lien court, sur une page qui récapitule les sessions de la formation, et chaque service de formation sort son programme Qualiopi en PDF, déroulé et programme compris. La feuille de présence couvre la journée entière, les mails de signature partent en masse depuis les listes de sessions, et la configuration du module guide pas à pas.

**Cette version demande Saturne 23.13.0 ou supérieur.**

## Nouvelles fonctionnalités et innovations

### Inscription des stagiaires par lien court

* Sur la fiche d'un contrat de formation, le bouton **Interface Publique** devient **Lien d'inscription des stagiaires** et donne un lien court, à copier d'un clic avec l'icône voisine, au lieu d'une adresse qui se terminait par une clé de 64 caractères. Le lien court est créé une fois pour le contrat, puis reste le même.
* La variable `__DOLIMEET_PUBLIC_INTERFACE_CONTACT_URL__` des modèles donne ce même lien court.
* La page d'inscription est refaite aux couleurs de Saturne, sur ordinateur comme sur téléphone. En tête : le nom de la formation (titre du projet du contrat), la convention, le client, la durée totale et le lieu.
* Au-dessus des stagiaires, les **sessions de la formation** : date, horaire, nom, durée et formateur de chacune. Au-delà de trois sessions, le bouton « Voir les N autres sessions » affiche les suivantes.
* Les **stagiaires déjà inscrits** sont présentés en tableau (prénom, nom, e-mail), avec leur nombre, pour ne saisir personne deux fois. Dessous, une ligne de saisie (prénom, nom, e-mail) et le bouton **Ajouter** en bout de ligne, actif une fois la ligne remplie.
* Les heures des sessions s'affichent dans le fuseau horaire du visiteur, comme dans Dolibarr.
* Quand l'inscription en ligne est coupée dans les réglages, la page l'annonce clairement : « L'inscription en ligne des stagiaires est fermée. Contactez votre organisme de formation. » Elle affichait auparavant un message sans rapport.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolimeet/refs/heads/assets/release-23.3.0/lien-inscription-contrat.png" alt="Fiche du contrat de formation CT2612-0531 du client Atelier Verdier : pastilles 1 formateur et 2 stagiaires, bouton violet « Lien d'inscription des stagiaires » et icône pour copier le lien">

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolimeet/refs/heads/assets/release-23.3.0/inscription-stagiaires.png" alt="Page d'inscription sur ordinateur : convention CT2612-0531, Atelier Verdier, durée totale 7h, lieu Atelier Verdier à Lyon ; deux sessions du mardi 12 janvier 2027, 09:00 - 12:00 (3h) et 14:00 - 18:00 (4h), avec leur formateur ; tableau des 2 stagiaires inscrits, Romain Fleury et Léa Vasseur ; ligne de saisie remplie pour Anaïs Poulain et bouton Ajouter actif">

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolimeet/refs/heads/assets/release-23.3.0/inscription-stagiaires-mobile.png" alt="Page d'inscription sur téléphone : les deux sessions du 12 janvier 2027 avec date, horaire et formateur l'un sous l'autre, 2 stagiaires inscrits (Romain Fleury, Léa Vasseur), champs Prénom, Nom, Email et bouton Ajouter grisé" width="32%"> <img src="https://raw.githubusercontent.com/nicolas-eoxia/dolimeet/refs/heads/assets/release-23.3.0/inscription-stagiaires-saisie-mobile.png" alt="La même page sur téléphone après la saisie d'Anaïs Poulain et de son e-mail : le bouton Ajouter devient actif" width="32%">

### Programme de formation Qualiopi en PDF

* Nouveau modèle de document **Programme de formation (Qualiopi)** sur la fiche d'un service de formation : titre et sous-titre, référence, type d'action, modalité et certification en badges, chiffres clés (durée, lieu, effectif, délai d'accès, tarif), objectifs, public, prérequis et positionnement, déroulé, programme, méthodes, évaluation, accessibilité, formateur, contact, référent handicap et réclamations.
* Le déroulé reprend les sessions modèles du service, avec les horaires et la durée de chaque demi-journée et le total. Le programme reprend le syllabus du service, module par module.
* Les informations du programme sont de nouveaux champs du service, regroupés par thème (informations générales, organisation et tarifs, objectifs et public, moyens, évaluation et accessibilité). Un nouveau service de formation les reçoit préremplis pour les méthodes, l'évaluation, l'accessibilité et le formateur, à adapter. Aucun n'est obligatoire : le service s'enregistre avant que tout soit rempli.
* À la génération, DoliMeet signale ce qui manque ou ne colle pas : champs Qualiopi vides, aucune session modèle, total des sessions modèles différent de la durée du service, effectif minimum supérieur au maximum, seuil de validation hors de 0 à 100, programme plus long que le nombre de pages prévu.
* Dès qu'au moins un stagiaire a été formé, le PDF affiche les indicateurs de résultats de l'année écoulée : satisfaction (avec DigiQuali), stagiaires formés, assiduité et réussite à l'évaluation.
* Dans les réglages, section Formation, le bouton **Configurer la typologie et le PDF** règle les couleurs et la mention de réclamation en pied de page. Il installe aussi la typologie « Service de formation (Qualiopi) », avec le module Schemas ou, à défaut, en simples attributs supplémentaires. Enfin, il lie et préremplit d'un clic les services de formation déjà créés.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolimeet/refs/heads/assets/release-23.3.0/programme-formation-pdf.png" alt="Première page du programme de formation « Formation d'exemple - 7 heures » : badges, chiffres clés (7 h en 2 sessions, effectif 3 à 10, délai d'accès 15 jours, tarif sur devis), objectifs, public, déroulé des sessions 09:00–12:00 et 14:00–18:00 avec le total de 7 h, et programme en trois modules">

### Une feuille de présence pour la journée

* La feuille de présence en PDF d'une session réunit les sessions du même contrat tenues le même jour : une seule feuille, avec une colonne de signature par demi-journée (« Matinée », « Après-midi » et ses horaires), pour les formateurs comme pour les stagiaires.
* En tête : convention, formation, date, horaires, durée totale, références des sessions et lieu.
* Chaque case reprend la présence saisie sur la session : signature, « Retard », « Absent », « Non inscrit » ou « Non signé ».

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolimeet/refs/heads/assets/release-23.3.0/feuille-de-presence-journee.png" alt="Feuille de présence de la journée du 12/01/2027 pour la convention CT2612-0531 : sessions SF2612-1322 et SF2612-1323, durée 07:00, lieu Atelier Verdier à Lyon ; tableau des stagiaires Romain Fleury et Léa Vasseur avec une colonne Matinée et une colonne Après-midi, cases « Non signé »">

### Envoyer les mails de signature en masse

* Nouvelle action de masse **Envoyer les mails de signature** sur les listes des sessions de formation, des réunions et des audits : cochez les sessions, choisissez l'action, confirmez. Chaque participant qui n'a pas encore signé reçoit son mail de signature, le même que depuis la page des participants.
* Comme sur la fiche, seules les sessions validées, hors modèles, se signent : les autres sont ignorées et comptées. Les participants qui ont signé ou qui sont absents ne reçoivent rien ; ceux sans adresse e-mail sont nommés.
* L'action n'est proposée qu'aux utilisateurs qui peuvent modifier les sessions de la liste.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolimeet/refs/heads/assets/release-23.3.0/mails-de-signature-en-masse.png" alt="Liste des sessions de formation : deux sessions en attente de signature cochées et la confirmation « Envoyer les mails de signature » avec son explication, avant de valider">

### Une configuration plus guidée

* Les onglets de l'administration sont regroupés : **Sessions**, **Questionnaires**, **Bilan pédagogique et financier** et **Paramètres**, ce dernier avec ses sous-onglets Réglages, Interface publique, Documents et À propos.
* Section Formation des réglages : à côté de chaque « + », un lien ouvre le service, la catégorie ou le projet choisi, ou celui qui vient d'être créé par le « + ».
* Nouveau bouton **Créer le service de formation d'exemple** : il crée à la demande le service FOR_EXEMPLE « Formation d'exemple - 7 heures », de 7 heures, rangé dans la catégorie principale des services de formation. Sa description liste ce que le programme d'une formation doit indiquer : objectifs, public et prérequis, durée et modalités, programme par demi-journée, méthodes, évaluation, accessibilité, formateur et tarif. Le bouton reste grisé tant que la catégorie principale n'est pas choisie, ou sans le droit de créer des services. Rien n'est créé à l'activation du module.
* La ligne « Durée de la formation » s'appelle désormais **Plages horaires de la formation** : elle porte les heures de début et de fin de la matinée et de l'après-midi.
* Sans DigiQuali, ou avec une version antérieure à 1.11.0, l'onglet Réglages conseille en tête de l'installer, avec un lien vers la page des modules : sans lui, les questionnaires de satisfaction ne sont ni envoyés ni relancés.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolimeet/refs/heads/assets/release-23.3.0/onglets-administration.png" alt="Configuration du module DoliMeet : onglets Sessions, Questionnaires, Bilan pédagogique et financier et Paramètres, sous-onglets Réglages, Interface publique, Documents et À propos">

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolimeet/refs/heads/assets/release-23.3.0/reglages-formation.png" alt="Section Formation des réglages : catégories et projet des modèles avec leur « + » et leur lien, plages horaires 09:00, 12:00, 14:00 et 18:00, bouton « Créer le service de formation d'exemple » et ligne Programme de formation (Qualiopi) avec le bouton « Configurer la typologie et le PDF »">

* Sur l'accueil de DoliMeet, le bloc **Configuration requise** affiche « N réglages sur 9 faits », une barre d'avancement et, sous chaque lien (réglages du module, interface publique), les réglages qui y manquent. Il disait seulement qu'un réglage manquait.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolimeet/refs/heads/assets/release-23.3.0/configuration-requise.png" alt="Bloc Configuration requise de l'accueil : « 6 réglages sur 9 faits », barre d'avancement, et les réglages manquants listés sous Réglages du module et sous Interface publique">

### Sessions modèles : position et libellé proposés

* Une session modèle créée depuis l'onglet DoliMeet d'un service ne s'ouvre plus avec un libellé vide et la position 1. Le formulaire propose la position suivante du service et le libellé « {Service} - J{position} - {Matin|Après-midi} », la demi-journée venant de l'heure de début.
* Les deux restent modifiables. Le libellé suit la position et l'heure de début tant qu'il n'a pas été saisi à la main.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolimeet/refs/heads/assets/release-23.3.0/session-modele-libelle.png" alt="Création d'une session modèle du service FOR_EXEMPLE : case Modèle cochée, position 3 et libellé proposé « Formation d'exemple - 7 heures - J3 - Matin »">

## Améliorations & corrections

### Documents des sessions

* Les documents de session attendaient une session validée, et l'attestation de fin de formation d'un contrat un contrat validé : ils se génèrent désormais à tout statut. Les prérequis restent (un participant pour chaque rôle, le formateur responsable choisi dans les réglages), et l'infobulle ne liste plus que ce qui manque vraiment. Les liens de téléchargement des documents ne portent plus de paramètre parasite.
* L'attestation de fin de formation générée depuis un contrat sans session validée n'écrit plus d'avertissements PHP ; le nom du stagiaire et la société y restent vides.

### Contrats

* Sans le droit de supprimer les contrats, le bas de la fiche contrat finissait en erreur fatale et le bloc des attestations de fin de formation disparaissait avec la suite de la page : tout s'affiche de nouveau.

### Tâches planifiées

* La tâche de relance des questionnaires était ajoutée en double à chaque activation du module dans une autre langue. Elle est maintenant reconnue quelle que soit la langue, et ses copies sont supprimées à la mise à jour de DoliMeet.

### Compatibilité PHP 8.5

* Le décompte des signataires d'une session ne déclenche plus l'avertissement de dépréciation « Using null as an array offset is deprecated ».

### Traductions

* Libellés anglais ajoutés : livret d'accueil, règlement intérieur, catégories principales des services de formation et sessions modèles.

## Testez les nouveautés maintenant

**Allez tester le lien court d'inscription des stagiaires et le programme de formation Qualiopi sur la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.2.4](https://github.com/Evarisk/dolimeet/compare/23.2.4...23.3.0) et 23.3.0

* [#1082] [Public] fix: heures des sessions dans le fuseau du navigateur, comme le back-office [`8777bfd0`](https://github.com/Evarisk/dolimeet/commit/8777bfd0)
* [#1080] [Public] fix: date, horaire et formateur des sessions alignés en colonnes [`6032fb2a`](https://github.com/Evarisk/dolimeet/commit/6032fb2a)
* [#1077] [Public] feat: récapitulatif des sessions et tableau des stagiaires sur la page d'inscription [`25e4269e`](https://github.com/Evarisk/dolimeet/commit/25e4269e)
* [#1075] [Contrat] feat: lien court Saturne pour l'inscription des stagiaires [`a58734f8`](https://github.com/Evarisk/dolimeet/commit/a58734f8)
* [#1075] [Public] fix: page d'inscription des stagiaires dans la DA Saturne [`c3ea33da`](https://github.com/Evarisk/dolimeet/commit/c3ea33da)
* [#1073] [Document] fix: generate session documents and the completion certificate at every status [`6e12f082`](https://github.com/Evarisk/dolimeet/commit/6e12f082)
* fix(#1071): resolve PHPStan level 8 type annotations and strict comparisons [`7f2c681f`](https://github.com/Evarisk/dolimeet/commit/7f2c681f)
* ci: ignore optional schemas classes in PHPStan when module is absent from checkout [`97b2a409`](https://github.com/Evarisk/dolimeet/commit/97b2a409)
* fix(#1071): keep Qualiopi schema fields non-blocking for partial saves and check document_model idempotently [`e49c52b4`](https://github.com/Evarisk/dolimeet/commit/e49c52b4)
* feat(#1071): integrate Qualiopi training programme PDF and service_formation_qualiopi schema typology [`2b6a5a3a`](https://github.com/Evarisk/dolimeet/commit/2b6a5a3a)
* [#1069] [IHM] feat: onglets de l'administration regroupés (Sessions, Paramètres) [`e85671c6`](https://github.com/Evarisk/dolimeet/commit/e85671c6)
* [#1066] [Sessions] fix: plus de null comme indice de tableau dans le décompte des signataires (déprécié en PHP 8.5) [`290144d5`](https://github.com/Evarisk/dolimeet/commit/290144d5)
* [#817] [Session] fix: identifiants de la sélection convertis en entiers (type attendu par PHPStan) [`c586045a`](https://github.com/Evarisk/dolimeet/commit/c586045a)
* [#817] [Session] fix: sélection de l'envoi en masse lue dans la requête (PHPStan voit $toselect toujours vide) [`cd72c7e4`](https://github.com/Evarisk/dolimeet/commit/cd72c7e4)
* [#817] [Session] fix: plus de function_exists autour de saturne_send_signature_email(), need_saturne_version suit la release de Saturne qui l'a [`622f190a`](https://github.com/Evarisk/dolimeet/commit/622f190a)
* [#817] [Session] fix: confirmation de l'envoi en masse lue dans la requête (PHPStan voit $confirm toujours vide) [`ffd0b571`](https://github.com/Evarisk/dolimeet/commit/ffd0b571)
* [#817] [Session] feat: action de masse « Envoyer les mails de signature » sur les listes de sessions [`b9a4c946`](https://github.com/Evarisk/dolimeet/commit/b9a4c946)
* [#781] [Index] feat: bloc « Configuration requise », avancement et réglages manquants par page [`a102fc3c`](https://github.com/Evarisk/dolimeet/commit/a102fc3c)
* [#784] [Config] feat: bouton « Créer le service de formation d'exemple » dans les réglages [`75453b9d`](https://github.com/Evarisk/dolimeet/commit/75453b9d)
* [#787] [Trainingsession] feat: libellé des sessions modèles d'un service proposé selon la charte {Service} - J{position} - {Matin|Après-midi} [`92ca20c7`](https://github.com/Evarisk/dolimeet/commit/92ca20c7)
* [#780] [Config] feat: Réglages, DigiQuali conseillé pour les enquêtes de satisfaction quand il manque [`2106d7ca`](https://github.com/Evarisk/dolimeet/commit/2106d7ca)
* [#1059] [Document] fix: attestation de fin de formation sans stagiaire depuis un contrat sans session validee [`ec840cf3`](https://github.com/Evarisk/dolimeet/commit/ec840cf3)
* [#1058] [Contrat] fix: plus de fatale en bas de la fiche contrat sans le droit de supprimer les contrats [`81c60484`](https://github.com/Evarisk/dolimeet/commit/81c60484)
* [#1055] [Cron] fix: survey reminder job declared with its translation key [`652ec93b`](https://github.com/Evarisk/dolimeet/commit/652ec93b)
* [#635] [Setup] fix: « Plages horaires de la formation » au lieu de « Durée de la formation » dans les réglages [`6e892cdb`](https://github.com/Evarisk/dolimeet/commit/6e892cdb)
* [#697] [Setup] feat: lien vers le service, la catégorie ou le projet choisi, à côté du « + » des réglages Formation [`aaf80209`](https://github.com/Evarisk/dolimeet/commit/aaf80209)
