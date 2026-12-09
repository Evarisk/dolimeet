/* Copyright (C) 2025 EVARISK <technique@evarisk.com>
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
 * \file    js/modules/publicContact.js
 * \ingroup dolimeet
 * \brief   JavaScript public contact file
 */

'use strict';

/**
 * Init public contact JS
 *
 * @since   21.0.0
 * @version 21.0.0
 */
window.dolimeet.publicContact = {};

/**
 * Public contact init
 *
 * @since   21.0.0
 * @version 21.0.0
 *
 * @return {void}
 */
window.dolimeet.publicContact.init = function init() {
  window.dolimeet.publicContact.event();
};

/**
 * Public contact event initialization. Binds all necessary event listeners
 *
 * @since   21.0.0
 * @version 21.0.0
 *
 * @return {void}
 */
window.dolimeet.publicContact.event = function initializeEvents() {
  $(document).on('click', '#addContact', window.dolimeet.publicContact.addContactRow);
  $(document).on('click', '.remove-btn', window.dolimeet.publicContact.removeContactRow);
  $(document).on('input', '.firstname, .lastname, .email', window.dolimeet.publicContact.updateButtonState);
};

/**
 * Add contact row: a copy of the first row, emptied, so that it keeps the fields and the translated texts of the page
 *
 * @since   21.0.0
 * @version 23.3.0
 *
 * @return {void}
 */
window.dolimeet.publicContact.addContactRow = function addContactRow() {
  const $newRow = $('#contactsList .contact-row').first().clone();

  $newRow.find('input').val('');
  $('#contactsList').append($newRow);
  $newRow.find('input').first().trigger('focus');

  window.dolimeet.publicContact.updateButtonState();
};

/**
 * Remove contact row, the last one stays
 *
 * @since   21.0.0
 * @version 23.3.0
 *
 * @return {void}
 */
window.dolimeet.publicContact.removeContactRow = function removeContactRow() {
  const $this       = $(this);
  const $contactRow = $('#contactsList .contact-row');

  if ($contactRow.length > 1) {
    $this.closest('.contact-row').remove();
    window.dolimeet.publicContact.updateButtonState();
  }
};

/**
 * Enable the save button once every row has its first name, last name and email
 *
 * @since   21.3.0
 * @version 23.3.0
 *
 * @return {void}
 */
window.dolimeet.publicContact.updateButtonState = function updateButtonState() {
  let allLinesFilled = true;

  // Pour chaque ligne de contact
  $(".contact-row").each(function () {
    let firstname = $.trim($(this).find('.firstname').val());
    let lastname = $.trim($(this).find('.lastname').val());
    let email = $.trim($(this).find('.email').val());

    if (firstname === "" || lastname === "" || email === "") {
      allLinesFilled = false;
      return false; // stoppe la boucle si une ligne est incomplète
    }
  });

  $(".btn-save").prop("disabled", !allLinesFilled);

  if (allLinesFilled) {
    $(".btn-save").removeClass('button-disable').prop('disabled', false);
  } else {
    $(".btn-save").addClass('button-disable').prop('disabled', true);
  }
};
