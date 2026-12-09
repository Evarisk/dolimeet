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
  $(document).on('input', '.contact-row .form-field', window.dolimeet.publicContact.updateButtonState);
  $(document).on('click', '.public-contact__more', window.dolimeet.publicContact.showMoreSessions);
};

/**
 * Enable the add button once the row has its first name, last name and email
 *
 * @since   21.3.0
 * @version 23.3.0
 *
 * @return {void}
 */
window.dolimeet.publicContact.updateButtonState = function updateButtonState() {
  const $row   = $(this).closest('.contact-row');
  const filled = $row.find('.form-field').toArray().every((field) => field.value.trim() !== '');

  $row.find('.btn-save').toggleClass('button-disable', !filled).prop('disabled', !filled);
};

/**
 * Show the sessions hidden after the first ones, then remove the button
 *
 * @since   23.3.0
 * @version 23.3.0
 *
 * @return {void}
 */
window.dolimeet.publicContact.showMoreSessions = function showMoreSessions() {
  $(this).prev('.public-contact__sessions').addClass('is-expanded');
  $(this).remove();
};
