(function ($) {
  var i18n = (window.fijnhorstGsbAdmin && window.fijnhorstGsbAdmin.i18n) || {};
  function t(key, fallback) { return i18n[key] || fallback; }

  function row(option, table, index) {
    return (
      '<tr>' +
      '<td><input type="hidden" name="' + option + '[' + table + '][' + index + '][id]" value="" />' +
      '<input type="text" name="' + option + '[' + table + '][' + index + '][label]" value="" /></td>' +
      '<td><input type="number" step="0.01" min="0" name="' + option + '[' + table + '][' + index + '][width]" value="" /></td>' +
      '<td><input type="number" step="0.01" min="0" name="' + option + '[' + table + '][' + index + '][height]" value="" /></td>' +
      '<td><input type="text" name="' + option + '[' + table + '][' + index + '][price]" value="" /></td>' +
      '<td><button type="button" class="button-link gangsheet-remove-row">' + $('<span>').text(t('remove', 'Remove')).html() + '</button></td>' +
      '</tr>'
    );
  }

  $(document).on('click', '.gangsheet-add-row', function () {
    var table = $(this).data('table');
    var option = $(this).data('option');
    var index = Date.now();
    $('#' + table + ' tbody').append(row(option, table, index));
  });

  $(document).on('click', '.gangsheet-remove-row', function () {
    $(this).closest('tr').remove();
  });

  $('#gangsheet-logo-pick').on('click', function (event) {
    event.preventDefault();
    var frame = wp.media({
      title: t('logoTitle', 'Shop logo'),
      multiple: false,
      library: { type: 'image' }
    });
    frame.on('select', function () {
      var attachment = frame.state().get('selection').first().toJSON();
      $('#fijnhorst_gsb_logo_id').val(attachment.id);
      $('#fijnhorst_gsb_logo_url').val(attachment.url);
      $('.gangsheet-logo-preview').attr('src', attachment.url).prop('hidden', false);
    });
    frame.open();
  });
}(jQuery));
