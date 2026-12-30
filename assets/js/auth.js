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

const EMSIFA_BASE_URL = 'https://www.emsifa.com/api-wilayah-indonesia/v2';

/**
 * Initializes cascading Indonesian region selects (provinsi -> kota -> kecamatan -> kelurahan)
 * using the Emsifa v2 static JSON API. Option values store region names while data-id stores IDs.
 */
function initEmsifaAddressCascade(selects) {
  const { province, city, district, village } = selects;
  if (!province || !city || !district || !village) return;

  const labels = {
    province: 'provinsi',
    city: 'kota / kabupaten',
    district: 'kecamatan',
    village: 'kelurahan',
  };

  function resetSelect(selectEl, placeholderText, disabled = true) {
    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = placeholderText;
    selectEl.replaceChildren(placeholder);
    selectEl.disabled = disabled;
  }

  function populateSelect(selectEl, items, labelKey, initialValue = '') {
    resetSelect(selectEl, `Pilih ${labels[labelKey]}`, false);
    items.forEach(item => {
      const option = document.createElement('option');
      option.value = item.name;
      option.textContent = item.name;
      option.dataset.id = item.id;
      if (initialValue && item.name.toLowerCase() === initialValue.toLowerCase()) {
        option.selected = true;
      }
      selectEl.appendChild(option);
    });
  }

  async function fetchRegions(endpoint) {
    const response = await fetch(`${EMSIFA_BASE_URL}/${endpoint}`, {
      headers: { Accept: 'application/json' },
    });
    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`);
    }
    return response.json();
  }

  async function loadLevel(selectEl, endpoint, labelKey, initialValue = '') {
    resetSelect(selectEl, `Memuat ${labels[labelKey]}...`, true);
    try {
      const payload = await fetchRegions(endpoint);
      const items = Array.isArray(payload)
        ? payload
        : (Array.isArray(payload?.data) ? payload.data : []);
      populateSelect(selectEl, items, labelKey, initialValue);
    } catch (error) {
      console.error(`[Emsifa API] Gagal memuat ${labels[labelKey]}:`, error);
      resetSelect(selectEl, `Gagal memuat ${labels[labelKey]}`, false);
    }
  }

  function getSelectedId(selectEl) {
    const selected = selectEl.options[selectEl.selectedIndex];
    return selected?.dataset?.id || '';
  }

  async function handleProvinceChange(preserveInitial = false) {
    const provId = getSelectedId(province);
    resetSelect(city, `Pilih ${labels.city}`, true);
    resetSelect(district, `Pilih ${labels.district}`, true);
    resetSelect(village, `Pilih ${labels.village}`, true);
    if (!provId) return;

    const initCity = preserveInitial ? (city.dataset.initialValue || '') : '';
    await loadLevel(city, `regencies/${encodeURIComponent(provId)}.json`, 'city', initCity);
    if (preserveInitial && getSelectedId(city)) {
      await handleCityChange(true);
    }
  }

  async function handleCityChange(preserveInitial = false) {
    const cityId = getSelectedId(city);
    resetSelect(district, `Pilih ${labels.district}`, true);
    resetSelect(village, `Pilih ${labels.village}`, true);
    if (!cityId) return;

    const initDistrict = preserveInitial ? (district.dataset.initialValue || '') : '';
    await loadLevel(district, `districts/${encodeURIComponent(cityId)}.json`, 'district', initDistrict);
    if (preserveInitial && getSelectedId(district)) {
      await handleDistrictChange(true);
    }
  }

  async function handleDistrictChange(preserveInitial = false) {
    const districtId = getSelectedId(district);
    resetSelect(village, `Pilih ${labels.village}`, true);
    if (!districtId) return;

    const initVillage = preserveInitial ? (village.dataset.initialValue || '') : '';
    await loadLevel(village, `villages/${encodeURIComponent(districtId)}.json`, 'village', initVillage);
  }

  province.addEventListener('change', () => {
    handleProvinceChange(false);
  });
  city.addEventListener('change', () => {
    handleCityChange(false);
  });
  district.addEventListener('change', () => {
    handleDistrictChange(false);
  });

  (async () => {
    resetSelect(city, `Pilih ${labels.city}`, true);
    resetSelect(district, `Pilih ${labels.district}`, true);
    resetSelect(village, `Pilih ${labels.village}`, true);
    const initProv = province.dataset.initialValue || '';
    await loadLevel(province, 'provinces.json', 'province', initProv);
    if (getSelectedId(province)) {
      await handleProvinceChange(true);
    }
  })();
}

// Customer registration form
const customerRegistrationForm = document.getElementById('reg');

if (customerRegistrationForm) {
  initEmsifaAddressCascade({
    province: document.getElementById('prov'),
    city: document.getElementById('kota'),
    district: document.getElementById('kec'),
    village: document.getElementById('kel'),
  });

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

  initEmsifaAddressCascade({
    province: document.getElementById('provinsi'),
    city: document.getElementById('kota'),
    district: document.getElementById('kecamatan'),
    village: document.getElementById('kelurahan'),
  });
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
      const latVal = Number(depotRegistrationWizard.elements.latitude?.value ?? '');
      const lngVal = Number(depotRegistrationWizard.elements.longitude?.value ?? '');
      const coordsOk =
        depotRegistrationWizard.elements.latitude?.value.trim() !== '' &&
        depotRegistrationWizard.elements.longitude?.value.trim() !== '' &&
        Number.isFinite(latVal) &&
        Number.isFinite(lngVal) &&
        !(latVal === 0 && lngVal === 0);
      const mapPickerEl = depotRegistrationWizard.querySelector('[data-depot-map-picker]');
      if (mapPickerEl) {
        mapPickerEl.classList.toggle('is-invalid', !coordsOk);
      }
      const mapErrEl = authSelectOne('[data-depot-err="lokasi_peta"]');
      if (mapErrEl) {
        mapErrEl.textContent = coordsOk ? '' : 'Silakan klik lokasi depot Anda pada peta.';
      }
      return provOk && kotaOk && kecOk && kelOk && alamatOk && coordsOk;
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

    if (stepNumber === 3 && typeof window.refreshDepotMapPickers === 'function') {
      window.refreshDepotMapPickers();
    }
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
