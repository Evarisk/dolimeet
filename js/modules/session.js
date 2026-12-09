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
 *
 * Library javascript to enable Browser notifications
 */

/**
 * \file    js/session.js
 * \ingroup dolimeet
 * \brief   JavaScript session file for module DoliMeet
 */

'use strict';

/**
 * Init session JS
 *
 * @memberof DoliMeet_Session
 *
 * @since   1.2.0
 * @version 1.2.0
 *
 * @type {Object}
 */
window.dolimeet.session = {};

/**
 * Session init
 *
 * @memberof DoliMeet_Session
 *
 * @since   1.2.0
 * @version 1.2.0
 *
 * @returns {void}
 */
window.dolimeet.session.init = function() {
    window.dolimeet.session.event();
};

/**
 * Session event
 *
 * @memberof DoliMeet_Session
 *
 * @since   1.2.0
 * @version 1.2.0
 *
 * @returns {void}
 */
window.dolimeet.session.event = function() {
  $(document).on('change', '#fk_soc', window.dolimeet.session.reloadField);
  $(document).on('change', '#session_form #model', window.dolimeet.session.reloadFieldModel);
  $(document).on('change', '#element_type', window.dolimeet.session.reloadFieldElementType);
  $('#date_start, #date_starthour, #date_startmin, #date_end, #date_endhour, #date_endmin').change(function () {
    setTimeout(function () {
      window.dolimeet.session.getDiffTimestamp();
    }, 100);
  });

  // Label of a template of a service, kept in step with the naming chart as long as it was not typed (#787)
  $(document).on('input', '#session_form #label', function () {
    $(this).attr('data-typed', '1');
  });
  $(document).on('change', '#session_form #position, #session_form #date_starthour, #session_form #date_startmin', window.dolimeet.session.updateTemplateLabel);
};

/**
 * Label of a template training session of a service, after the naming chart {Service} - J{position} - {Morning|Afternoon}
 *
 * The chart comes from #dolimeet-template-naming, printed by the creation form of a template of a service only. A label
 * typed by the user is left as is.
 *
 * @memberof DoliMeet_Session
 *
 * @since   23.3.0
 * @version 23.3.0
 *
 * @returns {void}
 */
window.dolimeet.session.updateTemplateLabel = function() {
  const $naming = $('#dolimeet-template-naming');
  const $label  = $('#session_form #label');
  if (!$naming.length || !$label.length || $label.attr('data-typed') === '1') {
    return;
  }

  const afternoon   = String($naming.attr('data-afternoon') || '14:00').split(':');
  const start       = (parseInt($('#date_starthour').val(), 10) || 0) * 60 + (parseInt($('#date_startmin').val(), 10) || 0);
  const isAfternoon = start >= (parseInt(afternoon[0], 10) || 0) * 60 + (parseInt(afternoon[1], 10) || 0);
  const position    = parseInt($('#session_form #position').val(), 10) || 0;

  $label.val($naming.attr('data-service') + ' - J' + position + ' - ' + $naming.attr(isAfternoon ? 'data-afternoon-label' : 'data-morning-label'));
};

/**
 * Session reload field
 *
 * @memberof DoliMeet_Session
 *
 * @since   1.2.0
 * @version 1.2.0
 *
 * @returns {void}
 */
window.dolimeet.session.reloadField = function() {
  let form     = document.getElementById('session_form');
  let formData = new FormData(form);

  let token          = window.saturne.toolbox.getToken();
  let querySeparator = window.saturne.toolbox.getQuerySeparator(document.URL);

  let field = formData.get('fk_soc');
  if (field == -1) {
    field = 0;
  }

  let actionPost = ''

  if (!document.URL.match('action=')) {
    let action = formData.get('action')
    if (action == 'add') {
      actionPost = '&action=create'
    } else if (action == 'update') {
      actionPost = '&action=edit'
    }
  }

  $.ajax({
    url: document.URL + querySeparator + "fk_soc=" + field + "&token=" + token + actionPost,
    type: "POST",
    processData: false,
    contentType: false,
    success: function(resp) {
      $('.field_fk_project').replaceWith($(resp).find('.field_fk_project'));
      $('.field_fk_contrat').replaceWith($(resp).find('.field_fk_contrat'));
    },
    error: function() {}
  });
};


/**
 * Reload model field
 *
 * @memberof DoliMeet_Session
 *
 * @since   1.5.0
 * @version 1.5.0
 *
 * @returns {void}
 */
window.dolimeet.session.reloadFieldModel = function() {
  let token          = window.saturne.toolbox.getToken();
  let querySeparator = window.saturne.toolbox.getQuerySeparator(document.URL);
  let field          = this.checked ? 'on' : 'off';

  $.ajax({
    url: document.URL + querySeparator + 'model=' + field + '&token=' + token,
    type: 'POST',
    processData: false,
    contentType: false,
    success: function(resp) {
      $('.fiche').replaceWith($(resp).find('.fiche'));
    },
    error: function() {}
  });
};

/**
 * Reload specific field element_type and fk_element
 *
 * @memberof DoliMeet_Session
 *
 * @since   1.5.0
 * @version 1.5.0
 *
 * @returns {void}
 */
window.dolimeet.session.reloadFieldElementType = function() {
  let token          = window.saturne.toolbox.getToken();
  let querySeparator = window.saturne.toolbox.getQuerySeparator(document.URL);
  let field          = $(this).val();
  let modelField     = $('#model').is(':checked') ? 'on' : 'off';

  window.saturne.loader.display($('.field_element_type'));
  window.saturne.loader.display($('.field_fk_element'));

  $.ajax({
    url: document.URL + querySeparator + 'model=' + modelField + '&element_type=' + field + '&token=' + token,
    type: 'POST',
    processData: false,
    contentType: false,
    success: function(resp) {
      $('.field_element_type').replaceWith($(resp).find('.field_element_type'));
      $('.field_fk_element').replaceWith($(resp).find('.field_fk_element'));
    },
    error: function() {}
  });
};

/**
 * get time diff between start and end date
 *
 * @memberof DoliMeet_Session
 *
 * @since   1.5.0
 * @version 1.5.0
 *
 * @returns {void}
 */
window.dolimeet.session.getDiffTimestamp = function() {
  let dateStartDay   = $('#date_startday').val();
  let dateStartMonth = $('#date_startmonth').val();
  let dateStartYear  = $('#date_startyear').val();
  let dateStartHour  = $('#date_starthour').val() > 0 ? $('#date_starthour').val() : 0;
  let dateStartMin   = $('#date_startmin').val() > 0 ? $('#date_startmin').val() : 0;

  let dateEndDay   = $('#date_endday').val();
  let dateEndMonth = $('#date_endmonth').val();
  let dateEndYear  = $('#date_endyear').val();
  let dateEndHour  = $('#date_endhour').val() > 0 ? $('#date_endhour').val() : 0;
  let dateEndMin   = $('#date_endmin').val() > 0 ? $('#date_endmin').val() : 0;

  if (dateStartYear !== '' && dateStartMonth !== '' && dateStartDay !== '' && dateEndYear !== '' && dateEndMonth !== '' && dateEndDay !== '') {
    let dateStart = new Date(dateStartYear, dateStartMonth - 1, dateStartDay, dateStartHour, dateStartMin);
    let dateEnd   = new Date(dateEndYear, dateEndMonth - 1, dateEndDay, dateEndHour, dateEndMin);

    let diffTimeStamp      = (dateEnd.getTime() - dateStart.getTime()) / 3600000;
    let diffTimeStampInMin = ((dateEnd.getTime() - dateStart.getTime()) / 60000);
    if (diffTimeStamp > 0) {
      $('input[name="durationhour"]').val((diffTimeStampInMin - (diffTimeStampInMin % 60)) / 60);
      $('input[name="durationmin"]').val(Math.abs((diffTimeStampInMin % 60)));
    } else {
      $('input[name="durationhour"]').val(0);
      $('input[name="durationmin"]').val(0);
    }
  }
};
