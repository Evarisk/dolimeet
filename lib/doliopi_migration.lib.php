<?php
/* Copyright (C) 2026 EVARISK
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    lib/doliopi_migration.lib.php
 * \ingroup doliopi
 * \brief   Takes over the data of DoliMeet, the former name of the module : documents, tables, settings, menus, rights...
 *
 * Called by modDoliopi::init() before anything is created. The number of the module did not change: the rights already
 * granted to users and groups, stored by their ID, stay as they are.
 */

/**
 * Take over the data of DoliMeet, for all entities at once
 *
 * Does nothing on an install without DoliMeet, or already taken over. The documents go first, then the tables, then the
 * data in one transaction: a failure stops there, and the next activation resumes where it stopped.
 *
 * @param  DoliDB   $db     Database handler
 * @param  string[] $errors Messages of what failed, filled by the function
 * @return int              1 if taken over, 0 if there was nothing to do, -1 if KO
 */
function doliopi_migrate_from_dolimeet(DoliDB $db, array &$errors = []): int
{
    global $langs;

    $directories = doliopi_migration_get_directories(DOL_DATA_ROOT);

    $hasFormerTable = doliopi_migration_table_exists($db, 'dolimeet_session');
    $formerConsts   = doliopi_migration_fetch_consts($db);
    if ($formerConsts === null) {
        $errors[] = (string) $db->lasterror();
        return -1;
    }

    if (empty($directories) && !$hasFormerTable && empty($formerConsts)) {
        return 0;
    }

    // Checked before anything moves: DoliMeet has to keep working when the activation is refused
    foreach (['session', 'session_extrafields'] as $name) {
        if (doliopi_migration_count_rows($db, 'dolimeet_' . $name) > 0 && doliopi_migration_count_rows($db, 'doliopi_' . $name) > 0) {
            $errors[] = (string) $langs->trans('ErrorDoliMeetTablesToMerge', MAIN_DB_PREFIX . 'dolimeet_' . $name, MAIN_DB_PREFIX . 'doliopi_' . $name);
            return -1;
        }
    }

    dol_syslog('doliopi_migrate_from_dolimeet: start', LOG_NOTICE);

    foreach ($directories as $from => $to) {
        if (!doliopi_migration_move_directory($from, $to)) {
            $errors[] = (string) $langs->trans('ErrorDoliMeetDirectoryNotMoved', $from, $to);
            return -1;
        }
    }

    if (doliopi_migration_rename_tables($db, $errors) < 0) {
        return -1;
    }

    $db->begin();
    if (doliopi_migration_update_data($db) < 0 || doliopi_migration_update_consts($db, $formerConsts) < 0) {
        $errors[] = 'Doliopi: ' . $db->lasterror();
        $db->rollback();
        return -1;
    }
    $db->commit();

    doliopi_migration_refresh_conf();

    dol_syslog('doliopi_migrate_from_dolimeet: done', LOG_NOTICE);

    return 1;
}

/**
 * Replace the former name everywhere in a technical value, which only holds identifiers (module, table, right...)
 *
 * @param  string $value Value
 * @return string        Value with the current name
 */
function doliopi_migration_convert_identifier(string $value): string
{
    return strtr($value, ['DOLIMEET' => 'DOLIOPI', 'DoliMeet' => 'Doliopi', 'Dolimeet' => 'Doliopi', 'dolimeet' => 'doliopi']);
}

/**
 * Replace the former name only where it designates the module, in a value that may hold anything else
 *
 * A setting or an email template can contain a domain name, an email address or a sentence with "dolimeet": they stay
 * as they are. So does the rest of a path: /home/dolimeet/htdocs/custom/dolimeet/... only changes after custom/.
 *
 * @param  string $value Value
 * @return string        Value with the current name
 */
function doliopi_migration_convert_references(string $value): string
{
    $patterns = [
        // Paths, from the directory the module or its documents are in
        '~(?:^|\b(?:htdocs|custom\d*|ecm|doctemplates|documents|DOL_DATA_ROOT|DOL_DOCUMENT_ROOT)(?:/\d+)?)/\Kdolimeet(?=/|$)~' => 'doliopi',
        '~^dolimeet(?=/)~'                                                                    => 'doliopi',
        '~(?<=/)dolimeet(?=/(?:dolimeetindex\.php|view/session/|view/financial_and|public/contact/|core/dolibarr/))~' => 'doliopi',
        '~(?<=/)dolimeet(?=index\.php|documents/|\.main\.inc\.php)~'                          => 'doliopi',
        // Lang files and pictos : dolimeet@dolimeet, dolimeet_color@dolimeet
        '~(?<=[\w\'"])@dolimeet(?![\w.-])~'                                                   => '@doliopi',
        '~(?<![A-Za-z0-9.@-])dolimeet(?=@doliopi)~'                                           => 'doliopi',
        // Tables, columns, links, constants and variables : dolimeet_session, DOLIMEET_VERSION, __DOLIMEET_CONTRACT_LABEL__
        '~(?<![A-Za-z0-9])dolimeet_(?=[a-z])~'                                                => 'doliopi_',
        '~(?<![A-Za-z0-9])DOLIMEET_(?=[A-Z])~'                                                => 'DOLIOPI_',
        // Parameters of a URL
        '~\b(module_name|modulepart)=dolimeet\b~'                                             => '$1=doliopi',
        '~\b(module_name|modulepart)=Doli[Mm]eet\b~'                                          => '$1=Doliopi',
        // Conditions
        '~\b(isModEnabled|hasRight)\((\s*)(["\'])dolimeet\3~'                                 => '$1($2$3doliopi$3',
        '~(?<=->)dolimeet\b~'                                                                 => 'doliopi'
    ];

    return (string) preg_replace(array_keys($patterns), array_values($patterns), $value);
}

/**
 * Replace the former name in the serialized parameters of an extrafield
 *
 * The length of each string is part of a serialized value: it has to be written again, not replaced in place.
 *
 * @param  string $value Serialized parameters
 * @return string        Parameters with the current name, untouched when they cannot be read
 */
function doliopi_migration_convert_serialized(string $value): string
{
    $params = @unserialize($value, ['allowed_classes' => false]);
    if (!is_array($params)) {
        return $value;
    }

    $convert = function (array $array) use (&$convert): array {
        $result = [];
        foreach ($array as $key => $item) {
            $newKey = is_string($key) ? doliopi_migration_convert_references($key) : $key;
            if (is_array($item)) {
                $item = $convert($item);
            } elseif (is_string($item)) {
                $item = doliopi_migration_convert_references($item);
            }
            $result[$newKey] = $item;
        }
        return $result;
    };

    return serialize($convert($params));
}

/**
 * Document directories of DoliMeet, in the main entity and in the other ones
 *
 * dolimeet/ holds the documents of the objects, ecm/dolimeet/ the templates added by the users, doctemplates/dolimeet/
 * the copy of the templates Saturne makes for Dolibarr 24.
 *
 * @param  string                $root Documents root
 * @return array<string, string>       Former directory => current directory
 */
function doliopi_migration_get_directories(string $root): array
{
    $roots = [$root];
    foreach ((array) @scandir($root) as $entry) {
        if (is_string($entry) && ctype_digit($entry) && is_dir($root . '/' . $entry)) {
            $roots[] = $root . '/' . $entry;
        }
    }

    $directories = [];
    foreach ($roots as $entityRoot) {
        foreach (['', '/ecm', '/doctemplates'] as $subDirectory) {
            if (is_dir($entityRoot . $subDirectory . '/dolimeet')) {
                $directories[$entityRoot . $subDirectory . '/dolimeet'] = $entityRoot . $subDirectory . '/doliopi';
            }
        }
    }

    return $directories;
}

/**
 * Move a directory, into the target when it already exists
 *
 * A file already in the target is never overwritten: the former one stays where it was, and is written in the log.
 *
 * @param  string $from Directory to move
 * @param  string $to   Target
 * @return bool         False when something could not be moved
 */
function doliopi_migration_move_directory(string $from, string $to): bool
{
    if (!is_dir($to)) {
        return @rename($from, $to);
    }

    foreach ((array) @scandir($from) as $entry) {
        if (!is_string($entry) || $entry === '.' || $entry === '..') {
            continue;
        }
        if (is_dir($from . '/' . $entry) && is_dir($to . '/' . $entry)) {
            if (!doliopi_migration_move_directory($from . '/' . $entry, $to . '/' . $entry)) {
                return false;
            }
        } elseif (file_exists($to . '/' . $entry)) {
            dol_syslog('doliopi_migrate_from_dolimeet: ' . $to . '/' . $entry . ' already exists, ' . $from . '/' . $entry . ' left where it is', LOG_WARNING);
        } elseif (!@rename($from . '/' . $entry, $to . '/' . $entry)) {
            return false;
        }
    }

    // Fails on a directory that still holds a file left above
    @rmdir($from);

    return true;
}

/**
 * Whether a table exists
 *
 * @param  DoliDB $db    Database handler
 * @param  string $table Table name, without prefix
 * @return bool
 */
function doliopi_migration_table_exists(DoliDB $db, string $table): bool
{
    return in_array(MAIN_DB_PREFIX . $table, $db->DDLListTables($db->database_name, MAIN_DB_PREFIX . $table), true);
}

/**
 * Number of rows of a table
 *
 * @param  DoliDB $db    Database handler
 * @param  string $table Table name, without prefix
 * @return int           0 when the table does not exist
 */
function doliopi_migration_count_rows(DoliDB $db, string $table): int
{
    if (!doliopi_migration_table_exists($db, $table)) {
        return 0;
    }

    $resql = $db->query('SELECT COUNT(*) as nb FROM ' . MAIN_DB_PREFIX . $table);
    $obj   = $resql ? $db->fetch_object($resql) : false;

    return is_object($obj) ? (int) $obj->nb : 0;
}

/**
 * Rename the tables, and drop the keys named after the former table
 *
 * The key files of sql/session/, loaded right after, create these keys again under their current name.
 *
 * @param  DoliDB   $db     Database handler
 * @param  string[] $errors Messages of what failed
 * @return int              1 if OK, -1 if KO
 */
function doliopi_migration_rename_tables(DoliDB $db, array &$errors): int
{
    foreach (['session', 'session_extrafields'] as $name) {
        $former  = 'dolimeet_' . $name;
        $current = 'doliopi_' . $name;
        if (!doliopi_migration_table_exists($db, $former)) {
            continue;
        }

        if (doliopi_migration_table_exists($db, $current)) {
            if (doliopi_migration_count_rows($db, $former) === 0) {
                continue; // DoliMeet enabled again by mistake: its empty table is left alone
            }
            // The current table is empty, both being filled was refused above
            if ($db->type === 'mysqli') {
                $db->query('SET FOREIGN_KEY_CHECKS = 0');
            }
            $dropped = $db->query('DROP TABLE ' . MAIN_DB_PREFIX . $current . ($db->type === 'pgsql' ? ' CASCADE' : ''));
            if ($db->type === 'mysqli') {
                $db->query('SET FOREIGN_KEY_CHECKS = 1');
            }
            if (!$dropped) {
                $errors[] = 'Doliopi: ' . $db->lasterror();
                return -1;
            }
        }

        if (!$db->query('ALTER TABLE ' . MAIN_DB_PREFIX . $former . ' RENAME TO ' . MAIN_DB_PREFIX . $current)) {
            $errors[] = 'Doliopi: ' . $db->lasterror();
            return -1;
        }

        // PostgreSQL: Dolibarr reads the ID of a new row in the sequence named after the table
        if ($db->type === 'pgsql' && !$db->query('ALTER SEQUENCE IF EXISTS ' . MAIN_DB_PREFIX . $former . '_rowid_seq RENAME TO ' . MAIN_DB_PREFIX . $current . '_rowid_seq')) {
            $errors[] = 'Doliopi: ' . $db->lasterror();
            return -1;
        }
    }

    if ($db->type !== 'mysqli') {
        return 1; // The other databases keep the former key names, which have no effect
    }

    // Foreign keys first: an index used by one of them cannot be dropped
    $keys = [
        'FOREIGN KEY' => "SELECT DISTINCT table_name AS tablename, constraint_name AS keyname FROM information_schema.table_constraints WHERE constraint_type = 'FOREIGN KEY' AND constraint_name LIKE '%dolimeet%'",
        'INDEX'       => "SELECT DISTINCT table_name AS tablename, index_name AS keyname FROM information_schema.statistics WHERE index_name LIKE '%dolimeet%'"
    ];
    foreach ($keys as $type => $sql) {
        $resql = $db->query($sql . " AND table_schema = '" . $db->escape($db->database_name) . "' AND table_name LIKE '" . $db->escape(MAIN_DB_PREFIX) . "%'");
        if (!$resql) {
            $errors[] = 'Doliopi: ' . $db->lasterror();
            return -1;
        }
        while ($obj = $db->fetch_object($resql)) {
            // Only what the module created: its own tables, and the tags of its objects
            if (!preg_match('/^' . preg_quote(MAIN_DB_PREFIX, '/') . '(doliopi_session|categorie_(session|meeting|trainingsession|audit)$)/', $obj->tablename)) {
                continue;
            }
            if (!$db->query('ALTER TABLE ' . $obj->tablename . ' DROP ' . $type . ' ' . $obj->keyname)) {
                $errors[] = 'Doliopi: ' . $db->lasterror();
                return -1;
            }
        }
    }

    return 1;
}

/**
 * Replace the former name in the data, whatever the entity
 *
 * Texts written by a person (labels, notes, descriptions, answers) are left as they are.
 *
 * @param  DoliDB $db Database handler
 * @return int        1 if OK, -1 if KO
 */
function doliopi_migration_update_data(DoliDB $db): int
{
    // Columns that only hold identifiers, in tables that can be large
    $identifiers = [
        'actioncomm'               => ['elementtype'],
        'c_type_contact'           => ['module'],
        'document_model'           => ['description'],
        'rights_def'               => ['module', 'module_origin', 'libelle'],
        'boxes_def'                => ['file'],
        'saturne_object_signature' => ['module_name'],
        'saturne_object_documents' => ['module_name', 'ref_ext'],
        'saturne_object_certificate' => ['element_type'],
        'saturne_object_element'   => ['element_type'],
        'saturne_schedules'        => ['element_type'],
        'digiquali_sheet'          => ['element_linked'],
        'ecm_files'                => ['src_object_type']
    ];
    foreach ($identifiers as $table => $columns) {
        if (!doliopi_migration_table_exists($db, $table)) {
            continue;
        }
        foreach ($columns as $column) {
            $converted = $column;
            foreach (['DOLIMEET' => 'DOLIOPI', 'DoliMeet' => 'Doliopi', 'Dolimeet' => 'Doliopi', 'dolimeet' => 'doliopi'] as $former => $current) {
                $converted = "REPLACE(" . $converted . ", '" . $former . "', '" . $current . "')";
            }
            if (!$db->query('UPDATE ' . MAIN_DB_PREFIX . $table . ' SET ' . $column . ' = ' . $converted . ' WHERE ' . $column . " LIKE '%dolimeet%'")) {
                return -1;
            }
        }
    }

    // Rows converted one by one : a unique key may refuse one of them, or the value needs more than a replacement
    $identifier = 'doliopi_migration_convert_identifier';
    $references = 'doliopi_migration_convert_references';
    $serialized = 'doliopi_migration_convert_serialized';
    $rows       = [
        'menu'                       => ['module' => $identifier, 'mainmenu' => $identifier, 'leftmenu' => $identifier, 'fk_mainmenu' => $identifier, 'fk_leftmenu' => $identifier, 'langs' => $identifier, 'enabled' => $identifier, 'perms' => $identifier, 'titre' => $identifier, 'prefix' => $identifier, 'url' => $references],
        'cronjob'                    => ['label' => $identifier, 'module_name' => $identifier, 'classesname' => $identifier, 'objectname' => $identifier, 'test' => $identifier, 'note' => $identifier],
        'element_element'            => ['sourcetype' => $identifier, 'targettype' => $identifier],
        'extrafields'                => ['elementtype' => $identifier, 'langs' => $identifier, 'enabled' => $identifier, 'perms' => $identifier, 'fieldcomputed' => $references, 'fielddefault' => $references, 'param' => $serialized],
        'extrafields_schemas'        => ['langs' => $identifier, 'enabled' => $identifier, 'perms' => $identifier, 'fieldcomputed' => $references, 'fielddefault' => $references, 'param' => $serialized],
        'schemas'                    => ['json_schema' => $references],
        'default_values'             => ['page' => $references, 'param' => $references, 'value' => $references],
        'bookmark'                   => ['url' => $references],
        'c_email_templates'          => ['enabled' => $references, 'topic' => $references, 'content' => $references, 'content_lines' => $references],
        'saturne_object_documents'   => ['model_pdf' => $references, 'model_odt' => $references, 'last_main_doc' => $references],
        'saturne_object_redirection' => ['to_url' => $references],
        'easyurl_shortener'          => ['original_url' => $references],
        'ecm_directories'            => ['label' => function (string $label): string {
            return $label === 'dolimeet' ? 'doliopi' : $label;
        }]
    ];
    foreach ($rows as $table => $columns) {
        if (doliopi_migration_table_exists($db, $table) && doliopi_migration_update_rows($db, $table, $columns) < 0) {
            return -1;
        }
    }

    // The survey reminder was first declared with its /custom/ path, that a module in another directory cannot use
    if (!$db->query('UPDATE ' . MAIN_DB_PREFIX . "cronjob SET classesname = '/doliopi/class/doliopisurveyreminder.class.php' WHERE classesname = '/custom/doliopi/class/doliopisurveyreminder.class.php'")) {
        return -1;
    }

    // Preferences of the users, this table has no rowid
    $resql = $db->query('SELECT fk_user, entity, param, value FROM ' . MAIN_DB_PREFIX . "user_param WHERE param LIKE '%dolimeet%' OR value LIKE '%dolimeet%'");
    if (!$resql) {
        return -1;
    }
    while ($obj = $db->fetch_object($resql)) {
        $param = doliopi_migration_convert_identifier($obj->param);
        $value = doliopi_migration_convert_references($obj->value);
        if ($param === $obj->param && $value === $obj->value) {
            continue;
        }
        $sql = 'UPDATE ' . MAIN_DB_PREFIX . "user_param SET param = '" . $db->escape($param) . "', value = '" . $db->escape($value) . "'";
        $sql .= ' WHERE fk_user = ' . ((int) $obj->fk_user) . ' AND entity = ' . ((int) $obj->entity) . " AND param = '" . $db->escape($obj->param) . "'";
        if (doliopi_migration_try_update($db, $sql) < 0) {
            return -1;
        }
    }

    return doliopi_migration_update_files($db);
}

/**
 * Run an update that a unique key may refuse
 *
 * A row already there under the current name is the one in use: the former one is left as it is, this is not an error.
 * The savepoint is for PostgreSQL, where a refused query would otherwise cancel the whole transaction.
 *
 * @param  DoliDB $db  Database handler
 * @param  string $sql Update
 * @return int         1 if updated, 0 if refused by a unique key, -1 if KO
 */
function doliopi_migration_try_update(DoliDB $db, string $sql): int
{
    if ($db->query($sql, 1)) {
        return 1;
    }

    return $db->lasterrno() === 'DB_ERROR_RECORD_ALREADY_EXISTS' ? 0 : -1;
}

/**
 * Convert the columns of a table, row by row
 *
 * @param  DoliDB                  $db      Database handler
 * @param  string                  $table   Table name, without prefix
 * @param  array<string, callable> $columns Column => function converting its value
 * @return int                              1 if OK, -1 if KO
 */
function doliopi_migration_update_rows(DoliDB $db, string $table, array $columns): int
{
    $conditions = [];
    foreach (array_keys($columns) as $column) {
        $conditions[] = $column . " LIKE '%dolimeet%'";
    }

    $resql = $db->query('SELECT rowid, ' . implode(', ', array_keys($columns)) . ' FROM ' . MAIN_DB_PREFIX . $table . ' WHERE ' . implode(' OR ', $conditions));
    if (!$resql) {
        return -1;
    }

    while ($obj = $db->fetch_object($resql)) {
        $updates = [];
        foreach ($columns as $column => $convert) {
            $former = (string) $obj->$column;
            $value  = $convert($former);
            if ($value !== $former) {
                $updates[] = $column . " = '" . $db->escape($value) . "'";
            }
        }
        if (empty($updates)) {
            continue;
        }
        if (doliopi_migration_try_update($db, 'UPDATE ' . MAIN_DB_PREFIX . $table . ' SET ' . implode(', ', $updates) . ' WHERE rowid = ' . ((int) $obj->rowid)) < 0) {
            return -1;
        }
    }

    return 1;
}

/**
 * Follow the move of the documents in the index of the files
 *
 * Only the directory of the module changes: a ref or a third party named after DoliMeet further in the path stays.
 *
 * @param  DoliDB $db Database handler
 * @return int        1 if OK, -1 if KO
 */
function doliopi_migration_update_files(DoliDB $db): int
{
    $resql = $db->query('SELECT DISTINCT filepath FROM ' . MAIN_DB_PREFIX . "ecm_files WHERE filepath LIKE '%dolimeet%'");
    if (!$resql) {
        return -1;
    }

    while ($obj = $db->fetch_object($resql)) {
        $filepath = preg_replace('~^((?:\d+/)?(?:(?:ecm|doctemplates)/)?)dolimeet(?=/|$)~', '$1doliopi', (string) $obj->filepath);
        if ($filepath === $obj->filepath) {
            continue;
        }

        $set    = 'UPDATE ' . MAIN_DB_PREFIX . "ecm_files SET filepath = '" . $db->escape($filepath) . "' WHERE ";
        $where  = "filepath = '" . $db->escape($obj->filepath) . "'";
        $result = doliopi_migration_try_update($db, $set . $where);
        if ($result < 0) {
            return -1;
        }
        if ($result > 0) {
            continue;
        }

        // Some of the files of this directory are already indexed in the current one: the others, one by one
        $resqlFiles = $db->query('SELECT rowid FROM ' . MAIN_DB_PREFIX . 'ecm_files WHERE ' . $where);
        while ($resqlFiles && ($objFile = $db->fetch_object($resqlFiles))) {
            if (doliopi_migration_try_update($db, $set . 'rowid = ' . ((int) $objFile->rowid)) < 0) {
                return -1;
            }
        }
    }

    return 1;
}

/**
 * Constants naming DoliMeet, in their name or in their value, for all entities
 *
 * Names and values can be encrypted in the database: they are compared once decrypted.
 *
 * @param  DoliDB                                                                    $db Database handler
 * @return array<int, array{rowid: int, name: string, value: string, entity: int}>|null  Constants, null if KO
 */
function doliopi_migration_fetch_consts(DoliDB $db): ?array
{
    $resql = $db->query('SELECT rowid, ' . $db->decrypt('name') . ' as name, ' . $db->decrypt('value') . ' as value, entity FROM ' . MAIN_DB_PREFIX . 'const');
    if (!$resql) {
        return null;
    }

    $consts = [];
    while ($obj = $db->fetch_object($resql)) {
        $const = ['rowid' => (int) $obj->rowid, 'name' => (string) $obj->name, 'value' => (string) $obj->value, 'entity' => (int) $obj->entity];
        if (doliopi_migration_convert_const($const) !== [$const['name'], $const['value']]) {
            $consts[] = $const;
        }
    }

    return $consts;
}

/**
 * Current name and value of a constant
 *
 * @param  array{name: string, value: string} $const Constant
 * @return array{0: string, 1: string}               Name, value
 */
function doliopi_migration_convert_const(array $const): array
{
    // MAIN_MODULE_* : tabs, hooks and paths declared by the modules, nothing typed by a person
    $isModulePart = strpos($const['name'], 'MAIN_MODULE_') === 0;

    return [
        doliopi_migration_convert_identifier($const['name']),
        $isModulePart ? doliopi_migration_convert_identifier($const['value']) : doliopi_migration_convert_references($const['value'])
    ];
}

/**
 * Rename the constants, MAIN_MODULE_DOLIMEET included: the module stays enabled in the entities where it was
 *
 * @param  DoliDB                                                                  $db     Database handler
 * @param  array<int, array{rowid: int, name: string, value: string, entity: int}> $consts Constants to convert
 * @return int                                                                             1 if OK, -1 if KO
 */
function doliopi_migration_update_consts(DoliDB $db, array $consts): int
{
    foreach ($consts as $const) {
        [$name, $value] = doliopi_migration_convert_const($const);

        $result = doliopi_migration_try_update($db, 'UPDATE ' . MAIN_DB_PREFIX . 'const SET name = ' . $db->encrypt($name) . ', value = ' . $db->encrypt($value) . ' WHERE rowid = ' . $const['rowid']);
        // Already there under the current name: this one is in use, the former one is a leftover
        if ($result < 0 || ($result === 0 && !$db->query('DELETE FROM ' . MAIN_DB_PREFIX . 'const WHERE rowid = ' . $const['rowid']))) {
            return -1;
        }
    }

    return 1;
}

/**
 * Put the converted settings in the running configuration
 *
 * The rest of init() reads them: without them it would create again the email templates and the project of the template
 * sessions, as on a first install.
 *
 * @return void
 */
function doliopi_migration_refresh_conf(): void
{
    global $conf;

    foreach (get_object_vars($conf->global) as $name => $value) {
        if (!is_scalar($value)) {
            continue;
        }
        [$newName, $newValue] = doliopi_migration_convert_const(['name' => (string) $name, 'value' => (string) $value]);
        if ($newName !== (string) $name) {
            unset($conf->global->$name);
            $conf->global->$newName = $newValue;
        } elseif ($newValue !== (string) $value) {
            $conf->global->$name = $newValue;
        }
    }

    // DoliMeet is not enabled anymore: its hooks and triggers must not run on the objects created by init()
    unset($conf->modules['dolimeet']);
    foreach ($conf->modules_parts as $part => $modules) {
        if (is_array($modules)) {
            unset($conf->modules_parts[$part]['dolimeet']);
        }
    }
}
