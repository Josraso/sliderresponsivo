/**
 * Slider Responsivo - back office
 */
(function ($) {
  'use strict';

  var cfg = window.sliderResponsivoAdmin || { url: '', i18n: {}, maxSize: 0 };
  var t = function (k, d) { return (cfg.i18n && cfg.i18n[k]) || d; };

  function notify(ok, msg) {
    if (ok && typeof window.showSuccessMessage === 'function') {
      window.showSuccessMessage(msg);
    } else if (!ok && typeof window.showErrorMessage === 'function') {
      window.showErrorMessage(msg);
    } else if ($.growl) {
      $.growl[ok ? 'notice' : 'error']({ title: '', message: msg });
    }
  }

  function call(action, data, method) {
    return $.ajax({
      url: cfg.url + '&srAction=' + encodeURIComponent(action),
      method: method || 'POST',
      data: data || {},
      dataType: 'json',
      cache: false
    });
  }

  /* ---------- lista ---------- */
  function initSortable() {
    var $body = $('#sr-table tbody');
    if (!$body.length || !$.fn.sortable) {
      return;
    }
    $body.sortable({
      axis: 'y',
      handle: '.sr-handle',
      placeholder: 'sr-placeholder',
      forcePlaceholderSize: true,
      helper: function (e, tr) {
        var $orig = tr.children();
        var $h = tr.clone();
        $h.children().each(function (i) { $(this).width($orig.eq(i).width()); });
        return $h;
      },
      update: function () {
        var order = [];
        $body.children('tr').each(function (i) {
          order.push($(this).data('id'));
          $(this).find('.sr-pos').text(i + 1);
        });
        call('positions', { order: order }).done(function (r) {
          notify(r && r.success, r && r.success ? t('positionsUpdated', 'OK') : t('positionsError', 'Error'));
        }).fail(function () { notify(false, t('positionsError', 'Error')); });
      }
    });
  }

  function initStatus() {
    $(document).on('click', '#sliderresponsivo-admin .sr-toggle-status', function (e) {
      e.preventDefault();
      var $a = $(this);
      call('toggleStatus', { id_image: $a.data('id') }).done(function (r) {
        if (!r || !r.success) {
          notify(false, (r && r.message) || t('statusError', 'Error'));
          return;
        }
        var on = parseInt(r.status, 10) === 1;
        $a.toggleClass('action-enabled', on).toggleClass('action-disabled', !on)
          .attr('title', on ? t('enabled', 'On') : t('disabled', 'Off'))
          .find('i').attr('class', on ? 'icon-check' : 'icon-remove');
        notify(true, t('statusUpdated', 'OK'));
      }).fail(function () { notify(false, t('statusError', 'Error')); });
    });

    $(document).on('click', '#sliderresponsivo-admin .sr-delete', function (e) {
      if (!window.confirm(t('confirmDelete', '?'))) {
        e.preventDefault();
      }
    });
  }

  /* ---------- formulario ---------- */
  function showForm(edit) {
    $('#sr-form').toggleClass('is-edit', !!edit);
    $('#sr-form-title').text(edit ? t('editTitle', 'Edit') : t('addTitle', 'Add'));
    $('#sr-list').hide();
    $('#sr-form').show();
    $('html, body').animate({ scrollTop: $('#sliderresponsivo-admin').offset().top - 120 }, 200);
  }

  function hideForm() {
    $('#sr-form').hide();
    $('#sr-list').show();
  }

  function resetForm() {
    var form = document.getElementById('sr-form');
    if (form) {
      form.reset();
    }
    $('#sr-id').val(0);
    $('#sr-form .sr-preview').attr('src', '').hide();
    $('#sr-form .sr-drop').removeClass('has-image');
    $('#sr-form .sr-remove').hide().find('input').prop('checked', false);
    $('#sr-active_on').prop('checked', true);
  }

  function setPreview(id, src) {
    var $img = $('#' + id);
    if (src) {
      $img.attr('src', src).show().closest('.sr-drop').addClass('has-image');
    } else {
      $img.attr('src', '').hide().closest('.sr-drop').removeClass('has-image');
    }
  }

  function fill(img) {
    $('#sr-id').val(img.id_image);
    $('#sr-url').val(img.url);
    $(parseInt(img.active, 10) ? '#sr-active_on' : '#sr-active_off').prop('checked', true);
    setPreview('sr-prev-desktop', img.desktop_url);
    setPreview('sr-prev-mobile', img.mobile_url !== img.desktop_url ? img.mobile_url : '');
    $.each(img.languages || {}, function (idLang, d) {
      $('#sr-title-' + idLang).val(d.title);
      $('#sr-alt-' + idLang).val(d.alt);
      $('#sr-description-' + idLang).val(d.description);
      $.each(['desktop', 'mobile'], function (_, type) {
        var url = d[type + '_url'];
        setPreview('sr-prev-' + type + '-' + idLang, url);
        $('#sr-remove-' + type + '-' + idLang).toggle(!!url);
      });
    });
  }

  function initForm() {
    $('#sr-add, #sr-add-bottom').on('click', function (e) {
      e.preventDefault();
      resetForm();
      showForm(false);
    });

    $('#sr-cancel').on('click', function (e) {
      e.preventDefault();
      resetForm();
      hideForm();
    });

    $(document).on('click', '#sliderresponsivo-admin .sr-edit', function (e) {
      e.preventDefault();
      var id = $(this).data('id');
      resetForm();
      call('getImage', { id_image: id }, 'GET').done(function (r) {
        if (r && r.success) {
          fill(r.image);
          showForm(true);
        } else {
          notify(false, (r && r.message) || t('loadError', 'Error'));
        }
      }).fail(function () { notify(false, t('loadError', 'Error')); });
    });

    // cambiar el idioma de los campos traducibles (igual que los formularios nativos)
    $(document).on('click', '#sr-form .sr-lang-switch', function (e) {
      e.preventDefault();
      var lang = $(this).data('lang');
      $('#sr-form .sr-lang-field').hide().filter('.lang-' + lang).show();
    });

    // vista previa, tamaño y arrastrar y soltar
    $(document).on('change', '#sr-form .sr-file', function () {
      var input = this;
      var file = input.files && input.files[0];
      var previewId = $(input).data('preview');
      if (!file) {
        return;
      }
      if (cfg.maxSize && file.size > cfg.maxSize) {
        notify(false, t('tooBig', 'Too big'));
        input.value = '';
        return;
      }
      var reader = new FileReader();
      reader.onload = function (ev) { setPreview(previewId, ev.target.result); };
      reader.readAsDataURL(file);
      $(input).closest('.col-md-6').find('.sr-remove input').prop('checked', false);
    });
    $(document).on('dragenter dragover', '#sr-form .sr-drop', function () { $(this).addClass('is-over'); });
    $(document).on('dragleave drop', '#sr-form .sr-drop', function () { $(this).removeClass('is-over'); });

    // no enviar dos veces
    $('#sr-form').on('submit', function () {
      $('#sr-save').prop('disabled', true);
    });
  }

  $(function () {
    if (!$('#sliderresponsivo-admin').length) {
      return;
    }
    initSortable();
    initStatus();
    initForm();
  });
})(jQuery);
