(function () {
  var config = window.fijnhorstGsbStore;
  if (!config) return;

  var modal = document.getElementById('gangsheet-modal');
  var frame = modal ? modal.querySelector('.gangsheet-frame') : null;
  var openButton = document.querySelector('.gangsheet-open');
  var closeButton = modal ? modal.querySelector('.gangsheet-close') : null;
  var builderOrigin = '';

  function closeModal() {
    if (!modal || !frame) return;
    modal.hidden = true;
    frame.src = 'about:blank';
    document.body.style.overflow = '';
  }

  if (openButton) {
    openButton.addEventListener('click', function () {
      var body = new FormData();
      body.set('action', 'fijnhorst_gsb_create_session');
      body.set('nonce', config.nonce);
      body.set('product_id', String(config.productId));
      openButton.disabled = true;
      fetch(config.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' })
        .then(function (response) { return response.json(); })
        .then(function (payload) {
          if (!payload || !payload.success || !payload.data || !payload.data.embedUrl) {
            var message = payload && payload.data && payload.data.message ? payload.data.message : (config.i18n && config.i18n.openFailed) || 'The builder could not be opened.';
            window.alert(message);
            return;
          }
          builderOrigin = new URL(payload.data.embedUrl).origin;
          frame.src = payload.data.embedUrl;
          modal.hidden = false;
          document.body.style.overflow = 'hidden';
        })
        .catch(function () {
          window.alert((config.i18n && config.i18n.openFailed) || 'The builder could not be opened.');
        })
        .finally(function () {
          openButton.disabled = false;
        });
    });
  }

  if (closeButton) closeButton.addEventListener('click', closeModal);

  window.addEventListener('message', function (event) {
    if (!builderOrigin || event.origin !== builderOrigin) return;
    var data = event.data;
    if (!data || data.source !== 'gangsheet-builder-for-dtf') return;
    if (data.type === 'gangsheet:close') {
      closeModal();
      return;
    }
    if (data.type !== 'gangsheet:add-to-cart' || !data.cartToken) return;
    var body = new FormData();
    body.set('action', 'fijnhorst_gsb_add_to_cart');
    body.set('nonce', config.nonce);
    body.set('product_id', String(config.productId));
    body.set('token', data.cartToken);
    fetch(config.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' })
      .then(function (response) { return response.json(); })
      .then(function (payload) {
        if (!payload || !payload.success) {
          var message = payload && payload.data && payload.data.message ? payload.data.message : (config.i18n && config.i18n.cartFailed) || 'The sheet was not added to the cart.';
          window.alert(message);
          return;
        }
        window.location.href = payload.data.cartUrl;
      })
      .catch(function () {
        window.alert((config.i18n && config.i18n.cartFailed) || 'The sheet was not added to the cart.');
      });
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') closeModal();
  });
}());
