const authSelectOne = selector => document.querySelector(selector);
const authSelectAll = selector => [...document.querySelectorAll(selector)];

// Show or hide password fields
authSelectAll('[data-show]').forEach(button => {
  button.addEventListener('click', () => {
    const passwordInput = document.getElementById(button.dataset.show);
    if (!passwordInput) return;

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
    if (!select) return;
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

  function updateCityOptions() {
    fillAddressSelect('city', Object.keys(addressOptions[addressSelects.province.value] || {}));
    fillAddressSelect('district', []);
    fillAddressSelect('village', []);
  }

  function updateDistrictOptions() {
    const province = addressSelects.province.value;
    const city = addressSelects.city.value;
    fillAddressSelect('district', Object.keys((addressOptions[province] || {})[city] || {}));
    fillAddressSelect('village', []);
  }

  function updateVillageOptions() {
    const province = addressSelects.province.value;
    const city = addressSelects.city.value;
    const district = addressSelects.district.value;
    fillAddressSelect('village', ((addressOptions[province] || {})[city] || {})[district] || []);
  }

  fillAddressSelect('province', Object.keys(addressOptions));
  addressSelects.province?.addEventListener('change', updateCityOptions);
  addressSelects.city?.addEventListener('change', updateDistrictOptions);
  addressSelects.district?.addEventListener('change', updateVillageOptions);

  // Quantity stepper for galon count
  const galonInput = document.getElementById('galon');
  customerRegistrationForm.querySelectorAll('[data-d]').forEach(button => {
    button.addEventListener('click', () => {
      if (!galonInput) return;
      const current = parseInt(galonInput.value, 10) || 1;
      const delta = Number(button.dataset.d);
      galonInput.value = Math.min(20, Math.max(1, current + delta));
    });
  });

  function setCustomerFieldError(fieldName, message) {
    const input = customerRegistrationForm.elements[fieldName];
    const messageElement = authSelectOne(`[data-h="${fieldName}"]`);

    if (messageElement) {
      messageElement.textContent = message;
    }
    if (input) {
      input.classList.toggle('is-invalid', Boolean(message));
      input.setAttribute('aria-invalid', message ? 'true' : 'false');
    }
    return message === '';
  }

  function validateAccountDetails() {
    const nameIsValid = setCustomerFieldError(
      'nama_lengkap',
      customerRegistrationForm.elements.nama_lengkap.value.trim().length >= 3
        ? ''
        : 'Nama lengkap minimal 3 karakter.'
    );

    const emailIsValid = setCustomerFieldError(
      'email',
      /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(customerRegistrationForm.elements.email.value.trim())
        ? ''
        : 'Format email tidak valid, contoh: nama@email.com.'
    );

    const passwordIsValid = setCustomerFieldError(
      'password',
      /^(?=.*[A-Za-z])(?=.*\d).{8,}$/.test(customerRegistrationForm.elements.password.value)
        ? ''
        : 'Minimal 8 karakter dengan kombinasi huruf dan angka.'
    );

    const passwordConfirmationIsValid = setCustomerFieldError(
      'konfirmasi',
      customerRegistrationForm.elements.password.value
        && customerRegistrationForm.elements.password.value === customerRegistrationForm.elements.konfirmasi.value
        ? ''
        : 'Konfirmasi password tidak sama.'
    );

    return nameIsValid && emailIsValid && passwordIsValid && passwordConfirmationIsValid;
  }

  function validateDeliveryDetails() {
    const digits = customerRegistrationForm.elements.hp.value.replace(/\D/g, '');
    return setCustomerFieldError(
      'hp',
      /^[0-9]{10,15}$/.test(digits)
        ? ''
        : 'Nomor WhatsApp / HP harus terdiri dari 10–15 digit angka.'
    );
  }

  function showRegistrationStep(stepNumber) {
    authSelectAll('[data-s]').forEach(section => {
      section.hidden = Number(section.dataset.s) !== stepNumber;
    });

    authSelectAll('[data-reg-indicator]').forEach(indicator => {
      const idx = Number(indicator.dataset.regIndicator);
      indicator.classList.toggle('active', idx === stepNumber);
      indicator.classList.toggle('done', idx < stepNumber);
      if (idx === stepNumber) {
        indicator.setAttribute('aria-current', 'step');
      } else {
        indicator.removeAttribute('aria-current');
      }
    });

    const heading = customerRegistrationForm.querySelector(`[data-s="${stepNumber}"] h2`);
    heading?.focus();
  }

  document.getElementById('lanjut')?.addEventListener('click', () => {
    if (validateAccountDetails()) {
      showRegistrationStep(2);
    } else {
      customerRegistrationForm.querySelector('[aria-invalid="true"]')?.focus();
    }
  });

  document.getElementById('kembali')?.addEventListener('click', () => {
    showRegistrationStep(1);
  });

  customerRegistrationForm.addEventListener('submit', event => {
    if (!validateAccountDetails()) {
      event.preventDefault();
      showRegistrationStep(1);
      customerRegistrationForm.querySelector('[aria-invalid="true"]')?.focus();
      return;
    }

    if (!validateDeliveryDetails()) {
      event.preventDefault();
      showRegistrationStep(2);
      customerRegistrationForm.querySelector('[aria-invalid="true"]')?.focus();
    }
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

  function setDepotFieldError(fieldName, message) {
    const input = depotRegistrationWizard.elements[fieldName];
    const errorEl = depotRegistrationWizard.querySelector(`[data-depot-err="${fieldName}"]`);

    if (errorEl) {
      errorEl.textContent = message;
    }
    if (input) {
      input.classList.toggle('is-invalid', Boolean(message));
      input.setAttribute('aria-invalid', message ? 'true' : 'false');
    }
    return message === '';
  }

  function validateDepotStep(stepNumber) {
    if (stepNumber === 1) {
      const ownerOk = setDepotFieldError(
        'nama_pemilik',
        depotRegistrationWizard.elements.nama_pemilik.value.trim().length >= 3
          ? ''
          : 'Nama pemilik minimal 3 karakter.'
      );
      const emailOk = setDepotFieldError(
        'email_pemilik',
        /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(depotRegistrationWizard.elements.email_pemilik.value.trim())
          ? ''
          : 'Format email tidak valid.'
      );
      const pass = depotRegistrationWizard.elements.password_pemilik.value;
      const conf = depotRegistrationWizard.elements.konfirmasi_password.value;
      const passOk = setDepotFieldError(
        'password_pemilik',
        pass.length >= 8 ? '' : 'Password minimal 8 karakter.'
      );
      const confOk = setDepotFieldError(
        'konfirmasi_password',
        pass && pass === conf ? '' : 'Konfirmasi password tidak sama.'
      );
      return ownerOk && emailOk && passOk && confOk;
    }

    if (stepNumber === 2) {
      const depotNameOk = setDepotFieldError(
        'nama_depot',
        depotRegistrationWizard.elements.nama_depot.value.trim().length >= 3
          ? ''
          : 'Nama depot minimal 3 karakter.'
      );
      const digits = depotRegistrationWizard.elements.no_whatsapp.value.replace(/\D/g, '');
      const phoneOk = setDepotFieldError(
        'no_whatsapp',
        /^[0-9]{10,15}$/.test(digits)
          ? ''
          : 'Nomor WhatsApp harus terdiri dari 10–15 digit angka.'
      );
      return depotNameOk && phoneOk;
    }

    if (stepNumber === 3) {
      const provOk = setDepotFieldError(
        'provinsi',
        depotRegistrationWizard.elements.provinsi.value.trim() ? '' : 'Provinsi wajib diisi.'
      );
      const kotaOk = setDepotFieldError(
        'kota',
        depotRegistrationWizard.elements.kota.value.trim() ? '' : 'Kota / Kabupaten wajib diisi.'
      );
      const kecOk = setDepotFieldError(
        'kecamatan',
        depotRegistrationWizard.elements.kecamatan.value.trim() ? '' : 'Kecamatan wajib diisi.'
      );
      const kelOk = setDepotFieldError(
        'kelurahan',
        depotRegistrationWizard.elements.kelurahan.value.trim() ? '' : 'Kelurahan wajib diisi.'
      );
      const alamatOk = setDepotFieldError(
        'alamat_detail',
        depotRegistrationWizard.elements.alamat_detail.value.trim() ? '' : 'Alamat detail depot wajib diisi.'
      );
      return provOk && kotaOk && kecOk && kelOk && alamatOk;
    }

    if (stepNumber === 4) {
      const galonPrice = Number(depotRegistrationWizard.elements.harga_galon.value);
      const gasPrice = Number(depotRegistrationWizard.elements.harga_gas.value);
      const galonOk = setDepotFieldError(
        'harga_galon',
        galonPrice >= 0 ? '' : 'Harga galon tidak boleh negatif.'
      );
      const gasOk = setDepotFieldError(
        'harga_gas',
        gasPrice >= 0 ? '' : 'Harga gas tidak boleh negatif.'
      );
      return galonOk && gasOk;
    }

    return true;
  }

  function showDepotRegistrationStep(stepNumber) {
    currentDepotStep = stepNumber;

    depotSteps.forEach(step => {
      step.hidden = Number(step.dataset.depotStep) !== stepNumber;
    });

    depotStepIndicators.forEach(indicator => {
      const idx = Number(indicator.dataset.depotIndicator);
      indicator.classList.toggle('active', idx === stepNumber);
      indicator.classList.toggle('done', idx < stepNumber);

      if (idx === stepNumber) {
        indicator.setAttribute('aria-current', 'step');
      } else {
        indicator.removeAttribute('aria-current');
      }
    });

    depotSteps[stepNumber - 1]?.querySelector('h2')?.focus();
  }

  function updateDescriptionCharacterCount() {
    if (!depotDescription || !descriptionCharacterCount) return;
    descriptionCharacterCount.textContent =
      `${depotDescription.value.length} / ${depotDescription.maxLength}`;
  }

  depotRegistrationWizard.querySelectorAll('[data-depot-next]').forEach(button => {
    button.addEventListener('click', () => {
      if (!validateDepotStep(currentDepotStep)) {
        depotSteps[currentDepotStep - 1]?.querySelector('[aria-invalid="true"]')?.focus();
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
    for (let step = 1; step <= depotSteps.length; step += 1) {
      if (!validateDepotStep(step)) {
        event.preventDefault();
        showDepotRegistrationStep(step);
        depotSteps[step - 1]?.querySelector('[aria-invalid="true"]')?.focus();
        return;
      }
    }
  });

  depotDescription?.addEventListener('input', updateDescriptionCharacterCount);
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
