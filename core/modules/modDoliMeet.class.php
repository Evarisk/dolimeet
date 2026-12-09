<?php
/* Copyright (C) 2021-2024 EVARISK <technique@evarisk.com>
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
 * 	\defgroup dolimeet     Module DoliMeet
 *  \brief    DoliMeet module descriptor.
 *
 *  \file     core/modules/modDoliMeet.class.php
 *  \ingroup  dolimeet
 *  \brief    Description and activation file for module DoliMeet.
 */

// Load Dolibarr libraries.
require_once DOL_DOCUMENT_ROOT . '/core/modules/DolibarrModules.class.php';

/**
 * Description and activation class for module DoliMeet.
 */
class modDoliMeet extends DolibarrModules
{
    /**
     * @var int[] Minimum version of Saturne required by module, same format as need_dolibarr_version: checked by init() and by the Saturne index page
     */
    public $need_saturne_version = [23, 13, 0];

    /**
     * Constructor. Define names, constants, directories, boxes, permissions.
     *
     * @param DoliDB $db Database handler.
     */
    public function __construct($db)
    {
        global $langs, $conf;
        $this->db = $db;

        if (file_exists(dol_buildpath('/saturne/lib/saturne_functions.lib.php'))) {
            dol_include_once('/saturne/lib/saturne_functions.lib.php');
            saturne_load_langs(['dolimeet@dolimeet']);
        } else {
            $this->error++;
            $this->errors[] = $langs->trans('activateModuleDependNotSatisfied', 'DoliMeet', 'Saturne');
        }

        // ID for module (must be unique).
        $this->numero = 436304;

        // Key text used to identify module (for permissions, menus, etc...).
        $this->rights_class = 'dolimeet';

        // Family can be 'base' (core modules),'crm','financial','hr','projects','products','ecm','technic' (transverse modules),'interface' (link with external tools),'other','...'
        // It is used to group modules by family in module setup page.
        $this->family = '';

        // Module position in the family on 2 digits ('01', '10', '20', ...).
        $this->module_position = '';

        // Gives the possibility for the module, to provide his own family info and position of this family (Overwrite $this->family and $this->module_position. Avoid this).
        $this->familyinfo = ['Evarisk' => ['position' => '01', 'label' => 'Evarisk']];
        // Module label (no space allowed), used if translation string 'ModulePriseoName' not found (Priseo is name of module).
        $this->name = preg_replace('/^mod/i', '', get_class($this));

        // Module description, used if translation string 'ModulePriseoDesc' not found (Priseo is name of module).
        $this->description = $langs->trans('DoliMeetDescription');
        // Used only if file README.md and README-LL.md not found.
        $this->descriptionlong = $langs->trans('DoliMeetDescriptionLong');

        // Author.
        $this->editor_name = 'Evarisk';
        $this->editor_url  = 'https://evarisk.com';

        // Possible values for version are: 'development', 'experimental', 'dolibarr', 'dolibarr_deprecated' or a version string like 'x.y.z'.
        $this->version = '23.3.0';

        // Url to the file with your last numberversion of this module.
        //$this->url_last_version = 'http://www.example.com/versionmodule.txt';

        // Key used in llx_const table to save module status enabled/disabled (where DOLIMEET is value of property name of module in uppercase).
        $this->const_name = 'MAIN_MODULE_' . strtoupper($this->name);

        // Name of image file used for this module.
        // If file is in theme/yourtheme/img directory under name object_pictovalue.png, use this->picto='pictovalue'.
        // If file is in module/img directory under name object_pictovalue.png, use this->picto='pictovalue@module'.
        // To use a supported fa-xxx css style of font awesome, use this->picto='xxx'.
        $this->picto = 'dolimeet_color@dolimeet';

        // Define some features supported by module (triggers, login, substitutions, menus, css, etc...).
        $this->module_parts = [
            // Set this to 1 if module has its own trigger directory (core/triggers).
            'triggers' => 1,
            // Set this to 1 if module has its own login method file (core/login).
            'login' => 0,
            // Set this to 1 if module has its own substitution function file (core/substitutions).
            'substitutions' => 1,
            // Set this to 1 if module has its own menus handler directory (core/menus).
            'menus' => 0,
            // Set this to 1 if module overwrite template dir (core/tpl).
            'tpl' => 1,
            // Set this to 1 if module has its own barcode directory (core/modules/barcode).
            'barcode' => 0,
            // Set this to 1 if module has its own models' directory (core/modules/xxx).
            'models' => 1,
            // Set this to 1 if module has its own printing directory (core/modules/printing).
            'printing' => 0,
            // Set this to 1 if module has its own theme directory (theme).
            'theme' => 0,
            // Set this to relative path of css file if module has its own css file.
            'css' => [],
            // Set this to relative path of js file if module must load a js on all pages.
            'js' => [],
            // Set here all hooks context managed by module. To find available hook context, make a "grep -r '>initHooks(' *" on source code. You can also set hook context to 'all'.
            'hooks' => [
                'category',
                'categoryindex',
                'projectOverview',
                'printOverviewDetail',
                'admincompany',
                'sessioncard',
                'saturnepublicsignature',
                'contractcard',
                'get_sheet_linkable_objects',
                'dolimeetadmindocuments',
                'trainingsessioncard',
                'meetingsignature',
                'trainingsessionsignature',
                'auditsignature',
                'meetingnote',
                'trainingsessionnote',
                'auditnote',
                'meetingdocument',
                'trainingsessiondocument',
                'auditdocument',
                'globalcard',
                'sessionlist',
                'meetinglist',
                'trainingsessionlist',
                'auditlist',
                'contractlist',
                'propalcard',
                'productcard',
                'productservicelist',
                'ajaxonlinesign',
                'onlinesign',
                'contractnote',
                'elementproperties',
                'dolimeetpublicinterfaceadmin',
                'emailtemplates'
            ],
            // Set this to 1 if features of module are opened to external users.
            'moduleforexternal' => 1,
        ];

        // Data directories to create when module is enabled.
        // Example: this->dirs = array("/dolimeet/temp","/dolimeet/subdir");
        $this->dirs = ['/dolimeet/temp', '/ecm/dolimeet/attendancesheetdocument/', '/ecm/dolimeet/completioncertificatedocument/'];

        // Config pages. Put here list of php page, stored into dolimeet/admin directory, to use to set up module.
        $this->config_page_url = ['setup.php@dolimeet'];

        // Dependencies.
        // A condition to hide module.
        $this->hidden = false;

        // List of module class names as string that must be enabled if this module is enabled. Example: array('always1'=>'modModuleToEnable1','always2'=>'modModuleToEnable2', 'FR1'=>'modModuleToEnableFR'...).
        $this->depends      = ['modCategorie', 'modContrat', 'modProjet', 'modFckeditor', 'modSaturne', 'modAgenda', 'modProduct', 'modService', 'modPropale'];
        $this->requiredby   = []; // List of module class names as string to disable if this one is disabled. Example: array('modModuleToDisable1', ...).
        $this->conflictwith = []; // List of module class names as string this module is in conflict with. Example: array('modModuleToDisable1', ...).

        // The language file dedicated to your module.
        $this->langfiles = ['dolimeet@dolimeet'];

        // Prerequisites.
        $this->phpmin                = [7, 4]; // Minimum version of PHP required by module.
        $this->need_dolibarr_version = [23, 0]; // Minimum version of Dolibarr required by module.
        $this->max_dolibarr_version = [24, 0]; // Maximum version of Dolibarr supported by module.

        // Messages at activation.
        $this->warnings_activation     = []; // Warning to show when we activate module. array('always'='text') or array('FR'='textfr','MX'='textmx'...).
        $this->warnings_activation_ext = []; // Warning to show when we activate an external module. array('always'='text') or array('FR'='textfr','MX'='textmx'...).
        //$this->automatic_activation = array('FR'=>'DoliMeetWasAutomaticallyActivatedBecauseOfYourCountryChoice');
        //$this->always_enabled = true; // If true, can't be disabled.

        // Constants.
        // List of particular constants to add when module is enabled (key, 'chaine', value, desc, visible, 'current' or 'allentities', deleteonunactive).
        // Example: $this->const=array(1 => array('DOLIMEET_MYNEWCONST1', 'chaine', 'myvalue', 'This is a constant to add', 1),
        //                             2 => array('DOLIMEET_MYNEWCONST2', 'chaine', 'myvalue', 'This is another constant to add', 0, 'current', 1)
        // );
        $i = 0;
        $this->const = [
            // CONST MEETING.
            $i++ => ['DOLIMEET_MEETING_ADDON', 'chaine', 'mod_meeting_standard', '', 0, 'current'],
            $i++ => ['DOLIMEET_MEETING_MENU_ENABLED', 'integer', 1, '', 0, 'current'],

            // CONST TRAININGSESSION.
            $i++ => ['DOLIMEET_TRAININGSESSION_ADDON', 'chaine', 'mod_trainingsession_standard', '', 0, 'current'],
            $i++ => ['DOLIMEET_TRAININGSESSION_MENU_ENABLED', 'integer', 1, '', 0, 'current'],

            // CONST AUDIT.
            $i++ => ['DOLIMEET_AUDIT_ADDON', 'chaine', 'mod_audit_standard', '', 0, 'current'],
            $i++ => ['DOLIMEET_AUDIT_MENU_ENABLED', 'integer', 1,'', 0, 'current'],

            // CONST DOLIMEET DOCUMENTS.
            $i++ => ['DOLIMEET_SHOW_SIGNATURE_SPECIMEN', 'integer', 0, '', 0, 'current'],
            $i++ => ['DOLIMEET_AUTOMATIC_PDF_GENERATION', 'integer', 0, '', 0, 'current'],
            $i++ => ['DOLIMEET_MANUAL_PDF_GENERATION', 'integer', 0, '', 0, 'current'],

            // CONST ATTENDANCESHEET DOCUMENT.
            $i++ => ['DOLIMEET_ATTENDANCESHEETDOCUMENT_ADDON', 'chaine', 'mod_attendancesheetdocument_standard', '', 0, 'current'],
            $i++ => ['DOLIMEET_ATTENDANCESHEETDOCUMENT_ADDON_ODT_PATH', 'chaine', 'DOL_DOCUMENT_ROOT/custom/dolimeet/documents/doctemplates/trainingsessiondocument/attendancesheetdocument/', '', 0, 'current'],
            $i++ => ['DOLIMEET_ATTENDANCESHEETDOCUMENT_CUSTOM_ADDON_ODT_PATH', 'chaine', 'DOL_DATA_ROOT' . (($conf->entity == 1 ) ? '/' : '/' . $conf->entity . '/') . 'ecm/dolimeet/attendancesheetdocument/', '', 0, 'current'],
            $i++ => ['DOLIMEET_ATTENDANCESHEETDOCUMENT_DEFAULT_MODEL', 'chaine', 'attendancesheetdocument_odt', '', 0, 'current'],
            $i++ => ['DOLIMEET_ATTENDANCESHEETDOCUMENT_DISPLAY_ATTENDANCE_ABSENT_IN_SIGNATURE', 'integer', 0, '', 0, 'current'],

            // CONST COMPLETIONCERTIFICATE DOCUMENT.
            $i++ => ['DOLIMEET_COMPLETIONCERTIFICATEDOCUMENT_ADDON', 'chaine', 'mod_completioncertificatedocument_standard', '', 0, 'current'],
            $i++ => ['DOLIMEET_COMPLETIONCERTIFICATEDOCUMENT_ADDON_ODT_PATH', 'chaine', 'DOL_DOCUMENT_ROOT/custom/dolimeet/documents/doctemplates/trainingsessiondocument/completioncertificatedocument/', '', 0, 'current'],
            $i++ => ['DOLIMEET_COMPLETIONCERTIFICATEDOCUMENT_CUSTOM_ADDON_ODT_PATH', 'chaine', 'DOL_DATA_ROOT' . (($conf->entity == 1 ) ? '/' : '/' . $conf->entity . '/') . 'ecm/dolimeet/completioncertificatedocument/', '', 0, 'current'],
            $i++ => ['DOLIMEET_COMPLETIONCERTIFICATEDOCUMENT_DEFAULT_MODEL', 'chaine', 'completioncertificatedocument_odt', '', 0, 'current'],

            // CONST CONFIGURATION.
            $i++ => ['MAIN_INFO_SOCIETE_TRAINING_ORGANIZATION_NUMBER', 'chaine', '', '', 0, 'current'],
            $i++ => ['DOLIMEET_BPF_ADDRESS_PUBLIC', 'integer', 0, '', 0, 'current'],
            $i++ => ['DOLIMEET_BPF_REMOTE_TRAINING', 'integer', 0, '', 0, 'current'],
            $i++ => ['DOLIMEET_BPF_MANAGER_STATUS', 'chaine', '', '', 0, 'current'],

            // CONST MODULE.
            $i++ => ['DOLIMEET_VERSION','chaine', $this->version, '', 0, 'current'],
            $i++ => ['DOLIMEET_DB_VERSION', 'chaine', $this->version, '', 0, 'current'],
            $i++ => ['DOLIMEET_SHOW_PATCH_NOTE', 'integer', 1, '', 0, 'current'],
            $i++ => ['DOLIMEET_EMAIL_TEMPLATE_SET', 'integer', 0, '', 0, 'current'],
            $i++ => ['DOLIMEET_EMAIL_TEMPLATE_SATISFACTION_SURVEY', 'integer', 0, '', 0, 'current'],
            $i++ => ['DOLIMEET_SATISFACTION_SURVEY_REMINDER_DELAY', 'integer', 7, '', 0, 'current'],
            $i++ => ['DOLIMEET_SATISFACTION_SURVEY_REMINDER_MAX', 'integer', 3, '', 0, 'current'],
            $i++ => ['DOLIMEET_TRAININGSESSION_MORNING_START_HOUR', 'chaine', '09:00', '', 0, 'current'],
            $i++ => ['DOLIMEET_TRAININGSESSION_MORNING_END_HOUR', 'chaine', '12:00', '', 0, 'current'],
            $i++ => ['DOLIMEET_TRAININGSESSION_AFTERNOON_START_HOUR', 'chaine', '14:00', '', 0, 'current'],
            $i++ => ['DOLIMEET_TRAININGSESSION_AFTERNOON_END_HOUR', 'chaine', '18:00', '', 0, 'current'],
            $i++ => ['DOLIMEET_TRAININGSESSION_LOCATION', 'chaine', 'TrainingSessionLocationOther', '', 0, 'current'],
            $i++ => ['DOLIMEET_TRAININGSESSION_ABSENCE_RATE', 'integer', 20, '', 0, 'current'],
            $i++ => ['DOLIMEET_CONTACT_PUBLIC_INTERFACE_ENABLED', 'integer', 1, '', 0, 'current'],

            // CONST GENERAL CONST.
            $i++ => ['CONTACT_SHOW_EMAIL_PHONE_TOWN_SELECTLIST', 'integer', 1, '', 0, 'current'],
            $i++ => ['FCKEDITOR_ENABLE_NOTE_PUBLIC', 'integer', 1, '', 0, 'current'],
            $i++ => ['CONTRACT_SHOW_SIGNATURE_STATUS_WITH_SERVICE_STATUS', 'chaine', 1, '', 0, 'current'],
            $i++ => ['CONTRACT_ALLOW_ONLINESIGN', 'integer', 1, '', 0, 'current'],
            $i++ => ['CONTRACT_ALLOW_EXTERNAL_DOWNLOAD', 'integer', 1, '', 0, 'current'],
            $i   => ['MAIN_ODT_AS_PDF', 'chaine', 'libreoffice', '', 0, 'current']
        ];

        // Some keys to add into the overwriting translation tables.
        /*$this->overwrite_translation = array(
            'en_US:ParentCompany'=>'Parent company or reseller',
            'fr_FR:ParentCompany'=>'Maison mère ou revendeur'
        )*/

        if (!isset($conf->dolimeet) || !isset($conf->dolimeet->enabled)) {
            $conf->dolimeet = new stdClass();
            $conf->dolimeet->enabled = 0;
        }

        // Array to add new pages in new tabs.
        $this->tabs   = [];
        $pictoPath    = dol_buildpath('/dolimeet/img/dolimeet_color.png', 1);
        $picto        = img_picto('', $pictoPath, '', 1, 0, 0, '', 'pictoModule');
        $this->tabs[] = ['data' => 'thirdparty:+sessionList:' . $picto . 'DoliMeet' . ':dolimeet@dolimeet:$user->rights->dolimeet->session->read:/dolimeet/view/session/session_list.php?fromtype=thirdparty&fromid=__ID__'];                        // To add a new tab identified by code tabname1.
        $this->tabs[] = ['data' => 'user:+sessionList:' . $picto . 'DoliMeet' . ':dolimeet@dolimeet:$user->rights->dolimeet->session->read:/dolimeet/view/session/session_list.php?fromtype=user&fromid=__ID__'];                                    // To add a new tab identified by code tabname1.
        $this->tabs[] = ['data' => 'contact:+sessionList:' . $picto . 'DoliMeet' . ':dolimeet@dolimeet:$user->rights->dolimeet->session->read:/dolimeet/view/session/session_list.php?fromtype=socpeople&fromid=__ID__'];                            // To add a new tab identified by code tabname1.
        $this->tabs[] = ['data' => 'project:+sessionList:' . $picto . 'DoliMeet' . ':dolimeet@dolimeet:$user->rights->dolimeet->session->read:/dolimeet/view/session/session_list.php?fromtype=project&fromid=__ID__'];                              // To add a new tab identified by code tabname1.
        $this->tabs[] = ['data' => 'contract:+sessionList:' . $picto . 'DoliMeet' . ':dolimeet@dolimeet:$user->rights->dolimeet->session->read:/dolimeet/view/session/session_list.php?fromtype=contrat&fromid=__ID__&object_type=trainingsession']; // To add a new tab identified by code tabname1.
        $this->tabs[] = ['data' => 'product:+sessionList:' . $picto . 'DoliMeet' . ':dolimeet@dolimeet:$user->rights->dolimeet->session->read:/dolimeet/view/session/session_list.php?fromtype=product&fromid=__ID__&object_type=trainingsession']; // To add a new tab identified by code tabname1.
        $this->tabs[] = ['data' => 'contract:+schedules:'. $picto . $langs->trans('Schedules') . ':dolimeet@dolimeet:$user->rights->contrat->lire:/saturne/view/saturne_schedules.php?module_name=DoliMeet&element_type=contrat&id=__ID__'];     // To add a new tab identified by code tabname1.
        // Example:
        // $this->tabs[] = array('data'=>'objecttype:+tabname2:SUBSTITUTION_Title2:mylangfile@dolimeet:$user->rights->othermodule->read:/dolimeet/mynewtab2.php?id=__ID__', // To add another new tab identified by code tabname2. Label will be result of calling all substitution functions on 'Title2' key.
        // $this->tabs[] = array('data'=>'objecttype:-tabname:NU:conditiontoremove');

        // Dictionaries.
        $this->dictionaries = [
            'langs' => 'dolimeet@dolimeet',
            // List of tables we want to see into dictonary editor.
            'tabname' => [
                MAIN_DB_PREFIX . 'c_trainingsession_type',
                MAIN_DB_PREFIX . 'c_meeting_attendants_role',
                MAIN_DB_PREFIX . 'c_trainingsession_attendants_role',
                MAIN_DB_PREFIX . 'c_audit_attendants_role',
                MAIN_DB_PREFIX . 'c_trainingsession_specialities'
            ],
            // Label of tables.
            'tablib' => [
                'TrainingSessionType',
                'Meeting',
                'TrainingSession',
                'Audit',
                'TrainingSessionSpecialities'
            ],
            // Request to select fields.
            'tabsql' => [
                'SELECT f.rowid as rowid, f.ref, f.label, f.description, f.position, f.active FROM ' . MAIN_DB_PREFIX . 'c_trainingsession_type as f',
                'SELECT f.rowid as rowid, f.ref, f.label, f.description, f.position, f.active FROM ' . MAIN_DB_PREFIX . 'c_meeting_attendants_role as f',
                'SELECT f.rowid as rowid, f.ref, f.label, f.description, f.position, f.active FROM ' . MAIN_DB_PREFIX . 'c_trainingsession_attendants_role as f',
                'SELECT f.rowid as rowid, f.ref, f.label, f.description, f.position, f.active FROM ' . MAIN_DB_PREFIX . 'c_audit_attendants_role as f',
                'SELECT f.rowid as rowid, f.ref, f.label, f.description, f.code, f.position, f.active FROM ' . MAIN_DB_PREFIX . 'c_trainingsession_specialities as f'
            ],
            // Sort order.
            'tabsqlsort' => [
                'position ASC',
                'position ASC',
                'position ASC',
                'position ASC',
                'position ASC'
            ],
            // List of fields (result of select to show dictionary).
            'tabfield' => [
                'ref,label,description,position',
                'ref,label,description,position',
                'ref,label,description,position',
                'ref,label,description,position',
                'code,ref,label,description,position'
            ],
            // List of fields (list of fields to edit a record).
            'tabfieldvalue' => [
                'ref,label,description,position',
                'ref,label,description,position',
                'ref,label,description,position',
                'ref,label,description,position',
                'code,ref,label,description,position'
            ],
            // List of fields (list of fields for insert).
            'tabfieldinsert' => [
                'ref,label,description,position',
                'ref,label,description,position',
                'ref,label,description,position',
                'ref,label,description,position',
                'code,ref,label,description,position'
            ],
            // Name of columns with primary key (try to always name it 'rowid').
            'tabrowid' => [
                'rowid',
                'rowid',
                'rowid',
                'rowid',
                'rowid'
            ],
            // Condition to show each dictionary.
            'tabcond' => [
                $conf->dolimeet->enabled,
                $conf->dolimeet->enabled,
                $conf->dolimeet->enabled,
                $conf->dolimeet->enabled,
                $conf->dolimeet->enabled
            ]
        ];

        // Boxes/Widgets.
        // Add here list of php file(s) stored in dolimeet/core/boxes that contains a class to show a widget.
        $this->boxes = [];

        // Cronjobs (List of cron jobs entries to add when module is enabled).
        // unit_frequency must be 60 for minute, 3600 for hour, 86400 for day, 604800 for week.
        // Labels are translation keys ("Key:langfile", translated on display): the core finds a job by its label, a
        // translated one added a copy of the job at each activation in another language (Saturne#2006)
        $this->cronjobs = [
            0 => [
                'label'         => 'SurveyReminderCronLabel:dolimeet@dolimeet',
                'jobtype'       => 'method',
                'class'         => '/dolimeet/class/dolimeetsurveyreminder.class.php',
                'objectname'    => 'DoliMeetSurveyReminder',
                'method'        => 'sendSatisfactionSurveyReminders',
                'parameters'    => '',
                'comment'       => $langs->transnoentities('SurveyReminderCronComment'),
                'frequency'     => 1,
                'unitfrequency' => 3600 * 24,
                'priority'      => 50,
                'status'        => 0,
                'test'          => 'isModEnabled("dolimeet") && isModEnabled("digiquali")'
            ]
        ];

        // Permissions provided by this module.
        $this->rights = [];
        $r = 0;

        /* DOLIMEET PERMISSIONS */
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->trans('ReadModule', 'DoliMeet');
        $this->rights[$r][4] = 'read';
        $this->rights[$r][5] = 1;
        $r++;

        /* SESSION PERMISSSIONS */
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->trans('ReadObjects', $langs->trans('SessionsMin'));
        $this->rights[$r][4] = 'session';
        $this->rights[$r][5] = 'read';
        $r++;

        /* MEETING PERMISSSIONS */
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->transnoentities('ReadObjects', $langs->transnoentities('Meetings'));
        $this->rights[$r][4] = 'meeting';
        $this->rights[$r][5] = 'read';
        $r++;
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->transnoentities('ReadMyObject', $langs->transnoentities('Meetings'));
        $this->rights[$r][4] = 'meeting';
        $this->rights[$r][5] = 'assignedtome';
        $r++;
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->transnoentities('CreateObjects', $langs->transnoentities('Meetings'));
        $this->rights[$r][4] = 'meeting';
        $this->rights[$r][5] = 'write';
        $r++;
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->transnoentities('DeleteObjects', $langs->transnoentities('Meetings'));
        $this->rights[$r][4] = 'meeting';
        $this->rights[$r][5] = 'delete';
        $r++;

        /* TRAINING SESSION PERMISSSIONS */
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->trans('ReadObjects', $langs->trans('Trainingsessions'));
        $this->rights[$r][4] = 'trainingsession';
        $this->rights[$r][5] = 'read';
        $r++;
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->transnoentities('ReadMyObject', $langs->trans('Trainingsessions'));
        $this->rights[$r][4] = 'trainingsession';
        $this->rights[$r][5] = 'assignedtome';
        $r++;
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->transnoentities('CreateObjects', $langs->trans('Trainingsessions'));
        $this->rights[$r][4] = 'trainingsession';
        $this->rights[$r][5] = 'write';
        $r++;
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->trans('DeleteObjects', $langs->trans('Trainingsessions'));
        $this->rights[$r][4] = 'trainingsession';
        $this->rights[$r][5] = 'delete';
        $r++;

        /* AUDIT PERMISSSIONS */
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->trans('ReadObjects', $langs->trans('Audits'));
        $this->rights[$r][4] = 'audit';
        $this->rights[$r][5] = 'read';
        $r++;
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->transnoentities('ReadMyObject', $langs->trans('Audits'));
        $this->rights[$r][4] = 'audit';
        $this->rights[$r][5] = 'assignedtome';
        $r++;
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->transnoentities('CreateObjects', $langs->trans('Audits'));
        $this->rights[$r][4] = 'audit';
        $this->rights[$r][5] = 'write';
        $r++;
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->transnoentities('DeleteObjects', $langs->trans('Audits'));
        $this->rights[$r][4] = 'audit';
        $this->rights[$r][5] = 'delete';
        $r++;

        /* ADMINPAGE PANEL ACCESS PERMISSIONS */
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->transnoentities('ReadAdminPage', 'DoliMeet');
        $this->rights[$r][4] = 'adminpage';
        $this->rights[$r][5] = 'read';

        // Main menu entries to add.
        $this->menu = [];
        $r = 0;

        // Add here entries to declare new menus.
        $this->menu[$r++] = [
            'fk_menu'  => '',                                      // Will be stored into mainmenu + leftmenu. Use '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
            'type'     => 'top',                                   // This is a Top menu entry
            'titre'    => 'DoliMeet',
            'prefix'   => img_picto('', $this->picto, 'class="pictofixedwidth"'),
            'mainmenu' => 'dolimeet',
            'leftmenu' => '',
            'url'      => '/dolimeet/dolimeetindex.php',             // Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
            'langs'    => 'dolimeet@dolimeet',
            'position' => 1000 + $r,
            'enabled'  => 'isModEnabled(\'dolimeet\')',              // Define condition to show or hide menu entry. Use 'isModEnabled(\'dolimeet\')' if entry must be visible if module is enabled (those quote marks are importants).
            'perms'    => '$user->hasRight(\'dolimeet\', \'read\')', // Use 'perms'=>'$user->hasRight("dolimeet", "myobject", "read")' if you want your menu with a permission rules
            'target'   => '',
            'user'     => 2,                                         // 0=Menu for internal users, 1=external users, 2=both
        ];

        $this->menu[$r++] = [
            'fk_menu'  => 'fk_mainmenu=dolimeet',
            'type'     => 'left',
            'titre'    => 'DoliMeet',
            'prefix'   => img_picto('', 'fontawesome_fa-home_fas', 'class="pictofixedwidth"'),
            'mainmenu' => 'dolimeet',
            'leftmenu' => 'dolimeet_index',
            'url'      => '/dolimeet/dolimeetindex.php',
            'langs'    => 'dolimeet@dolimeet',
            'position' => 1000 + $r,
            'enabled'  => 'isModEnabled(\'dolimeet\')',
            'perms'    => '$user->hasRight(\'dolimeet\', \'read\')',
            'target'   => '',
            'user'     => 2,
        ];

        $sessionObjectTypes = ['meeting' => 'comments', 'trainingsession' => 'people-arrows', 'audit' => 'tasks'];
        foreach ($sessionObjectTypes as $sessionObjectType => $picto) {
            $this->menu[$r++] = [
                'fk_menu'  => 'fk_mainmenu=dolimeet',
                'type'     => 'left',
                'titre'    => $langs->transnoentities(dol_ucfirst($sessionObjectType)),
                'prefix'   => img_picto('', 'fontawesome_' . $picto . '_fas', 'class="pictofixedwidth"'),
                'mainmenu' => 'dolimeet',
                'leftmenu' => 'dolimeet_' . $sessionObjectType . '_list',
                'url'      => '/dolimeet/view/session/session_list.php?object_type=' . $sessionObjectType,
                'langs'    => 'dolimeet@dolimeet',
                'position' => 1000 + $r,
                'enabled'  => 'isModEnabled(\'dolimeet\') && getDolGlobalInt(\'DOLIMEET_' . dol_strtoupper($sessionObjectType) . '_MENU_ENABLED\')',
                'perms'    => '$user->hasRight(\'dolimeet\', ' . $sessionObjectType . ', \'read\') || $user->hasRight(\'dolimeet\', ' . $sessionObjectType . ', \'assignedtome\')',
                'target'   => '',
                'user'     => 2,
            ];
        }

        $this->menu[$r++] = [
            'fk_menu'  => 'fk_mainmenu=dolimeet',
            'type'     => 'left',
            'titre'    => $langs->transnoentities('TrainingContracts'),
            'prefix'   => '<i class="fas fa-file-contract pictofixedwidth"></i>',
            'mainmenu' => 'dolimeet',
            'leftmenu' => 'dolimeet_training_contract_list',
            'url'      => '/contrat/list.php?contextpage=trainingcontract',
            'langs'    => 'dolimeet@dolimeet',
            'position' => 1000 + $r,
            'enabled'  => 'isModEnabled("dolimeet") && isModEnabled("contrat")',
            'perms'    => '$user->hasRight("contrat", "lire")',
            'target'   => '',
            'user'     => 2,
        ];

        $this->menu[$r++] = [
            'fk_menu'  => 'fk_mainmenu=dolimeet',
            'type'     => 'left',
            'titre'    => $langs->transnoentities('FinancialAndPedagogicalReportInitial'),
            'prefix'   => '<i class="fas fa-file-alt pictofixedwidth"></i>',
            'mainmenu' => 'dolimeet',
            'leftmenu' => 'financial_and_pedagogical_report',
            'url'      => '/dolimeet/view/financial_and_pedagogical_report/financial_and_pedagogical_report.php',
            'langs'    => 'dolimeet@dolimeet',
            'position' => 1000 + $r,
            'enabled'  => 'isModEnabled("dolimeet")',
            'perms'    => '$user->rights->dolimeet->adminpage->read',
            'target'   => '',
            'user'     => 0,
        ];
    }

    /**
     * Function called when module is enabled.
     * The init function add constants, boxes, permissions and menus (defined in constructor) into Dolibarr database.
     * It also creates data directories.
     *
     * @param  string     $options Options when enabling module ('', 'noboxes').
     * @return int                 1 if OK, 0 if KO.
     * @throws Exception
     */
    public function init($options = ''): int
    {
        global $conf, $langs, $user;

        // Saturne provides the functions used below : refuse the activation rather than a fatal error when it is missing
        if (!function_exists('saturne_load_langs')) {
            $this->error = $langs->trans('activateModuleDependNotSatisfied', $this->name, 'modSaturne', $this->name);
            return -1;
        }

        // Saturne ships separately: refuse one older than need_saturne_version, it lacks functions this release calls
        require_once DOL_DOCUMENT_ROOT . '/core/lib/admin.lib.php';
        dol_include_once('/saturne/core/modules/modSaturne.class.php');
        $saturneVersion = class_exists('modSaturne') ? (new modSaturne($this->db))->version : '';
        if (versioncompare(explode('.', $saturneVersion), $this->need_saturne_version) < 0) {
            $langs->load('admin'); // activateModuleDependNotSatisfied, not loaded when the Saturne index page runs init()
            $this->error = $langs->trans('activateModuleDependNotSatisfied', $this->name, 'modSaturne >= ' . versiontostring($this->need_saturne_version) . ' (' . ($saturneVersion ?: '-') . ')', $this->name);
            return -1;
        }

        // Dolibarr runs init() before activating $this->depends : activate them first, isModEnabled('project') is tested below
        if (function_exists('saturne_activate_module_dependencies') && saturne_activate_module_dependencies($this) < 0) {
            return -1;
        }

        // Permissions.
        $this->remove($options);

        $sql = [];
        // Load sql sub folders.
        $sqlFolder = scandir(__DIR__ . '/../../sql');
        foreach ($sqlFolder as $subFolder) {
            if (!preg_match('/\./', $subFolder)) {
                $this->_load_tables('/dolimeet/sql/' . $subFolder . '/');
            }
        }

        $result = $this->_load_tables('/dolimeet/sql/');
        if ($result < 0) {
            return -1;
        } // Do not activate module if error 'not allowed' returned when loading module SQL queries (the _load_table run sql with run_sql with the error allowed parameter set to 'default').

        dolibarr_set_const($this->db, 'DOLIMEET_VERSION', $this->version, 'chaine', 0, '', $conf->entity);
        dolibarr_set_const($this->db, 'DOLIMEET_DB_VERSION', $this->version, 'chaine', 0, '', $conf->entity);

        delDocumentModel('attendancesheetdocument_odt', 'trainingsessiondocument');
        delDocumentModel('completioncertificatedocument_odt', 'trainingsessiondocument');
        delDocumentModel('completioncertificatedocument_odt', 'completioncertificatedocument');
        delDocumentModel('attendancesheetdocument', 'trainingsessiondocument');
        delDocumentModel('completioncertificatedocument', 'completioncertificatedocument');

        addDocumentModel('attendancesheetdocument_odt', 'trainingsessiondocument', 'ODT templates', 'DOLIMEET_ATTENDANCESHEETDOCUMENT_ADDON_ODT_PATH');
        addDocumentModel('completioncertificatedocument_odt', 'completioncertificatedocument', 'ODT templates', 'DOLIMEET_COMPLETIONCERTIFICATEDOCUMENT_ADDON_ODT_PATH');
        addDocumentModel('attendancesheetdocument', 'trainingsessiondocument', $langs->transnoentities('AttendanceSheetDocumentPDFDescription'));
        addDocumentModel('completioncertificatedocument', 'completioncertificatedocument', $langs->transnoentities('CompletionCertificateDocumentPDF'));

        // Load Saturne libraries
        dol_include_once('/saturne/class/saturnemail.class.php');

        $saturneMail = new SaturneMail($this->db, 'contrat');

        // Not tied to DOLIMEET_EMAIL_TEMPLATE_SET : DigiQuali can be enabled after DoliMeet, once the later steps already ran
        if (!is_array(json_decode(getDolGlobalString('DOLIMEET_EMAIL_TEMPLATE_SATISFACTION_SURVEY'), true)) && isModEnabled('digiquali') && version_compare(getDolGlobalString('DIGIQUALI_VERSION'), '1.11.0', '>=')) {
            $position = 100;
            $satisfactionSurveys = ['billing', 'trainee', 'sessiontrainer', 'opco'];
            foreach ($satisfactionSurveys as $satisfactionSurvey) {
                $saturneMail->entity        = 0;
                $saturneMail->type_template = 'contract';
                $saturneMail->lang          = 'fr_FR';
                $saturneMail->datec         = $this->db->idate(dol_now());
                $saturneMail->label         = $langs->transnoentities('SatisfactionSurveyLabel', $langs->transnoentities(ucfirst($satisfactionSurvey)));
                $saturneMail->position      = $position;
                $saturneMail->enabled       = "isModEnabled('contrat')";
                $saturneMail->topic         = $langs->transnoentities('SatisfactionSurveyTopic', dol_strtolower($langs->transnoentities(ucfirst($satisfactionSurvey))));
                $saturneMail->joinfiles     = 0;
                $saturneMail->content       = $langs->transnoentities('SatisfactionSurveyContent', dol_strtolower($langs->transnoentities(ucfirst($satisfactionSurvey))));

                $emailTemplateSatisfactionSurvey[$satisfactionSurvey] = $saturneMail->create($user);
                $position += 10;
            }

            dolibarr_set_const($this->db, 'DOLIMEET_EMAIL_TEMPLATE_SATISFACTION_SURVEY', json_encode($emailTemplateSatisfactionSurvey), 'chaine', 0, '', $conf->entity);
            if (getDolGlobalInt('DOLIMEET_EMAIL_TEMPLATE_SET') == 0) {
                dolibarr_set_const($this->db, 'DOLIMEET_EMAIL_TEMPLATE_SET', 1, 'integer', 0, '', $conf->entity);
            }
        }
        if (getDolGlobalInt('DOLIMEET_EMAIL_TEMPLATE_SET') <= 1) {
            $saturneMail->entity        = 0;
            $saturneMail->type_template = 'contract';
            $saturneMail->lang          = 'fr_FR';
            $saturneMail->datec         = $this->db->idate(dol_now());
            $saturneMail->label         = $langs->transnoentities('CompletionCertificateDocumentLabel');
            $saturneMail->position      = 100;
            $saturneMail->enabled       = "isModEnabled('dolimeet')";
            $saturneMail->topic         = $langs->transnoentities('CompletionCertificateDocumentTopic');
            $saturneMail->joinfiles     = 0;
            $saturneMail->content       = $langs->transnoentities('CompletionCertificateDocumentContent');

            $saturneMail->create($user);

            dolibarr_set_const($this->db, 'DOLIMEET_EMAIL_TEMPLATE_SET', 2, 'integer', 0, '', $conf->entity);
        }
        // The id of the completion certificate template was kept here and read nowhere: the template is picked by hand
        // when sending, so the constant only made the email templates overview of Saturne believe a setting sends it (#980)
        dolibarr_del_const($this->db, 'DOLIMEET_EMAIL_TEMPLATE_COMPLETION_CERTIFICATE', $conf->entity);
        if (getDolGlobalInt('DOLIMEET_EMAIL_TEMPLATE_SET') <= 2) {
            $saturneMail->entity        = 0;
            $saturneMail->type_template = 'contract';
            $saturneMail->lang          = 'fr_FR';
            $saturneMail->datec         = $this->db->idate(dol_now());
            $saturneMail->label         = $langs->transnoentities('SatisfactionSurveyUniqueLabel');
            $saturneMail->position      = 100;
            $saturneMail->enabled       = "isModEnabled('dolimeet')";
            $saturneMail->topic         = $langs->transnoentities('SatisfactionSurveyUniqueTopic');
            $saturneMail->joinfiles     = 0;
            $saturneMail->content       = $langs->transnoentities('SatisfactionSurveyUniqueContent');

            $emailTemplateID = $saturneMail->create($user);

            dolibarr_set_const($this->db, 'DOLIMEET_EMAIL_TEMPLATE_COMPLETION_CERTIFICATE_UNIQUE', $emailTemplateID, 'chaine', 0, '', $conf->entity);
            dolibarr_set_const($this->db, 'DOLIMEET_EMAIL_TEMPLATE_SET', 3, 'integer', 0, '', $conf->entity);
        }

        if (getDolGlobalInt('DOLIMEET_EMAIL_TEMPLATE_SET') <= 3 && isModEnabled('digiquali') && version_compare(getDolGlobalString('DIGIQUALI_VERSION'), '1.11.0', '>=')) {
            $position = 200;
            foreach (['billing', 'trainee', 'sessiontrainer', 'customer'] as $satisfactionSurvey) {
                $saturneMail->entity        = 0;
                $saturneMail->type_template = 'contract';
                $saturneMail->lang          = 'fr_FR';
                $saturneMail->datec         = $this->db->idate(dol_now());
                $saturneMail->label         = $langs->transnoentities('SatisfactionSurveyReminderLabel', $langs->transnoentities(ucfirst($satisfactionSurvey)));
                $saturneMail->position      = $position;
                $saturneMail->enabled       = "isModEnabled('contrat')";
                $saturneMail->topic         = $langs->transnoentities('SatisfactionSurveyReminderTopic');
                $saturneMail->joinfiles     = 0;
                $saturneMail->content       = $langs->transnoentities('SatisfactionSurveyReminderContent');

                $reminderTemplateID = $saturneMail->create($user);
                if ($reminderTemplateID > 0) {
                    dolibarr_set_const($this->db, 'DOLIMEET_' . dol_strtoupper($satisfactionSurvey) . '_SATISFACTION_SURVEY_REMINDER_EMAIL_TEMPLATE', $reminderTemplateID, 'integer', 0, '', $conf->entity);
                }
                $position += 10;
            }

            dolibarr_set_const($this->db, 'DOLIMEET_EMAIL_TEMPLATE_SET', 4, 'integer', 0, '', $conf->entity);
        }

        if (getDolGlobalInt('DOLIMEET_EMAIL_TEMPLATE_UPDATED') == 0) {
            $emailTemplateSatisfactionSurveys = json_decode(dolibarr_get_const($this->db, 'DOLIMEET_EMAIL_TEMPLATE_SATISFACTION_SURVEY'), true);
            if (is_array($emailTemplateSatisfactionSurveys) && !empty($emailTemplateSatisfactionSurveys)) {
                foreach ($emailTemplateSatisfactionSurveys as $emailTemplateSatisfactionSurvey) {
                    $saturneMail->fetch($emailTemplateSatisfactionSurvey);
                    $saturneMail->joinfiles = 0;
                    $saturneMail->setValueFrom('joinfiles', $saturneMail->joinfiles, '', '', 'int', '', $user);
                }
            }

            dolibarr_set_const($this->db, 'DOLIMEET_EMAIL_TEMPLATE_UPDATED', 1, 'integer', 0, '', $conf->entity);
        }

        if (getDolGlobalInt('DOLIMEET_TRAININGSESSION_TEMPLATES_PROJECT') == 0 && isModEnabled('project')) {
            require_once DOL_DOCUMENT_ROOT . '/projet/class/project.class.php';

            $numberingModules  = ['project' => getDolGlobalString('PROJECT_ADDON')];
            list ($projectRef) = saturne_require_objects_mod($numberingModules);

            $project = new Project($this->db);

            $project->ref    = $projectRef->getNextValue('', $project);
            $project->title  = $langs->transnoentities('TrainingSessionTemplates');
            $project->date_c = dol_now();
            $project->statut = Project::STATUS_VALIDATED;

            $projectID = $project->create($user);

            dolibarr_set_const($this->db, 'DOLIMEET_TRAININGSESSION_TEMPLATES_PROJECT', $projectID, 'integer', 0, '', $conf->entity);
        }

        // Create extrafields during init
        $commonExtraFieldsValue = [
            'entity' => 0, 'langfile' => 'dolimeet@dolimeet', 'enabled' => "isModEnabled('dolimeet')"
        ];

        $extraFieldsArrays = [
            'trainingsession_type'           => ['Label' => 'TrainingSessionType',          'type' => 'sellist',                   'elementtype' => ['contrat', 'propal'], 'position' => $this->numero . 20, 'params' => ['c_trainingsession_type:label:rowid::(active:=:1)' => NULL], 'list' => 1, 'help' => ['contrat' => '', 'propal' => '', 'projet' => 'TrainingSessionTypeHelp'], 'moreparams' => ['css' => 'minwidth100 maxwidth300']],
            'trainingsession_location'       => ['Label' => 'TrainingSessionLocation',      'type' => 'varchar',  'length' => 255, 'elementtype' => ['contrat', 'propal'], 'position' => $this->numero . 40,                                                                           'list' => 1, 'help' => 'TrainingSessionLocationHelp',                                            'moreparams' => ['css' => 'minwidth100 maxwidth300']],
            'trainingsession_opco_financing' => ['Label' => 'TrainingSessionOpcoFinancing', 'type' => 'boolean',                   'elementtype' => ['contrat'],           'position' => $this->numero . 50, 'alwayseditable' => 1,                                                    'list' => 5, 'help' => 'TrainingSessionOpcoFinancingHelp'],

            'syllabus' => ['Label' => 'Syllabus', 'type' => 'html', 'elementtype' => ['product'], 'position' => $this->numero . 60, 'alwayseditable' => 1, 'list' => 4, 'help' => 'SyllabusHelp']
        ];

        saturne_manage_extrafields($extraFieldsArrays, $commonExtraFieldsValue);

        // Register the Formation Service typology schema (#38736 / #1071) and PDF document model
        require_once __DIR__ . '/../../lib/dolimeet_programme.lib.php';
        dolimeet_programme_install_schema();

        if (getDolGlobalInt('DOLIMEET_EXTRAFIELDS_BACKWARD_COMPATIBILITY') == 0) {
            $extraFieldsArrays = [
                'trainingsession_start'     => ['elementtype' => ['contrat']],
                'trainingsession_end'       => ['elementtype' => ['contrat']],
                'trainingsession_durations' => ['elementtype' => ['contrat']]
            ];

            require_once DOL_DOCUMENT_ROOT . '/core/class/extrafields.class.php';
            $extraFields = new ExtraFields($this->db);

            foreach ($extraFieldsArrays as $key => $extraField) {
                foreach ($extraField['elementtype'] as $extraFieldElementType) {
                    $extraFields->delete($key, $extraFieldElementType);
                }
            }
            dolibarr_set_const($this->db, 'DOLIMEET_EXTRAFIELDS_BACKWARD_COMPATIBILITY', 1, 'integer', 0, '', $conf->entity);
        } elseif (getDolGlobalInt('DOLIMEET_EXTRAFIELDS_BACKWARD_COMPATIBILITY') == 1) {
            $extraFieldsArrays = [
                'label'                    => ['elementtype' => ['contrat']],
                'trainingsession_service'  => ['elementtype' => ['propal', 'projet']],
                'trainingsession_type'     => ['elementtype' => ['projet']],
                'trainingsession_location' => ['elementtype' => ['projet']],
            ];

            require_once DOL_DOCUMENT_ROOT . '/core/class/extrafields.class.php';
            $extraFields = new ExtraFields($this->db);

            foreach ($extraFieldsArrays as $key => $extraField) {
                foreach ($extraField['elementtype'] as $extraFieldElementType) {
                    $extraFields->delete($key, $extraFieldElementType);
                }
            }
            dolibarr_set_const($this->db, 'DOLIMEET_EXTRAFIELDS_BACKWARD_COMPATIBILITY', 2, 'integer', 0, '', $conf->entity);
        }

        // insert_cronjobs() keeps an existing job as it is: the survey reminder would keep the /custom/ path it was first declared with
        $sql[] = 'UPDATE ' . MAIN_DB_PREFIX . "cronjob SET classesname = '/dolimeet/class/dolimeetsurveyreminder.class.php' WHERE classesname = '/custom/dolimeet/class/dolimeetsurveyreminder.class.php'";

        // Jobs stored under a translated label take their key and lose their copies, before insert_cronjobs() looks for
        // them. A Saturne without the helper keeps the translated labels: the key would add a copy of each job
        if (function_exists('saturne_migrate_cronjob_labels')) {
            if (saturne_migrate_cronjob_labels($this) < 0) {
                return -1;
            }
        } else {
            foreach ($this->cronjobs as $key => $cronjob) {
                $this->cronjobs[$key]['label'] = $langs->transnoentities(preg_replace('/:.*$/', '', $cronjob['label']));
            }
        }

        $result = $this->_init($sql, $options);

        // Files of the sessions validated while they stayed under (PROVn) : moved back once the module is enabled, from
        // Home > Modules as well, where nothing else does it (Saturne#1939). A Saturne without the function leaves them
        if ($result > 0 && function_exists('saturne_recover_prov_directories')) {
            saturne_recover_prov_directories($this->name);
        }

        // DoliMeet turns CONTRACT_ALLOW_ONLINESIGN on, the key of the signature links needs its token too
        if ($result > 0 && $this->initContractOnlineSignatureToken() < 0) {
            $result = -1;
        }

        return $result;
    }

    /**
     * Give a random CONTRACT_ONLINE_SIGNATURE_SECURITY_TOKEN to each entity where DoliMeet is enabled and that has none
     *
     * The key of an online signature link of a contract is a hash of this token, the contract ref and its entity.
     * The core sets the token of proposals when their module is enabled, never the one of contracts.
     * A token already set is kept.
     *
     * @return int 1 if OK, -1 if KO
     */
    private function initContractOnlineSignatureToken(): int
    {
        global $conf;

        require_once DOL_DOCUMENT_ROOT . '/core/lib/security.lib.php';

        $tokenName = 'CONTRACT_ONLINE_SIGNATURE_SECURITY_TOKEN';
        $entities  = [(int) $conf->entity];

        $sql   = 'SELECT DISTINCT entity FROM ' . MAIN_DB_PREFIX . 'const';
        $sql  .= ' WHERE name = ' . $this->db->encrypt($this->const_name) . ' AND entity > 0';
        $resql = $this->db->query($sql);
        if (!$resql) {
            $this->error = $this->db->lasterror();
            return -1;
        }
        while ($obj = $this->db->fetch_object($resql)) {
            $entities[] = (int) $obj->entity;
        }

        $tokens = [];
        foreach (array_unique($entities) as $entity) {
            // Token seen by this entity: its own row, else the one shared by all entities (entity 0)
            $sql   = 'SELECT ' . $this->db->decrypt('value') . ' AS value FROM ' . MAIN_DB_PREFIX . 'const';
            $sql  .= ' WHERE name = ' . $this->db->encrypt($tokenName) . ' AND entity IN (0, ' . $entity . ')';
            $sql  .= ' ORDER BY entity DESC';
            $resql = $this->db->query($sql);
            if (!$resql) {
                $this->error = $this->db->lasterror();
                return -1;
            }
            $obj   = $this->db->fetch_object($resql);
            $token = $obj ? (string) dolDecrypt((string) $obj->value) : '';

            if ($token === '') {
                $token = bin2hex(random_bytes(32));
                if (dolibarr_set_const($this->db, $tokenName, $token, 'chaine', 0, '', $entity) <= 0) {
                    $this->error = $this->db->lasterror();
                    return -1;
                }
            }
            $tokens[$entity] = $token;
        }

        // dolibarr_set_const() puts the value in the running configuration whatever its entity: back to the current one
        $conf->global->$tokenName = $tokens[(int) $conf->entity];

        return 1;
    }

    /**
     * Function called when module is disabled.
     * Remove from database constants, boxes and permissions from Dolibarr database.
     * Data directories are not deleted.
     *
     * @param  string $options Options when enabling module ('', 'noboxes').
     * @return int             1 if OK, 0 if KO.
     */
    public function remove($options = ''): int
    {
        $sql = [];
        return $this->_remove($sql, $options);
    }
}
