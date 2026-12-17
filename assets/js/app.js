// Shared helpers
const selectAll = selector => [...document.querySelectorAll(selector)];

function normalizeWhatsAppNumber(value) {
  let digits = value.replace(/\D/g, '');

  if (digits.startsWith('0')) {
    digits = `62${digits.slice(1)}`;
  } else if (digits.startsWith('8')) {
    digits = `62${digits}`;
  }

  return digits;
}

// Dashboard reminder tabs
const reminderTabs = selectAll('[data-tab]');

reminderTabs.forEach(tab => {
  tab.addEventListener('click', () => {
    reminderTabs.forEach(otherTab => {
      const isSelected = otherTab === tab;
      otherTab.classList.toggle('on', isSelected);
      otherTab.setAttribute('aria-selected', isSelected);
    });

    selectAll('[data-panel]').forEach(panel => {
      panel.hidden = panel.dataset.panel !== tab.dataset.tab;
    });

    document.getElementById('mode').value = tab.dataset.tab;
  });
});

// Customer order history: search, filters, sorting, pagination, and details
const historyTableBody = document.getElementById('rows');

if (historyTableBody) {
  const rowsPerPage = 10;
  const allHistoryRows = [...historyTableBody.rows];
  const historySearch = document.getElementById('cari');
  const statusFilter = document.getElementById('fStatus');
  const productFilter = document.getElementById('fProduk');
  const sortOrder = document.getElementById('fUrut');
  const emptyMessage = document.getElementById('kosong');
  const resultsInfo = document.getElementById('info');
  const pagination = document.getElementById('pages');
  let currentPage = 1;

  function getFilteredHistoryRows() {
    const searchTerm = historySearch.value.trim().toLowerCase();
    const selectedStatus = statusFilter.value;
    const selectedProduct = productFilter.value;

    return allHistoryRows.filter(row => {
      const matchesSearch = !searchTerm || row.dataset.search.includes(searchTerm);
      const matchesStatus = !selectedStatus || row.dataset.status === selectedStatus;
      const productsInOrder = row.dataset.produk.split('|');
      const matchesProduct = !selectedProduct || productsInOrder.includes(selectedProduct);

      return matchesSearch && matchesStatus && matchesProduct;
    });
  }
  function sortHistoryRows(rows) {
    const oldestFirst = sortOrder.value === 'lama';

    rows.sort((firstRow, secondRow) => {
      const firstTimestamp = Number(firstRow.dataset.ts);
      const secondTimestamp = Number(secondRow.dataset.ts);

      return oldestFirst
        ? firstTimestamp - secondTimestamp
        : secondTimestamp - firstTimestamp;
    });
  }
  function addPageButton(label, pageNumber, options = {}) {
    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = label;
    button.disabled = options.disabled ?? false;

    if (options.ariaLabel) {
      button.setAttribute('aria-label', options.ariaLabel);
    }

    if (options.isCurrentPage) {
      button.setAttribute('aria-current', 'page');
    }

    button.addEventListener('click', () => {
      currentPage = pageNumber;
      renderHistory();
    });

    pagination.appendChild(button);
  }

  function renderPagination(pageCount) {
    pagination.textContent = '';

    if (pageCount <= 1) {
      return;
    }

    addPageButton('‹', currentPage - 1, {
      disabled: currentPage === 1,
      ariaLabel: 'Halaman sebelumnya',
    });

    for (let pageNumber = 1; pageNumber <= pageCount; pageNumber += 1) {
      addPageButton(pageNumber, pageNumber, {
        isCurrentPage: pageNumber === currentPage,
      });
    }

    addPageButton('›', currentPage + 1, {
      disabled: currentPage === pageCount,
      ariaLabel: 'Halaman berikutnya',
    });
  }

  function renderHistory() {
    const filteredRows = getFilteredHistoryRows();
    sortHistoryRows(filteredRows);

    const pageCount = Math.max(1, Math.ceil(filteredRows.length / rowsPerPage));
    currentPage = Math.min(currentPage, pageCount);

    const firstRowIndex = (currentPage - 1) * rowsPerPage;
    const visibleRows = filteredRows.slice(firstRowIndex, firstRowIndex + rowsPerPage);

    allHistoryRows.forEach(row => {
      row.hidden = true;
    });

    visibleRows.forEach((row, index) => {
      row.hidden = false;
      row.cells[0].textContent = firstRowIndex + index + 1;
      historyTableBody.appendChild(row);
    });

    emptyMessage.hidden = filteredRows.length > 0;
    resultsInfo.textContent = filteredRows.length
      ? `Menampilkan ${firstRowIndex + 1}-${Math.min(firstRowIndex + rowsPerPage, filteredRows.length)} dari ${filteredRows.length} pesanan`
      : '';

    renderPagination(pageCount);
  }

  [historySearch, statusFilter, productFilter, sortOrder].forEach(control => {
    control.addEventListener('input', () => {
      currentPage = 1;
      renderHistory();
    });
  });

  renderHistory();

  const orderDetailsDialog = document.getElementById('detail');
  const detailBody = document.getElementById('dBody');
  const closeDetailsButton = document.getElementById('dTutup');
  const detailLabels = {
    id: 'ID Pesanan',
    tanggal: 'Tanggal',
    produk: 'Produk',
    penerima: 'Penerima',
    depot: 'Depot',
    alamat: 'Alamat',
    total: 'Total',
    bayar: 'Pembayaran',
    status: 'Status',
  };

  historyTableBody.addEventListener('click', event => {
    const detailsButton = event.target.closest('[data-detail]');

    if (!detailsButton) {
      return;
    }

    const orderData = JSON.parse(detailsButton.closest('tr').dataset.json);
    detailBody.textContent = '';

    Object.entries(detailLabels).forEach(([key, label]) => {
      const term = document.createElement('dt');
      term.textContent = label;

      const description = document.createElement('dd');
      description.textContent = orderData[key];

      detailBody.append(term, description);
    });

    orderDetailsDialog.showModal();
  });

  closeDetailsButton.addEventListener('click', () => {
    orderDetailsDialog.close();
  });

  orderDetailsDialog.addEventListener('click', event => {
    if (event.target === orderDetailsDialog) {
      orderDetailsDialog.close();
    }
  });
}

// Depot selection on the customer ordering page
const depotChoiceButtons = selectAll('[data-depot-choice]');
const depotChoicePanels = selectAll('[data-depot-panel]');

if (depotChoiceButtons.length) {
  const depotList = document.getElementById('daftarDepot');
  const depotButtons = depotList
    ? [...depotList.querySelectorAll('.depot-result')]
    : [];
  const orderLink = document.getElementById('linkPesan');
  const selectedDepotMessage = document.getElementById('pilihInfo');
  const depotSearch = document.getElementById('cariDepot');
  const noDepotMessage = document.getElementById('depotKosong');
  const locationMessage = document.getElementById('lokasiInfo');
  const locationButton = document.getElementById('lokasi');
  const locationResults = document.getElementById('locationResults');
  const radiusButtons = selectAll('[data-radius]');
  const langgananForm = document.getElementById('langgananForm');
  const langgananFeedback = document.getElementById('langgananFeedback');
  const savedDepotCard = document.getElementById('savedDepot');
  const savedDepotName = document.getElementById('savedDepotName');
  const savedDepotPhone = document.getElementById('savedDepotPhone');
  const useSavedDepotButton = document.getElementById('useSavedDepot');
  let selectedRadius = 3;
  let savedDepot = null;

  function showDepotChoice(choice) {
    depotChoiceButtons.forEach(button => {
      const selected = button.dataset.depotChoice === choice;
      button.classList.toggle('active', selected);
      button.setAttribute('aria-selected', selected);
    });

    depotChoicePanels.forEach(panel => {
      panel.hidden = panel.dataset.depotPanel !== choice;
    });
  }

  function selectDepot(name, phone, href, address = '') {
    orderLink.href = href;
    orderLink.hidden = false;
    selectedDepotMessage.textContent =
      address ? `${name} — ${address}` : name;
  }

  function showLanggananFeedback(message, type = 'success') {
    langgananFeedback.textContent = message;
    langgananFeedback.className = `depot-feedback ${type}`;
    langgananFeedback.hidden = false;
  }

  function loadSavedDepot() {
    const savedDepotJson = localStorage.getItem('hydroflow_langganan');

    if (!savedDepotJson) {
      return;
    }

    try {
      const parsedDepot = JSON.parse(savedDepotJson);

      if (!parsedDepot.name || !parsedDepot.phone) {
        throw new Error('Data depot langganan tidak lengkap.');
      }

      savedDepot = parsedDepot;
      savedDepotName.textContent = parsedDepot.name;
      savedDepotPhone.textContent = parsedDepot.phone;
      savedDepotCard.hidden = false;
    } catch {
      localStorage.removeItem('hydroflow_langganan');
    }
  }

  function applyDepotFilters() {
    const searchTerm = depotSearch.value.trim().toLowerCase();
    let visibleDepotCount = 0;

    depotList.querySelectorAll('li[data-nama]').forEach(depotItem => {
      const matchesSearch = depotItem.dataset.nama.includes(searchTerm);
      const matchesRadius =
        Number(depotItem.dataset.distance) <= selectedRadius;
      const visible = matchesSearch && matchesRadius;

      depotItem.hidden = !visible;

      if (visible) {
        visibleDepotCount += 1;
      }
    });

    noDepotMessage.hidden = visibleDepotCount > 0;
  }

  depotChoiceButtons.forEach(button => {
    button.addEventListener('click', () => {
      showDepotChoice(button.dataset.depotChoice);
    });
  });

  langgananForm.addEventListener('submit', event => {
    event.preventDefault();

    if (!langgananForm.checkValidity()) {
      langgananForm.reportValidity();
      return;
    }

    const name = langgananForm.elements.nama_depot.value.trim();
    const phone = normalizeWhatsAppNumber(
      langgananForm.elements.whatsapp_depot.value
    );

    if (!/^62\d{9,13}$/.test(phone)) {
      showLanggananFeedback(
        'Nomor WhatsApp depot tidak valid. Periksa kembali nomor yang dimasukkan.',
        'warning'
      );
      return;
    }

    const depotData = {
      name,
      phone,
      savedAt: new Date().toISOString(),
    };

    localStorage.setItem('hydroflow_langganan', JSON.stringify(depotData));
    savedDepot = depotData;
    savedDepotName.textContent = name;
    savedDepotPhone.textContent = phone;
    savedDepotCard.hidden = false;
    selectDepot(name, phone, 'pesan.php?depot=langganan');
    showLanggananFeedback(
      'Depot langganan berhasil disimpan. Silakan lanjut ke formulir pemesanan.'
    );
  });

  useSavedDepotButton.addEventListener('click', () => {
    if (!savedDepot) {
      return;
    }

    selectDepot(
      savedDepot.name,
      savedDepot.phone,
      'pesan.php?depot=langganan'
    );
    showLanggananFeedback('Depot langganan siap digunakan.');
  });

  depotButtons.forEach(depotButton => {
    depotButton.addEventListener('click', () => {
      depotButtons.forEach(otherButton => {
        otherButton.setAttribute(
          'aria-pressed',
          otherButton === depotButton
        );
      });

      selectDepot(
        depotButton.dataset.namaDepot,
        depotButton.dataset.phone,
        `pesan.php?depot=${depotButton.dataset.i}`,
        depotButton.dataset.address
      );
    });
  });

  depotSearch.addEventListener('input', applyDepotFilters);

  radiusButtons.forEach(button => {
    button.addEventListener('click', () => {
      selectedRadius = Number(button.dataset.radius);
      radiusButtons.forEach(otherButton => {
        otherButton.classList.toggle('active', otherButton === button);
      });
      applyDepotFilters();
    });
  });

  locationButton.addEventListener('click', () => {
    locationMessage.hidden = false;
    locationMessage.className = 'depot-feedback';

    if (!navigator.geolocation) {
      locationMessage.textContent =
        'Browser ini tidak mendukung akses lokasi.';
      locationMessage.className = 'depot-feedback warning';
      return;
    }

    locationMessage.textContent = 'Mencari lokasi...';

    navigator.geolocation.getCurrentPosition(
      () => {
        locationMessage.textContent =
          'Lokasi terdeteksi. Menampilkan depot dalam radius 1–3 km.';
        locationMessage.className = 'depot-feedback success';
        locationResults.hidden = false;
        applyDepotFilters();
      },
      error => {
        const denied = error.code === error.PERMISSION_DENIED;
        locationMessage.textContent = denied
          ? 'Izin lokasi ditolak. Gunakan depot langganan atau coba lagi.'
          : 'Lokasi tidak dapat dibaca. Coba lagi atau gunakan depot langganan.';
        locationMessage.className = 'depot-feedback warning';
      },
      {
        enableHighAccuracy: true,
        timeout: 10000,
        maximumAge: 300000,
      }
    );
  });

  loadSavedDepot();
  showDepotChoice('langganan');
}

// Four-step order form
const orderWizard = document.getElementById('wizard');

if (orderWizard) {
  const catalog = JSON.parse(document.getElementById('katalog').textContent);
  const orderSteps = [...orderWizard.querySelectorAll('[data-step]')];
  const stepIndicators = [...document.querySelectorAll('#stepper li:not(.line)')];
  const stepLines = [...document.querySelectorAll('#stepper .line')];
  const nextStepButton = document.getElementById('next');
  const previousStepButton = document.getElementById('prev');
  const selectedDepotInfo = document.getElementById('selectedDepot');
  const selectedDepotNameElement =
    document.getElementById('selectedDepotName');
  const selectedDepotPhoneElement =
    document.getElementById('selectedDepotPhone');
  const stepButtonLabels = [
    'Lanjut ke Pilih Layanan',
    'Lanjut ke Detail Pesanan',
    'Lanjut ke Konfirmasi',
    'Kirim Pesanan',
  ];
  let currentOrderStep = 1;

  function loadSelectedDepot() {
    if (selectedDepotInfo.dataset.depotSource !== 'langganan') {
      return;
    }

    const savedDepotJson =
      localStorage.getItem('hydroflow_langganan');

    if (!savedDepotJson) {
      selectedDepotPhoneElement.textContent =
        'Data depot langganan tidak ditemukan.';
      return;
    }

    try {
      const savedDepot = JSON.parse(savedDepotJson);

      if (!savedDepot.name || !savedDepot.phone) {
        throw new Error('Data depot langganan tidak lengkap.');
      }

      selectedDepotInfo.dataset.depotName = savedDepot.name;
      selectedDepotInfo.dataset.depotPhone = savedDepot.phone;
      selectedDepotNameElement.textContent = savedDepot.name;
      selectedDepotPhoneElement.textContent = savedDepot.phone;
    } catch {
      localStorage.removeItem('hydroflow_langganan');
      selectedDepotPhoneElement.textContent =
        'Data depot langganan tidak ditemukan.';
    }
  }

  function getFieldValue(fieldName) {
    return orderWizard.elements[fieldName].value;
  }

  function formatCurrency(amount) {
    return `Rp ${amount.toLocaleString('id-ID')}`;
  }

  function createElement(tagName, className = '', text = '') {
    const element = document.createElement(tagName);

    if (className) {
      element.className = className;
    }

    element.textContent = text;
    return element;
  }

  function setFieldError(fieldName, message) {
    const field = orderWizard.elements[fieldName];
    const errorMessage = document.getElementById(`err-${fieldName}`);

    field.setAttribute('aria-invalid', message ? 'true' : 'false');
    errorMessage.textContent = message;

    return Boolean(message);
  }

  function validateDeliveryDetails() {
    const hasNameError = setFieldError(
      'nama',
      getFieldValue('nama').trim() ? '' : 'Nama penerima wajib diisi.'
    );

    const phoneNumber = getFieldValue('wa').replace(/[\s-]/g, '');
    const hasPhoneError = setFieldError(
      'wa',
      /^(\+62|62|0)8\d{8,12}$/.test(phoneNumber)
        ? ''
        : 'Nomor WhatsApp tidak valid. Contoh: 081234567890.'
    );

    const hasAddressError = setFieldError(
      'alamat',
      getFieldValue('alamat').trim() ? '' : 'Alamat lengkap wajib diisi.'
    );

    if (hasNameError || hasPhoneError || hasAddressError) {
      orderWizard.querySelector('[aria-invalid="true"]').focus();
      return false;
    }

    return true;
  }

  function isWaterOrderSelected() {
    return ['galon', 'keduanya'].includes(getFieldValue('layanan'));
  }

  function isGasOrderSelected() {
    return ['gas', 'keduanya'].includes(getFieldValue('layanan'));
  }

  function getOrderQuantity(fieldName) {
    const quantity = parseInt(getFieldValue(fieldName), 10) || 1;
    return Math.min(20, Math.max(1, quantity));
  }

  function updateDisplayedPrices() {
    const selectedWaterPrice = catalog['Galon Air'][getFieldValue('merk')];
    const selectedGasPrice = catalog['Gas LPG'][getFieldValue('tipe')];

    document.getElementById('pill-galon').textContent =
      `${formatCurrency(selectedWaterPrice)} / galon`;
    document.getElementById('pill-gas').textContent =
      `${formatCurrency(selectedGasPrice)} / tabung`;
  }

  function addSummaryBlock(container, title, stepToEdit) {
    const block = createElement('section', 'sum-blok');
    const heading = createElement('div', 'sum-head');
    const titleText = createElement('b', '', title);
    const editButton = createElement('button', 'ubah', 'Ubah');

    editButton.type = 'button';
    editButton.setAttribute('aria-label', `Ubah ${title}`);
    editButton.addEventListener('click', () => showOrderStep(stepToEdit));

    heading.append(titleText, editButton);
    block.appendChild(heading);
    container.appendChild(block);

    return block;
  }

  function addSummaryRow(block, label, value) {
    const row = createElement('div', 'sum-row');
    row.append(
      createElement('span', '', label),
      createElement('span', '', value)
    );
    block.appendChild(row);
  }

  function addOrderItem(block, itemName, unitPrice, quantity) {
    const itemSubtotal = unitPrice * quantity;
    const item = createElement('div', 'sum-item');
    const itemDescription = createElement('div');

    itemDescription.append(
      createElement('b', '', itemName),
      createElement('small', '', `${quantity} unit x ${formatCurrency(unitPrice)}`)
    );

    item.append(
      itemDescription,
      createElement('b', '', formatCurrency(itemSubtotal))
    );
    block.appendChild(item);

    return itemSubtotal;
  }

  function renderOrderSummary() {
    const summary = document.getElementById('ringkasan');
    summary.textContent = '';

    const deliveryBlock = addSummaryBlock(summary, 'Data Pengiriman', 1);
    addSummaryRow(deliveryBlock, 'Nama Penerima', getFieldValue('nama').trim());
    addSummaryRow(deliveryBlock, 'No. WhatsApp', getFieldValue('wa').trim());
    addSummaryRow(deliveryBlock, 'Alamat Lengkap', getFieldValue('alamat').trim());

    const deliveryNote = getFieldValue('catatan').trim();
    if (deliveryNote) {
      addSummaryRow(deliveryBlock, 'Catatan', deliveryNote);
    }

    const itemsBlock = addSummaryBlock(summary, 'Detail Pesanan & Items', 3);
    let totalPrice = 0;

    if (isWaterOrderSelected()) {
      const waterPrice = catalog['Galon Air'][getFieldValue('merk')];
      totalPrice += addOrderItem(
        itemsBlock,
        getFieldValue('merk'),
        waterPrice,
        getOrderQuantity('jml_galon')
      );
    }

    if (isGasOrderSelected()) {
      const gasPrice = catalog['Gas LPG'][getFieldValue('tipe')];
      totalPrice += addOrderItem(
        itemsBlock,
        getFieldValue('tipe'),
        gasPrice,
        getOrderQuantity('jml_gas')
      );
    }

    const totalRow = createElement('div', 'sum-total');
    totalRow.append(
      createElement('span', '', 'Total Pembayaran'),
      createElement('b', '', formatCurrency(totalPrice))
    );
    itemsBlock.appendChild(totalRow);

    const paymentBlock = addSummaryBlock(summary, 'Pembayaran', 3);
    const paymentMethod = orderWizard.elements['bayar'].selectedOptions[0].textContent;
    addSummaryRow(paymentBlock, 'Metode', paymentMethod);
  }

  function buildWhatsAppMessage() {
    const depotName = selectedDepotInfo.dataset.depotName;
    const items = [];
    let totalPrice = 0;

    if (isWaterOrderSelected()) {
      const waterName = getFieldValue('merk');
      const waterPrice = catalog['Galon Air'][waterName];
      const waterQuantity = getOrderQuantity('jml_galon');
      const waterSubtotal = waterPrice * waterQuantity;

      items.push(
        `- ${waterQuantity} x ${waterName} — ${formatCurrency(waterSubtotal)}`
      );
      totalPrice += waterSubtotal;
    }

    if (isGasOrderSelected()) {
      const gasName = getFieldValue('tipe');
      const gasPrice = catalog['Gas LPG'][gasName];
      const gasQuantity = getOrderQuantity('jml_gas');
      const gasSubtotal = gasPrice * gasQuantity;

      items.push(
        `- ${gasQuantity} x ${gasName} — ${formatCurrency(gasSubtotal)}`
      );
      totalPrice += gasSubtotal;
    }

    const paymentMethod =
      orderWizard.elements.bayar.selectedOptions[0].textContent;
    const note = getFieldValue('catatan').trim();

    return [
      `Halo ${depotName},`,
      '',
      'Saya ingin memesan melalui Hydro Flow.',
      '',
      `Nama pelanggan: ${getFieldValue('nama').trim()}`,
      `WhatsApp pelanggan: ${getFieldValue('wa').trim()}`,
      '',
      'Alamat pengiriman:',
      getFieldValue('alamat').trim(),
      '',
      'Pesanan:',
      ...items,
      '',
      `Total: ${formatCurrency(totalPrice)}`,
      `Metode pembayaran: ${paymentMethod}`,
      `Catatan: ${note || '-'}`,
      '',
      'Mohon konfirmasi ketersediaan dan estimasi pengiriman.',
      'Terima kasih.',
    ].join('\n');
  }

  function showOrderStep(stepNumber) {
    currentOrderStep = stepNumber;

    orderSteps.forEach(step => {
      step.hidden = Number(step.dataset.step) !== stepNumber;
    });

    stepIndicators.forEach((indicator, index) => {
      const isCurrentOrCompleted = index + 1 <= stepNumber;
      indicator.classList.toggle('on', isCurrentOrCompleted);

      if (index + 1 === stepNumber) {
        indicator.setAttribute('aria-current', 'step');
      } else {
        indicator.removeAttribute('aria-current');
      }
    });

    stepLines.forEach((line, index) => {
      line.classList.toggle('on', stepNumber > index + 1);
    });

    previousStepButton.style.visibility = stepNumber === 1 ? 'hidden' : 'visible';
    nextStepButton.textContent = stepButtonLabels[stepNumber - 1];
    nextStepButton.type = stepNumber === 4 ? 'submit' : 'button';
    nextStepButton.classList.toggle('green', stepNumber === 4);

    if (stepNumber === 3) {
      orderWizard.querySelector('[data-sec="galon"]').hidden = !isWaterOrderSelected();
      orderWizard.querySelector('[data-sec="gas"]').hidden = !isGasOrderSelected();
      updateDisplayedPrices();
    }

    if (stepNumber === 4) {
      renderOrderSummary();
    }

    orderSteps[stepNumber - 1].querySelector('h2').focus();
  }

  function goToNextOrderStep() {
    if (currentOrderStep === 1 && !validateDeliveryDetails()) {
      return;
    }

    showOrderStep(currentOrderStep + 1);
  }

  nextStepButton.addEventListener('click', event => {
    if (currentOrderStep < 4) {
      event.preventDefault();
      goToNextOrderStep();
    }
  });

  previousStepButton.addEventListener('click', () => {
    showOrderStep(currentOrderStep - 1);
  });

  orderWizard.addEventListener('submit', event => {
    event.preventDefault();

    if (currentOrderStep < 4) {
      goToNextOrderStep();
      return;
    }

    const phone = normalizeWhatsAppNumber(
      selectedDepotInfo.dataset.depotPhone || ''
    );

    if (!/^62\d{9,13}$/.test(phone)) {
      alert(
        'Nomor WhatsApp depot belum tersedia. Kembali ke halaman pemesanan dan periksa depot yang dipilih.'
      );
      return;
    }

    const message = buildWhatsAppMessage();

    sessionStorage.setItem(
      'hydroflow_pending_order',
      JSON.stringify({
        depotName: selectedDepotInfo.dataset.depotName,
        depotPhone: phone,
        message,
        status: 'disiapkan',
        createdAt: new Date().toISOString(),
      })
    );

    window.location.href =
      `https://wa.me/${phone}?text=${encodeURIComponent(message)}`;
  });

  orderWizard.addEventListener('keydown', event => {
    const isEnterKey = event.key === 'Enter';
    const isTextArea = event.target.tagName === 'TEXTAREA';
    const isButton = event.target.tagName === 'BUTTON';

    if (isEnterKey && currentOrderStep < 4 && !isTextArea && !isButton) {
      event.preventDefault();
      goToNextOrderStep();
    }
  });

  orderWizard.querySelectorAll('[data-qty]').forEach(button => {
    button.addEventListener('click', () => {
      const fieldName = button.dataset.qty;
      const quantityInput = orderWizard.elements[fieldName];
      const currentQuantity = parseInt(quantityInput.value, 10) || 1;
      const changeAmount = Number(button.dataset.delta);

      quantityInput.value = Math.min(20, Math.max(1, currentQuantity + changeAmount));
    });
  });

  ['jml_galon', 'jml_gas'].forEach(fieldName => {
    orderWizard.elements[fieldName].addEventListener('change', event => {
      event.target.value = getOrderQuantity(fieldName);
    });
  });

  ['merk', 'tipe'].forEach(fieldName => {
    orderWizard.elements[fieldName].addEventListener('change', updateDisplayedPrices);
  });

  loadSelectedDepot();
  showOrderStep(1);
}

// Admin: responsive sidebar
const adminSidebarToggle = document.getElementById('adminSidebarToggle');

if (adminSidebarToggle) {
  adminSidebarToggle.addEventListener('click', () => {
    document.getElementById('adminSidebar').classList.toggle('show');
  });
}

// Admin: search and filter rows
const adminRows = document.getElementById('adminRows');

if (adminRows) {
  const adminSearch = document.getElementById('adminSearch');
  const adminFilterControl = document.getElementById('adminFilter');
  const adminFilterButtons = [...document.querySelectorAll('[data-admin-filter]')];
  const adminEmpty = document.getElementById('adminEmpty');
  const adminCountText = document.getElementById('adminCountText');
  const allAdminRows = [...adminRows.rows];

  function getSelectedAdminFilter() {
    const activeChip = adminFilterButtons.find(button =>
      button.classList.contains('active')
    );

    return activeChip?.dataset.adminFilter
      || adminFilterControl?.value
      || 'semua';
  }

  function applyAdminFilters() {
    const searchTerm = adminSearch?.value.trim().toLowerCase() || '';
    const filterValue = getSelectedAdminFilter();
    const filterField = adminFilterControl?.dataset.filterField || 'status';
    let visibleCount = 0;

    allAdminRows.forEach(row => {
      const matchesSearch = !searchTerm || row.dataset.search.includes(searchTerm);
      const rowFilter = row.dataset.filter || row.dataset[filterField] || '';
      const matchesFilter = filterValue === 'semua'
        || rowFilter.split(' ').includes(filterValue);

      row.hidden = !(matchesSearch && matchesFilter);

      if (!row.hidden) {
        visibleCount += 1;
      }
    });

    if (adminEmpty) {
      adminEmpty.hidden = visibleCount > 0;
    }

    if (adminCountText) {
      const label = adminRows.closest('.admin-card')
        ?.querySelector('h2')?.textContent.toLowerCase() || 'data';
      adminCountText.textContent =
        `Menampilkan ${visibleCount} dari ${allAdminRows.length} ${label}`;
    }
  }

  adminSearch?.addEventListener('input', applyAdminFilters);
  adminFilterControl?.addEventListener('change', applyAdminFilters);

  adminFilterButtons.forEach(button => {
    button.addEventListener('click', () => {
      adminFilterButtons.forEach(otherButton => {
        otherButton.classList.toggle('active', otherButton === button);
      });
      applyAdminFilters();
    });
  });

  applyAdminFilters();
}

// Admin: approve or reject depot registration
const verificationModalElement = document.getElementById('verificationModal');

if (verificationModalElement) {
  const verificationModal = new bootstrap.Modal(verificationModalElement);
  const verificationModalText = document.getElementById('verificationModalText');
  const verificationReasonWrap = document.getElementById('verificationReasonWrap');
  const verificationReason = document.getElementById('verificationReason');
  const verificationConfirm = document.getElementById('verificationConfirm');
  let selectedVerificationRow = null;
  let selectedVerificationAction = '';

  document.querySelectorAll('[data-action]').forEach(button => {
    button.addEventListener('click', () => {
      const row = button.closest('tr');
      const depotName = row.cells[2].textContent.trim();
      selectedVerificationRow = row;
      selectedVerificationAction = button.dataset.action;
      const isApproval = selectedVerificationAction === 'approve';

      verificationModalText.textContent = isApproval
        ? `Setujui pengajuan ${depotName}?`
        : `Tolak pengajuan ${depotName}?`;
      verificationReasonWrap.hidden = isApproval;
      verificationReason.value = '';
      verificationConfirm.textContent = isApproval ? 'Setujui' : 'Tolak';
      verificationConfirm.className = isApproval
        ? 'btn btn-success'
        : 'btn btn-danger';
      verificationModal.show();
    });
  });

  verificationConfirm.addEventListener('click', () => {
    if (!selectedVerificationRow) {
      return;
    }

    const isApproval = selectedVerificationAction === 'approve';
    const newStatus = isApproval ? 'disetujui' : 'ditolak';
    const approveButton = selectedVerificationRow.querySelector('[data-action="approve"]');
    const rejectButton = selectedVerificationRow.querySelector('[data-action="reject"]');

    selectedVerificationRow.dataset.status = newStatus;
    approveButton.disabled = isApproval;
    rejectButton.disabled = !isApproval;
    approveButton.classList.toggle('selected', isApproval);
    rejectButton.classList.toggle('selected', !isApproval);

    verificationModal.hide();
    document.getElementById('adminSearch')?.dispatchEvent(new Event('input'));
  });
}

// Admin: photo preview
const photoModalElement = document.getElementById('photoModal');

if (photoModalElement) {
  const photoModal = new bootstrap.Modal(photoModalElement);
  const photoModalName = document.getElementById('photoModalName');

  document.querySelectorAll('[data-photo]').forEach(button => {
    button.addEventListener('click', () => {
      photoModalName.textContent = button.dataset.photoName;
      photoModal.show();
    });
  });
}

// Admin: verified depot detail
const depotDetailModalElement = document.getElementById('depotDetailModal');

if (depotDetailModalElement) {
  const depotDetailModal = new bootstrap.Modal(depotDetailModalElement);
  const depotDetailProducts = document.getElementById('depotDetailProducts');

  document.querySelectorAll('[data-depot-detail]').forEach(button => {
    button.addEventListener('click', () => {
      const depot = JSON.parse(button.dataset.detail);
      document.getElementById('depotDetailTitle').textContent = depot.nama;
      document.getElementById('depotDetailName').textContent = depot.nama;
      document.getElementById('depotDetailOwner').textContent = depot.pemilik;
      document.getElementById('depotDetailAddress').textContent = depot.alamat;
      document.getElementById('depotDetailPhone').textContent = depot.telepon;
      document.getElementById('depotDetailDescription').textContent = depot.deskripsi;
      document.getElementById('depotDetailNote').textContent = depot.catatan || '-';
      depotDetailProducts.textContent = '';

      depot.produk.forEach(product => {
        const item = document.createElement('li');
        const name = document.createElement('span');
        const price = document.createElement('strong');
        name.textContent = product.nama;
        price.textContent = `Rp ${product.harga.toLocaleString('id-ID')}`;
        item.append(name, price);
        depotDetailProducts.appendChild(item);
      });

      depotDetailModal.show();
    });
  });
}

// Admin: toggle user status
document.querySelectorAll('[data-user-toggle]').forEach(button => {
  button.addEventListener('click', () => {
    const row = button.closest('tr');
    const statusBadge = row.querySelector('.admin-status');
    const isActive = row.dataset.status === 'aktif';

    row.dataset.status = isActive ? 'dinonaktifkan' : 'aktif';
    statusBadge.textContent = isActive ? 'Dinonaktifkan' : 'Aktif';
    statusBadge.classList.toggle('active', !isActive);
    statusBadge.classList.toggle('disabled', isActive);
    button.textContent = isActive ? 'Aktifkan' : 'Nonaktifkan';
    button.classList.toggle('btn-outline-danger', !isActive);
    button.classList.toggle('btn-outline-success', isActive);
  });
});

// Admin: order detail
const orderDetailModalElement = document.getElementById('orderDetailModal');

if (orderDetailModalElement) {
  const orderDetailModal = new bootstrap.Modal(orderDetailModalElement);
  const statusLabels = {
    baru: 'Baru',
    diproses: 'Diproses',
    dalam_perjalanan: 'Dalam Perjalanan',
    selesai: 'Selesai',
    dibatalkan: 'Dibatalkan',
  };

  document.querySelectorAll('[data-order-detail]').forEach(button => {
    button.addEventListener('click', () => {
      const order = JSON.parse(button.dataset.detail);
      document.getElementById('orderDetailCode').textContent = order.kode;
      document.getElementById('orderDetailCustomer').textContent = order.pelanggan;
      document.getElementById('orderDetailDepot').textContent = order.depot;
      document.getElementById('orderDetailAddress').textContent = order.alamat;
      document.getElementById('orderDetailItem').textContent = order.item;
      document.getElementById('orderDetailTotal').textContent =
        `Rp ${order.total.toLocaleString('id-ID')}`;
      document.getElementById('orderDetailPayment').textContent = order.pembayaran;
      document.getElementById('orderDetailStatus').textContent =
        statusLabels[order.status];
      document.getElementById('orderDetailDate').textContent = order.tanggal;
      orderDetailModal.show();
    });
  });
}

// Profile forms: preview save feedback and depot map controls
const customerProfileForm = document.getElementById('customerProfileForm');

if (customerProfileForm) {
  const passwordInput = customerProfileForm.elements.password;
  const confirmationInput = customerProfileForm.elements.password_confirmation;
  const successMessage = document.getElementById('customerProfileSuccess');

  function validatePasswordConfirmation() {
    const hasMismatch = Boolean(passwordInput.value || confirmationInput.value)
      && passwordInput.value !== confirmationInput.value;
    confirmationInput.setCustomValidity(
      hasMismatch ? 'Password baru dan konfirmasi tidak sama.' : ''
    );
  }

  passwordInput.addEventListener('input', validatePasswordConfirmation);
  confirmationInput.addEventListener('input', validatePasswordConfirmation);

  customerProfileForm.addEventListener('submit', event => {
    event.preventDefault();
    validatePasswordConfirmation();

    if (!customerProfileForm.checkValidity()) {
      customerProfileForm.reportValidity();
      return;
    }

    successMessage.hidden = false;
    successMessage.focus();
  });
}

const depotProfileForm = document.getElementById('depotProfileForm');

if (depotProfileForm) {
  const successMessage = document.getElementById('depotProfileSuccess');

  depotProfileForm.addEventListener('submit', event => {
    event.preventDefault();

    if (!depotProfileForm.checkValidity()) {
      depotProfileForm.reportValidity();
      return;
    }

    successMessage.classList.add('show');
    successMessage.focus();
  });
}