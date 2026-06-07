(function () {
  'use strict';

  var shellProductIds = (window.cartpresetShellProductIds || []).map(function (id) {
    return parseInt(id, 10);
  });

  if (!shellProductIds.length || !window.cartpresetAddUrl) {
    return;
  }

  function isShellProduct(idProduct) {
    return shellProductIds.indexOf(parseInt(idProduct, 10)) !== -1;
  }

  function getFormProductId(form) {
    var input = form.querySelector('[name="id_product"]');
    return input ? parseInt(input.value, 10) : 0;
  }

  function getFormQuantity(form) {
    var input = form.querySelector('[name="qty"], [name="quantity_wanted"], #quantity_wanted');
    var quantity = input ? parseInt(input.value, 10) : 1;
    return quantity > 0 ? quantity : 1;
  }

  function uuid() {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
      return window.crypto.randomUUID().replace(/-/g, '');
    }

    return String(Date.now()) + String(Math.random()).replace(/\D/g, '').slice(0, 12);
  }

  function setBusy(form, busy) {
    var buttons = form.querySelectorAll('[type="submit"], [data-button-action="add-to-cart"], .add-to-cart');
    buttons.forEach(function (button) {
      button.disabled = busy;
      button.classList.toggle('cartpreset-loading', busy);
    });
  }

  function addPreset(form) {
    var idProduct = getFormProductId(form);
    if (!isShellProduct(idProduct)) {
      return false;
    }

    setBusy(form, true);

    var body = new URLSearchParams();
    body.append('id_product_shell', String(idProduct));
    body.append('quantity', String(getFormQuantity(form)));
    body.append('request_uuid', uuid());
    body.append('token', window.cartpresetFrontToken || '');

    fetch(window.cartpresetAddUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: body.toString()
    })
      .then(function (response) {
        return response.json().then(function (json) {
          json.httpStatus = response.status;
          return json;
        });
      })
      .then(function (payload) {
        var event;
        if (typeof window.CustomEvent === 'function') {
          event = new CustomEvent('cartpreset:added', { detail: payload });
          document.dispatchEvent(event);
        }

        if (payload.success && window.prestashop && typeof window.prestashop.emit === 'function') {
          window.prestashop.emit('updateCart', {
            reason: { linkAction: 'cartpreset-add' },
            resp: payload
          });
        }

        if (payload.success && window.cartpresetRedirectToCart && payload.redirect_url) {
          window.location.href = payload.redirect_url;
          return;
        }

        if (!payload.success) {
          window.alert(payload.message || 'The cart preset could not be added.');
        }
      })
      .catch(function () {
        window.alert('The cart preset could not be added.');
      })
      .finally(function () {
        setBusy(form, false);
      });

    return true;
  }

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!(form instanceof HTMLFormElement)) {
      return;
    }

    var idProduct = getFormProductId(form);
    if (!isShellProduct(idProduct)) {
      return;
    }

    event.preventDefault();
    event.stopPropagation();
    addPreset(form);
  }, true);

  document.addEventListener('click', function (event) {
    var target = event.target instanceof Element
      ? event.target.closest('[data-button-action="add-to-cart"], .add-to-cart')
      : null;

    if (!target) {
      return;
    }

    var form = target.closest('form');
    if (!form || !isShellProduct(getFormProductId(form))) {
      return;
    }

    event.preventDefault();
    event.stopPropagation();
    addPreset(form);
  }, true);
}());
