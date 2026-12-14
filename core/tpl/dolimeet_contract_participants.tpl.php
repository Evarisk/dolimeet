<?php
/* Copyright (C) 2026 EVARISK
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
 * \file    core/tpl/dolimeet_contract_participants.tpl.php
 * \ingroup dolimeet
 * \brief   Participants of a training agreement, printed in the status area of the contract card by the
 *          moreHtmlStatus hook. Expects $participantGroups (translation key of the group => roles, each with its
 *          picto, label, contacts [name, url], showCount, add and optional contactType), $publicContactUrl (empty
 *          when the public registration is off), $contactsTabUrl and $moduleLogoUrl.
 */

// The template is required from a hook method, the globals it leans on have to be imported first
global $conf, $langs;

// Protection to avoid direct call of template
if (empty($conf) || !is_object($conf)) {
    print 'Error, template page can be called as an URL';
    exit;
}

if (empty($participantGroups)) {
    return;
}

// Names shown on the row of a role, the others behind a "+N" badge leading to the contacts tab
$maxShownNames = 2;
$isFirstGroup  = true; ?>

<div class="dolimeet-participants">
    <?php foreach ($participantGroups as $groupLabel => $roles) :
        $missingRoles = count(array_filter($roles, function ($role) {
            return empty($role['contacts']);
        })); ?>
        <div class="dolimeet-participants__group">
            <span class="dolimeet-participants__group-title">
                <?php if ($isFirstGroup) : ?>
                    <img class="dolimeet-participants__logo" src="<?php echo dol_escape_htmltag($moduleLogoUrl); ?>" alt="">
                <?php endif; ?>
                <?php echo dol_escape_htmltag($langs->trans($groupLabel)); ?>
            </span>
            <?php if ($missingRoles > 0) : ?>
                <span class="dolimeet-participants__to-complete"><?php echo dol_escape_htmltag($langs->trans('ContractRolesToComplete', $missingRoles)); ?></span>
            <?php endif; ?>
        </div>

        <?php foreach ($roles as $role) :
            $numberOfContacts = count($role['contacts']); ?>
            <div class="dolimeet-participants__row<?php echo $numberOfContacts == 0 ? ' dolimeet-participants__row--missing' : ''; ?>">
                <i class="fas <?php echo $role['picto']; ?>"></i>
                <span class="dolimeet-participants__role">
                    <?php echo dol_escape_htmltag($langs->trans($role['label'])); ?>
                    <?php if ($role['showCount']) : ?>
                        <span class="dolimeet-participants__count"><?php echo $numberOfContacts; ?></span>
                    <?php endif; ?>
                </span>
                <span class="dolimeet-participants__value">
                    <?php if ($numberOfContacts == 0) : ?>
                        <a class="dolimeet-participants__add" href="<?php echo dol_escape_htmltag($contactsTabUrl); ?>"<?php echo !empty($role['contactType']) ? ' title="' . dol_escape_htmltag($langs->trans($role['contactType'])) . '"' : ''; ?>>
                            <i class="fas fa-plus"></i> <?php echo dol_escape_htmltag($langs->trans($role['add'])); ?>
                        </a>
                    <?php else :
                        $shownContacts = array_slice($role['contacts'], 0, $maxShownNames);
                        $otherContacts = array_slice($role['contacts'], $maxShownNames);
                        $links         = [];
                        foreach ($shownContacts as $contact) {
                            $links[] = '<a href="' . dol_escape_htmltag($contact['url']) . '">' . dol_escape_htmltag($contact['name']) . '</a>';
                        }
                        echo implode(', ', $links);
                        if (!empty($otherContacts)) : ?>
                            <a class="dolimeet-participants__count" href="<?php echo dol_escape_htmltag($contactsTabUrl); ?>" title="<?php echo dol_escape_htmltag(implode(', ', array_column($otherContacts, 'name'))); ?>">+<?php echo count($otherContacts); ?></a>
                        <?php endif;
                    endif; ?>
                </span>
            </div>
        <?php endforeach; ?>

        <?php if ($isFirstGroup && $publicContactUrl !== '') : ?>
            <div class="dolimeet-participants__row">
                <i class="fas fa-link"></i>
                <span class="dolimeet-participants__role"><?php echo dol_escape_htmltag($langs->trans('PublicAddContact')); ?></span>
                <span class="dolimeet-participants__value">
                    <a class="dolimeet-participants__pill" href="<?php echo dol_escape_htmltag($publicContactUrl); ?>" target="_blank" rel="noopener" title="<?php echo dol_escape_htmltag($publicContactUrl); ?>">
                        <i class="fas fa-external-link-alt"></i> <?php echo dol_escape_htmltag($langs->trans('ContractOpenLink')); ?>
                    </a>
                    <?php // Copy handled by the clipboard script of Dolibarr, the icon printed first by the stylesheet
                    echo showValueWithClipboardCPButton($publicContactUrl, 0, $langs->transnoentities('Copy')); ?>
                </span>
            </div>
        <?php endif;
        $isFirstGroup = false;
    endforeach; ?>
</div>
