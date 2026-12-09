<?php
/* Copyright (C) 2026 EVARISK <technique@evarisk.com>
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
 * \file    admin/programme_install.php
 * \ingroup dolimeet
 * \brief   Setup and schema installation page for the Qualiopi training programme PDF (#1071)
 */

// Load DoliMeet environment
if (file_exists('../dolimeet.main.inc.php')) {
    require_once __DIR__ . '/../dolimeet.main.inc.php';
} elseif (file_exists('../../dolimeet.main.inc.php')) {
    require_once __DIR__ . '/../../dolimeet.main.inc.php';
} else {
    die('Include of dolimeet main fails');
}

// Load Dolibarr & DoliMeet libraries
require_once DOL_DOCUMENT_ROOT . '/core/lib/admin.lib.php';
require_once __DIR__ . '/../lib/dolimeet.lib.php';
require_once __DIR__ . '/../lib/dolimeet_programme.lib.php';

global $conf, $db, $langs, $user;

saturne_load_langs(['admin', 'products']);
if (isModEnabled('schemas')) {
    $langs->load('schemas@schemas');
}

$action     = GETPOST('action', 'aZ09');
$backtopage = GETPOST('backtopage', 'alpha');

$permissionToRead = $user->hasRight('dolimeet', 'adminpage', 'read');
saturne_check_access($permissionToRead);

/*
 * Actions
 */

if ($action === 'install') {
    $schemaId = dolimeet_programme_install_schema(true);
    if ($schemaId > 0) {
        setEventMessages($langs->trans('ProgSchemaInstalled', $schemaId), []);
    } elseif ($schemaId === 0) {
        setEventMessages($langs->trans('ProgFallbackInstalled'), []);
    } else {
        setEventMessages($langs->trans('ProgInstallError'), [], 'errors');
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

if ($action === 'link_existing') {
    $count = dolimeet_programme_link_existing_services();
    setEventMessages($langs->trans('ProgExistingServicesLinked', $count), []);

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

if ($action === 'save_settings') {
    $primary = trim(GETPOST('DOLIMEET_PROGRAMME_COLOR_PRIMARY', 'alphanohtml'));
    $accent  = trim(GETPOST('DOLIMEET_PROGRAMME_COLOR_ACCENT', 'alphanohtml'));
    $text    = GETPOST('DOLIMEET_PROGRAMME_COMPLAINT_TEXT', 'restricthtml');

    if ($primary !== '' && preg_match('/^#[0-9a-fA-F]{6}$/', $primary)) {
        dolibarr_set_const($db, 'DOLIMEET_PROGRAMME_COLOR_PRIMARY', $primary, 'chaine', 0, '', $conf->entity);
    }
    if ($accent !== '' && preg_match('/^#[0-9a-fA-F]{6}$/', $accent)) {
        dolibarr_set_const($db, 'DOLIMEET_PROGRAMME_COLOR_ACCENT', $accent, 'chaine', 0, '', $conf->entity);
    }
    dolibarr_set_const($db, 'DOLIMEET_PROGRAMME_COMPLAINT_TEXT', $text, 'chaine', 0, '', $conf->entity);

    setEventMessages($langs->trans('SavedConfig'), []);
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

/*
 * View
 */

$title    = $langs->trans('ProgrammeFormationPDF');
$help_url = 'FR:Module_DoliMeet';

saturne_header(0, '', $title, $help_url);

$linkBack = '<a href="' . ($backtopage ?: dol_buildpath('/dolimeet/admin/setup.php', 1)) . '">' . $langs->trans('ProgBackToModuleSetup') . '</a>';
print load_fiche_titre($title, $linkBack, 'title_setup');

$head = dolimeet_admin_prepare_head();
print dol_get_fiche_head($head, 'settings', $title, -1, 'dolimeet_color@dolimeet');

$hasSchemas = dolimeet_programme_has_schemas_module();
$schema     = $hasSchemas ? dolimeet_programme_get_schema() : null;

print load_fiche_titre($langs->trans('ProgTypologyStatusTitle'), '', '');

print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td class="titlefield">' . $langs->trans('Parameter') . '</td>';
print '<td>' . $langs->trans('Value') . '</td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td>' . $langs->trans('ProgSchemasModuleStatus') . '</td>';
print '<td>';
if ($hasSchemas) {
    print '<span class="badge badge-status4">' . $langs->trans('Enabled') . '</span>';
    if ($schema !== null && $schema->id > 0) {
        $schemaUrl = dol_buildpath('/schemas/schema_card.php', 1) . '?id=' . ((int) $schema->id);
        print ' &nbsp; <a href="' . $schemaUrl . '">' . img_picto('', 'object_generic', 'class="pictofixedwidth"') . dol_escape_htmltag($schema->label) . ' (#' . ((int) $schema->id) . ')</a>';
    }
} else {
    print '<span class="badge badge-status1">' . $langs->trans('ProgSchemasFallbackMode') . '</span>';
}
print '</td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td>' . $langs->trans('ProgTypologyUuid') . '</td>';
print '<td><code>' . dol_escape_htmltag(DOLIMEET_PROGRAMME_SCHEMA_UUID) . '</code></td>';
print '</tr>';

print '</table>';

print '<div class="tabsAction">';
print '<a class="butAction" href="' . $_SERVER['PHP_SELF'] . '?action=install&token=' . newToken() . '">' . $langs->trans('ProgReinstallTypologyBtn') . '</a>';
if ($hasSchemas) {
    print '<a class="butAction" href="' . $_SERVER['PHP_SELF'] . '?action=link_existing&token=' . newToken() . '">' . $langs->trans('ProgLinkExistingServicesBtn') . '</a>';
}
print '</div>';

print load_fiche_titre($langs->trans('ProgPdfAppearanceTitle'), '', '');

print '<form method="POST" action="' . $_SERVER['PHP_SELF'] . '">';
print '<input type="hidden" name="token" value="' . newToken() . '">';
print '<input type="hidden" name="action" value="save_settings">';

print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td class="titlefield">' . $langs->trans('Parameter') . '</td>';
print '<td>' . $langs->trans('Value') . '</td>';
print '</tr>';

$primaryColor = getDolGlobalString('DOLIMEET_PROGRAMME_COLOR_PRIMARY', '#1e2a3a');
$accentColor  = getDolGlobalString('DOLIMEET_PROGRAMME_COLOR_ACCENT', '#e4572e');
$complaint    = getDolGlobalString('DOLIMEET_PROGRAMME_COMPLAINT_TEXT', '');

print '<tr class="oddeven">';
print '<td>' . $langs->trans('ProgColorPrimary') . '</td>';
print '<td><input type="color" name="DOLIMEET_PROGRAMME_COLOR_PRIMARY" value="' . dol_escape_htmltag($primaryColor) . '"> <code>' . dol_escape_htmltag($primaryColor) . '</code></td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td>' . $langs->trans('ProgColorAccent') . '</td>';
print '<td><input type="color" name="DOLIMEET_PROGRAMME_COLOR_ACCENT" value="' . dol_escape_htmltag($accentColor) . '"> <code>' . dol_escape_htmltag($accentColor) . '</code></td>';
print '</tr>';

print '<tr class="oddeven">';
print '<td>' . $langs->trans('ProgComplaintText') . '</td>';
print '<td><textarea name="DOLIMEET_PROGRAMME_COMPLAINT_TEXT" rows="2" class="quatrevingtpercent">' . dol_escape_htmltag($complaint) . '</textarea></td>';
print '</tr>';

print '</table>';
print '<div class="tabsAction"><input type="submit" class="butAction" value="' . dol_escape_htmltag($langs->trans('Save')) . '"></div>';
print '</form>';

print dol_get_fiche_end();

llxFooter();
$db->close();
