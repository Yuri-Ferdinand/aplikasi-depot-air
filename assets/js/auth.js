const authSelectOne = selector => document.querySelector(selector);
const authSelectAll = selector => [...document.querySelectorAll(selector)];

// Show or hide password fields
authSelectAll('[data-show]').forEach(button => {
  button.addEventListener('click', () => {
    const passwordInput = document.getElementById(button.dataset.show);
    const shouldShowPassword = passwordInput.type === 'password';

    passwordInput.type = shouldShowPassword ? 'text' : 'password';
    button.textContent = shouldShowPassword ? 'Sembunyikan' : 'Tampilkan';
  });
});

// Customer registration form
const customerRegistrationForm = document.getElementById('reg');

if (customerRegistrationForm) {
  const addressOptions = {
    'Kepulauan Riau': {
      Batam: {
        'Batam Kota': ['Belian', 'Taman Baloi'],
        Sekupang: ['Tanjung Pinggir', 'Patam Lestari'],
      },
      Tanjungpinang: {
        'Bukit Bestari': ['Tanjungpinang Timur'],
      },
    },
  };

  const addressSelects = {
    province: document.getElementById('prov'),
    city: document.getElementById('kota'),
    district: document.getElementById('kec'),
    village: document.getElementById('kel'),
  };

  const addressSelectLabels = {
    province: 'provinsi',
    city: 'kota / kabupaten',
    district: 'kecamatan',
    village: 'kelurahan',
  };

  function fillAddressSelect(selectName, options) {
    const select = addressSelects[selectName];
    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = `Pilih ${addressSelectLabels[selectName]}`;

    select.replaceChildren(placeholder);

    options.forEach(optionText => {
      const option = document.createElement('option');
      option.textContent = optionText;
      select.appendChild(option);
    });

  }

  function getCities(province) {
    return Object.keys(addressOptions[province] || {});
  }

  function getDistricts(province, city) {
    return Object.keys((addressOptions[province] || {})[city] || {});
  }

  function getVillages(province, city, district) {
    return ((addressOptions[province] || {})[city] || {})[district] || [];
  }

  function updateCityOptions() {
    fillAddressSelect('city', getCities(addressSelects.province.value));
    fillAddressSelect('district', []);
    fillAddressSelect('village', []);
  }

  function updateDistrictOptions() {
    const province = addressSelects.province.value;
    const city = addressSelects.city.value;

    fillAddressSelect('district', getDistricts(province, city));
    fillAddressSelect('village', []);
  }

  function updateVillageOptions() {
    const province = addressSelects.province.value;
    const city = addressSelects.city.value;
    const district = addressSelects.district.value;

    fillAddressSelect('village', getVillages(province, city, district));
  }

  fillAddressSelect('province', Object.keys(addressOptions));

  addressSelects.province.addEventListener('change', updateCityOptions);
  addressSelects.city.addEventListener('change', updateDistrictOptions);
  addressSelects.district.addEventListener('change', updateVillageOptions);

  function setValidationMessage(fieldName, message) {
    const input = customerRegistrationForm.elements[fieldName];
    const messageElement = authSelectOne(`[data-h="${fieldName}"]`);

    messageElement.textContent = message;
    messageElement.className = `h ${message ? 'e' : ''}`;
    input.classList.toggle('inv', Boolean(message));

    return message === '';
  }

  function validateAccountDetails() {
    const nameIsValid = setValidationMessage(
      'nama_lengkap',
      customerRegistrationForm.elements.nama_lengkap.value.trim().length >= 3
        ? ''
        : 'Nama lengkap minimal 3 karakter.'
    );

    const emailIsValid = setValidationMessage(
      'email',
      /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(customerRegistrationForm.elements.email.value)
        ? ''
        : 'Format email tidak valid, contoh: nama@email.com'
    );

    const passwordIsValid = setValidationMessage(
      'password',
      /^(?=.*[A-Za-z])(?=.*\d).{8,}$/.test(customerRegistrationForm.elements.password.value)
        ? ''
        : 'Minimal 8 karakter, kombinasi huruf dan angka'
    );

    const passwordConfirmationIsValid = setValidationMessage(
      'konfirmasi',
      customerRegistrationForm.elements.password.value
        && customerRegistrationForm.elements.password.value === customerRegistrationForm.elements.konfirmasi.value
        ? ''
        : 'Password tidak sama'
    );

    return nameIsValid
      && emailIsValid
      && passwordIsValid
      && passwordConfirmationIsValid;
  }

  function showRegistrationStep(stepNumber) {
    authSelectAll('[data-s]').forEach(section => {
      section.hidden = Number(section.dataset.s) !== stepNumber;
    });

    authSelectAll('.st li:not(.ln)').forEach((step, index) => {
      step.classList.toggle('on', index < stepNumber);
    });

    authSelectAll('.reg-side-progress li').forEach((step, index) => {
      step.classList.toggle('active', index === stepNumber - 1);
    });
  }

  document.getElementById('lanjut').addEventListener('click', () => {
    if (validateAccountDetails()) {
      showRegistrationStep(2);
    }
  });

  customerRegistrationForm.addEventListener('submit', event => {
    event.preventDefault();

    if (!validateAccountDetails()) {
      showRegistrationStep(1);
      return;
    }

    const invalidField = [...customerRegistrationForm.elements].find(
      field => field.willValidate && !field.checkValidity()
    );

    if (invalidField) {
      const step = invalidField.closest('[data-s]');
      if (step) {
        showRegistrationStep(Number(step.dataset.s));
      }
      invalidField.reportValidity();
      return;
    }

    const feedback = document.getElementById('registrasiPelangganFeedback');
    feedback.textContent =
      'Data registrasi pelanggan siap dikirim. Menunggu integrasi backend.';
    feedback.className = 'registration-feedback success';
    feedback.hidden = false;
  });

  document.getElementById('kembali').addEventListener('click', () => {
    showRegistrationStep(1);
  });

}

// Depot registration wizard
const depotRegistrationWizard = document.getElementById('depotWizard');

if (depotRegistrationWizard) {
  const depotSteps = [...depotRegistrationWizard.querySelectorAll('[data-depot-step]')];
  const depotStepIndicators = authSelectAll('[data-depot-indicator]');
  const depotDescription = document.getElementById('deskripsi');
  const descriptionCharacterCount = document.getElementById('char-counter');
  let currentDepotStep = 1;

  function showDepotRegistrationStep(stepNumber) {
    currentDepotStep = stepNumber;

    depotSteps.forEach(step => {
      step.hidden = Number(step.dataset.depotStep) !== stepNumber;
    });

    depotStepIndicators.forEach(indicator => {
      const isActiveStep = Number(indicator.dataset.depotIndicator) === stepNumber;
      indicator.classList.toggle('active', isActiveStep);
      indicator.querySelector('.step-circle').classList.toggle('active', isActiveStep);

      if (isActiveStep) {
        indicator.setAttribute('aria-current', 'step');
      } else {
        indicator.removeAttribute('aria-current');
      }
    });

    depotSteps[stepNumber - 1].querySelector('h2').focus();
  }

  function updateDescriptionCharacterCount() {
    descriptionCharacterCount.textContent =
      `${depotDescription.value.length} / ${depotDescription.maxLength}`;
  }

  const passwordPemilik = document.getElementById('password_pemilik');
  const passwordConfirmation = document.getElementById('konfirmasi_password');

  function validateDepotPasswordConfirmation() {
    if (!passwordPemilik || !passwordConfirmation) {
      return;
    }

    passwordConfirmation.setCustomValidity(
      passwordPemilik.value && passwordPemilik.value !== passwordConfirmation.value
        ? 'Password tidak sama.'
        : ''
    );
  }

  passwordPemilik?.addEventListener('input', validateDepotPasswordConfirmation);
  passwordConfirmation?.addEventListener('input', validateDepotPasswordConfirmation);

  depotRegistrationWizard.querySelectorAll('[data-depot-next]').forEach(button => {
    button.addEventListener('click', () => {
      const currentSection = depotSteps[currentDepotStep - 1];
      const invalidField = [...currentSection.querySelectorAll('input, textarea, select')]
        .find(field => field.willValidate && !field.checkValidity());

      if (invalidField) {
        invalidField.reportValidity();
        return;
      }

      validateDepotPasswordConfirmation();
      if (passwordConfirmation?.validationMessage) {
        passwordConfirmation.reportValidity();
        return;
      }

      const nextStep = Math.min(depotSteps.length, currentDepotStep + 1);
      showDepotRegistrationStep(nextStep);
    });
  });

  depotRegistrationWizard.querySelectorAll('[data-depot-prev]').forEach(button => {
    button.addEventListener('click', () => {
      const previousStep = Math.max(1, currentDepotStep - 1);
      showDepotRegistrationStep(previousStep);
    });
  });

  depotRegistrationWizard.addEventListener('submit', event => {
    event.preventDefault();

    const invalidField = [...depotRegistrationWizard.elements].find(
      field => field.willValidate && !field.checkValidity()
    );

    if (invalidField) {
      event.preventDefault();
      const step = invalidField.closest('[data-depot-step]');
      if (step) {
        showDepotRegistrationStep(Number(step.dataset.depotStep));
      }
      invalidField.reportValidity();
      return;
    }

    const feedback = document.getElementById('registrasiDepotFeedback');
    feedback.textContent =
      'Pengajuan registrasi depot siap dikirim. Menunggu integrasi backend.';
    feedback.className = 'registration-feedback success';
    feedback.hidden = false;
  });

  depotDescription.addEventListener('input', updateDescriptionCharacterCount);
  updateDescriptionCharacterCount();

  depotRegistrationWizard.querySelectorAll('[data-schedule]').forEach(button => {
    button.addEventListener('click', () => {
      depotRegistrationWizard.querySelectorAll('[data-schedule]').forEach(option => {
        option.classList.toggle('active', option === button);
      });
    });
  });

  showDepotRegistrationStep(1);
}
