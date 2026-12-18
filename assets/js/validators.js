/* ==========================================================================
   Client-side Form Validation & Live Calculators (UX Enhancement)
   Validate on blur, then on input after first error. Focus first invalid.
   ========================================================================== */

window.PortalValidators = (function () {
  'use strict';

  var rules = {
    required: function (val, label) {
      return val.trim().length > 0 ? '' : (label + ' is required.');
    },
    email: function (val) {
      if (!val.trim()) return 'Email address is required.';
      var re = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
      return re.test(val.trim()) ? '' : 'Enter a valid email address (e.g., student@domain.com).';
    },
    mobile: function (val, label) {
      if (!val.trim()) return (label || 'Mobile number') + ' is required.';
      return /^[6-9]\d{9}$/.test(val.trim())
        ? ''
        : 'Enter a 10-digit ' + (label || 'mobile number').toLowerCase() + ' starting with 6-9.';
    },
    pin: function (val) {
      if (!val.trim()) return 'PIN code is required.';
      return /^[1-9]\d{5}$/.test(val.trim()) ? '' : 'Enter a valid 6-digit PIN code (cannot start with 0).';
    },
    percentage: function (val) {
      if (!val.trim()) return 'Percentage / CGPA equivalent is required.';
      var num = parseFloat(val);
      if (isNaN(num) || num < 35 || num > 100) {
        return 'Enter a valid percentage between 35.00 and 100.00.';
      }
      return '';
    },
    password: function (val) {
      if (!val) return 'Password is required.';
      if (val.length < 8) return 'Password must be at least 8 characters.';
      if (!/[A-Za-z]/.test(val) || !/\d/.test(val)) {
        return 'Include at least one letter and one number.';
      }
      return '';
    },
    minlen: function (val, label, param) {
      var min = parseInt(param, 10) || 1;
      return val.trim().length >= min ? '' : (label + ' must be at least ' + min + ' characters.');
    }
  };

  function validateField(el) {
    var ruleAttr = el.getAttribute('data-rules');
    if (!ruleAttr) return true;

    var label = el.getAttribute('data-label') || 'This field';
    var val = el.value || '';
    var parts = ruleAttr.split('|');
    var errMsg = '';

    for (var i = 0; i < parts.length; i++) {
      var seg = parts[i].split(':');
      var name = seg[0];
      var param = seg[1] || '';

      if (name === 'match') {
        var target = document.getElementById(param);
        if (target && val !== target.value) {
          errMsg = label + ' does not match.';
          break;
        }
      } else if (rules[name]) {
        errMsg = rules[name](val, label, param);
        if (errMsg) break;
      }
    }

    setFieldError(el, errMsg);
    return errMsg === '';
  }

  function setFieldError(el, message) {
    var errEl = document.getElementById(el.id + '_error') || el.parentElement.querySelector('.field-error');
    if (message) {
      el.classList.add('is-invalid');
      el.setAttribute('aria-invalid', 'true');
      if (errEl) {
        errEl.textContent = message;
        errEl.classList.add('show');
      }
    } else {
      el.classList.remove('is-invalid');
      el.removeAttribute('aria-invalid');
      if (errEl) {
        errEl.textContent = '';
        errEl.classList.remove('show');
      }
    }
  }

  function attachValidation(formEl) {
    if (!formEl) return;
    var fields = formEl.querySelectorAll('[data-rules]');
    fields.forEach(function (field) {
      field.addEventListener('blur', function () {
        field.dataset.touched = '1';
        validateField(field);
      });
      field.addEventListener('input', function () {
        if (field.dataset.touched === '1' || field.classList.contains('is-invalid')) {
          validateField(field);
        }
      });
      field.addEventListener('change', function () {
        if (field.dataset.touched === '1' || field.classList.contains('is-invalid')) {
          validateField(field);
        }
      });
    });
  }

  function validateContainer(containerEl, summaryEl) {
    var fields = containerEl.querySelectorAll('[data-rules]');
    var firstInvalid = null;
    var errors = [];

    fields.forEach(function (field) {
      if (field.disabled) return;
      field.dataset.touched = '1';
      if (!validateField(field)) {
        if (!firstInvalid) firstInvalid = field;
        var errEl = document.getElementById(field.id + '_error') || field.parentElement.querySelector('.field-error');
        if (errEl && errEl.textContent) {
          errors.push(errEl.textContent);
        }
      }
    });

    if (summaryEl) {
      if (errors.length) {
        summaryEl.innerHTML = '';
        var title = document.createElement('strong');
        title.textContent = 'Please fix the highlighted fields:';
        var ul = document.createElement('ul');
        ul.className = 'mb-0 mt-1 ps-3 small';
        errors.slice(0, 5).forEach(function (msg) {
          var li = document.createElement('li');
          li.textContent = msg;
          ul.appendChild(li);
        });
        summaryEl.appendChild(title);
        summaryEl.appendChild(ul);
        summaryEl.classList.add('show');
      } else {
        summaryEl.classList.remove('show');
        summaryEl.innerHTML = '';
      }
    }

    if (firstInvalid) {
      firstInvalid.focus();
      return false;
    }
    return true;
  }

  function showServerErrors(formEl, fieldErrors, summaryEl, topMessage) {
    var firstEl = null;
    if (fieldErrors && typeof fieldErrors === 'object') {
      Object.keys(fieldErrors).forEach(function (key) {
        var el = formEl.querySelector('[name="' + key + '"]');
        if (el) {
          el.dataset.touched = '1';
          setFieldError(el, fieldErrors[key]);
          if (!firstEl) firstEl = el;
        }
      });
    }
    if (summaryEl) {
      summaryEl.textContent = topMessage || 'Please review the errors below.';
      summaryEl.classList.add('show');
    }
    if (firstEl) firstEl.focus();
  }

  return {
    attachValidation: attachValidation,
    validateContainer: validateContainer,
    validateField: validateField,
    setFieldError: setFieldError,
    showServerErrors: showServerErrors
  };
})();
