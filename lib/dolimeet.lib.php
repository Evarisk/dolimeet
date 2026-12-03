<?php
/* Copyright (C) 2021-2023 EVARISK <technique@evarisk.com>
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
 * \file    lib/dolimeet.lib.php
 * \ingroup dolimeet
 * \brief   Library files with common functions for Admin conf
 */

/**
 * Prepare admin pages header
 *
 * @return array $head Array of tabs
 */
function dolimeet_admin_prepare_head(): array
{
    // Global variables definitions
    global $conf, $langs;

    // Load translation files required by the page
    saturne_load_langs();

    // Initialize values
    $h    = 0;
    $head = [];

    $sessionObjectTypes = ['meeting' => 'comments', 'audit' => 'tasks', 'trainingsession' => 'people-arrows'];
    foreach ($sessionObjectTypes as $sessionObjectType => $picto) {
        if (!getDolGlobalInt('DOLIMEET_' . dol_strtoupper($sessionObjectType) . '_MENU_ENABLED')) {
            continue;
        }

        $imgPicto = img_picto('', 'fontawesome_' . $picto . '_fas', 'class="pictofixedwidth"');

        $head[$h][0] = dol_buildpath('/saturne/admin/object.php', 1) . '?module_name=DoliMeet&object_type=' . $sessionObjectType;
        $head[$h][1] = $conf->browser->layout == 'classic' ? $imgPicto . $langs->transnoentities(dol_ucfirst($sessionObjectType)) : $imgPicto;
        $head[$h][2] = $sessionObjectType;
        $h++;
    }

    $head[$h][0] = dol_buildpath('dolimeet/admin/questionnaire.php', 1);
    $head[$h][1] = $conf->browser->layout == 'classic' ? '<i class="fas fa-poll pictofixedwidth"></i>' . $langs->trans('Questionnaires') : '<i class="fas fa-poll"></i>';
    $head[$h][2] = 'questionnaire';
    $h++;

    $head[$h][0] = dol_buildpath('saturne/admin/publicinterface.php', 1) . '?module_name=DoliMeet';
    $head[$h][1] = $conf->browser->layout == 'classic' ? '<i class="fas fa-globe pictofixedwidth"></i>' . $langs->trans('PublicInterface') : '<i class="fas fa-globe"></i>';
    $head[$h][2] = 'publicinterface';
    $h++;

    $head[$h][0] = dol_buildpath('dolimeet/admin/financial_and_pedagogical_report.php', 1);
    $head[$h][1] = $conf->browser->layout == 'classic' ? '<i class="fas fa-file-alt pictofixedwidth"></i>' . $langs->trans('FinancialAndPedagogicalReport') : '<i class="fas fa-file-alt"></i>';
    $head[$h][2] = 'financial_and_pedagogical_report';
    $h++;

    $head[$h][0] = dol_buildpath('/saturne/admin/documents.php?module_name=DoliMeet', 1);
    $head[$h][1] = $conf->browser->layout != 'phone' ? '<i class="fas fa-file-alt pictofixedwidth"></i>' . $langs->trans('YourDocuments') : '<i class="fas fa-file-alt"></i>';
    $head[$h][2] = 'documents';
    $h++;

    $head[$h][0] = dol_buildpath('/dolimeet/admin/setup.php', 1);
    $head[$h][1] = $conf->browser->layout != 'phone' ? '<i class="fas fa-cog pictofixedwidth"></i>' . $langs->trans('ModuleSettings') : '<i class="fas fa-cog"></i>';
    $head[$h][2] = 'settings';
    $h++;

    $head[$h][0] = dol_buildpath('/saturne/admin/about.php?module_name=DoliMeet', 1);
    $head[$h][1] = $conf->browser->layout != 'phone' ? '<i class="fab fa-readme pictofixedwidth"></i>' . $langs->trans('About') : '<i class="fab fa-readme"></i>';
    $head[$h][2] = 'about';
    $h++;

    complete_head_from_modules($conf, $langs, null, $head, $h, 'dolimeet@dolimeet');

    complete_head_from_modules($conf, $langs, null, $head, $h, 'dolimeet@dolimeet', 'remove');

    // One tab per group (#1069); the settings, public interface, documents and about tabs go in the group that Saturne
    // gives every module
    return saturne_admin_head_set_groups($head, [
        'sessions' => [
            'label' => $langs->trans('TabGroupSessions'),
            'picto' => 'fas fa-calendar-alt',
            'tabs'  => array_keys($sessionObjectTypes),
        ],
    ]);
}
