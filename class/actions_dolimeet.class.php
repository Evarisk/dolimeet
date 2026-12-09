<?php
/* Copyright (C) 2021-2024 EVARISK <technique@evarisk.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    class/actions_dolimeet.class.php
 * \ingroup dolimeet
 * \brief   DoliMeet hook overload.
 */

/**
 * Class ActionsDolimeet.
 */
class ActionsDolimeet
{
    /**
     * @var DoliDB Database handler.
     */
    public DoliDB $db;

    /**
     * @var string Error code (or message).
     */
    public string $error = '';

    /**
     * @var array Errors.
     */
    public array $errors = [];

    /**
     * @var array Hook results. Propagated to $hookmanager->resArray for later reuse.
     */
    public array $results = [];

    /**
     * @var string|null String displayed by executeHook() immediately after return.
     */
    public ?string $resprints;

    /**
     * Constructor
     *
     *  @param DoliDB $db Database handler
     */
    public function __construct(DoliDB $db)
    {
        $this->db = $db;
    }

    /**
     * Overloading the constructCategory function : replacing the parent's function with the one below.
     *
     * @param  array $parameters Hook metadatas (context, etc...).
     * @return int               0 < on error, 0 on success, 1 to replace standard code.
     */
    public function constructCategory(array $parameters): int
    {
        // Do something only for the current context.
        if (preg_match('/category|sessioncard/', $parameters['context'])) {
            $tags = [
                'meeting'       => [
                    'id'        => 436304001,
                    'code'      => 'meeting',
                    'obj_class' => 'Meeting',
                    'obj_table' => 'dolimeet_session',
                    'label'     => 'Meeting'
                ],
                'trainingsession' => [
                    'id'          => 436304002,
                    'code'        => 'trainingsession',
                    'obj_class'   => 'Trainingsession',
                    'obj_table'   => 'dolimeet_session',
                    'label'       => 'TrainingSession'
                ],
                'audit'         => [
                    'id'        => 436304003,
                    'code'      => 'audit',
                    'obj_class' => 'Audit',
                    'obj_table' => 'dolimeet_session',
                    'label'     => 'Audit'
                ],
                'session'       => [
                    'id'        => 436304004,
                    'code'      => 'session',
                    'obj_class' => 'Session',
                    'obj_table' => 'dolimeet_session',
                    'label'     => 'Session'
                ],
            ];
            $this->results = $tags;
        }

        return 0; // or return 1 to replace standard code.
    }

    /**
     * Overloading the getElementProperties function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function getElementProperties(array $parameters): int
    {
        if (preg_match('/elementproperties|category/', $parameters['context'])) {
            $objectElements = ['meeting', 'trainingsession', 'audit', 'session'];
            if (in_array($parameters['elementType'], $objectElements)) {
                // categories/index.php includes DOL_DOCUMENT_ROOT . '/' . classpath, other readers use dol_include_once(): class directory
                // relative to DOL_DOCUMENT_ROOT (custom/dolimeet/class on a standard install), bare module path outside the main document root
                $classDir  = dirname(dol_buildpath('/dolimeet/class/session.class.php', 0));
                $classPath = strpos($classDir, DOL_DOCUMENT_ROOT . '/') === 0 ? substr($classDir, strlen(DOL_DOCUMENT_ROOT) + 1) : 'dolimeet/class';

                $out = [
                    'module'        => 'dolimeet',
                    'table_element' => 'dolimeet_session',
                    'classpath'     => $classPath,
                ];
                $this->results = $out;
            }
        }

        return 0;
    }

    /**
     * Overloading the addHtmlHeader function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function addHtmlHeader(array $parameters): int
    {
        // saturne_asset_full_url() for the assets printed below: without a version, the browser keeps serving the previous release
        dol_include_once('/saturne/lib/asset.lib.php');

        if (preg_match('/productcard|contractcard|contractcontactcard/', $parameters['context'])) {
            $resourcesRequired = [
                'css' => '/saturne/css/saturne.min.css',
                'js'  => '/saturne/js/saturne.min.js'
            ];

            $out  = '<!-- Includes CSS added by module saturne -->';
            $out .= '<link rel="stylesheet" type="text/css" href="' . saturne_asset_full_url($resourcesRequired['css']) . '">';
            $out .= '<!-- Includes JS added by module saturne -->';
            $out .= '<script src="' . saturne_asset_full_url($resourcesRequired['js']) . '"></script>';

            $this->resprints = $out;
        }

        if (preg_match('/thirdpartycontact/', $parameters['context'])) {
            $resourcesRequired = [
                'js'  => '/dolimeet/js/dolimeet.min.js'
            ];

            $out = '<!-- Includes JS added by module saturne -->';
            $out .= '<script src="' . saturne_asset_full_url($resourcesRequired['js']) . '"></script>';

            $this->resprints = $out;
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the formObjectOptions function : replacing the parent's function with the one below
     *
     * @param  array     $parameters Hook metadatas (context, etc...)
     * @return int                   0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function formObjectOptions(array $parameters, $object, $action): int
    {
        global $conf, $extrafields, $form, $langs;

        // Sans objet, aucune metadonnee ne peut correspondre : la boucle plus bas ne ferait
        // que lire ->element sur null, un avertissement par metadonnee
        if (!is_object($object)) {
            return 0;
        }

        // Le bloc produit plus bas s'en sert aussi : sans le module Produits (Services seul), Saturne ne declare
        // pas de metadonnees product et la boucle ne le definissait pas
        $pictoPath = dol_buildpath('/dolimeet/img/dolimeet_color.png', 1);
        $picto     = img_picto('', $pictoPath, '', 1, 0, 0, '', 'pictoModule');

        if (!isset($conf->cache['objectsMetadata']) || empty($conf->cache['objectsMetadata'])) {
            dol_include_once('/saturne/lib/object.lib.php');
            $objectsMetadata                = saturne_get_objects_metadata();
            $conf->cache['objectsMetadata'] = $objectsMetadata;
        } else {
            $objectsMetadata = $conf->cache['objectsMetadata'];
        }

        foreach($objectsMetadata as $objectMetadata) {
            if ($objectMetadata['link_name'] != $object->element) {
                continue;
            }
            if (strpos($parameters['context'], $objectMetadata['hook_name_card']) !== false) {
                $extraFieldsNames = ['trainingsession_type', 'trainingsession_location', 'trainingsession_opco_financing', 'syllabus'];
                foreach ($extraFieldsNames as $extraFieldsName) {
                    if (isset($extrafields->attributes[$object->table_element]['label'][$extraFieldsName])) {
                        $extrafields->attributes[$object->table_element]['label'][$extraFieldsName] = $picto . $langs->transnoentities($extrafields->attributes[$object->table_element]['label'][$extraFieldsName]);
                    }
                }
            }
        }

        // Le picto des libelles de la propale est pose par la boucle des metadonnees : le reposer ici le doublait
        if (strpos($parameters['context'], 'propalcard') !== false) {
            if (empty(GETPOST('options_trainingsession_type', 'int'))) {
                $extrafields->attributes['propal']['hidden']['trainingsession_location'] = 1;
            } ?>

            <script>
                $(document).on('change', '#options_trainingsession_type', function() {
                    var type = $(this).val();
                    if (type > 0) {
                        $('#options_trainingsession_location').closest('tr').show();
                    } else {
                        $('#options_trainingsession_location').closest('tr').hide();
                    }
                });
            </script>
            <?php
        }

        // initHooks() met les contextes de la page en tete : sans !== false, la fiche produit elle-meme n'entrait jamais ici
        if (strpos($parameters['context'], 'productcard') !== false) {
            global $extrafields, $object;

            if (isset($extrafields->attributes['product']['label']['syllabus'])) {
                $extrafields->attributes['product']['label']['syllabus'] = $picto . $langs->transnoentities($extrafields->attributes['product']['label']['syllabus']);
            }

            if ($object->type == $object::TYPE_PRODUCT) {
                $extrafields->attributes['product']['list']['syllabus'] = 0;
            }

            if (!empty($object->array_options['options_syllabus'])) {
                $out = '<div class="longmessagecut">';
                $out .= dolPrintHTML($object->array_options['options_syllabus']);
                $out .= '</div>';
                $object->array_options['options_syllabus'] = $out;
            }
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the printFieldListOption function : replacing the parent's function with the one below
     *
     * @param  array     $parameters Hook metadatas (context, etc...)
     * @return int                   0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function printFieldListOption(array $parameters): int
    {
        global $conf, $extrafields, $langs, $object;

        // The training contract list carries indicator columns: the filter row keeps its cells aligned
        if ($this->isTrainingContractList($parameters)) {
            dol_include_once('/saturne/class/saturnesignature.class.php');

            $out = '';
            foreach (array_keys($this->getTrainingContractIndicators()) as $indicatorAlias) {
                $out .= '<td class="liste_titre"></td>';
            }
            $this->resprints = $out;

            return 0;
        }

        // Sur la liste d'un autre module, le coeur ne renseigne pas $object : la boucle plus
        // bas lisait ->element sur null, un avertissement par metadonnee et par ligne, sans
        // qu'aucune correspondance soit possible
        if (!is_object($object)) {
            return 0;
        }

        if (!isset($conf->cache['objectsMetadata']) || empty($conf->cache['objectsMetadata'])) {
            dol_include_once('/saturne/lib/object.lib.php');
            $objectsMetadata                = saturne_get_objects_metadata();
            $conf->cache['objectsMetadata'] = $objectsMetadata;
        } else {
            $objectsMetadata = $conf->cache['objectsMetadata'];
        }

        foreach($objectsMetadata as $objectMetadata) {
            if ($objectMetadata['link_name'] != $object->element) {
                continue;
            }
            if (strpos($parameters['context'], $objectMetadata['hook_name_list']) !== false) {
                $pictoPath = dol_buildpath('/dolimeet/img/dolimeet_color.png', 1);
                $picto     = img_picto('', $pictoPath, '', 1, 0, 0, '', 'pictoModule');
                $extraFieldsNames = ['trainingsession_type', 'trainingsession_location', 'trainingsession_opco_financing', 'syllabus'];
                foreach ($extraFieldsNames as $extraFieldsName) {
                    if (isset($extrafields->attributes[$object->table_element]['label'][$extraFieldsName])) {
                        $extrafields->attributes[$object->table_element]['label'][$extraFieldsName] = $picto . $langs->transnoentities($extrafields->attributes[$object->table_element]['label'][$extraFieldsName]);
                    }
                }
            }
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the addMoreMassActions function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function addMoreMassActions(array $parameters): int
    {
        global $langs, $user;

        $this->resprints = '';

        // The mass actions themselves are handled by view/session/session_list.php
        if (strpos($parameters['context'], 'trainingsessionlist') !== false) {
            $label = '<span class="fas fa-file-download paddingrightonly"></span>' . $langs->trans('DownloadPDFs');

            $this->resprints .= '<option value="downloadpdf" data-html="' . dol_escape_htmltag($label) . '">' . $label . '</option>';
        }

        // Signature emails of the attendants who have not signed (#817), on the lists of one session type, sent by
        // saturne_send_signature_email() (need_saturne_version follows the Saturne release that has it). Same right as the
        // other mass actions of the list: writing the sessions of its type
        if (preg_match('/\b(trainingsession|meeting|audit)list\b/', $parameters['context'], $listType) && $user->hasRight('dolimeet', $listType[1], 'write')) {
            $label = '<span class="fas fa-paper-plane paddingrightonly"></span>' . $langs->trans('SendSignatureEmails');

            $this->resprints .= '<option value="presendsignatureemails" data-html="' . dol_escape_htmltag($label) . '">' . $label . '</option>';
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the doPreMassActions function : confirmation of the mass actions of DoliMeet, inside the list form so
     * that the selection is posted with it
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function doPreMassActions(array $parameters): int
    {
        global $form, $langs;

        $this->resprints = '';

        if (GETPOST('massaction', 'alpha') == 'presendsignatureemails' && preg_match('/\b(trainingsession|meeting|audit)list\b/', $parameters['context'])) {
            $nbSelected = count(GETPOST('toselect', 'array'));

            $this->resprints = $form->formconfirm($_SERVER['PHP_SELF'], $langs->trans('SendSignatureEmails'), $langs->trans('ConfirmSendSignatureEmails', $nbSelected), 'sendsignatureemails', null, '', 0, 200, 500, 1);
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the printCommonFooter function : replacing the parent's function with the one below.
     *
     * @param  array     $parameters Hook metadatas (context, etc...).
     * @return int                   0 < on error, 0 on success, 1 to replace standard code.
     * @throws Exception
     */
    public function printCommonFooter(array $parameters): int
    {
        global $conf, $db, $form, $langs ,$user;

        // Do something only for the current context.
        if ($parameters['currentcontext'] == 'projectOverview') {
            dol_include_once('/saturne/lib/saturne_functions.lib.php');
            require_once __DIR__ . '/session.class.php';

            $pictoPath = dol_buildpath('/dolimeet/img/dolimeet_color.png', 1);
            $picto     = img_picto('', $pictoPath, '', 1, 0, 0, '', 'pictoModule');

            $session = new Session($db, 'session');
            $project = new Project($db);

            $project->fetch(GETPOSTINT('id'), GETPOST('ref', 'alpha'));
            $linkedSessions = $session->fetchAll('','',0,0, ['fk_project' => $project->id]);

            saturne_load_langs();

            $outputLine = '<table><tr class="titre"><td class="nobordernopadding valignmiddle col-title"><div class="titre inline-block">' . $picto . $langs->transnoentities('SessionListOnProject') . '</div></td></tr></table>';
            $outputLine .= '<table><div class="div-table-responsive-no-min"><table class="liste formdoc noborder centpercent"><tbody>';
            $outputLine .= '<tr class="liste_titre">';
            $outputLine .= '<td class="float">' . $langs->transnoentities('Type') . '</td>';
            $outputLine .= '<td class="float">' . $langs->transnoentities('Ref') . '</td>';
            $outputLine .= '<td class="float">' . $langs->transnoentities('Date') . '</td>';
            $outputLine .= '<td class="float">' . $langs->transnoentities('Status') . '</td>';
            $outputLine .= '</tr>';

            if (is_array($linkedSessions) && !empty($linkedSessions)) {
                foreach($linkedSessions as $linkedSession) {
                    switch ($linkedSession->type) {
                        case 'trainingsession':
                            $linkedSession->picto = 'fontawesome_fa-people-arrows_fas_#d35968';
                            break;
                        case 'meeting':
                            $linkedSession->picto = 'fontawesome_fa-comments_fas_#d35968';
                            break;
                        case 'audit':
                            $linkedSession->picto = 'fontawesome_fa-tasks_fas_#d35968';
                            break;
                        default :
                            $linkedSession->picto = 'dolimeet_color@dolimeet';
                            break;
                    }

                    $outputLine .= '<tr><td>';
                    $outputLine .= $langs->trans(ucfirst($linkedSession->type));
                    $outputLine .= '</td><td>';
                    $outputLine .= $linkedSession->getNomUrl(1);
                    $outputLine .= '</td><td>';
                    $outputLine .= dol_print_date($linkedSession->date_start, 'dayhour') . ' - ' . dol_print_date($linkedSession->date_end, 'dayhour');
                    $outputLine .= '</td><td>';
                    $outputLine .= $linkedSession->getLibStatut(5);
                    $outputLine .= '</td></tr>';
                }
            } else {
                $outputLine .= '<tr><td colspan="4">';
                $outputLine .= '<span class="opacitymedium">' . $langs->trans('None') . '</span>';
                $outputLine .= '</td></tr>';
            }
            $outputLine .= '</tbody></table></div>';
            ?>
            <script>
                jQuery('.fiche').append(<?php echo json_encode($outputLine); ?>)
            </script>
            <?php
        }

        // Do something only for the current context
        if (preg_match('/contacttpl/', $parameters['context']) && preg_match('/contractcontactcard/', $parameters['context']) && isModEnabled('digiquali') && version_compare(getDolGlobalString('DIGIQUALI_VERSION'), '1.11.0', '>=')) {
            global $object;

            if (isset($object->array_options['options_trainingsession_type']) && !empty($object->array_options['options_trainingsession_type'])) {
                // Load Saturne libraries
                dol_include_once('/saturne/class/saturnesignature.class.php');
                dol_include_once('/saturne/lib/saturne_functions.lib.php');

                // Load DigiQuali libraries
                dol_include_once('/digiquali/class/survey.class.php');

                // Load DoliMeet libraries
                require_once __DIR__ . '/../lib/dolimeet_function.lib.php';

                saturne_load_langs();

                $survey = new Survey($this->db);

                $contacts           = array_merge($object->liste_contact(-1, 'internal'), $object->liste_contact(-1));
                $contactsCodeWanted = ['SESSIONTRAINER', 'TRAINEE', 'CUSTOMER', 'BILLING'];

                $object->fetchObjectLinked(null, '', null, '', 'OR', 1, 'sourcetype', 0);

                if (!empty($contacts)) {
                    $outputLine = [];
                    foreach ($contacts as $contact) {
                        $outputLine[$contact['rowid']] = '<td class="tdoverflowmax200">';
                        if (in_array($contact['code'], $contactsCodeWanted)) {
                            if (isset($object->linkedObjectsIds['digiquali_survey']) && !empty($object->linkedObjectsIds['digiquali_survey'])) {
                                $surveyIDs = $object->linkedObjectsIds['digiquali_survey'];
                                arsort($surveyIDs);
                                foreach ($surveyIDs as $surveyID) {
                                    $confName = 'DOLIMEET_' . $contact['code'] . '_SATISFACTION_SURVEY_SHEET';
                                    if (getDolGlobalInt($confName) > 0) {
                                        // Restrict to the survey built from the sheet configured for this contact role, otherwise a contact holding several roles shows the same survey on each of its rows.
                                        // Same test as the creation of the survey: what the row shows is what the "+" button would not create again
                                        if (dolimeet_survey_has_contact((int) $surveyID, getDolGlobalInt($confName), (int) $contact['id'], $contact['source'] == 'internal' ? 'user' : 'socpeople')) {
                                            $survey->fetch($surveyID);
                                            $outputLine[$contact['rowid']] = '<td class="tdoverflowmax200">';
                                            $outputLine[$contact['rowid']] .= $survey->getNomUrl(1) . ' ' .  $survey->getStatus();

                                            $outputLine[$contact['rowid']] .= ' <a href="?' . http_build_query(array_merge($_GET, ['action' => 'send_email', 'survey_id' => $survey->id, 'token' => newToken()])) . '" class="wpeo-button button-blue"><i class="fas fa-paper-plane" style="color: #fff;"></i></a>';
                                            $outputLine[$contact['rowid']] .= ' <a href="' . dol_buildpath('/digiquali/public/public_answer.php', 3) . '?track_id=' . $survey->track_id . '&object_type=' . $survey->element . '&document_type=SurveyDocument&entity=' . $conf->entity . '" class="wpeo-button button-blue" target="_blank"><i class="fas fa-external-link-alt" style="color: #fff; opacity: 1;"></i></a>';

                                            $outputLine[$contact['rowid']] .= '</td>';
                                            break;
                                        } else {
                                            $outputLine[$contact['rowid']] = '<td class="tdoverflowmax200">';
                                            $outputLine[$contact['rowid']] .= img_picto($langs->trans('Survey'), $survey->picto, 'class="pictofixedwidth"');
                                            $outputLine[$contact['rowid']] .= '<a class="reposition editfielda" href="' . $_SERVER['PHP_SELF'] . '?id=' . $object->id . '&action=set_satisfaction_survey&contact_code=' . $contact['code'] . '&contact_id=' . $contact['id'] . '&contact_source=' . $contact['source'] . '&token=' . newToken() . '">';
                                            $outputLine[$contact['rowid']] .= img_picto($langs->trans('SetSatisfactionSurvey'), 'fontawesome_fa-plus-circle_fas_#444') . '</a>';
                                            $outputLine[$contact['rowid']] .= '</td>';
                                        }
                                    } else {
                                        $outputLine[$contact['rowid']] = '<td class="tdoverflowmax200">';
                                        $outputLine[$contact['rowid']] .= '<a href="' . dol_buildpath('/dolimeet/admin/setup.php', 1) . '">';
                                        $outputLine[$contact['rowid']] .= $form->textwithpicto($langs->trans('ClickHere'), $langs->trans('NeedToSetSatisfactionSurvey', dol_strtolower($langs->trans(ucfirst(dol_strtolower($contact['code']))))), 1, 'warning') . '</a>';
                                        $outputLine[$contact['rowid']] .= '</td>';
                                    }
                                }
                            } else {
                                $outputLine[$contact['rowid']] = '<td class="tdoverflowmax200">';
                                $outputLine[$contact['rowid']] .= img_picto($langs->trans('Survey'), $survey->picto, 'class="pictofixedwidth"');
                                $outputLine[$contact['rowid']] .= '<a class="reposition editfielda" href="' . $_SERVER['PHP_SELF'] . '?id=' . $object->id . '&action=set_satisfaction_survey&contact_code=' . $contact['code'] . '&contact_id=' . $contact['id'] . '&contact_source=' . $contact['source'] . '&token=' . newToken() . '">';
                                $outputLine[$contact['rowid']] .= img_picto($langs->trans('SetSatisfactionSurvey'), 'fontawesome_fa-plus-circle_fas_#444') . '</a>';
                                $outputLine[$contact['rowid']] .= '</td>';
                            }
                        }
                        $outputLine[$contact['rowid']] .= '</td>';
                    }

                    $outputLineHeader = '<th class="wrapcolumntitle liste_titre" title="' . $langs->transnoentities('SatisfactionSurvey') . '">' . $langs->transnoentities('SatisfactionSurvey') . '</th>';

                    $jsonData = json_encode($outputLine);
                    ?>
                    <script>
                        // Target the second-to-last th element
                        var targetTh = $('table.tagtable th:nth-last-child(2)');
                        targetTh.before(<?php echo json_encode($outputLineHeader); ?>)

                        function fillTable(data) {
                            $('.oddeven').each(function() {
                                var id       = $(this).data('rowid');
                                var targetTd = $(this).find('td:nth-last-child(2)');
                                targetTd.before(data[id]);
                            });
                        }

                        var tableData = <?php echo $jsonData; ?>;
                        fillTable(tableData);
                    </script>
                    <?php
                }
            }
        }

        if (preg_match('/contacttpl/', $parameters['context'])) {
            global $object;

            require_once __DIR__ . '/../lib/dolibarr_lib.php';

            $contacts = array_merge(listeContact($object, -1, 'internal'), listeContact($object, -1));
            if (!empty($contacts)) {
                $outputLine = [];
                foreach ($contacts as $contact) {
                    $outputLine[$contact['rowid']]  = '<td class="tdoverflowmax200">';
                    if ($contact['mandatory_signature'] == 1) {
                        $outputLine[$contact['rowid']] .= '<a class="reposition" href="' . dol_buildpath('/dolimeet/core/ajax/testajax.php', 1) . '?action=set&token=' . newToken() . '&rowid=' . ((int) $contact['rowid']) . '&value=0&backtopage=' . urlencode($_SERVER['PHP_SELF'] . '?id=' . $object->id) . '">' . img_picto($langs->trans('Enabled'), 'switch_on') . '</a>';
                    } else {
                        $outputLine[$contact['rowid']] .= '<a class="reposition" href="' . dol_buildpath('/dolimeet/core/ajax/testajax.php', 1) . '?action=set&token=' . newToken() . '&rowid=' . ((int) $contact['rowid']) . '&value=1&backtopage=' . urlencode($_SERVER['PHP_SELF'] . '?id=' . $object->id) . '">' . img_picto($langs->trans('Disabled'), 'switch_off') . '</a>';
                    }
                    $outputLine[$contact['rowid']] .= '</td>';
                }

                $outputLineHeader = '<th class="wrapcolumntitle liste_titre" title="' . $langs->transnoentities('MandatorySignature') . '">' . $langs->transnoentities('MandatorySignature') . '</th>';

                $jsonData = json_encode($outputLine);
                ?>
                <script>
                    // Target the second-to-last th element
                    var targetTh = $('table.tagtable th:nth-last-child(2)');
                    targetTh.before(<?php echo json_encode($outputLineHeader); ?>)

                    function fillTable(data) {
                        $('.oddeven').each(function() {
                            var id       = $(this).data('rowid');
                            var targetTd = $(this).find('td:nth-last-child(2)');
                            targetTd.before(data[id]);
                        });
                    }

                    var tableData = <?php echo $jsonData; ?>;
                    fillTable(tableData);
                </script>
                <?php
            }
        }

        // Do something only for the current context
        if (preg_match('/categoryindex/', $parameters['context'])) {
            dol_include_once('/saturne/lib/asset.lib.php');
            print '<script src="' . saturne_asset_full_url('/dolimeet/js/dolimeet.js') . '"></script>';
        } elseif (preg_match('/categorycard/', $parameters['context']) && preg_match('/viewcat.php/', $_SERVER['PHP_SELF'])) {
            dol_include_once('/saturne/lib/object.lib.php');

            $id   = GETPOST('id');
            $type = GETPOST('type');

            if ($type == 'meeting' || $type == 'audit' || $type == 'trainingsession') {
                // Load variable for pagination
                $limit     = GETPOST('limit', 'int') ?GETPOST('limit', 'int') : $conf->liste_limit;
                $sortfield = GETPOST('sortfield', 'aZ09comma');
                $sortorder = GETPOST('sortorder', 'aZ09comma');
                $page      = GETPOSTISSET('pageplusone') ? (GETPOST('pageplusone') - 1) : GETPOST("page", 'int');
                if (empty($page) || $page == -1) {
                    $page = 0;
                }     // If $page is not defined, or '' or -1 or if we click on clear filters or if we select empty mass action
                $offset = $limit * $page;

                require_once __DIR__ . '/' . $type . '.class.php';

                $classname = ucfirst($type);
                $object    = new $classname($this->db);

                $sessions      = $object->fetchAll('', '', 0, 0, ['customsql' => 't.type = ' . "'" . $type . "'"]);
                $sessionArrays = [];
                if (is_array($sessions) && !empty($sessions)) {
                    foreach ($sessions as $session) {
                        $sessionArrays[$session->id] = $session->ref;
                    }
                }

                $category = new Categorie($this->db);
                $category->fetch($id);

                $sessionCategories = $category->getObjectsInCateg('session', 0, $limit, $offset);
                $out = '<br>';

                $out .= '<form method="post" action="' . $_SERVER['PHP_SELF'] . '?id=' . $id . '&type=' . $type . '">';
                $out .= '<input type="hidden" name="token" value="' . newToken() . '">';
                $out .= '<input type="hidden" name="action" value="addintocategory">';

                $out .= '<table class="noborder centpercent">';
                $out .= '<tr class="liste_titre"><td>';
                $out .= $langs->trans('AddObjectIntoCategory') . ' ';
                $out .= $form::selectarray('element_id', $sessionArrays, '', 1);
                $out .= '<input type="submit" class="button buttongen" value="' . $langs->trans('ClassifyInCategory') . '"></td>';
                $out .= '</tr>';
                $out .= '</table>';
                $out .= '</form>';

                $out .= '<br>';

                $out .= load_fiche_titre($langs->transnoentities($classname), '', 'object_' . $object->picto);
                $out .= '<table class="noborder centpercent">';
                $out .= '<tr class="liste_titre"><td colspan="3">' . $langs->trans('Ref') . '</td></tr>';

                if (is_array($sessionCategories) && !empty($sessionCategories)) {
                    // Form to add record into a category
                    if (count($sessionCategories) > 0) {
                        $i = 0;
                        foreach ($sessionCategories as $session) {
                            $i++;
                            if ($i > $limit) break;

                            $out .= '<tr class="oddeven">';
                            $out .= '<td class="nowrap">';
                            $session->picto   = $object->picto;
                            $session->element = $type;
                            $out .= $session->getNomUrl(1);
                            $out .= '</td>';
                            // Link to delete from category
                            $out .= '<td class="right">';
                            if ($user->rights->categorie->creer) {
                                $out .= '<a href="' . $_SERVER['PHP_SELF'] . '?action=delintocategory&id=' . $id . '&type=' . $type . '&element_id=' . $session->id . '&token=' . newToken() . '">';
                                $out .= $langs->trans('DeleteFromCat');
                                $out .= img_picto($langs->trans('DeleteFromCat'), 'unlink', '', false, 0, 0, '', 'paddingleft');
                                $out .= '</a>';
                            }
                            $out .= '</td>';
                            $out .= '</tr>';
                        }
                    } else {
                        $out .= '<tr class="oddeven"><td colspan="2" class="opacitymedium">' . $langs->trans('ThisCategoryHasNoItems') . '</td></tr>';
                    }
                } else {
                    $out .= '<tr class="oddeven"><td colspan="2" class="opacitymedium">' . $langs->trans('ThisCategoryHasNoItems') . '</td></tr>';
                }

                $out .= '</table>'; ?>

                <script>
                    jQuery('.fichecenter').last().after(<?php echo json_encode($out); ?>)
                </script>
                <?php
            }
        }

        if (strpos($parameters['context'], 'contractcard') !== false) {
            global $object;

            if (isset($object->array_options['options_trainingsession_type']) && !empty($object->array_options['options_trainingsession_type'])) {
                // Load Saturne libraries
                dol_include_once('/saturne/lib/documents.lib.php');
                dol_include_once('/saturne/lib/saturne_functions.lib.php');
                dol_include_once('/saturne/core/modules/saturne/modules_saturne.php');

                saturne_load_langs();

                // Handle saturne_show_documents for completion certificate document generation
                $upload_dir = $conf->dolimeet->multidir_output[$object->entity ?? 1];
                $objRef     = dol_sanitizeFileName($object->ref);
                $dirFiles   = 'completioncertificatedocument/' . $objRef;
                $fileDir    = $upload_dir . '/' . $dirFiles;
                $urlSource  = $_SERVER['PHP_SELF'] . '?id=' . $object->id;

                // hasRight() always returns an int: a missing right left null in $delallowed, typed int (fatal error)
                $html = saturne_show_documents('dolimeet:CompletioncertificateDocument', $dirFiles, $fileDir, $urlSource, $user->hasRight('contrat', 'creer'), $user->hasRight('contrat', 'supprimer'), '', 1, 0, 0, 0, '', '', '', $langs->defaultlang, '', $object, 0, 'remove_file', (getDolGlobalInt('DOLIMEET_SESSION_TRAINER_RESPONSIBLE') > 0 ? 1 : 0), $langs->trans('DefineSessionTrainerResponsible')); ?>

                <script>
                    jQuery('.fichehalfleft .div-table-responsive-no-min').first().append(<?php echo json_encode($html); ?>);
                </script>
                <?php
            }

            if ($object->statut != Contrat::STATUS_DRAFT && getDolGlobalString('CONTRACT_ALLOW_ONLINESIGN')) {
                require_once __DIR__ . '/../lib/dolibarr_lib.php';

                $contacts = array_merge(listeContact($object, -1, 'internal'), listeContact($object, -1));
                if (!empty($contacts)) {
                    $outputLine = '';
                    foreach ($contacts as $contact) {
                        if ($contact['mandatory_signature'] == 1) {
                            $outputLine .= showOnlineSignatureUrl2('contract', $object->ref, $object, '', $contact);
                        }
                    }

                    ?>
                    <script>
                        // Target the second-to-last th element
                        var targetTh = $('.urllink');
                        targetTh.after(<?php echo json_encode($outputLine); ?>)
                    </script>
                    <?php
                }
            }
        }

        if (strpos($parameters['context'], 'propalcard') !== false) {
            global $object;

            $trainingSessionType = $object->array_options['options_trainingsession_type'] ?? 0;
            if ($trainingSessionType == 1) {
                require_once __DIR__ . '/../lib/dolimeet_trainingsession.lib.php';

                $productIds        = trainingsession_function_lib1();
                $variousProductIds = trainingsession_function_lib2();
                // lib1/lib2 return -1 (int) when their required global config is missing;
                // coerce to [] so the array union below doesn't fatal on PHP 8 (array + int)
                $productIds        = is_array($productIds) ? $productIds : [];
                $variousProductIds = is_array($variousProductIds) ? $variousProductIds : [];
                $out = Form::selectarray('idprod', $productIds + $variousProductIds, '', 1, 0, 0, '', 0, 0, 0, '', 'minwidth100imp maxwidth500 widthcentpercentminusxx');
                ?>
                <script>
                    $(document).ready(function() {
                        // Only swap the <option> list, never the <select> itself: objectline_create.tpl.php
                        // binds .change() on #idprod before this footer hook runs, and replaceWith() would
                        // destroy that handler -- the product description/price/vat AJAX would never fire.
                        var newOptions = $('<div></div>').html(<?php echo json_encode($out); ?>).find('#idprod').html();
                        $('#idprod').html(newOptions).val('-1').trigger('change.select2');
                    });
                </script>
                <?php
            }
        }


        if (strpos($parameters['context'], 'thirdpartycontact')) {

            dol_include_once('/saturne/class/saturnesignature.class.php');

            $signatory   = new SaturneSignature($db);

            $sql = "SELECT t.rowid";
            $sql .= " FROM ".MAIN_DB_PREFIX."socpeople as t";
            $sql .= " WHERE t.fk_soc = ".GETPOSTINT('socid');
            $result = $db->query($sql);
            $num = $db->num_rows($result);

            $contactIds = [];
            $i = 0;
            while ($i < $num) {
			    $obj = $db->fetch_object($result);
                $filter = ['customsql' => 'status > 0 AND object_type="trainingsession" AND element_type="socpeople" AND element_id='.$obj->rowid];
                $signatories = $signatory->fetchAll('', '', 0, 0, $filter);
                $contactIds[$obj->rowid] = count($signatories);
                $i++;
            }

            ?>
            <script>
                window.dolimeet.contactList.insertData(<?php echo json_encode($contactIds); ?>, '<?= $langs->trans('Formations') ?>');
            </script>
            <?php
        }

        return 0; // or return 1 to replace standard code.
    }

    /**
     * Overloading the addMoreActionsButtons function : replacing the parent's function with the one below
     *
     * @param  array  $parameters Hook metadata (context, etc...)
     * @param  object $object     The object to process
     * @return int                0 < on error, 0 on success, 1 to replace standard code
     */
    public function addMoreActionsButtons(array $parameters, $object): int
    {
        global $langs, $user;

        if (preg_match('/categorycard/', $parameters['context'])) {
            $id        = GETPOST('id');
            $elementId = GETPOST('element_id');
            $type      = GETPOST('type');
            if ($id > 0 && $elementId > 0 && ($user->rights->dolimeet->$type->write)) {
                require_once __DIR__ . '/' . $type . '.class.php';

                $classname = ucfirst($type);
                $session   = new $classname($this->db);

                $session->fetch($elementId);

                if (GETPOST('action') == 'addintocategory') {
                    $result = $object->add_type($session, 'session');
                    if ($result >= 0) {
                        setEventMessages($langs->trans('WasAddedSuccessfully', $session->ref), []);
                    } elseif ($object->error == 'DB_ERROR_RECORD_ALREADY_EXISTS') {
                        setEventMessages($langs->trans('ObjectAlreadyLinkedToCategory'), [], 'warnings');
                    } else {
                        setEventMessages($object->error, $object->errors, 'errors');
                    }
                } elseif (GETPOST('action') == 'delintocategory') {
                    $result = $object->del_type($session, 'session');
                    if ($result < 0) {
                        dol_print_error('', $object->error);
                    }
                }
            }
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     *  Overloading the doActions function : replacing the parent's function with the one below.
     *
     * @param  array        $parameters Hook metadatas (context, etc...).
     * @param  CommonObject $object     Current object.
     * @param  string|null  $action     Current action.
     * @return int                      0 < on error, 0 on success, 1 to replace standard code.
     */
    public function doActions(array $parameters, $object, ?string $action): int
    {
        global $conf, $langs, $user, $db;

        // Do something only for the current context.
        if ($parameters['currentcontext'] == 'admincompany') {
            if ($action == 'update') {
                dolibarr_set_const($this->db, 'MAIN_INFO_SOCIETE_TRAINING_ORGANIZATION_NUMBER', GETPOST('MAIN_INFO_SOCIETE_TRAINING_ORGANIZATION_NUMBER'), 'chaine', 0, '', $conf->entity);
            }
        }

        if ($parameters['currentcontext'] == 'dolimeetpublicinterfaceadmin') {
            if ($action == 'set_default_public_interface_user') {
                $this->ensurePublicInterfaceUserHasContactCreerRight(GETPOSTINT('default_public_interface_user_id'));
                // Let saturne's publicinterface.php save the const itself.
            } elseif ($action == 'create_default_public_interface_user') {
                // Take over saturne's flow so we can grant the right to the newly created user.
                require_once DOL_DOCUMENT_ROOT . '/user/class/user.class.php';

                $userTmp           = new User($this->db);
                $userTmp->lastname = $langs->transnoentities('DefaultPublicInterfaceUserLastName');
                $userTmp->login    = 'default_public_interface_user';
                $userTmp->entity   = 0;
                $userTmp->employee = 0;
                $userTmp->setPassword($user);

                $newUserId = $userTmp->create($user);
                if ($newUserId > 0) {
                    $this->ensurePublicInterfaceUserHasContactCreerRight($newUserId);
                    dolibarr_set_const($this->db, 'DOLIMEET_DEFAULT_PUBLIC_INTERFACE_USER', $newUserId, 'integer', 0, '', $conf->entity);
                    dolibarr_set_const($this->db, 'DOLIMEET_DEFAULT_PUBLIC_INTERFACE_USER_CREATED', $newUserId, 'integer', 0, '', $conf->entity);
                    setEventMessage($langs->trans('SavedConfig'));
                } else {
                    setEventMessages($userTmp->error, $userTmp->errors, 'errors');
                }

                header('Location: ' . $_SERVER['PHP_SELF'] . '?module_name=DoliMeet');
                exit;
            }
        }

        if (strpos($parameters['context'], 'contractcontactcard') !== false) {
            if ($action == 'set_satisfaction_survey' && isModEnabled('digiquali') && version_compare(getDolGlobalString('DIGIQUALI_VERSION'), '1.11.0', '>=')) {
                require_once __DIR__ . '/../lib/dolimeet_function.lib.php';

                $object->fetch(GETPOSTINT('id'));

                set_satisfaction_survey($object, GETPOST('contact_code'), GETPOST('contact_id'), GETPOST('contact_source'));

                header('Location: ' . $_SERVER['PHP_SELF'] . '?id=' . $object->id);
                exit;
            }
        }

        if (strpos($parameters['context'], 'contractcard') !== false) {
            if ($action == 'builddoc' && strstr(GETPOST('model'), 'completioncertificatedocument_odt') || $action == 'builddoc' && strstr(GETPOST('model'), 'completioncertificatedocument')) {
                require_once __DIR__ . '/dolimeetdocuments/completioncertificatedocument.class.php';

                $document = new CompletioncertificateDocument($this->db);
                $document->element = 'trainingsessiondocument';

                $moduleNameLowerCase = 'dolimeet';
                $permissiontoadd     = $user->rights->dolimeet->trainingsession->write;

                require_once dol_buildpath('/saturne/core/tpl/documents/documents_action.tpl.php');
                $action = '';
            }

            if ($action == 'pdfGeneration') {
                $moduleName          = 'DoliMeet';
                $moduleNameLowerCase = strtolower($moduleName);
                $upload_dir          = $conf->dolimeet->multidir_output[$conf->entity ?? 1];
                $permissiontoadd     = $user->hasRight('dolimeet', 'trainingsession', 'write');

                // Action to generate pdf from odt file
                require_once dol_buildpath('/saturne/core/tpl/documents/saturne_manual_pdf_generation_action.tpl.php');

                $urlToRedirect = $_SERVER['REQUEST_URI'];
                $urlToRedirect = preg_replace('/#pdfGeneration$/', '', $urlToRedirect);
                $urlToRedirect = preg_replace('/action=pdfGeneration&?/', '', $urlToRedirect); // To avoid infinite loop

                header('Location: ' . $urlToRedirect);
                exit;
            }
        }

        if (preg_match('/contractcontactcard/', $parameters['context']) && isModEnabled('digiquali') && version_compare(getDolGlobalString('DIGIQUALI_VERSION'), '1.11.0', '>=')) {

            global $moduleNameLowerCase;

            if ($action == 'send_email') {
                dol_include_once('/digiquali/class/survey.class.php');
                dol_include_once('/saturne/class/saturnesignature.class.php');
                dol_include_once('/saturne/class/saturnemail.class.php');
                dol_include_once('/saturne/lib/saturne_functions.lib.php');

                saturne_load_langs();

                $survey_id = GETPOST('survey_id');

                $survey = new Survey($db);
                $survey->fetch($survey_id);

                $signatory   = new SaturneSignature($db);
                $saturneMail = new SaturneMail($db);
                $signatories = $signatory->fetchSignatory('', $survey_id, 'survey');

                if (!empty($signatories['Attendant'])) {
                    $attendant = current($signatories['Attendant']);

                    if (!empty($attendant->email)) {
                        $sendto = $attendant->email;

                        require_once DOL_DOCUMENT_ROOT . '/core/class/CMailFile.class.php';

                        $from = $conf->global->MAIN_MAIL_EMAIL_FROM;

                        // Make substitution in email content
                        $substitutionarray                       = getCommonSubstitutionArray($langs, 0, null, $survey);
                        $substitutionarray['__OBJECT_ELEMENT__'] = dol_strtolower($langs->transnoentities(ucfirst($survey->element)));
                        $substitutionarray['__DOLIMEET_SATIFACTION_SURVEY_LINK'] = dol_buildpath('/digiquali/public/public_answer.php', 3) . '?track_id=' . $survey->track_id . '&object_type=' . $survey->element . '&document_type=SurveyDocument&entity=' . $conf->entity;
                        complete_substitutions_array($substitutionarray, $langs, $survey, $parameters);

                        $result  = $saturneMail->fetch(getDolGlobalInt('DOLIMEET_EMAIL_TEMPLATE_COMPLETION_CERTIFICATE_UNIQUE'));
                        $subject = $result > 0 ? $saturneMail->topic : $langs->transnoentities('SatisfactionSurveyUniqueTopic');
                        $message = $result > 0 ? $saturneMail->content : $langs->transnoentities('SatisfactionSurveyUniqueContent');

                        $subject = make_substitutions($subject, $substitutionarray);
                        $message = make_substitutions($message, $substitutionarray);

                        // Create form survey
                        // Send mail (substitutionarray must be done just before this)
                        $mailfile = new CMailFile($subject, $sendto, $from, $message, [], [], [], '', '', 0, -1, '', '', '', '', 'mail');
                        if ($mailfile->error) {
                            setEventMessages($mailfile->error, $mailfile->errors, 'errors');
                        } elseif (!empty($conf->global->MAIN_MAIL_SMTPS_ID) || $conf->global->SATURNE_USE_ALL_EMAIL_MODE > 0) {
                            $result = $mailfile->sendfile();
                            if ($result) {
                                $attendant->last_email_sent_date = dol_now();
                                $attendant->update($user, true);
                                setEventMessages($langs->trans('SendEmailAt', $attendant->email), []);

                                $moduleNameLowerCase = 'digiquali';
                                $survey->call_trigger('SATURNE_SIGNATURE_SEND_BY_MAIL', $user);
                                $moduleNameLowerCase = 'dolimeet';

                                // Prevent form reloading page
                                header('Location: ' . $_SERVER['PHP_SELF'] . '?id=' . GETPOST('id'));
                                exit;
                            } else {
                                $langs->load('other');
                                $errorMessage = '<div class="error">';
                                $errorMessage .= $langs->transnoentities('ErrorFailedToSendMail', dol_escape_htmltag($from), dol_escape_htmltag($sendto));
                                if ($mailfile->error) {
                                    $errorMessage .= '<br>' . $mailfile->error;
                                }
                                $errorMessage .= '</div>';
                                setEventMessages($errorMessage, [], 'warnings');
                            }
                        } else {
                            $url = '<a href="' . dol_buildpath('/admin/mails.php', 1) . '" target="_blank">' . $langs->trans('ConfigEmail') . '</a>';
                            setEventMessages($langs->trans('ErrorSetupEmail') . '<br>' . $url, [], 'warnings');
                        }

                    } else {
                    }
                } else {
                }

            }

        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the createFrom function : replacing the parent's function with the one below
     *
     * Training contract created from a proposal: the trigger CONTRACT_CREATE has added the training contract
     * and rules of procedure services at positions 1 and 50, then Dolibarr has added the proposal lines from
     * position 0 or 1, hence a line at position 0 and duplicates (#1025). Lines are numbered again from 1:
     * training contract first, rules of procedure last.
     *
     * @param  array        $parameters Hook metadata (context, etc...)
     * @param  CommonObject $object     Contract created
     * @param  string|null  $action     Current action
     * @return int                      0 < on error, 0 on success, 1 to replace standard code
     */
    public function createFrom(array $parameters, $object, ?string $action): int
    {
        if (strpos($parameters['context'], 'contractcard') === false || $object->element != 'contrat') {
            return 0;
        }
        if ($object->id <= 0) {
            return 0;
        }
        if (GETPOST('options_trainingsession_type', 'int') <= 0) {
            return 0;
        }

        $firstProductId = getDolGlobalInt('DOLIMEET_SERVICE_TRAINING_CONTRACT');
        $lastProductId  = getDolGlobalInt('DOLIMEET_SERVICE_RULES_OF_PROCEDURE');
        $firstLines     = [];
        $otherLines     = [];
        $lastLines      = [];

        $sql   = 'SELECT rowid, fk_product FROM ' . MAIN_DB_PREFIX . 'contratdet';
        $sql  .= ' WHERE fk_contrat = ' . ((int) $object->id) . ' ORDER BY rang ASC, rowid ASC';
        $resql = $this->db->query($sql);
        if (!$resql) {
            $this->errors[] = $this->db->lasterror();
            return -1;
        }
        while ($obj = $this->db->fetch_object($resql)) {
            if ($firstProductId > 0 && $obj->fk_product == $firstProductId) {
                $firstLines[] = (int) $obj->rowid;
            } elseif ($lastProductId > 0 && $obj->fk_product == $lastProductId) {
                $lastLines[] = (int) $obj->rowid;
            } else {
                $otherLines[] = (int) $obj->rowid;
            }
        }
        $this->db->free($resql);

        foreach (array_merge($firstLines, $otherLines, $lastLines) as $key => $lineId) {
            if ($object->updateRangOfLine($lineId, $key + 1) < 0) {
                $this->errors[] = $this->db->lasterror();
                return -1;
            }
        }

        return 0;
    }

    /**
     * Overloading the beforePDFCreation function : replacing the parent's function with the one below
     *
     * @param  array  $parameters Hook metadata (context, etc...)
     * @param  object $object     The object to process
     * @return int                0 < on error, 0 on success, 1 to replace standard code
     */
    public function beforePDFCreation(array $parameters): int
    {
        global $conf;

        if ($parameters['object']->element == 'contrat' && isset($parameters['object']->array_options['options_trainingsession_type']) && !empty($parameters['object']->array_options['options_trainingsession_type'])) {
            $conf->global->CONTRACT_HIDE_QTY_ON_PDF          = 1;
            $conf->global->CONTRACT_HIDE_PRICE_ON_PDF        = 1;
            $conf->global->CONTRACT_HIDE_PLANNED_DATE_ON_PDF = 1;
            $conf->global->CONTRACT_HIDE_REAL_DATE_ON_PDF    = 1;
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the AddSignature function : replacing the parent's function with the one below
     *
     * @param  array  $parameters Hook metadata (context, etc...)
     * @param  object $object     The object to process
     * @return int                0 < on error, 0 on success, 1 to replace standard code
     */
    public function AddSignature(array $parameters, $object): int
    {
        if (!GETPOSTISSET('contactid')) {
            return 0;
        }

        global $langs, $sourcefile, $online_sign_name, $upload_dir, $filename, $newpdffilename, $user;

        // We build the new PDF
        $pdf = pdf_getInstance();
        if (class_exists('TCPDF')) {
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);
        }
        $pdf->SetFont(pdf_getPDFFont($langs));

        if (getDolGlobalString('MAIN_DISABLE_PDF_COMPRESSION')) {
            $pdf->SetCompression(false);
        }

        //$pdf->Open();
        $last_main_doc_file = $object->last_main_doc;

        if (preg_match('/\.pdf/i', $last_main_doc_file)) {
            $ref_pdf = pathinfo($last_main_doc_file, PATHINFO_FILENAME); // Retrieves the name of external or internal PDF
            $sourcefile = $upload_dir . $ref_pdf . ".pdf";
        }

        $pagecount = $pdf->setSourceFile($sourcefile);        // original PDF

        $param = array();
        $param['online_sign_name'] = $online_sign_name;
        $param['pathtoimage'] = $upload_dir . $filename;

        $s = array();    // Array with size of each page. Example array(w'=>210, 'h'=>297);
        for ($i = 1; $i < ($pagecount + 1); $i++) {
            try {
                $tppl = $pdf->importPage($i);
                $s = $pdf->getTemplatesize($tppl);
                $pdf->AddPage($s['h'] > $s['w'] ? 'P' : 'L');
                $pdf->useTemplate($tppl);

                if (getDolGlobalString("CONTRACT_SIGNATURE_ON_ALL_PAGES")) {
                    // A signature image file is 720 x 180 (ratio 1/4) but we use only the size into PDF
                    // TODO Get position of box from PDF template

                    if (getDolGlobalString("CONTRACT_SIGNATURE_XFORIMGSTART")) {
                        $param['xforimgstart'] = getDolGlobalString("CONTRACT_SIGNATURE_XFORIMGSTART");
                    } else {
                        $param['xforimgstart'] = (empty($s['w']) ? 110 : $s['w'] / 2 - 0);
                    }
                    if (getDolGlobalString("CONTRACT_SIGNATURE_YFORIMGSTART")) {
                        $param['yforimgstart'] = getDolGlobalString("CONTRACT_SIGNATURE_YFORIMGSTART");
                    } else {
                        $param['yforimgstart'] = (empty($s['h']) ? 250 : $s['h'] - 62);
                    }
                    if (getDolGlobalString("CONTRACT_SIGNATURE_WFORIMG")) {
                        $param['wforimg'] = getDolGlobalString("CONTRACT_SIGNATURE_WFORIMG");
                    } else {
                        $param['wforimg'] = $s['w'] - ($param['xforimgstart'] + 16);
                    }

                    dolPrintSignatureImage($pdf, $langs, $param);
                }
            } catch (Exception $e) {
                dol_syslog("Error when manipulating some PDF by onlineSign: " . $e->getMessage(), LOG_ERR);
                $response = $e->getMessage();
                $error++;
            }
        }

        if (!getDolGlobalString("CONTRACT_SIGNATURE_ON_ALL_PAGES")) {
            // A signature image file is 720 x 180 (ratio 1/4) but we use only the size into PDF
            // TODO Get position of box from PDF template

            $param['xforimgstart'] = (empty($s['w']) ? 110 : 15);
            $param['yforimgstart'] = (empty($s['h']) ? 250 : $s['h'] - 62);
            $param['wforimg'] = 89;

            dolPrintSignatureImage($pdf, $langs, $param);
        }

        //$pdf->Close();
        $pdf->Output($newpdffilename, "F");

        // Index the new file and update the last_main_doc property of object.
        $object->indexFile($newpdffilename, 1);

        $object->setSignedStatus($user, Contrat::$SIGNED_STATUSES['STATUS_SIGNED_ALL'], 0, 'CONTRACT_MODIFY');

        return 1; // or return 1 to replace standard code
    }

    /**
     * Overloading the saturneExtendGetObjectsMetadata function : replacing the parent's function with the one below.
     *
     * @param  array $parameters Hook metadatas (context, etc...).
     * @return int               0 < on error, 0 on success, 1 to replace standard code.
     */
    public function saturneExtendGetObjectsMetadata(array $parameters): int
    {
        // Paths relative to DOL_DOCUMENT_ROOT as installed (custom/dolimeet on a standard install): Saturne < 23.3.0 and older
        // readers prepend DOL_DOCUMENT_ROOT, newer ones use dol_buildpath(). Bare name only outside the main document root
        $moduleDir  = dol_buildpath('/dolimeet', 0);
        $modulePath = strpos($moduleDir, DOL_DOCUMENT_ROOT . '/') === 0 ? substr($moduleDir, strlen(DOL_DOCUMENT_ROOT) + 1) : 'dolimeet';

        $objectsMetadata['dolimeet_trainsess'] = [
            'mainmenu'       => 'dolimeet',
            'leftmenu'       => '',
            'langs'          => 'Trainingsession',
            'langfile'       => 'dolimeet@dolimeet',
            'picto'          => 'fontawesome_fa-people-arrows_fas_#d35968',
            'color'          => '#d35968',
            'class_name'     => 'Trainingsession',
            'post_name'      => 'fk_trainingsession',
            'link_name'      => 'dolimeet_trainsess',
            'tab_type'       => 'trainingsession',
            'table_element'  => 'dolimeet_session',
            'name_field'     => 'ref',
            'hook_name_card' => 'trainingsessioncard',
            'hook_name_list' => 'trainingsessionlist',
            'create_url'     => $modulePath . '/view/session/session_card.php?action=create&object_type=trainingsession',
            'class_path'     => $modulePath . '/class/trainingsession.class.php',
            'lib_path'       => $modulePath . '/lib/dolimeet_trainingsession.lib.php'
        ];
        $this->results = $objectsMetadata;

        return 0; // or return 1 to replace standard code
    }

    /**
     *  Overloading the moreHtmlStatus function : replacing the parent's function with the one below.
     *
     * @param  array        $parameters Hook metadatas (context, etc...).
     * @param  CommonObject $object     Current object.
     * @return int                      0 < on error, 0 on success, 1 to replace standard code.
     */
    public function moreHtmlStatus(array $parameters, CommonObject $object): int
    {
        global $langs, $user;

        if (preg_match('/contractcard|contractcontactcard/', $parameters['context'])) {
            if (!empty($object->array_options['options_trainingsession_type'])) {
                $contactRoles = [
                    'sessiontrainer' => [
                        'source'           => 'both',
                        'notice'           => 'warning',
                        'color'            => '#e9ad4f',
                        'picto'            => 'user-tie',
                        'tradForNotFound'  => 'ObjectNotFound',
                        'tradFound'        => 'TradFoundSessionTrainer',
                        'numberOfContacts' => 0
                    ],
                    'trainee' => [
                        'source'           => 'both',
                        'notice'           => 'warning',
                        'color'            => '#e9ad4f',
                        'picto'            => 'user-graduate',
                        'tradForNotFound'  => 'ObjectNotFound',
                        'tradFound'        => 'TradFoundTrainee',
                        'numberOfContacts' => 0
                    ],
                    'billing' => [
                        'source'           => 'external',
                        'notice'           => 'warning',
                        'color'            => '#e9ad4f',
                        'picto'            => 'file-invoice-dollar',
                        'tradForNotFound'  => 'BillingTypeContactObjectNotFound',
                        'tradFound'        => 'TradFoundBilling',
                        'numberOfContacts' => 0
                    ],
                    'customer' => [
                        'source'           => 'external',
                        'notice'           => 'warning',
                        'color'            => '#e9ad4f',
                        'picto'            => 'building',
                        'tradForNotFound'  => 'CustomerTypeContactObjectNotFound',
                        'tradFound'        => 'TradFoundCustomer',
                        'numberOfContacts' => 0
                    ],
                ];
                foreach ($contactRoles as $contactRole => $contactInfos) {
                    $contacts = [];
                    if ($contactInfos['source'] == 'both') {
                        $internalContacts = $object->liste_contact(-1, 'internal', 0, dol_strtoupper($contactRole));
                        $externalContacts = $object->liste_contact(-1, 'external', 0, dol_strtoupper($contactRole));
                        if ((is_array($internalContacts) && !empty($internalContacts)) || (is_array($externalContacts) && !empty($externalContacts))) {
                            $contacts = array_merge($internalContacts, $externalContacts);
                        }
                    } else {
                        $contacts = $object->liste_contact(-1, $contactInfos['source'], 0, dol_strtoupper($contactRole));
                    }
                    $contactInfos['numberOfContacts'] = is_array($contacts) ? count($contacts) : 0;
                    if ($contactInfos['numberOfContacts'] > 0) {
                        $contactInfos['color'] = '#47e58e';
                    }
                    if (!empty($object->array_options['options_trainingsession_opco_financing']) && $contactRole == 'opco') {
                        $contactInfos['notice'] = 'warning';
                    }
                    $contactsNoticeByRoles[$contactInfos['notice']][$contactRole] = $contactInfos;
                }

                $form = new Form($this->db);

                $moreHtmlStatus = '';
                if (!empty($contactsNoticeByRoles)) {
                    foreach ($contactsNoticeByRoles as $contactNoticeType => $contactRoles) {
                        $moreHtmlStatus .= '<div class="wpeo-notice">';
                        $moreHtmlStatus .= '<div class="notice-content">';
                        $moreHtmlStatus .= '<div class="notice-subtitle">';
                        foreach ($contactRoles as $contactRole => $role) {
                            if ($object->array_options['options_trainingsession_opco_financing'] == 0 && $contactRole == 'opco') {
                                $moreHtmlStatus .= $langs->transnoentities('OpcoInfo', $langs->transnoentities(ucfirst($contactRole))) . '<br>';
                                continue;
                            }
                            $moreHtmlStatus .= '<span class="marginrightonly" style="display: inline-block; position: relative;">';
                            $moreHtmlStatus .= '<span>' . $form->textwithpicto(img_picto('', 'fontawesome_fa-' . $role['picto'] . '_fas_' . $role['color'] . '_2em' ), $langs->transnoentities(($role['numberOfContacts'] > 0 ? $role['tradFound'] : $role['tradForNotFound']), $langs->transnoentities(ucfirst($contactRole)))) . '</span>';
                            $moreHtmlStatus .= '<span class="" style="position: absolute; top: -5px; right: 3px;">' . $role['numberOfContacts'] . '</span>';
                            $moreHtmlStatus .= '</span>';
                        }
                        $moreHtmlStatus .= '</div></div></div>';
                    }
                }

                if (getDolGlobalInt('DOLIMEET_CONTACT_PUBLIC_INTERFACE_ENABLED') > 0) {
                    require_once __DIR__ . '/../lib/dolimeet_function.lib.php';

                    // The link is copied and sent to the customer: it carries its own key, never the session token of the user.
                    // The short one, as the full one ends with a key of 64 characters
                    $publicContactUrl = dolimeet_get_public_contact_short_url($object, $user);
                    if ($publicContactUrl !== '') {
                        $moreHtmlStatus .= '<a href="' . dol_escape_htmltag($publicContactUrl) . '" target="_blank" rel="noopener" class="butAction no-load" title="' . dol_escape_htmltag($publicContactUrl) . '">' . $langs->trans('PublicAddContactLink') . '</a>';
                        $moreHtmlStatus .= showValueWithClipboardCPButton($publicContactUrl, 0, 'none');
                    }
                }

                $this->resprints = $moreHtmlStatus;
            }
        }

        if (strpos($parameters['context'], 'productcard') !== false) {
            $categorieIDs = $object->getCategoriesCommon('product');
            if (is_array($categorieIDs) && !empty($categorieIDs)) {
                $error = 0;
                foreach ($categorieIDs as $categoryID) {
                    if ($categoryID == getDolGlobalInt('DOLIMEET_FORMATION_MAIN_CATEGORY')) {
                        if ($object->duration_value <= 0) {
                            $error++;
                            $this->errors[] = $langs->transnoentities('ErrorDuration');
                        }

                        if (isset($object->array_options['options_syllabus']) && dol_strlen($object->array_options['options_syllabus']) <= 0) {
                            $error++;
                            $this->errors[] = $langs->transnoentities('ErrorSyllabus');
                        }

                        require_once __DIR__ . '/trainingsession.class.php';

                        $trainingSession  = new Trainingsession($this->db);
                        $trainingSessions = $trainingSession->fetchAll('', '', 0, 0, ['customsql' => 't.status >= 0 AND t.model = 1 AND t.fk_element = ' . $object->id]);
                        if (is_array($trainingSessions) && !empty($trainingSessions)) {
                            $durations = 0;
                            foreach ($trainingSessions as $trainingSession) {
                                $durations += $trainingSession->duration;
                                if ($trainingSession->status == 0) {
                                    $error++;
                                    $this->errors[] = $langs->transnoentities('ErrorStatus', $trainingSession->ref);
                                }
                            }

                            if ($durations != (convertDurationtoHour($object->duration_value, $object->duration_unit)) * 3600) {
                                $error++;
                                $this->errors[] = $langs->transnoentities('ErrrorDurationNotMatching');
                            }
                        } else {
                            $error++;
                            $this->errors[] = $langs->transnoentities('ObjectNotFound', $langs->transnoentities(ucfirst($trainingSession->element)));
                        }

                        $moreHtmlStatus  = '<div class="wpeo-notice notice-' . ($error == 0 ? 'success' : 'error') . '">';
                        $moreHtmlStatus .= '<div class="notice-content">';
                        $moreHtmlStatus .= '<div class="notice-title">';
                        if ($error > 0) {
                            foreach ($this->errors as $error) {
                                $moreHtmlStatus .= $error . '<br>';
                            }
                        } else {
                            $moreHtmlStatus .= $langs->transnoentities('ServiceReadyToBeUsed');
                        }
                        $moreHtmlStatus .= '</div></div></div>';
                        $this->resprints = $moreHtmlStatus;

                        break;
                    }
                }
            }
        }

        return 0; // or return 1 to replace standard code.
    }

    /**
     * Overloading the saturneEmailTemplateSettings function : replacing the parent's function with the one below
     *
     * Declares the DoliMeet settings designating an email template, shown by their label in the "Used by" column of
     * the Saturne email templates overview
     *
     * @param  array $parameters Hook metadatas (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function saturneEmailTemplateSettings(array $parameters): int
    {
        global $langs;

        $langs->load('dolimeet@dolimeet');

        $questionnaireUrl = dol_buildpath('/dolimeet/admin/questionnaire.php', 1);

        $this->results = [];

        // The survey is sent and reminded per role, each role names its own template
        foreach (['sessiontrainer', 'trainee', 'customer', 'billing'] as $role) {
            $roleLabel = $langs->transnoentities(ucfirst($role) . 'SatisfactionSurvey');

            $this->results['DOLIMEET_' . dol_strtoupper($role) . '_SATISFACTION_SURVEY_EMAIL_TEMPLATE'] = [
                'label' => $roleLabel . ' · ' . $langs->transnoentities('SatisfactionSurveyEmailTemplate'),
                'url'   => $questionnaireUrl
            ];
            $this->results['DOLIMEET_' . dol_strtoupper($role) . '_SATISFACTION_SURVEY_REMINDER_EMAIL_TEMPLATE'] = [
                'label' => $roleLabel . ' · ' . $langs->transnoentities('SatisfactionSurveyReminderEmailTemplate'),
                'url'   => $questionnaireUrl
            ];
        }

        // Written on activation, used until a template is picked for the role
        $this->results['DOLIMEET_EMAIL_TEMPLATE_SATISFACTION_SURVEY'] = [
            'label' => $langs->transnoentities('SatisfactionSurveyDefaultEmailTemplates'),
            'url'   => $questionnaireUrl
        ];

        // Written on activation, set nowhere in the interface
        $this->results['DOLIMEET_EMAIL_TEMPLATE_COMPLETION_CERTIFICATE_UNIQUE'] = [
            'label' => $langs->transnoentities('SatisfactionSurveySendToContactEmailTemplate'),
            'url'   => ''
        ];

        return 0;
    }

    /**
     * Overloading the completeTabsHead function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadatas (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function completeTabsHead(array $parameters): int
    {
        global $conf, $db;

        if (strpos($parameters['context'], 'main') !== false) {
            $nbSessions = 0;
            require_once __DIR__ . '/session.class.php';
            $session = new Session($db);
            switch ($parameters['object']->element ?? '') {
                case 'ticket':
                    return 0; // Tickets are not natively supported by dolimeet_session
                case 'societe' :
                    $objectElement = 'soc';
                    break;
                case 'contract' :
                    $objectElement = 'contrat';
                    break;
                case 'product' :
                    $objectElement = $parameters['object']->element;
                    $filter        = 't.status >= 0 AND t.model = 1 AND t.element_type = "service" AND t.fk_element = ' . $parameters['object']->id;
                    break;
                default :
                    $objectElement = $parameters['object']->element ?? '';
                    break;
            }
            // Only objects owning a dedicated foreign key on the session table can be linked
            // to a session. For any other object (e.g. digiriskelement) t.fk_<element> does not
            // exist and would raise a SQL error, so skip the count silently.
            if (!isset($filter)) {
                $fkField = 'fk_' . $objectElement;
                if (!array_key_exists($fkField, $session->fields)) {
                    return 0;
                }
                $filter = 't.status >= 0 AND t.' . $fkField . ' = ' . ($parameters['object']->id ?? 0);
            }
            $filter .= GETPOST('object_type') ? " AND t.type = '" . GETPOST('object_type') . "'" : '';
            $sessions = $session->fetchAll('', '', 0, 0, ['customsql' => $filter]);
            if (is_array($sessions) && !empty($sessions)) {
                $nbSessions = count($sessions);
            }
            if ($nbSessions > 0) {
                if (is_array($parameters['head']) && !empty($parameters['head'])) {
                    foreach ($parameters['head'] as $headKey => $tabsHead) {
                        if (is_array($tabsHead) && !empty($tabsHead)) {
                            if (isset($tabsHead[2]) && $tabsHead[2] === 'sessionList') {
                                $pictoPath = dol_buildpath('/dolimeet/img/dolimeet_color.png', 1);
                                $picto     = img_picto('', $pictoPath, '', 1, 0, 0, '', 'pictoModule');
                                $parameters['head'][$headKey][1]  = $conf->browser->layout == 'classic' ? $picto . 'DoliMeet' : $picto;
                                $parameters['head'][$headKey][1] .= '<span class="badge marginleftonlyshort">' . $nbSessions . '</span>';
                            }
                        }
                    }
                }
            }
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Tell whether the list being drawn is the training contract one
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return bool              True on the DoliMeet training contract list
     */
    protected function isTrainingContractList(array $parameters): bool
    {
        return preg_match('/contractlist/', $parameters['context']) && GETPOST('contextpage', 'aZ') == 'trainingcontract';
    }

    /**
     * Indicators the training contract list carries, and the query that fills each of them
     *
     * Every indicator is a correlated subquery on the contract row rather than a query per line: the list
     * stays one query, whatever the number of contracts on the page.
     *
     * @return array Indicators, keyed by the alias they are read back with
     */
    protected function getTrainingContractIndicators(): array
    {
        require_once DOL_DOCUMENT_ROOT . '/compta/facture/class/facture.class.php';

        $sessionTable   = MAIN_DB_PREFIX . 'dolimeet_session';
        $signatureTable = MAIN_DB_PREFIX . 'saturne_object_signature';
        $surveyTable    = MAIN_DB_PREFIX . 'digiquali_survey';
        $linkTable      = MAIN_DB_PREFIX . 'element_element';

        // Signatures of one session role, counted by state: registered, pending, signed
        $sessionSignatures = 'SELECT CONCAT(COALESCE(SUM(sig.status = ' . SaturneSignature::STATUS_REGISTERED . '), 0), \'|\', COALESCE(SUM(sig.status = ' . SaturneSignature::STATUS_PENDING_SIGNATURE . '), 0), \'|\', COALESCE(SUM(sig.status = ' . SaturneSignature::STATUS_SIGNED . '), 0))'
            . ' FROM ' . $signatureTable . ' AS sig'
            . ' INNER JOIN ' . $sessionTable . ' AS ds ON ds.rowid = sig.fk_object AND sig.object_type = ds.type'
            . ' WHERE ds.fk_contrat = c.rowid AND sig.module_name = \'dolimeet\' AND sig.status > 0 AND sig.role = ';

        // Who the agreement names, one column per role it is followed by. A role can be held by a user or
        // by a contact, so both cards are read and whichever answers gives the name
        $contactNames = 'SELECT GROUP_CONCAT(COALESCE(CONCAT(sp.lastname, \' \', sp.firstname), CONCAT(u.lastname, \' \', u.firstname)) SEPARATOR \', \')'
            . ' FROM ' . MAIN_DB_PREFIX . 'element_contact AS ec'
            . ' INNER JOIN ' . MAIN_DB_PREFIX . 'c_type_contact AS tc ON tc.rowid = ec.fk_c_type_contact AND tc.element = \'contrat\' AND tc.code = '
            . ''; // the code is appended per role

        $contactFrom = ' LEFT JOIN ' . MAIN_DB_PREFIX . 'socpeople AS sp ON sp.rowid = ec.fk_socpeople AND tc.source = \'external\''
            . ' LEFT JOIN ' . MAIN_DB_PREFIX . 'user AS u ON u.rowid = ec.fk_socpeople AND tc.source = \'internal\''
            . ' WHERE ec.element_id = c.rowid';

        // An agreement is invoiced through a link Dolibarr writes in either direction, so both are read.
        // The link table drives the lookup on its own index: collecting the invoice ids first and filtering
        // the invoices on that set costs fifteen times more
        $invoiceLink = ' FROM ' . MAIN_DB_PREFIX . 'element_element AS ee';
        $invoiceJoin = ' INNER JOIN ' . MAIN_DB_PREFIX . 'facture AS f ON f.rowid = ee.%s AND f.entity IN (' . getEntity('facture') . ') AND f.fk_statut IN (' . Facture::STATUS_VALIDATED . ', ' . Facture::STATUS_CLOSED . ')';
        $payment     = ' INNER JOIN ' . MAIN_DB_PREFIX . 'paiement_facture AS pf ON pf.fk_facture = ee.%s';
        $straight    = ' WHERE ee.sourcetype = \'contrat\' AND ee.targettype = \'facture\' AND ee.fk_source = c.rowid';
        $reverse     = ' WHERE ee.sourcetype = \'facture\' AND ee.targettype = \'contrat\' AND ee.fk_target = c.rowid';

        $invoicedAmount = '(SELECT COALESCE(SUM(f.total_ttc), 0)' . $invoiceLink . sprintf($invoiceJoin, 'fk_target') . $straight . ')'
            . ' + (SELECT COALESCE(SUM(f.total_ttc), 0)' . $invoiceLink . sprintf($invoiceJoin, 'fk_source') . $reverse . ')';
        $paidAmount = '(SELECT COALESCE(SUM(pf.amount), 0)' . $invoiceLink . sprintf($payment, 'fk_target') . $straight . ')'
            . ' + (SELECT COALESCE(SUM(pf.amount), 0)' . $invoiceLink . sprintf($payment, 'fk_source') . $reverse . ')';

        $indicators = [
            'dolimeet_nb_session' => [
                'label' => 'NbSessions',
                'sql'   => '(SELECT COUNT(*) FROM ' . $sessionTable . ' AS ds WHERE ds.fk_contrat = c.rowid)'
            ],
            'dolimeet_trainee_signatures' => [
                'label' => 'TraineeSignatures',
                'sql'   => '(' . $sessionSignatures . '\'Trainee\')'
            ],
            'dolimeet_trainer_signatures' => [
                'label' => 'TrainerSignatures',
                'sql'   => '(' . $sessionSignatures . '\'SessionTrainer\')'
            ],
            'dolimeet_contact_sessiontrainer' => [
                'label' => 'TrainerContacts',
                'sql'   => '(' . $contactNames . '\'SESSIONTRAINER\'' . $contactFrom . ')'
            ],
            'dolimeet_contact_trainee' => [
                'label' => 'TraineeContacts',
                'sql'   => '(' . $contactNames . '\'TRAINEE\'' . $contactFrom . ')'
            ],
            'dolimeet_contact_billing' => [
                'label' => 'BillingContacts',
                'sql'   => '(' . $contactNames . '\'BILLING\'' . $contactFrom . ')'
            ],
            'dolimeet_contact_customer' => [
                'label' => 'FollowUpContacts',
                'sql'   => '(' . $contactNames . '\'CUSTOMER\'' . $contactFrom . ')'
            ],
            'dolimeet_invoice_total' => [
                'label' => 'ContractInvoicing',
                'sql'   => $invoicedAmount
            ],
            'dolimeet_invoice_paid' => [
                'label' => 'ContractPayment',
                'sql'   => $paidAmount
            ]
        ];

        // A questionnaire is recognised by the sheet it was built on, so only a configured role is followed
        $surveyRoles = ['trainee' => 'TraineeSurvey', 'sessiontrainer' => 'TrainerSurvey', 'billing' => 'BillingSurvey'];
        foreach ($surveyRoles as $surveyRole => $surveyLabel) {
            $sheetID = getDolGlobalInt('DOLIMEET_' . dol_strtoupper($surveyRole) . '_SATISFACTION_SURVEY_SHEET');
            if ($sheetID <= 0) {
                continue;
            }

            $surveyFrom = ' FROM ' . $signatureTable . ' AS sig'
                . ' INNER JOIN ' . $surveyTable . ' AS sv ON sv.rowid = sig.fk_object'
                . ' INNER JOIN ' . $linkTable . ' AS ee ON ee.fk_target = sv.rowid AND ee.targettype = \'digiquali_survey\' AND ee.sourcetype = \'contrat\''
                . ' WHERE ee.fk_source = c.rowid AND sig.module_name = \'digiquali\' AND sig.object_type = \'survey\' AND sig.status > 0 AND sv.fk_sheet = ' . $sheetID;

            $indicators['dolimeet_' . $surveyRole . '_survey_reminder'] = [
                'label' => $surveyLabel . 'Reminder',
                'sql'   => '(SELECT MAX(sig.last_email_sent_date)' . $surveyFrom . ')'
            ];
            $indicators['dolimeet_' . $surveyRole . '_survey_state'] = [
                'label' => $surveyLabel . 'State',
                'sql'   => '(SELECT CONCAT(COALESCE(SUM(sig.status = ' . SaturneSignature::STATUS_SIGNED . '), 0), \'|\', COUNT(*))' . $surveyFrom . ')'
            ];
        }

        return $indicators;
    }

    /**
     * Overloading the printFieldListSelect function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function printFieldListSelect(array $parameters): int
    {
        if (!$this->isTrainingContractList($parameters)) {
            return 0;
        }

        dol_include_once('/saturne/class/saturnesignature.class.php');

        $sql = '';
        foreach ($this->getTrainingContractIndicators() as $indicatorAlias => $indicator) {
            $sql .= ', ' . $indicator['sql'] . ' AS ' . $indicatorAlias;
        }
        $this->resprints = $sql;

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the printFieldListTitle function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function printFieldListTitle(array $parameters): int
    {
        global $langs;

        if (!$this->isTrainingContractList($parameters)) {
            return 0;
        }

        dol_include_once('/saturne/class/saturnesignature.class.php');

        $out = '';
        foreach ($this->getTrainingContractIndicators() as $indicator) {
            $out .= '<th class="liste_titre center">' . $langs->trans($indicator['label']) . '</th>';
        }
        $this->resprints = $out;

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the printFieldListValue function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function printFieldListValue(array $parameters): int
    {
        global $langs;

        if (!$this->isTrainingContractList($parameters)) {
            return 0;
        }

        dol_include_once('/saturne/class/saturnesignature.class.php');

        $obj = $parameters['obj'] ?? null;
        $out = '';
        foreach ($this->getTrainingContractIndicators() as $indicatorAlias => $indicator) {
            $value = $obj->$indicatorAlias ?? null;
            $out  .= '<td class="center nowraponall">' . $this->renderTrainingContractIndicator($indicatorAlias, $value, $obj) . '</td>';
        }
        $this->resprints = $out;

        return 0; // or return 1 to replace standard code
    }

    /**
     * Render one indicator of the training contract list
     *
     * @param  string      $indicatorAlias Alias the indicator was read with
     * @param  string|null $value          Raw value returned by the query
     * @param  object|null $obj            Current row
     * @return string                      Cell content
     */
    protected function renderTrainingContractIndicator(string $indicatorAlias, ?string $value, ?object $obj): string
    {
        global $langs;

        if ($indicatorAlias == 'dolimeet_nb_session') {
            if (empty($value)) {
                return '<span class="opacitymedium">0</span>';
            }
            $sessionListUrl = dol_buildpath('/dolimeet/view/session/session_list.php', 1) . '?object_type=trainingsession&fromtype=contrat&fromid=' . ($obj->rowid ?? 0);

            return '<a href="' . $sessionListUrl . '">' . $value . '</a>';
        }

        if (strpos($indicatorAlias, 'dolimeet_contact_') === 0) {
            return dol_strlen($value) > 0 ? dol_escape_htmltag(dol_trunc($value, 40)) : '<span class="opacitymedium">-</span>';
        }

        if ($indicatorAlias == 'dolimeet_invoice_total') {
            return (float) $value > 0 ? price((float) $value, 0, '', 1, -1, -1, 'auto') : '<span class="opacitymedium">-</span>';
        }

        if ($indicatorAlias == 'dolimeet_invoice_paid') {
            $invoiceTotal = (float) ($obj->dolimeet_invoice_total ?? 0);
            if ($invoiceTotal == 0) {
                return '<span class="opacitymedium">-</span>';
            }
            $badge = (float) $value >= $invoiceTotal ? 'badge-status4' : 'badge-status1';

            return '<span class="badge ' . $badge . '">' . price((float) $value, 0, '', 1, -1, -1, 'auto') . '</span>';
        }

        if (strpos($indicatorAlias, '_survey_reminder') !== false) {
            return dol_strlen($value) > 0 ? dol_print_date($this->db->jdate($value), 'day') : '<span class="opacitymedium">-</span>';
        }

        if (strpos($indicatorAlias, '_survey_state') !== false) {
            [$answered, $total] = array_pad(explode('|', (string) $value), 2, 0);
            if ((int) $total == 0) {
                return '<span class="opacitymedium">-</span>';
            }
            $badge = (int) $answered >= (int) $total ? 'badge-status4' : 'badge-status1';

            return '<span class="badge ' . $badge . '">' . (int) $answered . ' / ' . (int) $total . '</span>';
        }

        // Signature states of a session role, in the order they are announced in the header
        [$registered, $pending, $signed] = array_pad(explode('|', (string) $value), 3, 0);
        if ((int) $registered + (int) $pending + (int) $signed == 0) {
            return '<span class="opacitymedium">-</span>';
        }

        $out  = '<span class="badge badge-status0 classfortooltip" title="' . dol_escape_htmltag($langs->transnoentities('SignatureStateNothing')) . '">' . (int) $registered . '</span> ';
        $out .= '<span class="badge badge-status1 classfortooltip" title="' . dol_escape_htmltag($langs->transnoentities('SignatureStateStarted')) . '">' . (int) $pending . '</span> ';
        $out .= '<span class="badge badge-status4 classfortooltip" title="' . dol_escape_htmltag($langs->transnoentities('SignatureStateSigned')) . '">' . (int) $signed . '</span>';

        return $out;
    }

    /**
     * Overloading the printFieldListFrom function : replacing the parent's function with the one below
     *
     * @param  array       $parameters Hook metadata (context, etc...)
     * @param  object|null $object     Current object
     * @return int                     0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function printFieldListFrom(array $parameters, ?object $object): int
    {
        global $conf;

        if (preg_match('/meetinglist|trainingsessionlist|auditlist/', $parameters['context'])) {
//            $sql = ' LEFT JOIN ' . $this->db->prefix() . 'element_element AS ee ON (t.rowid = ee.fk_target AND ee.targettype = "' . $object->module . '_' . $object->element . '")';
//            $this->resprints = $sql;

//            if (dol_strlen($fromType) > 0 && !in_array($fromType, $linkedObjectsArray) && !in_array($fromType, $signatoryObjectsArray) && $fromType != 'product') {
//                $sql .= ' LEFT JOIN ' . MAIN_DB_PREFIX . 'element_element as e on (e.fk_source = ' . $fromID . ' AND e.sourcetype="' . $fromType . '" AND e.targettype = "saturne_' . $objectType . '")';
//            }

            //            if (!$user->rights->dolimeet->$objectType->read && $user->rights->dolimeet->assignedtome->$objectType) {
//                if (!empty($user->contact_id)) {
//                    $sql .= ' LEFT JOIN ' . MAIN_DB_PREFIX . 'saturne_object_signature as search_assignedtome on ((search_assignedtome.element_id = ' . $user->contact_id . ' AND search_assignedtome.element_type="socpeople") OR (search_assignedtome.element_id = ' . $user->id . ' AND search_assignedtome.element_type="user") AND search_assignedtome.status > 0)';
//                } else {
//                    $sql .= ' LEFT JOIN ' . MAIN_DB_PREFIX . 'saturne_object_signature as search_assignedtome on (search_assignedtome.element_id = ' . $user->id . ' AND search_assignedtome.element_type="user" AND search_assignedtome.status > 0)';
//                }
//            }

            if (!empty($conf->cache['signatoriesInDictionary'])) {
                $signatoriesInDictionary = $conf->cache['signatoriesInDictionary'];
                $sql = '';
                foreach ($signatoriesInDictionary as $role) {
                    if (!empty($parameters['search'][$role->ref])) {
                        $sql = "
                        LEFT JOIN " . $this->db->prefix() . "saturne_object_signature as sos
                            ON sos.fk_object = t.rowid
                            AND sos.status > 0
                            AND sos.module_name = 'dolimeet'
                            AND (sos.element_type = 'user' OR sos.element_type = 'socpeople')";
                    }
                }
                $this->resprints = $sql;
            }
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the printFieldListWhere function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function printFieldListSearch(array $parameters): int
    {
        global $conf;

        if (preg_match('/meetinglist|trainingsessionlist|auditlist/', $parameters['context'])) {
            if (!empty($conf->cache['signatoriesInDictionary'])) {
                $signatoriesInDictionary = $conf->cache['signatoriesInDictionary'];
                $signatoriesRoles        = array_column(array_map(fn($obj) => (array) $obj, $signatoriesInDictionary), 'ref');
                if (!in_array($parameters['key'], $signatoriesRoles)) {
                    return 0;
                }

                $sql = '';
                if ((int) $parameters['val'] > 0) {
                    $sql = ' AND sos.role = "' . $parameters['key'] . '" AND sos.element_id = ' . $parameters['val'];
                }
                $this->resprints = $sql;
                $conf->global->MAIN_DISABLE_FULL_SCANLIST = 1;
                return 1; // or return 1 to replace standard code
            }
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the printFieldListWhere function : replacing the parent's function with the one below
     *
     * @param  array       $parameters Hook metadata (context, etc...)
     * @param  object|null $object     Current object
     * @return int                     0 < on error, 0 on success, 1 to replace standard code
     */
    public function printFieldListWhere(array $parameters, ?object $object): int
    {
        if (preg_match('/meetinglist|trainingsessionlist|auditlist/', $parameters['context'])) {
            if (!empty($object) && $object instanceof Session && $object->element != 'session') {
                $sql = " AND t.type = '" . $object->element . "'";
                $this->resprints = $sql;
            }
        }

        if (preg_match('/trainingsessionlist/', $parameters['context'])) {
            if (!empty($object) && $object instanceof Session && $object->element != 'session' && GETPOST('fromtype') == 'product' && GETPOSTINT('fromid') > 0) {
                $sql = " AND t.fk_element = " . GETPOSTINT('fromid') . " AND t.element_type = 'service'";
                $this->resprints = $sql;
            }
        }

        // The DoliMeet menu opens the core contract list on the training contracts only: a contract
        // becomes one as soon as it carries a training type. The value is a dictionary rowid held in a
        // varchar column, so it is compared as the string it is stored as
        if (preg_match('/contractlist/', $parameters['context']) && GETPOST('contextpage', 'aZ') == 'trainingcontract') {
            $this->resprints = " AND ef.trainingsession_type IS NOT NULL AND ef.trainingsession_type NOT IN ('', '0')";
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the saturneSetVarsFromFetchObj function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @param  object $object    Current object
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function saturneSetVarsFromFetchObj(array $parameters, object $object): int
    {
        global $conf;

        if (preg_match('/meetinglist|trainingsessionlist|auditlist/', $parameters['context'])) {
            // Load Saturne libraries
            dol_include_once('/saturne/class/saturnesignature.class.php');

            $signatory = new SaturneSignature($this->db, 'dolimeet', $object->element);

            $filter      = ['customsql' => 'fk_object = ' . $object->id . ' AND status > 0 AND object_type = "' . $object->element . '"'];
            $signatories = $signatory->fetchAll('', 'role', 0, 0, $filter);

            $conf->cache['signatories'] = $signatories;
            $conf->cache['contact']     = [];
            $conf->cache['user']        = [];
            $conf->cache['thirdparty']  = [];
            if (is_array($signatories) && !empty($signatories)) {
                foreach ($signatories as $signatory) {
                    // fetch user or contact depending on the element type of the signatory
                    $userTmp    = new User($this->db);
                    $contact    = new Contact($this->db);
                    $thirdparty = new Societe($this->db);
                    if ($signatory->element_type == 'user') {
                        $userTmp->fetch($signatory->element_id);
                        // fetch contact if user has one linked
                        if ($userTmp->contact_id > 0) {
                            $contact->fetch($userTmp->contact_id);
                        }
                        $conf->cache['user'][$signatory->role][$signatory->id] = $userTmp;
                    } elseif ($signatory->element_type == 'socpeople') {
                        $contact->fetch($signatory->element_id);
                    }
                    if (!empty($contact->fk_soc)) {
                        $thirdparty->fetch($contact->fk_soc);
                        $conf->cache['contact'][$signatory->role][$signatory->id] = $contact;
                        $conf->cache['thirdparty'][$signatory->id]                = $thirdparty;
                    }
                }
            }
        }

        if (strpos($parameters['context'], 'sessionlist') !== false) {
            switch ($object->type) {
                case 'meeting':
                    $object->picto  = 'fontawesome_fa-comments_fas_#d35968';
                    break;
                case 'trainingsession':
                    $object->picto  = 'fontawesome_fa-people-arrows_fas_#d35968';
                    break;
                case 'audit':
                    $object->picto  = 'fontawesome_fa-tasks_fas_#d35968';
                    break;
                default :
                    $object->picto  = 'dolimeet_color@dolimeet';
                    break;
            }
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the saturnePrintFieldListLoopObject function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @param  object $object    Current object
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function saturnePrintFieldListLoopObject(array $parameters, object $object): int
    {
        global $conf;

        if (preg_match('/meetinglist|trainingsessionlist|auditlist/', $parameters['context'])) {
            $out       = [];
            $key       = $parameters['key'];
            $out[$key] = '';

            $signatoriesInDictionary = $conf->cache['signatoriesInDictionary'] ?? [];
            $isSignatoryColumn       = false;

            foreach ($signatoriesInDictionary as $signatoryInDictionary) {
                if ($signatoryInDictionary->ref === $key) {
                    $isSignatoryColumn = true;
                    break;
                }
            }

            if (!$isSignatoryColumn && $key !== 'society_attendants') {
                return 0;
            }

            if ($isSignatoryColumn) {
                $signatories = $conf->cache['signatories'] ?? [];
                $users       = $conf->cache['user'] ?? [];
                $contacts    = $conf->cache['contact'] ?? [];

                foreach ($signatoriesInDictionary as $signatoryInDictionary) {
                    if ($signatoryInDictionary->ref !== $key) {
                        continue;
                    }

                    foreach ($signatories as $signatory) {
                        if ($signatory->role != $signatoryInDictionary->ref) {
                            continue;
                        }

                        $role    = $signatory->role;
                        $user    = $users[$role][$signatory->id] ?? null;
                        $contact = $contacts[$role][$signatory->id] ?? null;

                        if (!$user instanceof User && !$contact instanceof Contact) {
                            continue;
                        }

                        if ($user instanceof User) {
                            $out[$key] .= $user->getNomUrl(1, '', 0, 0, 24, 1);
                        }
                        if ($contact instanceof Contact) {
                            $out[$key] .= $contact->getNomUrl(1);
                        }

                        switch ((int) $signatory->attendance) {
                            case 1:
                                $cssButton = '#0d8aff';
                                $userIcon = 'fa-user-clock';
                                break;
                            case 2:
                                $cssButton = '#e05353';
                                $userIcon = 'fa-user-slash';
                                break;
                            default:
                                $cssButton = '#47e58e';
                                $userIcon = 'fa-user';
                        }

                        $out[$key] .= ' ' . $signatory->getLibStatut(3);
                        $out[$key] .= ' <i class="fas ' . $userIcon . '" style="color: ' . $cssButton . '"></i><br>';
                    }

                    break;
                }
            }

            if ($key === 'society_attendants') {
                $thirdParties = $conf->cache['thirdparty'] ?? [];
                $alreadyAdded = [];

                foreach ($thirdParties as $thirdParty) {
                    if (empty($thirdParty->id) || isset($alreadyAdded[$thirdParty->id])) {
                        continue;
                    }

                    $out[$key] .= $thirdParty->getNomUrl(1) . '<br>';
                    $alreadyAdded[$thirdParty->id] = true;
                }
            }

            $this->results = $out;
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the saturneIndex function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return void
     */
    public function saturneIndex(array $parameters)
    {
        global $conf, $langs, $moduleName;

        if (strpos($parameters['context'], 'dolimeetindex') !== false) {
            // Settings the module needs, one item per setting of the configuration pages (the four time slots are one),
            // with the page to fill it in and its constants (integer: a row ID, chaine: a text)
            $requiredSettings = [
                'TrainingContract'                    => ['setup', ['DOLIMEET_SERVICE_TRAINING_CONTRACT' => 'integer']],
                'WelcomeBooklet'                      => ['setup', ['DOLIMEET_SERVICE_WELCOME_BOOKLET' => 'integer']],
                'RulesOfProcedure'                    => ['setup', ['DOLIMEET_SERVICE_RULES_OF_PROCEDURE' => 'integer']],
                'FormationServiceMainCategory'        => ['setup', ['DOLIMEET_FORMATION_MAIN_CATEGORY' => 'integer']],
                'FormationVariousServiceMainCategory' => ['setup', ['DOLIMEET_FORMATION_VARIOUS_MAIN_CATEGORY' => 'integer']],
                'TrainingSessionTemplates'            => ['setup', ['DOLIMEET_TRAININGSESSION_TEMPLATES_PROJECT' => 'integer']],
                'TrainingSessionTimeSlots'            => ['setup', [
                    'DOLIMEET_TRAININGSESSION_MORNING_START_HOUR'   => 'chaine',
                    'DOLIMEET_TRAININGSESSION_MORNING_END_HOUR'     => 'chaine',
                    'DOLIMEET_TRAININGSESSION_AFTERNOON_START_HOUR' => 'chaine',
                    'DOLIMEET_TRAININGSESSION_AFTERNOON_END_HOUR'   => 'chaine'
                ]],
                'TrainingSessionLocation'             => ['setup', ['DOLIMEET_TRAININGSESSION_LOCATION' => 'chaine']],
                'PublicInterfaceUser'                 => ['publicinterface', ['DOLIMEET_DEFAULT_PUBLIC_INTERFACE_USER' => 'integer']]
            ];
            $settingsPages = [
                'setup'           => ['url' => 'admin/setup.php', 'label' => 'MissingSettingConfig'],
                'publicinterface' => ['url' => '../saturne/admin/publicinterface.php?module_name=' . $moduleName, 'label' => 'MissingPublicInterfaceConfig']
            ];

            // Missing settings, by page
            $missingSettings = [];
            foreach ($requiredSettings as $settingLabel => [$settingPage, $settingConstants]) {
                foreach ($settingConstants as $constName => $constType) {
                    $constValue = dolibarr_get_const($this->db, $constName, $conf->entity);
                    if ($constType == 'integer' ? (int) $constValue <= 0 : dol_strlen($constValue) <= 0) {
                        $missingSettings[$settingPage][] = $langs->transnoentities($settingLabel);
                        break;
                    }
                }
            }
            $error = array_sum(array_map('count', $missingSettings));

            if ($error > 0) {
                // How far the configuration is (#781): settings done out of the total, then what is missing on each page
                $nbSettings     = count($requiredSettings);
                $nbDoneSettings = $nbSettings - $error;
                $donePercent    = (int) round($nbDoneSettings * 100 / $nbSettings);

                $out  = '<div class="wpeo-notice notice-error">';
                $out .= '<div class="notice-content">';
                $out .= '<div class="notice-title"><strong>' . $langs->trans('MissingConfigData') . '</strong></div>';
                $out .= '<div class="notice-subtitle"><strong>' . $langs->trans('HowToSetupMissingConfigData') . '</strong><br>';
                $out .= '<div class="dolimeet-config-progress" title="' . $donePercent . ' %">' . $langs->trans('ConfigurationProgress', $nbDoneSettings, $nbSettings);
                $out .= '<div style="max-width: 320px; height: 8px; margin: 4px 0 8px; border-radius: 4px; background: rgba(0, 0, 0, 0.1);">';
                $out .= '<div style="width: ' . $donePercent . '%; height: 100%; border-radius: 4px; background: #2a9d4b;"></div>';
                $out .= '</div></div>';
                foreach ($missingSettings as $settingPage => $settingLabels) {
                    $out .= '<a href="' . $settingsPages[$settingPage]['url'] . '">' . $langs->trans($settingsPages[$settingPage]['label']) . '</a>';
                    $out .= ' : ' . dol_escape_htmltag(implode(', ', $settingLabels)) . '<br>';
                }
                $out .= '<div class="notice-subtitle"><em>' . $langs->trans('InitializationWarningConfig') . '</em></div>';
                $out .= '</div>';
                $out .= '</div>';
                $out .= '</div>';

                $this->resprints = $out;
            }
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     *  Overloading the saturneBannerTab function : replacing the parent's function with the one below
     *
     * @param  array        $parameters Hook metadatas (context, etc...)
     * @param  CommonObject $object     Current object
     * @return int                      0 < on error, 0 on success, 1 to replace standard code
     */
    public function saturneBannerTab(array $parameters, CommonObject $object): int
    {
        global $db, $langs;

        // Do something only for the current context
        if (preg_match('/sessioncard|saturneglobal/', $parameters['context'])) {
            if (isModEnabled('contrat') && property_exists($object, 'fk_contrat')) {
                require_once DOL_DOCUMENT_ROOT . '/contrat/class/contrat.class.php';

                $objectsMetadataContract = saturne_get_objects_metadata('contract');

                $moreParams['bannerElement'] = $objectsMetadataContract['link_name'];
                $moreParams['possibleKeys']  = ['fk_contrat'];
                $moreParams['className']     = $objectsMetadataContract['class_name'];
                $moreParams['title']         = $objectsMetadataContract['langs'];
                $moreParams['picto']         = $objectsMetadataContract['picto'];
                $this->results = ['', $moreParams];
            }
        }
        return 0; // or return 1 to replace standard code
    }

    /**
     *  Overloading the saturneAttendantsBackToCard function : replacing the parent's function with the one below.
     *
     * @param  array        $parameters Hook metadatas (context, etc...).
     * @param  CommonObject $object     Current object.
     * @return int                      0 < on error, 0 on success, 1 to replace standard code.
     */
    public function saturneAttendantsBackToCard(array $parameters, CommonObject $object): int
    {
        global $moduleNameLowerCase;

        // Do something only for the current context.
        if (preg_match('/meetingsignature|trainingsessionsignature|auditsignature/', $parameters['context'])) {
            $this->resprints = dol_buildpath('/' . $moduleNameLowerCase . '/view/session/session_card.php', 1) . '?id=' . $object->id . '&object_type=' . $object->element;
            return 1;
        }

        return 0; // or return 1 to replace standard code.
    }

    /**
     * Overloading the saturneAdminDocumentData function : replacing the parent's function with the one below.
     *
     * @param  array $parameters Hook metadatas (context, etc...).
     * @return int               0 < on error, 0 on success, 1 to replace standard code.
     */
    public function saturneAdminDocumentData(array $parameters): int
    {
        // Do something only for the current context.
        if ($parameters['currentcontext'] == 'dolimeetadmindocuments') {
            $types = [
                'AttendanceSheetDocument' => [
                    'documentType' => 'attendancesheetdocument',
                    'picto'        => 'fontawesome_fa-people-arrows_fas_#d35968'
                ],
                'CompletionCertificateDocument' => [
                    'documentType' => 'completioncertificatedocument',
                    'picto'        => 'fontawesome_fa-people-arrows_fas_#d35968'
                ]
            ];
            $this->results = $types;
        }

        return 0; // or return 1 to replace standard code.
    }

    /**
     * Overloading the saturneAdminObjectConst function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function saturneAdminObjectConst(array $parameters): int
    {
        if ($parameters['currentcontext'] == 'dolimeetadmindocuments') {
            $constArray['dolimeet'] = [
                'attendancesheetdocument' => [
                    'name'        => 'DisplayAttendanceAbsentInSignature',
                    'description' => 'DisplayAttendanceAbsentInSignatureDescription',
                    'code'        => 'DOLIMEET_ATTENDANCESHEETDOCUMENT_DISPLAY_ATTENDANCE_ABSENT_IN_SIGNATURE'
                ]
            ];
            $this->results = $constArray;
            return 1;
        }

        if ($parameters['currentcontext'] == 'dolimeetpublicinterfaceadmin') {
            $constArray['dolimeet'] = [
                'ContactPublicInterfaceEnabled' => [
                    'name'        => 'ContactPublicInterfaceEnabled',
                    'description' => 'ContactPublicInterfaceEnabledDescription',
                    'code'        => 'DOLIMEET_CONTACT_PUBLIC_INTERFACE_ENABLED'
                ]
            ];
            $this->results = $constArray;
            return 1;
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the saturneBuildDoc function : replacing the parent's function with the one below
     *
     * @param  array        $parameters Hook metadatas (context, etc...)
     * @param  CommonObject $object     Current object
     * @param  string|null  $action     Current action
     * @return int                      0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function saturneBuildDoc(array $parameters, CommonObject $object, ?string $action): int
    {
        global $conf, $langs;

        // Do something only for the current context
        if (strpos($parameters['context'], 'trainingsessioncard') !== false) {
            if (preg_match('/completioncertificate/', (!empty($parameters['models']) ? $parameters['models'][1] : $parameters['model']))) {
                $signatory = new SaturneSignature($this->db, 'dolimeet', $object->element);
                $document  = new SessionDocument($this->db, $object->element . 'document');

                $signatoriesArray = $signatory->fetchSignatories($object->id, $object->type);
                if (is_array($signatoriesArray) && !empty($signatoriesArray)) {
                    foreach ($signatoriesArray as $objectSignatory) {
                        if ($objectSignatory->role == 'Trainee' && $objectSignatory->attendance != $objectSignatory::ATTENDANCE_ABSENT) {
                            $parameters['moreparams']['attendant'] = $objectSignatory;
                            $result = $document->generateDocument((!empty($parameters['models']) ? $parameters['models'][1] : $parameters['model']), $parameters['outputlangs'], $parameters['hidedetails'], $parameters['hidedesc'], $parameters['hideref'], $parameters['moreparams']);
                            if ($result <= 0) {
                                setEventMessages($document->error, $document->errors, 'errors');
                                $action = '';
                            }
                        }
                    }
                    $documentType = explode('_odt', (!empty($parameters['models']) ? $parameters['models'][1] : $parameters['model']));
                    if ($document->element != $documentType[0]) {
                        $document->element = $documentType[0];
                    }
                    setEventMessages($langs->trans('FileGenerated') . ' - ' . '<a href=' . DOL_URL_ROOT . '/document.php?modulepart=dolimeet&file=' . urlencode($document->element . '/' . $object->ref . '/' . $document->last_main_doc) . '&entity=' . $conf->entity . '"' . '>' . $document->last_main_doc, []);
                    $urlToRedirect = $_SERVER['REQUEST_URI'];
                    $urlToRedirect = preg_replace('/#builddoc$/', '', $urlToRedirect);
                    $urlToRedirect = preg_replace('/action=builddoc&?/', '', $urlToRedirect); // To avoid infinite loop
                    if (!GETPOST('forcebuilddoc')){
                        header('Location: ' . $urlToRedirect . '#builddoc');
                        exit;
                    }
                }
            }
        } else if (strpos($parameters['context'], 'contractcard') !== false) {
            if (strpos((!empty($parameters['models']) ? $parameters['models'][1] : $parameters['model']), 'completioncertificate') !== false) {
                require_once __DIR__ . '/session.class.php';

                $session = new Session($this->db);

                foreach (['internal', 'external'] as $source) {
                    $contactList[$source] = $object->liste_contact(-1, $source, 0, 'TRAINEE');
                }

                $sessions = $session->fetchAll('', '', 0, 0, ['customsql' => 't.fk_contrat = ' . $object->id . ' AND t.status >= 1']);
                if (is_array($sessions) && !empty($sessions)) {
                    $signatory = new SaturneSignature($this->db, 'dolimeet', $object->element);

                    $durations  = 0;
                    $nbSessions = count($sessions);
                    $contactIds = [];
                    foreach ($sessions as $session) {
                        $absentSignatories = $signatory->fetchSignatories($session->id, 'trainingsession', 't.role = "Trainee"' . ' AND t.attendance = ' . SaturneSignature::ATTENDANCE_ABSENT);
                        if (is_array($absentSignatories) && !empty($absentSignatories)) {
                            foreach ($absentSignatories as $signatory) {
                                $type       = ($signatory->element_type == 'user' ? 'internal' : 'external');
                                $contactIds = array_column($contactList[$type], 'id');
                                if (in_array($signatory->element_id, $contactIds)) {
                                    $absentTrainees[$signatory->element_id]['lastname']  = $signatory->lastname;
                                    $absentTrainees[$signatory->element_id]['firstname'] = $signatory->firstname;
                                    $absentTrainees[$signatory->element_id]['type']      = $type;
                                    $absentTrainees[$signatory->element_id]['nbAbsence']++;
                                }
                            }
                        }
                        $durations += $session->duration;
                    }

                    if (!empty($absentTrainees)) {
                        foreach ($absentTrainees as $absentId => $absentTrainee) {
                            if (($absentTrainee['nbAbsence'] / $nbSessions * 100) > getDolGlobalInt('DOLIMEET_TRAININGSESSION_ABSENCE_RATE')) {
                                $key = array_search($absentId, $contactIds);
                                unset($contactList[$absentTrainee['type']][$key]);
                                setEventMessages($langs->trans('NoCertificateBecauseAbsent', $absentTrainee['lastname'], $absentTrainee['firstname']), [], 'warnings');
                            }
                        }
                    }

                    if (!empty($contactList)) {
                        require_once __DIR__ . '/../lib/dolimeet_function.lib.php';
                        require_once __DIR__ . '/../lib/dolimeet_trainingsession.lib.php';
                        $document                              = new CompletioncertificateDocument($this->db);
                        $parameters['moreparams']['attendant'] = new stdClass();

                        $parameters['moreparams']['object']                 = $object;
                        $parameters['moreparams']['object']->element        = 'trainingsession';
                        $parameters['moreparams']['object']->formationLabel = get_formation_label($object);
                        $parameters['moreparams']['object']->fk_contrat     = $object->id;
                        $parameters['moreparams']['object']->date_start     = current($sessions)->date_start;
                        $parameters['moreparams']['object']->date_end       = end($sessions)->date_end;
                        $parameters['moreparams']['object']->duration       = $durations;
                        foreach ($contactList as $contactType) {
                            foreach($contactType as $contact) {
                                $parameters['moreparams']['attendant']->firstname    = $contact['firstname'];
                                $parameters['moreparams']['attendant']->lastname     = $contact['lastname'];
                                $parameters['moreparams']['attendant']->element_type = ($contact['source'] == 'external' ? 'socpeople' : 'user');
                                $parameters['moreparams']['attendant']->element_id   = $contact['id'];
                                $parameters['moreparams']['attendant']->socid        = $contact['socid'];

                                $document->element = 'trainingsessiondocument';

                                $result = $document->generateDocument((!empty($parameters['models']) ? $parameters['models'][1] : $parameters['model']), $parameters['outputlangs'], $parameters['hidedetails'], $parameters['hidedesc'], $parameters['hideref'], $parameters['moreparams']);
                                // Need to reset $document->error because commonGenerateDocument call unwanted function dol_delete_preview
                                if ($document->error == 'ErrorObjectNoSupportedByFunction') {
                                    $document->error = '';
                                }
                                if ($result <= 0) {
                                    setEventMessages($document->error, $document->errors, 'errors');
                                }

                                $documentType = explode('_odt', (!empty($parameters['models']) ? $parameters['models'][1] : $parameters['model']));
                                if ($document->element != $documentType[0]) {
                                    $document->element = $documentType[0];
                                }

                                setEventMessages($langs->trans('FileGenerated') . ' - ' . '<a href=' . DOL_URL_ROOT . '/document.php?modulepart=dolimeet&file=' . urlencode($document->element . '/' . $object->ref . '/' . $document->last_main_doc) . '&entity=' . $conf->entity . '"' . '>' . $document->last_main_doc, []);
                            }
                        }

                        $urlToRedirect = $_SERVER['REQUEST_URI'];
                        $urlToRedirect = preg_replace('/#builddoc$/', '', $urlToRedirect);
                        $urlToRedirect = preg_replace('/action=builddoc&?/', '', $urlToRedirect); // To avoid infinite loop
                        if (!GETPOST('forcebuilddoc')){
                            header('Location: ' . $urlToRedirect . '#builddoc');
                            exit;
                        }
                    }
                }
            }
        }

        return 0; // or return 1 to replace standard code.
    }

    /**
     * Grant societe.contact.creer to the public interface user so it can create contacts
     * from public/contact/add_contact.php. Idempotent — User::addrights is a no-op when the
     * permission is already present.
     *
     * @param int $userId User to grant the right to.
     */
    private function ensurePublicInterfaceUserHasContactCreerRight(int $userId): void
    {
        global $conf;

        if ($userId <= 0) {
            return;
        }

        $sql  = 'SELECT id FROM ' . MAIN_DB_PREFIX . 'rights_def';
        $sql .= " WHERE module = 'societe' AND perms = 'contact' AND subperms = 'creer'";
        $sql .= ' AND entity = ' . ((int) $conf->entity);

        $resql = $this->db->query($sql);
        if (!$resql) {
            return;
        }

        $row = $this->db->fetch_object($resql);
        if (!$row) {
            return;
        }

        require_once DOL_DOCUMENT_ROOT . '/user/class/user.class.php';

        $publicUser = new User($this->db);
        if ($publicUser->fetch($userId) <= 0) {
            return;
        }

        $publicUser->addrights((int) $row->id);
    }
}
