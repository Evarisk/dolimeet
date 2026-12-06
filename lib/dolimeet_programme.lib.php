<?php
/* Copyright (C) 2026 EVARISK <technique@evarisk.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    lib/dolimeet_programme.lib.php
 * \ingroup dolimeet
 * \brief   Training programme (Qualiopi) : formation service typology schema (#38736 / schemas) and data read by the PDF model (#1071)
 */

const DOLIMEET_PROGRAMME_SCHEMA_UUID = 'e0d1a0714f6f4b9c8a2e1071d0110001';

/**
 * Fallback extrafield definitions when the generic Schemas module is not enabled
 *
 * @return array<string, array<string, mixed>>
 */
function dolimeet_programme_extrafields(): array
{
    $html = ['type' => 'html', 'elementtype' => ['product'], 'alwayseditable' => 1, 'list' => 4];
    $text = ['type' => 'varchar', 'length' => 255, 'elementtype' => ['product'], 'alwayseditable' => 1, 'list' => 4];
    $int  = ['type' => 'int', 'length' => 10, 'elementtype' => ['product'], 'alwayseditable' => 1, 'list' => 4];

    $fields = [
        'prog_subtitle'               => ['Label' => 'ProgSubtitle'] + $text,
        'prog_highlight'              => ['Label' => 'ProgHighlight'] + $text,
        'prog_action_type'            => ['Label' => 'ProgActionType', 'type' => 'sellist', 'elementtype' => ['product'], 'alwayseditable' => 1, 'list' => 4, 'params' => ['c_trainingsession_type:label:rowid::(active:=:1)' => null]],
        'prog_modality'               => ['Label' => 'ProgModality'] + $text,
        'prog_rncp_code'              => ['Label' => 'ProgRncpCode'] + $text,
        'prog_location'               => ['Label' => 'ProgLocation'] + $text,
        'prog_location_detail'        => ['Label' => 'ProgLocationDetail'] + $text,
        'prog_access_delay'           => ['Label' => 'ProgAccessDelay'] + $text,
        'prog_access_delay_detail'    => ['Label' => 'ProgAccessDelayDetail'] + $text,
        'prog_min_trainees'           => ['Label' => 'ProgMinTrainees'] + $int,
        'prog_max_trainees'           => ['Label' => 'ProgMaxTrainees'] + $int,
        'prog_price_detail'           => ['Label' => 'ProgPriceDetail'] + $text,
        'prog_objective'              => ['Label' => 'ProgObjective'] + $html,
        'prog_operational_objectives' => ['Label' => 'ProgOperationalObjectives', 'help' => 'ProgOperationalObjectivesHelp'] + $html,
        'prog_target_audience'        => ['Label' => 'ProgTargetAudience'] + $html,
        'prog_prerequisites'          => ['Label' => 'ProgPrerequisites'] + $html,
        'prog_positioning'            => ['Label' => 'ProgPositioning'] + $html,
        'prog_registration'           => ['Label' => 'ProgRegistration'] + $html,
        'prog_funding'                => ['Label' => 'ProgFunding'] + $html,
        'prog_methods'                => ['Label' => 'ProgMethods'] + $html,
        'prog_evaluation'             => ['Label' => 'ProgEvaluation'] + $html,
        'prog_validation_threshold'   => ['Label' => 'ProgValidationThreshold', 'help' => 'ProgValidationThresholdHelp'] + $int,
        'prog_accessibility'          => ['Label' => 'ProgAccessibility'] + $html,
        'prog_trainer'                => ['Label' => 'ProgTrainer'] + $html,
        'prog_version'                => ['Label' => 'ProgVersion'] + $text,
    ];

    $position = 43630470;
    foreach ($fields as $key => $field) {
        $fields[$key]['position'] = $position++;
    }

    return $fields;
}

/**
 * Whether the generic Schemas (typologies) module is active and usable
 *
 * @return bool
 */
function dolimeet_programme_has_schemas_module(): bool
{
    if (!isModEnabled('schemas')) {
        return false;
    }

    return dol_include_once('/schemas/class/schema.class.php')
        && dol_include_once('/schemas/class/schemavalue.class.php')
        && dol_include_once('/schemas/class/schemacatalog.class.php');
}

/**
 * Ensure the "Service de formation (Qualiopi)" schema is registered in llx_schemas / llx_extrafields_schemas
 * (or fallback to product extrafields if Schemas is disabled) and register the PDF model in llx_document_model
 *
 * @param  bool $updateExisting Refresh schema fields when already imported
 * @return int                  Schema rowid (>0) if using Schemas, 0 if fallback mode, <0 on error
 * @throws Exception
 */
function dolimeet_programme_install_schema(bool $updateExisting = false): int
{
    global $conf, $db, $user;

    // Register the product PDF model idempotently
    require_once DOL_DOCUMENT_ROOT . '/core/lib/admin.lib.php';
    $sqlCheck = 'SELECT rowid FROM ' . MAIN_DB_PREFIX . "document_model WHERE nom = 'programme_formation' AND type = 'product' AND entity = " . ((int) $conf->entity);
    $resCheck = $db->query($sqlCheck);
    if (!$resCheck || $db->num_rows($resCheck) === 0) {
        addDocumentModel('programme_formation', 'product', 'ProgrammeFormationPDF');
    }

    if (dolimeet_programme_has_schemas_module() && is_object($user) && $user->id > 0) {
        $jsonPath = __DIR__ . '/../core/schemas/service_formation_qualiopi.json';
        if (is_readable($jsonPath)) {
            $decoded = json_decode((string) file_get_contents($jsonPath), true);
            if (is_array($decoded)) {
                $catalog  = new SchemaCatalog($db);
                $schemaId = $catalog->importFromJson($decoded, $user, $updateExisting);
                if ($schemaId > 0) {
                    return $schemaId;
                }
            }
        }
    }

    // Fallback: only materialize in llx_product_extrafields when Schemas module is disabled
    if (!isModEnabled('schemas')) {
        dol_include_once('/saturne/lib/saturne_functions.lib.php');
        saturne_manage_extrafields(dolimeet_programme_extrafields(), ['entity' => 0, 'langfile' => 'dolimeet@dolimeet', 'enabled' => "isModEnabled('dolimeet')"]);
    }

    return 0;
}

/**
 * Backward-compatible alias kept for callers expecting the previous helper name
 *
 * @return void
 * @throws Exception
 */
function dolimeet_programme_install_extrafields(): void
{
    dolimeet_programme_install_schema(true);
}

/**
 * Fetch the Schema record corresponding to the Formation Service typology
 *
 * @return Schema|null
 */
function dolimeet_programme_get_schema()
{
    global $db, $user;

    if (!dolimeet_programme_has_schemas_module()) {
        return null;
    }

    $schema = new Schema($db);
    if ($schema->fetchByUuid(DOLIMEET_PROGRAMME_SCHEMA_UUID) > 0) {
        return $schema;
    }

    if (is_object($user) && $user->id > 0) {
        $id = dolimeet_programme_install_schema(false);
        if ($id > 0 && $schema->fetch($id) > 0) {
            return $schema;
        }
    }

    return null;
}

/**
 * Ensure a formation service is linked to the Formation Service typology schema in llx_element_element
 *
 * @param  Product $product Service object
 * @return int              Schema rowid (>0) if linked, 0 if Schemas disabled/not a service, <0 on error
 */
function dolimeet_programme_ensure_service_linked(Product $product): int
{
    if ((int) $product->type !== Product::TYPE_SERVICE || empty($product->id)) {
        return 0;
    }

    $schema = dolimeet_programme_get_schema();
    if ($schema === null) {
        return 0;
    }

    if ($schema->linkToObject('product', (int) $product->id) < 0) {
        return -1;
    }

    return (int) $schema->id;
}

/**
 * Link and prefill all existing formation services (tagged with DOLIMEET_FORMATION_MAIN_CATEGORY or ref FOR_*)
 *
 * @return int Number of services linked
 */
function dolimeet_programme_link_existing_services(): int
{
    global $conf, $db;

    $schemaId = dolimeet_programme_install_schema(true);
    if ($schemaId <= 0) {
        return 0;
    }

    $formationCat = getDolGlobalInt('DOLIMEET_FORMATION_MAIN_CATEGORY');
    $sql  = 'SELECT DISTINCT p.rowid FROM ' . MAIN_DB_PREFIX . 'product p';
    if ($formationCat > 0) {
        $sql .= ' LEFT JOIN ' . MAIN_DB_PREFIX . 'categorie_product cp ON cp.fk_product = p.rowid AND cp.fk_categorie = ' . $formationCat;
    }
    $sql .= ' WHERE p.fk_product_type = 1 AND p.entity IN (' . getEntity('product') . ')';
    $sql .= $formationCat > 0 ? " AND (cp.fk_categorie IS NOT NULL OR p.ref LIKE 'FOR\\_%')" : " AND p.ref LIKE 'FOR\\_%'";

    $resql = $db->query($sql);
    if (!$resql) {
        return 0;
    }

    $linked = 0;
    while ($obj = $db->fetch_object($resql)) {
        $service = new Product($db);
        if ($service->fetch((int) $obj->rowid) > 0) {
            if (dolimeet_programme_ensure_service_linked($service) > 0) {
                $linked++;
            }
            dolimeet_programme_prefill($service);
        }
    }
    $db->free($resql);

    return $linked;
}

/**
 * Load all programme fields for a formation service (merges native extrafields such as syllabus with llx_schemas_value)
 *
 * @param  Product $product Formation service
 * @return array<string, mixed> Associative array keyed without options_ prefix
 */
function dolimeet_programme_load_fields(Product $product): array
{
    global $db;

    if (empty($product->array_options) && !empty($product->id)) {
        $product->fetch_optionals();
    }

    $fields = [];
    foreach ((array) $product->array_options as $key => $value) {
        $fields[(string) preg_replace('/^options_/', '', (string) $key)] = $value;
    }

    if (dolimeet_programme_has_schemas_module() && !empty($product->id)) {
        $schemaFlat = SchemaValue::fetchFlatOptionsForObject($db, 'product', (int) $product->id);
        foreach ($schemaFlat as $key => $value) {
            $shortKey = (string) preg_replace('/^options_/', '', (string) $key);
            if ($value !== null && ($value !== '' || !isset($fields[$shortKey]) || $fields[$shortKey] === '')) {
                $fields[$shortKey] = $value;
            }
        }
    }

    return $fields;
}

/**
 * Mandatory fields of the programme (Qualiopi indicator 1, 5, 6, 8, 11, 26) : field key => label key
 *
 * @return array<string, string>
 */
function dolimeet_programme_required_fields(): array
{
    return [
        'prog_location'               => 'ProgLocation',
        'prog_access_delay'           => 'ProgAccessDelay',
        'prog_min_trainees'           => 'ProgMinTrainees',
        'prog_max_trainees'           => 'ProgMaxTrainees',
        'prog_objective'              => 'ProgObjective',
        'prog_operational_objectives' => 'ProgOperationalObjectives',
        'prog_target_audience'        => 'ProgTargetAudience',
        'prog_prerequisites'          => 'ProgPrerequisites',
        'prog_positioning'            => 'ProgPositioning',
        'prog_registration'           => 'ProgRegistration',
        'prog_funding'                => 'ProgFunding',
        'prog_methods'                => 'ProgMethods',
        'prog_evaluation'             => 'ProgEvaluation',
        'prog_validation_threshold'   => 'ProgValidationThreshold',
        'prog_accessibility'          => 'ProgAccessibility',
        'prog_trainer'                => 'ProgTrainer',
        'syllabus'                    => 'Syllabus',
    ];
}

/**
 * Template sessions of a formation service, ordered by position
 *
 * @param  int   $serviceId Service id
 * @return array<int, array<string, mixed>>
 */
function dolimeet_programme_template_sessions(int $serviceId): array
{
    global $db;

    $sessions = [];
    $sql  = 'SELECT rowid, label, content, date_start, date_end, duration FROM ' . MAIN_DB_PREFIX . 'dolimeet_session';
    $sql .= " WHERE model = 1 AND status >= 0 AND element_type = 'service' AND type = 'trainingsession' AND fk_element = " . $serviceId;
    $sql .= ' ORDER BY position ASC, date_start ASC, rowid ASC';
    $resql = $db->query($sql);
    if ($resql) {
        while ($obj = $db->fetch_object($resql)) {
            $sessions[] = [
                'label'      => (string) $obj->label,
                'content'    => (string) $obj->content,
                'date_start' => $db->jdate($obj->date_start),
                'date_end'   => $db->jdate($obj->date_end),
                'duration'   => (int) $obj->duration,
            ];
        }
        $db->free($resql);
    }

    return $sessions;
}

/**
 * Year of the result indicators : the previous calendar year, or the current one when the setup asks for it
 *
 * @return int
 */
function dolimeet_programme_indicators_year(): int
{
    $year = (int) dol_print_date(dol_now(), '%Y');

    return getDolGlobalString('DOLIMEET_PROGRAMME_INDICATORS_YEAR') === 'current' ? $year : $year - 1;
}

/**
 * Result indicators of a service over one calendar year (Qualiopi indicator 2)
 *
 * @param  int   $serviceId Service id
 * @return array<string, mixed>
 */
function dolimeet_programme_indicators(int $serviceId): array
{
    global $db, $conf;

    $year = dolimeet_programme_indicators_year();
    $out  = ['year' => $year, 'trainees' => 0, 'attendance' => null, 'satisfaction' => null, 'satisfaction_answers' => 0, 'success' => null];

    $sessionFilter  = 'SELECT s.rowid FROM ' . MAIN_DB_PREFIX . 'dolimeet_session s';
    $sessionFilter .= " WHERE s.type = 'trainingsession' AND s.model = 0 AND s.status >= 1 AND s.entity = " . ((int) $conf->entity);
    $sessionFilter .= " AND s.date_start >= '" . $year . "-01-01 00:00:00' AND s.date_start < '" . ($year + 1) . "-01-01 00:00:00'";
    $sessionFilter .= ' AND s.fk_contrat IN (SELECT cd.fk_contrat FROM ' . MAIN_DB_PREFIX . 'contratdet cd WHERE cd.fk_product = ' . $serviceId . ')';

    $sql  = "SELECT COUNT(DISTINCT CONCAT(sig.element_type, '-', sig.element_id)) AS nb,";
    $sql .= ' SUM(s.duration) AS planned, SUM(CASE WHEN sig.attendance = 2 THEN 0 ELSE s.duration END) AS attended';
    $sql .= ' FROM ' . MAIN_DB_PREFIX . 'saturne_object_signature sig';
    $sql .= ' INNER JOIN ' . MAIN_DB_PREFIX . 'dolimeet_session s ON s.rowid = sig.fk_object';
    $sql .= " WHERE sig.object_type = 'trainingsession' AND sig.role = 'Trainee' AND sig.status > 0";
    $sql .= ' AND sig.fk_object IN (' . $sessionFilter . ')';
    $resql = $db->query($sql);
    if ($resql && ($obj = $db->fetch_object($resql))) {
        $out['trainees'] = (int) $obj->nb;
        if ((int) $obj->planned > 0) {
            $out['attendance'] = round(100 * $obj->attended / $obj->planned);
        }
    }

    $sheetId = getDolGlobalInt('DOLIMEET_TRAINEE_SATISFACTION_SURVEY_SHEET');
    if ($sheetId > 0 && isModEnabled('digiquali')) {
        $contracts  = 'SELECT DISTINCT s2.fk_contrat FROM ' . MAIN_DB_PREFIX . 'dolimeet_session s2 WHERE s2.rowid IN (' . $sessionFilter . ')';
        $surveys    = 'SELECT ee.fk_source FROM ' . MAIN_DB_PREFIX . "element_element ee WHERE ee.targettype = 'contrat' AND ee.sourcetype LIKE '%survey' AND ee.fk_target IN (" . $contracts . ')';
        $surveys   .= ' UNION SELECT ee2.fk_target FROM ' . MAIN_DB_PREFIX . "element_element ee2 WHERE ee2.sourcetype = 'contrat' AND ee2.targettype LIKE '%survey' AND ee2.fk_source IN (" . $contracts . ')';

        $sql  = 'SELECT sd.answer, (SELECT COUNT(*) FROM ' . MAIN_DB_PREFIX . 'digiquali_answer a WHERE a.fk_question = q.rowid AND a.status > 0) AS nb_choices';
        $sql .= ' FROM ' . MAIN_DB_PREFIX . 'digiquali_surveydet sd';
        $sql .= ' INNER JOIN ' . MAIN_DB_PREFIX . 'digiquali_survey sv ON sv.rowid = sd.fk_survey';
        $sql .= ' INNER JOIN ' . MAIN_DB_PREFIX . 'digiquali_question q ON q.rowid = sd.fk_question';
        $sql .= ' WHERE sv.fk_sheet = ' . $sheetId . " AND sv.status >= 1 AND q.type = 'UniqueChoice'";
        $sql .= " AND sd.answer IS NOT NULL AND sd.answer <> '' AND sd.answer <> '0'";
        $sql .= ' AND sv.rowid IN (' . $surveys . ')';
        $resql = $db->query($sql);
        if ($resql) {
            $total    = 0;
            $positive = 0;
            while ($obj = $db->fetch_object($resql)) {
                $position = (int) $obj->answer;
                $choices  = (int) $obj->nb_choices;
                if ($position <= 0 || $choices <= 0) {
                    continue;
                }
                $total++;
                if ($position * 2 <= $choices) {
                    $positive++;
                }
            }
            $out['satisfaction_answers'] = $total;
            if ($total > 0) {
                $out['satisfaction'] = round(100 * $positive / $total);
            }
        }
    }

    return $out;
}

/**
 * Colour of the programme, from the setup, as #rrggbb
 *
 * @param  string $const   Constant name
 * @param  string $default Default colour
 * @return string
 */
function dolimeet_programme_color(string $const, string $default): string
{
    $color = trim(getDolGlobalString($const));
    if (preg_match('/^#?([0-9a-fA-F]{6})$/', $color, $matches)) {
        return '#' . strtolower($matches[1]);
    }

    return $default;
}

/**
 * Fields of a new formation service filled from the example service, or from default texts
 *
 * @return array<string, string> [field => default HTML]
 */
function dolimeet_programme_prefill_defaults(): array
{
    return [
        'prog_methods'       => '<ul><li>Apports théoriques illustrés</li><li>Démonstrations et échanges</li><li>Exercices pratiques et mises en situation</li><li>Support de cours remis à chaque stagiaire</li></ul>',
        'prog_evaluation'    => "<ul><li>Positionnement avant la session</li><li>Quiz de fin de formation et mise en situation évaluée</li><li>Feuille d'émargement et certificat de réalisation ; résultat de l'évaluation remis au stagiaire</li><li>Questionnaires de satisfaction à chaud et à froid</li></ul>",
        'prog_accessibility' => "<p>Formation ouverte aux personnes en situation de handicap. Contactez notre référent handicap avant l'inscription pour étudier les adaptations possibles.</p>",
        'prog_trainer'       => "<p>Formateur qualifié dans le domaine de la formation, expérience de terrain et de l'animation de groupes.</p>",
    ];
}

/**
 * Link the formation typology schema and fill the empty programme fields of a formation service
 *
 * @param  Product $product Service
 * @return int              Number of fields filled
 */
function dolimeet_programme_prefill(Product $product): int
{
    global $db, $user;

    if ((int) $product->type !== Product::TYPE_SERVICE) {
        return 0;
    }

    $schemaId = dolimeet_programme_ensure_service_linked($product);

    $values    = dolimeet_programme_prefill_defaults();
    $exampleId = getDolGlobalInt('DOLIMEET_PROGRAMME_EXAMPLE_SERVICE');
    if ($exampleId > 0 && $exampleId != $product->id) {
        $example = new Product($db);
        if ($example->fetch($exampleId) > 0) {
            $exampleFields = dolimeet_programme_load_fields($example);
            foreach (array_keys($values) as $key) {
                $value = $exampleFields[$key] ?? '';
                if (is_string($value) && trim(dol_string_nohtmltag($value)) !== '') {
                    $values[$key] = $value;
                }
            }
        }
    }

    $currentFields = dolimeet_programme_load_fields($product);
    $filled        = 0;

    if ($schemaId > 0 && dolimeet_programme_has_schemas_module() && is_object($user) && $user->id > 0) {
        $saver = new SchemaValue($db);
        foreach ($values as $key => $value) {
            $current = $currentFields[$key] ?? '';
            if (is_string($current) && trim(dol_string_nohtmltag($current)) !== '') {
                continue;
            }
            if ($saver->saveValue($schemaId, 'product', (int) $product->id, $key, $value, $user) > 0) {
                $filled++;
            }
        }

        return $filled;
    }

    foreach ($values as $key => $value) {
        $current = $currentFields[$key] ?? '';
        if (is_string($current) && trim(dol_string_nohtmltag($current)) !== '') {
            continue;
        }
        $product->array_options['options_' . $key] = $value;
        if ($product->updateExtraField($key) > 0) {
            $filled++;
        }
    }

    return $filled;
}

/**
 * Checks run before the programme is generated : empty Qualiopi fields, durations, trainees, threshold
 *
 * @param  Product            $product  Formation service
 * @param  array<int, array>  $sessions Template sessions
 * @return array{missing: array<string, string>, warnings: string[]}
 */
function dolimeet_programme_checks(Product $product, array $sessions): array
{
    global $langs;

    $fields   = dolimeet_programme_load_fields($product);
    $missing  = [];
    $warnings = [];

    foreach (dolimeet_programme_required_fields() as $key => $label) {
        $value = $fields[$key] ?? '';
        if (is_string($value) ? trim(dol_string_nohtmltag($value)) === '' : empty($value)) {
            $missing[$key] = $langs->transnoentities($label);
        }
    }

    if (empty($sessions)) {
        $warnings[] = $langs->transnoentities('ProgErrorNoTemplateSession');
    } else {
        $total           = array_sum(array_column($sessions, 'duration'));
        $serviceDuration = 0;
        if (!empty($product->duration_value)) {
            $units           = ['s' => 1, 'i' => 60, 'h' => 3600, 'd' => 86400 / 3, 'w' => 0, 'm' => 0, 'y' => 0];
            $serviceDuration = (int) round($product->duration_value * ($units[$product->duration_unit] ?? 0));
        }
        if ($serviceDuration > 0 && $total != $serviceDuration) {
            $warnings[] = $langs->transnoentities('ProgErrorDurationMismatch', convertSecondToTime($total, 'allhourmin'), convertSecondToTime($serviceDuration, 'allhourmin'));
        }
    }

    $min = (int) ($fields['prog_min_trainees'] ?? 0);
    $max = (int) ($fields['prog_max_trainees'] ?? 0);
    if ($min > 0 && $max > 0 && $min > $max) {
        $warnings[] = $langs->transnoentities('ProgErrorTrainees', $min, $max);
    }

    $threshold = $fields['prog_validation_threshold'] ?? '';
    if ($threshold !== '' && $threshold !== null && ((int) $threshold < 0 || (int) $threshold > 100)) {
        $warnings[] = $langs->transnoentities('ProgErrorThreshold', $threshold);
    }

    return ['missing' => $missing, 'warnings' => $warnings];
}

/**
 * Split the syllabus HTML into modules : a title per module, a list of points per module
 *
 * @param  string $html Syllabus
 * @return array<int, array{title: string, items: string[]}>
 */
function dolimeet_programme_parse_syllabus(string $html): array
{
    $modules = [];
    if (trim(dol_string_nohtmltag($html)) === '') {
        return $modules;
    }

    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8"?><div id="root">' . $html . '</div>');
    libxml_clear_errors();
    $root = $dom->getElementById('root');
    if ($root === null) {
        return $modules;
    }

    $nodes   = [];
    $flatten = function ($parent) use (&$flatten, &$nodes) {
        foreach ($parent->childNodes as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE && in_array(strtolower($child->nodeName), ['div', 'section', 'article'], true)) {
                $flatten($child);
            } else {
                $nodes[] = $child;
            }
        }
    };
    $flatten($root);

    $current = null;
    foreach ($nodes as $node) {
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            $text = trim($node->textContent);
            if ($text !== '') {
                $modules[] = $current = ['title' => $text, 'items' => []];
            }
            continue;
        }
        $tag = strtolower($node->nodeName);
        if (in_array($tag, ['ul', 'ol'], true)) {
            if ($current === null) {
                $modules[] = ['title' => '', 'items' => []];
            }
            $index = count($modules) - 1;
            if ($node instanceof DOMElement) {
                foreach ($node->getElementsByTagName('li') as $li) {
                    $modules[$index]['items'][] = trim($li->textContent);
                }
            }
            $current = $modules[$index];
        } else {
            $text = trim($node->textContent);
            if ($text !== '') {
                $modules[] = $current = ['title' => $text, 'items' => []];
            }
        }
    }

    return array_values(array_filter($modules, static function ($module) {
        return $module['title'] !== '' || !empty($module['items']);
    }));
}

/**
 * Lines of an HTML field, one per paragraph, list item or line break
 *
 * @param  string $html Field
 * @return string[]
 */
function dolimeet_programme_lines(string $html): array
{
    $text  = (string) preg_replace('/<\s*(br|\/p|\/li|\/div|\/h[1-6])[^>]*>/i', "\n", $html);
    $lines = array_map('trim', explode("\n", html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

    return array_values(array_filter($lines, static function ($line) {
        return $line !== '';
    }));
}
