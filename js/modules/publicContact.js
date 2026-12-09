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
  window.dolimeet.publicContact.localizeSessionDates();
};

/**
 * Dates and hours of the sessions in the time zone of the browser, from their timestamps
 *
 * The back office shows them in the time zone of the browser of the user. A public page has no user: the server
 * writes them in the time zone of the server, which may not be the one of the people (UTC on a server, Paris in
 * the office). Without Intl, the text of the server stays
 *
 * @since   23.3.0
 * @version 23.3.0
 *
 * @return {void}
 */
window.dolimeet.publicContact.localizeSessionDates = function localizeSessionDates() {
  const $list = $('.public-contact__sessions');
  if (!$list.length || typeof Intl === 'undefined') {
    return;
  }

  const locale     = document.documentElement.lang || undefined;
  const fromTo     = String($list.data('dateFromTo') || '%s - %s');
  const dayFormat  = { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' };
  const hourFormat = { hour: '2-digit', minute: '2-digit' };
  const format     = (timestamp, options) => new Intl.DateTimeFormat(locale, options).format(new Date(timestamp * 1000));
  const capitalize = (text) => text.charAt(0).toUpperCase() + text.slice(1);

  $list.find('.public-contact__session').each(function () {
    const $session = $(this);
    const start    = parseInt($session.data('start'), 10) || 0;
    const end      = parseInt($session.data('end'), 10) || 0;
    if (start <= 0) {
      return;
    }

    let date = capitalize(format(start, dayFormat));
    if (end > 0 && format(end, dayFormat) !== format(start, dayFormat)) {
      date = fromTo.replace('%s', date).replace('%s', capitalize(format(end, dayFormat)));
    }

    $session.find('.public-contact__session-day').text(format(start, { day: 'numeric' }));
    $session.find('.public-contact__session-month').text(format(start, { month: 'short' }));
    $session.find('.public-contact__session-when-text').text(date);
    $session.find('.public-contact__session-hours-text').text(format(start, hourFormat) + (end > 0 ? ' - ' + format(end, hourFormat) : ''));
  });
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
