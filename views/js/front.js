(function () {
  'use strict';

  function uuid() {
    if (window.crypto && window.crypto.getRandomValues) {
      var data = new Uint8Array(16);
      window.crypto.getRandomValues(data);
      return Array.prototype.map.call(data, function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
    }
    return String(Date.now()) + String(Math.random()).slice(2);
  }

  function postForm(form, callback) {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', form.action, true);
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.onreadystatechange = function () {
      if (xhr.readyState !== 4) {
        return;
      }
      var data = {};
      try {
        data = JSON.parse(xhr.responseText || '{}');
      } catch (e) {
        data = { success: false, errors: ['Invalid server response.'] };
      }
      callback(data);
    };
    xhr.send(new FormData(form));
  }

  function bindConfiguratorForms() {
    document.querySelectorAll('.cartpreset-config-form').forEach(function (form) {
      if (form.dataset.cartpresetBound === '1') {
        return;
      }
      form.dataset.cartpresetBound = '1';
      form.addEventListener('submit', function (event) {
        event.preventDefault();
        var uuidInput = form.querySelector('input[name="request_uuid"]');
        if (uuidInput) {
          uuidInput.value = uuid();
        }
        var errors = form.querySelector('.cartpreset-errors');
        if (errors) {
          errors.textContent = '';
        }
        postForm(form, function (response) {
          if (response.success) {
            if (window.cartpresetRedirectToCart && response.cart_url) {
              window.location.href = response.cart_url;
              return;
            }
            window.location.reload();
            return;
          }
          if (errors) {
            errors.textContent = (response.errors || ['Could not add preset.']).join(' ');
          }
        });
      });
    });
  }

  function bindInstanceForms() {
    document.querySelectorAll('.cartpreset-instance-action').forEach(function (form) {
      if (form.dataset.cartpresetBound === '1') {
        return;
      }
      form.dataset.cartpresetBound = '1';
      form.addEventListener('submit', function (event) {
        event.preventDefault();
        postForm(form, function (response) {
          if (response.success || response.refresh) {
            window.location.reload();
          }
        });
      });
    });
  }

  function markComponentLines() {
    if (!window.cartpresetHideComponentLines) {
      return;
    }
    document.querySelectorAll('.cartpreset-component-marker').forEach(function (marker) {
      var row = marker.closest('.cart-item') || marker.closest('.product-line-grid');
      if (row) {
        row.classList.add('cartpreset-managed-component-line');
      }
    });
  }

  function interceptShellNativeButtons() {
    var ids = window.cartpresetShellProductIds || [];
    if (!ids.length) {
      return;
    }
    document.querySelectorAll('[data-button-action="add-to-cart"], .add-to-cart').forEach(function (button) {
      var form = button.closest('form');
      if (!form) {
        return;
      }
      var idInput = form.querySelector('input[name="id_product"]');
      var productId = idInput ? parseInt(idInput.value, 10) : 0;
      if (ids.indexOf(productId) === -1) {
        return;
      }
      button.textContent = button.textContent || 'Configure';
      button.addEventListener('click', function (event) {
        var configurator = document.querySelector('.cartpreset-configurator[data-cartpreset-id]');
        if (configurator) {
          event.preventDefault();
          configurator.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      }, true);
    });
  }

  function init() {
    bindConfiguratorForms();
    bindInstanceForms();
    markComponentLines();
    interceptShellNativeButtons();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
