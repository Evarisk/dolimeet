<?php
/* Copyright (C) 2025 EVARISK <technique@evarisk.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    public/contact/add_contact.php
 * \ingroup dolimeet
 * \brief   Public page to create contact
 */

if (!defined('NOTOKENRENEWAL')) {
    define('NOTOKENRENEWAL', 1);
}
if (!defined('NOREQUIREMENU')) {
    define('NOREQUIREMENU', 1);
}
if (!defined('NOREQUIREHTML')) {
    define('NOREQUIREHTML', 1);
}
if (!defined('NOLOGIN')) {      // This means this output page does not require to be logged
    define('NOLOGIN', 1);
}
if (!defined('NOCSRFCHECK')) {  // We accept to go on this page from external website
    define('NOCSRFCHECK', 1);
}
if (!defined('NOIPCHECK')) {    // Do not check IP defined into conf $dolibarr_main_restrict_ip
    define('NOIPCHECK', 1);
}
if (!defined('NOBROWSERNOTIF')) {
    define('NOBROWSERNOTIF', 1);
}

// Load DoliMeet environment
if (file_exists('../../dolimeet.main.inc.php')) {
    require_once __DIR__ . '/../../dolimeet.main.inc.php';
} elseif (file_exists('../../../dolimeet.main.inc.php')) {
    require_once __DIR__ . '/../../../dolimeet.main.inc.php';
} else {
    die('Include of dolimeet main fails');
}

// Load Dolibarr libraries
require_once DOL_DOCUMENT_ROOT . '/contrat/class/contrat.class.php';
require_once DOL_DOCUMENT_ROOT . '/contact/class/contact.class.php';

// Load Saturne libraries
dol_include_once('/saturne/class/saturnesignature.class.php');

// Load DoliMeet libraries
require_once __DIR__ . '/../../class/session.class.php';
require_once __DIR__ . '/../../lib/dolimeet_function.lib.php';

// Global variables definitions
global $conf, $db, $hookmanager, $langs;

// Load translation files required by the page
saturne_load_langs(['users', 'errors']);

// Get parameters
$id        = GETPOSTINT('id');
$entity    = GETPOSTINT('entity');
$secureKey = GETPOST('securekey', 'aZ09');
$action    = GETPOST('action', 'aZ09');

// Initialize technical objects
$object = new Contrat($db);
$user   = new User($db);

// The link carries the entity of the contract; without multicompany there is only one
if (!isModEnabled('multicompany') || $entity <= 0) {
    $entity = (int) $conf->entity;
}

// The secure key of the link is the only secret of this page: it is computed from the contract and its entity
// (dolimeet_get_public_contact_url()), so a contract ID alone, or a key moved to another contract, opens nothing.
// Same answer whatever fails, so that the page tells nothing about the contracts that exist
if (!dolimeet_check_public_link_key('contact', $id, $entity, $secureKey)) {
    http_response_code(403);
    accessforbidden('PublicAddContactInvalidLink', 0, 0, 1);
}

if ($entity != $conf->entity) {
    $conf->setEntityValues($db, $entity);
}

if ($object->fetch($id) <= 0 || (int) $object->entity !== $entity || empty($object->array_options['options_trainingsession_type'])) {
    http_response_code(403);
    accessforbidden('PublicAddContactInvalidLink', 0, 0, 1);
}
$object->fetchProject();

$publicInterfaceEnabled = getDolGlobalInt('DOLIMEET_CONTACT_PUBLIC_INTERFACE_ENABLED') > 0;

$publicInterfaceUserId = getDolGlobalInt('DOLIMEET_DEFAULT_PUBLIC_INTERFACE_USER');
if ($publicInterfaceUserId > 0) {
    $user->fetch($publicInterfaceUserId);
    $user->loadRights();
    $permissionToCreateContact = $user->hasRight('societe', 'contact', 'creer');
    if ($permissionToCreateContact == 0) {
        die($langs->transnoentities('MissingDefaultUserPublicInterfaceRightsConfig'));
    }
} else {
    die($langs->transnoentities('MissingDefaultUserPublicInterfaceConfig'));
}

// URL of this page with the parameters of its link, for the form and the redirection after adding
$pageUrl = $_SERVER['PHP_SELF'] . '?id=' . $object->id . '&entity=' . $entity . '&securekey=' . $secureKey;

/*
 * Actions
 */

$parameters = [];
$resHook    = $hookmanager->executeHooks('doActions', $parameters, $object, $action); // Note that $action and $object may have been modified by some hooks
if ($resHook < 0) {
    setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
}

if (empty($resHook)) {
    if ($action == 'add_contact' && $publicInterfaceEnabled && $permissionToCreateContact) {
        $error = 0;

        $firstNames = GETPOST('firstname', 'array');
        $lastNames  = GETPOST('lastname', 'array');
        $emails     = GETPOST('email', 'array');

        // Trainees already on the contract, by email: a row with one of them is not added twice
        $existingTrainees = [];
        $contacts         = $object->liste_contact(-1, 'external', 0, 'TRAINEE');
        if (is_array($contacts)) {
            foreach ($contacts as $contactSingle) {
                $existingTrainees[dol_strtolower(trim((string) $contactSingle['email']))] = $contactSingle;
            }
        }

        $contactsAlreadyAdded = [];
        $contactsAdded        = [];
        foreach ($emails as $rowKey => $email) {
            $firstName = trim((string) ($firstNames[$rowKey] ?? ''));
            $lastName  = trim((string) ($lastNames[$rowKey] ?? ''));
            $email     = trim((string) $email);
            if ($firstName === '' && $lastName === '' && $email === '') {
                continue;
            }

            // Same checks as the form fields, which a request can skip
            if ($firstName === '' || $lastName === '') {
                $error++;
                setEventMessages($langs->trans('ErrorFieldRequired', $langs->transnoentities($firstName === '' ? 'FirstName' : 'LastName')) . ' (' . dol_escape_htmltag($email) . ')', [], 'errors');
                continue;
            }
            if (!isValidEmail($email)) {
                $error++;
                setEventMessages($langs->trans('ErrorBadEMail', dol_escape_htmltag($email)), [], 'errors');
                continue;
            }

            $emailKey = dol_strtolower($email);
            if (isset($existingTrainees[$emailKey])) {
                $contactsAlreadyAdded[] = dol_escape_htmltag($existingTrainees[$emailKey]['firstname'] . ' ' . $existingTrainees[$emailKey]['lastname'] . ' (' . $existingTrainees[$emailKey]['email'] . ')');
                continue;
            }

            $contact            = new Contact($db);
            $contact->firstname = $firstName;
            $contact->lastname  = $lastName;
            $contact->email     = $email;
            $contact->socid     = $object->socid;

            $result = $contact->create($user);
            if ($result > 0) {
                $object->restrictiononfksoc                 = 0; // We disable the restriction on fk_soc to be able to add contact linked to third party of contract
                $object->context['createformpubliccontact'] = 'createformpubliccontact';
                $object->contact_id                         = $result;

                $result = $object->add_contact($result, 'TRAINEE');
                if ($result < 0) {
                    $error++;
                    setEventMessages($object->error, $object->errors, 'errors');
                } else {
                    $existingTrainees[$emailKey] = ['firstname' => $firstName, 'lastname' => $lastName, 'email' => $email];
                    $contactsAdded[]             = dol_escape_htmltag($firstName . ' ' . $lastName . ' (' . $email . ')');
                }
            } else {
                $error++;
                setEventMessages($contact->error, $contact->errors, 'errors');
            }
        }

        if (!empty($contactsAlreadyAdded)) {
            setEventMessages($langs->trans('ContactsAlreadyAdded') . ' : <br>' . implode('<br>', $contactsAlreadyAdded), [], 'warnings');
        }

        if (!empty($contactsAdded)) {
            setEventMessages($langs->trans('ContactsAdded') . ' : <br>' . implode('<br>', $contactsAdded), []);
        }

        if (empty($error) && !empty($contactsAdded)) {
            header('Location: ' . $pageUrl);
            exit;
        }
    }
}

/*
 * View
 */

$title = $langs->trans('PublicAddContact');

$conf->dol_hide_topmenu  = 1;
$conf->dol_hide_leftmenu = 1;

// Trainees already on the contract, shown above the form so that nobody is typed twice
$trainees = $object->liste_contact(-1, 'external', 0, 'TRAINEE');
$trainees = is_array($trainees) ? $trainees : [];

// Sessions of the contract, recalled above the trainees: the customer sees what they register them for
$session  = new Session($db);
$sessions = $session->fetchAll('ASC', 'date_start', 0, 0, ['customsql' => 't.fk_contrat = ' . ((int) $object->id) . " AND t.type = 'trainingsession' AND t.model = 0 AND t.status >= 0"]);
$sessions = is_array($sessions) ? $sessions : [];

// The back office shows the dates in the time zone of the browser of the user (tzuserrel). A public page has no user:
// the browser writes them again in its own time zone from their timestamps (js/modules/publicContact.js), these ones
// are only the text without JS, in the time zone of the users if the instance sets it, otherwise the one of the server
$dateTz = getDolGlobalString('MAIN_DOLIBARR_USER_TIMEZONE') ? 'tzuserrel' : 'tzserver';

// Sessions shown before the "show more" button, so that a long training does not push the form down the page
$sessionsShownCount = 3;

$signatory     = new SaturneSignature($db, 'dolimeet', 'trainingsession');
$sessionRows   = [];
$totalDuration = 0;
foreach ($sessions as $trainingSession) {
    $dateStart = (int) $trainingSession->date_start;
    $dateEnd   = (int) $trainingSession->date_end;

    // Date and hours apart, each in its column: from one day to another for a session over several days
    $date  = $langs->trans('DateToBeDefined');
    $hours = '';
    if ($dateStart > 0) {
        $date  = dol_print_date($dateStart, '%A %d %B %Y', $dateTz);
        $hours = dol_print_date($dateStart, 'hour', $dateTz);
        if ($dateEnd > 0) {
            if (dol_print_date($dateStart, 'dayrfc', $dateTz) !== dol_print_date($dateEnd, 'dayrfc', $dateTz)) {
                $date = $langs->trans('DateFromTo', $date, dol_print_date($dateEnd, '%A %d %B %Y', $dateTz));
            }
            $hours .= ' - ' . dol_print_date($dateEnd, 'hour', $dateTz);
        }
    }

    $trainerNames = [];
    $trainers     = $signatory->fetchSignatory('SessionTrainer', (int) $trainingSession->id, 'trainingsession');
    if (is_array($trainers)) {
        foreach ($trainers as $trainer) {
            $trainerNames[] = trim($trainer->firstname . ' ' . $trainer->lastname);
        }
    }

    $totalDuration += (int) $trainingSession->duration;
    $sessionRows[]  = [
        'start'    => $dateStart,
        'end'      => $dateEnd,
        'label'    => (string) $trainingSession->label,
        'day'      => $dateStart > 0 ? dol_print_date($dateStart, '%d', $dateTz) : '',
        'month'    => $dateStart > 0 ? dol_print_date($dateStart, '%b', $dateTz) : '',
        'date'     => $date,
        'hours'    => $hours,
        'duration' => (int) $trainingSession->duration > 0 ? dolimeet_format_duration((int) $trainingSession->duration) : '',
        'trainers' => $trainerNames
    ];
}

$trainingLocation = trim((string) ($object->array_options['options_trainingsession_location'] ?? ''));

$object->fetch_thirdparty();

$trainingName = (is_object($object->project) && !empty($object->project->title)) ? (string) $object->project->title : '';

saturne_header(0, '', $title, '', '', 0, 0, [], [], '', 'page-public-card page-public-contact'); ?>

<div class="public-card__container" data-public-interface="true">
    <?php // One block: the page, the training, then its facts on one muted line ?>
    <div class="public-card__header public-contact__header">
        <div class="header-information">
            <div class="information-title"><?php echo $langs->trans('PublicAddContact'); ?></div>
            <?php if ($trainingName !== '') : ?>
                <div class="public-contact__training"><?php echo dol_escape_htmltag($trainingName); ?></div>
            <?php endif; ?>
        </div>
        <div class="public-contact__meta">
            <span title="<?php echo dol_escape_htmltag($langs->transnoentities('TrainingContract')); ?>"><i class="fas fa-file-signature pictofixedwidth"></i><?php echo dol_escape_htmltag($object->ref); ?></span>
            <?php if (is_object($object->thirdparty) && !empty($object->thirdparty->name)) : ?>
                <span title="<?php echo dol_escape_htmltag($langs->transnoentities('ThirdParty')); ?>"><i class="fas fa-building pictofixedwidth"></i><?php echo dol_escape_htmltag($object->thirdparty->name); ?></span>
            <?php endif; ?>
            <?php if ($totalDuration > 0) : ?>
                <span><i class="far fa-clock pictofixedwidth"></i><?php echo $langs->trans('TotalDuration') . ' : ' . dolimeet_format_duration($totalDuration); ?></span>
            <?php endif; ?>
            <?php if ($trainingLocation !== '') : ?>
                <span title="<?php echo dol_escape_htmltag($langs->transnoentities('TrainingSessionLocation')); ?>"><i class="fas fa-map-marker-alt pictofixedwidth"></i><?php echo dol_escape_htmltag($trainingLocation); ?></span>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($publicInterfaceEnabled) : ?>
        <div class="public-card__content public-contact">
            <div class="public-contact__section">
                <div class="public-contact__title">
                    <?php echo $langs->trans('PublicContactTrainingSessions'); ?>
                    <span class="public-contact__count"><?php echo count($sessionRows); ?></span>
                </div>
                <?php if (empty($sessionRows)) : ?>
                    <div class="public-contact__empty"><?php echo $langs->trans('NoTrainingSessionPlannedYet'); ?></div>
                <?php else : ?>
                    <?php // Columns shared by all the rows (grid of the list): date, hours and trainer one under the other ?>
                    <?php // Timestamps of each session: the browser writes the dates and hours again in its time zone ?>
                    <ul class="public-contact__sessions" data-date-from-to="<?php echo dol_escape_htmltag($langs->transnoentities('DateFromTo', '%s', '%s')); ?>">
                        <?php foreach ($sessionRows as $sessionIndex => $sessionRow) : ?>
                            <li class="public-contact__session<?php echo $sessionIndex >= $sessionsShownCount ? ' public-contact__session--more' : ''; ?>" data-start="<?php echo $sessionRow['start']; ?>" data-end="<?php echo $sessionRow['end']; ?>">
                                <span class="public-contact__session-date">
                                    <?php if ($sessionRow['day'] !== '') : ?>
                                        <span class="public-contact__session-day"><?php echo $sessionRow['day']; ?></span>
                                        <span class="public-contact__session-month"><?php echo $sessionRow['month']; ?></span>
                                    <?php else : ?>
                                        <i class="far fa-calendar"></i>
                                    <?php endif; ?>
                                </span>
                                <span class="public-contact__session-label"><?php echo dol_escape_htmltag($sessionRow['label']); ?></span>
                                <span class="public-contact__session-info public-contact__session-when"><i class="far fa-calendar-alt pictofixedwidth"></i><span class="public-contact__session-when-text"><?php echo $sessionRow['date']; ?></span></span>
                                <?php if ($sessionRow['hours'] !== '') : ?>
                                    <span class="public-contact__session-info public-contact__session-hours"><i class="far fa-clock pictofixedwidth"></i><span class="public-contact__session-hours-text"><?php echo $sessionRow['hours']; ?></span></span>
                                <?php endif; ?>
                                <?php if (!empty($sessionRow['trainers'])) : ?>
                                    <span class="public-contact__session-info public-contact__session-trainer"><i class="fas fa-chalkboard-teacher pictofixedwidth"></i><?php echo $langs->trans('SessionTrainer') . ' : ' . dol_escape_htmltag(implode(', ', $sessionRow['trainers'])); ?></span>
                                <?php endif; ?>
                                <?php if ($sessionRow['duration'] !== '') : ?>
                                    <span class="public-contact__session-duration"><?php echo $sessionRow['duration']; ?></span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if (count($sessionRows) > $sessionsShownCount) : ?>
                        <button type="button" class="wpeo-button button-transparent no-load public-contact__more"><i class="fas fa-chevron-down pictofixedwidth"></i><?php echo $langs->trans('ShowOtherTrainingSessions', count($sessionRows) - $sessionsShownCount); ?></button>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="public-contact__section">
                <div class="public-contact__title">
                    <?php echo $langs->trans('RegisteredTrainees'); ?>
                    <span class="public-contact__count"><?php echo count($trainees); ?></span>
                </div>
                <?php // A table: its header row, then the trainees; the row adding one under it shares its columns ?>
                <div class="public-contact__table">
                    <div class="public-contact__labels" aria-hidden="true">
                        <span class="public-contact__label"><?php echo $langs->trans('FirstName'); ?></span>
                        <span class="public-contact__label"><?php echo $langs->trans('LastName'); ?></span>
                        <span class="public-contact__label"><?php echo $langs->trans('Email'); ?></span>
                    </div>
                    <?php if (empty($trainees)) : ?>
                        <div class="public-contact__empty"><?php echo $langs->trans('NoTraineeRegisteredYet'); ?></div>
                    <?php else : ?>
                        <ul class="public-contact__trainees">
                            <?php foreach ($trainees as $trainee) : ?>
                                <li class="public-contact__trainee">
                                    <span class="public-contact__cell public-contact__firstname"><?php echo dol_escape_htmltag((string) $trainee['firstname']); ?></span>
                                    <span class="public-contact__cell public-contact__lastname"><?php echo dol_escape_htmltag((string) $trainee['lastname']); ?></span>
                                    <span class="public-contact__cell public-contact__email"><?php echo dol_escape_htmltag((string) $trainee['email']); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <?php // One trainee at a time: the button at the end of the row saves them, then the page lists them above ?>
                <form id="contactsForm" class="wpeo-form public-contact__form" method="POST" action="<?php echo dol_escape_htmltag($pageUrl); ?>">
                    <input type="hidden" name="token" value="<?php echo newToken(); ?>">
                    <input type="hidden" name="action" value="add_contact">
                    <div class="contact-row">
                        <div class="form-element">
                            <div class="form-field-container">
                                <input type="text" class="form-field firstname" name="firstname[]" placeholder="<?php echo dol_escape_htmltag($langs->transnoentities('FirstName')); ?>" aria-label="<?php echo dol_escape_htmltag($langs->transnoentities('FirstName')); ?>" autocomplete="off" required>
                            </div>
                        </div>
                        <div class="form-element">
                            <div class="form-field-container">
                                <input type="text" class="form-field lastname" name="lastname[]" placeholder="<?php echo dol_escape_htmltag($langs->transnoentities('LastName')); ?>" aria-label="<?php echo dol_escape_htmltag($langs->transnoentities('LastName')); ?>" autocomplete="off" required>
                            </div>
                        </div>
                        <div class="form-element">
                            <div class="form-field-container">
                                <input type="email" class="form-field email" name="email[]" placeholder="<?php echo dol_escape_htmltag($langs->transnoentities('Email')); ?>" aria-label="<?php echo dol_escape_htmltag($langs->transnoentities('Email')); ?>" autocomplete="off" required>
                            </div>
                        </div>
                        <button type="submit" class="wpeo-button no-load button-disable btn-save" title="<?php echo dol_escape_htmltag($langs->transnoentities('AddTraineeRow')); ?>" disabled><i class="fas fa-plus pictofixedwidth"></i><?php echo $langs->trans('Add'); ?></button>
                    </div>
                </form>
            </div>
        </div>
    <?php else : ?>
        <div class="wpeo-notice notice-info">
            <div class="notice-content">
                <div class="notice-subtitle"><?php echo $langs->trans('PublicAddContactClosed'); ?></div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php
llxFooter('', 'public');
$db->close();
