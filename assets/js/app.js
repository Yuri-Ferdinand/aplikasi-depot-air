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

// Unified responsive sidebar drawer (Admin, Depot, Pelanggan)
const hfSidebar = document.getElementById('hfSidebar');
const hfSidebarToggle = document.getElementById('hfSidebarToggle');
const hfSidebarBackdrop = document.getElementById('hfSidebarBackdrop');

if (hfSidebar && hfSidebarToggle) {
  function setSidebarOpen(isOpen) {
    hfSidebar.classList.toggle('show', isOpen);
    hfSidebarBackdrop?.classList.toggle('show', isOpen);
    hfSidebarToggle.setAttribute('aria-expanded', String(isOpen));
  }

  hfSidebarToggle.addEventListener('click', () => {
    setSidebarOpen(!hfSidebar.classList.contains('show'));
  });

  hfSidebarBackdrop?.addEventListener('click', () => setSidebarOpen(false));

  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && hfSidebar.classList.contains('show')) {
      setSidebarOpen(false);
    }
  });
}

// Reminder mode tabs (Pelanggan Pengingat)
const reminderTabs = selectAll('[data-tab]');

reminderTabs.forEach(tab => {
  tab.addEventListener('click', () => {
    reminderTabs.forEach(otherTab => {
      const isSelected = otherTab === tab;
      otherTab.classList.toggle('on', isSelected);
      otherTab.setAttribute('aria-selected', String(isSelected));
    });

    selectAll('[data-panel]').forEach(panel => {
      panel.hidden = panel.dataset.panel !== tab.dataset.tab;
    });

    const modeInput = document.getElementById('mode');
    if (modeInput) {
      modeInput.value = tab.dataset.tab;
    }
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

  const detailModalElement = document.getElementById('customerOrderDetailModal');
  const detailBody = document.getElementById('dBody');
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

  if (detailModalElement && detailBody) {
    const detailModal = new bootstrap.Modal(detailModalElement);

    historyTableBody.addEventListener('click', event => {
      const detailsButton = event.target.closest('[data-detail]');
      if (!detailsButton) return;

      const orderData = JSON.parse(detailsButton.closest('tr').dataset.json);
      detailBody.textContent = '';

      Object.entries(detailLabels).forEach(([key, label]) => {
        const term = document.createElement('dt');
        term.textContent = label;

        const description = document.createElement('dd');
        description.textContent = orderData[key];

        detailBody.append(term, description);
      });

      detailModal.show();
    });
  }
}

// Depot selection on the customer ordering page
const depotChoiceButtons = selectAll('[data-depot-choice]');
const depotChoicePanels = selectAll('[data-depot-panel]');

if (depotChoiceButtons.length) {
  const depotList = document.getElementById('daftarDepot');
  const depotButtons = depotList ? [...depotList.querySelectorAll('.depot-result')] : [];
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
      button.setAttribute('aria-selected', String(selected));
    });

    depotChoicePanels.forEach(panel => {
      panel.hidden = panel.dataset.depotPanel !== choice;
    });
  }

  function selectDepot(name, phone, href, address = '') {
    orderLink.href = href;
    orderLink.hidden = false;
    selectedDepotMessage.textContent = address ? `${name} — ${address}` : name;
  }

  function showLanggananFeedback(message, type = 'is-success') {
    langgananFeedback.textContent = message;
    langgananFeedback.className = `hf-alert ${type} mt-3 mb-0`;
    langgananFeedback.hidden = false;
  }

  function loadSavedDepot() {
    const savedDepotJson = localStorage.getItem('hydroflow_langganan');
    if (!savedDepotJson) return;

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
      const matchesRadius = Number(depotItem.dataset.distance) <= selectedRadius;
      const visible = matchesSearch && matchesRadius;

      depotItem.hidden = !visible;
      if (visible) visibleDepotCount += 1;
    });

    noDepotMessage.hidden = visibleDepotCount > 0;
  }

  depotChoiceButtons.forEach(button => {
    button.addEventListener('click', () => showDepotChoice(button.dataset.depotChoice));
  });

  langgananForm.addEventListener('submit', event => {
    event.preventDefault();

    const name = langgananForm.elements.nama_depot.value.trim();
    const phone = normalizeWhatsAppNumber(langgananForm.elements.whatsapp_depot.value);

    if (name.length < 2) {
      showLanggananFeedback('Nama depot wajib diisi.', 'is-warning');
      langgananForm.elements.nama_depot.focus();
      return;
    }

    if (!/^62\d{9,13}$/.test(phone)) {
      showLanggananFeedback(
        'Nomor WhatsApp depot tidak valid. Periksa kembali nomor yang dimasukkan.',
        'is-warning'
      );
      langgananForm.elements.whatsapp_depot.focus();
      return;
    }

    const depotData = { name, phone, savedAt: new Date().toISOString() };
    localStorage.setItem('hydroflow_langganan', JSON.stringify(depotData));
    savedDepot = depotData;
    savedDepotName.textContent = name;
    savedDepotPhone.textContent = phone;
    savedDepotCard.hidden = false;
    selectDepot(name, phone, 'pesan.php?depot=langganan');
    showLanggananFeedback(
      'Depot langganan berhasil disimpan. Klik "Lanjut ke Formulir Pemesanan" di bawah.'
    );
  });

  useSavedDepotButton.addEventListener('click', () => {
    if (!savedDepot) return;
    selectDepot(savedDepot.name, savedDepot.phone, 'pesan.php?depot=langganan');
    showLanggananFeedback('Depot langganan siap digunakan.');
  });

  depotButtons.forEach(depotButton => {
    depotButton.addEventListener('click', () => {
      depotButtons.forEach(otherButton => {
        otherButton.setAttribute('aria-pressed', String(otherButton === depotButton));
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
    locationMessage.className = 'hf-alert is-info mt-3 mb-0';

    if (!navigator.geolocation) {
      locationMessage.textContent = 'Browser ini tidak mendukung akses lokasi.';
      locationMessage.className = 'hf-alert is-warning mt-3 mb-0';
      return;
    }

    locationMessage.textContent = 'Mencari lokasi...';

    navigator.geolocation.getCurrentPosition(
      () => {
        locationMessage.textContent = 'Lokasi terdeteksi. Menampilkan depot dalam radius 1–3 km.';
        locationMessage.className = 'hf-alert is-success mt-3 mb-0';
        locationResults.hidden = false;
        applyDepotFilters();
      },
      error => {
        const denied = error.code === error.PERMISSION_DENIED;
        locationMessage.textContent = denied
          ? 'Izin lokasi ditolak. Gunakan depot langganan atau coba lagi.'
          : 'Lokasi tidak dapat dibaca. Coba lagi atau gunakan depot langganan.';
        locationMessage.className = 'hf-alert is-warning mt-3 mb-0';
      },
      { enableHighAccuracy: true, timeout: 10000, maximumAge: 300000 }
    );
  });

  loadSavedDepot();
  showDepotChoice('langganan');
}

// Customer order form with live summary & total price (pelanggan/pesan.php)
const orderWizard = document.getElementById('wizard');

if (orderWizard) {
  const catalog = JSON.parse(document.getElementById('katalog').textContent);
  const selectedDepotInfo = document.getElementById('selectedDepot');
  const selectedDepotNameElement = document.getElementById('selectedDepotName');
  const selectedDepotPhoneElement = document.getElementById('selectedDepotPhone');
  const orderFormAlert = document.getElementById('orderFormAlert');
  const summaryEl = document.getElementById('ringkasan');

  function loadSelectedDepot() {
    if (selectedDepotInfo.dataset.depotSource !== 'langganan') return;

    const savedDepotJson = localStorage.getItem('hydroflow_langganan');
    if (!savedDepotJson) {
      selectedDepotPhoneElement.textContent = 'Data depot langganan tidak ditemukan.';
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
      selectedDepotPhoneElement.textContent = 'Data depot langganan tidak ditemukan.';
    }
  }

  function getFieldValue(fieldName) {
    return orderWizard.elements[fieldName].value;
  }

  function formatCurrency(amount) {
    return `Rp ${amount.toLocaleString('id-ID')}`;
  }

  function setFieldError(fieldName, message) {
    const field = orderWizard.elements[fieldName];
    const errorMessage = document.getElementById(`err-${fieldName}`);

    field.setAttribute('aria-invalid', message ? 'true' : 'false');
    field.classList.toggle('is-invalid', Boolean(message));
    if (errorMessage) errorMessage.textContent = message;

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
      orderWizard.querySelector('[aria-invalid="true"]')?.focus();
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

  function updateServicePanels() {
    orderWizard.querySelector('[data-sec="galon"]').hidden = !isWaterOrderSelected();
    orderWizard.querySelector('[data-sec="gas"]').hidden = !isGasOrderSelected();

    const waterPrice = catalog['Galon Air'][getFieldValue('merk')];
    const gasPrice = catalog['Gas LPG'][getFieldValue('tipe')];

    document.getElementById('pill-galon').textContent = `${formatCurrency(waterPrice)} / galon`;
    document.getElementById('pill-gas').textContent = `${formatCurrency(gasPrice)} / tabung`;
  }

  function createRow(label, value) {
    const row = document.createElement('div');
    row.className = 'hf-summary-row';
    const left = document.createElement('span');
    left.textContent = label;
    const right = document.createElement('span');
    right.textContent = value;
    row.append(left, right);
    return row;
  }

  function renderLiveSummary() {
    updateServicePanels();
    summaryEl.textContent = '';

    const depotSec = document.createElement('div');
    depotSec.className = 'hf-summary-section';
    depotSec.appendChild(createRow('Depot', selectedDepotInfo.dataset.depotName || '-'));
    depotSec.appendChild(createRow('Penerima', getFieldValue('nama').trim() || 'Belum diisi'));
    summaryEl.appendChild(depotSec);

    const itemsSec = document.createElement('div');
    itemsSec.className = 'hf-summary-section';
    let totalPrice = 0;

    if (isWaterOrderSelected()) {
      const merk = getFieldValue('merk');
      const qty = getOrderQuantity('jml_galon');
      const subtotal = catalog['Galon Air'][merk] * qty;
      totalPrice += subtotal;
      itemsSec.appendChild(createRow(`${qty} × ${merk}`, formatCurrency(subtotal)));
    }

    if (isGasOrderSelected()) {
      const tipe = getFieldValue('tipe');
      const qty = getOrderQuantity('jml_gas');
      const subtotal = catalog['Gas LPG'][tipe] * qty;
      totalPrice += subtotal;
      itemsSec.appendChild(createRow(`${qty} × ${tipe}`, formatCurrency(subtotal)));
    }

    const paymentLabel = orderWizard.elements.bayar.selectedOptions[0]?.textContent || '-';
    itemsSec.appendChild(createRow('Pembayaran', paymentLabel));
    summaryEl.appendChild(itemsSec);

    const totalRow = document.createElement('div');
    totalRow.className = 'hf-summary-total';
    const totalLabel = document.createElement('span');
    totalLabel.textContent = 'Total Harga';
    const totalValue = document.createElement('strong');
    totalValue.textContent = formatCurrency(totalPrice);
    totalRow.append(totalLabel, totalValue);
    summaryEl.appendChild(totalRow);
  }

  function buildWhatsAppMessage() {
    const depotName = selectedDepotInfo.dataset.depotName;
    const items = [];
    let totalPrice = 0;

    if (isWaterOrderSelected()) {
      const waterName = getFieldValue('merk');
      const waterQuantity = getOrderQuantity('jml_galon');
      const waterSubtotal = catalog['Galon Air'][waterName] * waterQuantity;
      items.push(`- ${waterQuantity} x ${waterName} — ${formatCurrency(waterSubtotal)}`);
      totalPrice += waterSubtotal;
    }

    if (isGasOrderSelected()) {
      const gasName = getFieldValue('tipe');
      const gasQuantity = getOrderQuantity('jml_gas');
      const gasSubtotal = catalog['Gas LPG'][gasName] * gasQuantity;
      items.push(`- ${gasQuantity} x ${gasName} — ${formatCurrency(gasSubtotal)}`);
      totalPrice += gasSubtotal;
    }

    const paymentMethod = orderWizard.elements.bayar.selectedOptions[0].textContent;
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

  orderWizard.querySelectorAll('[data-qty]').forEach(button => {
    button.addEventListener('click', () => {
      const fieldName = button.dataset.qty;
      const quantityInput = orderWizard.elements[fieldName];
      const currentQuantity = parseInt(quantityInput.value, 10) || 1;
      const changeAmount = Number(button.dataset.delta);
      quantityInput.value = Math.min(20, Math.max(1, currentQuantity + changeAmount));
      renderLiveSummary();
    });
  });

  orderWizard.addEventListener('input', renderLiveSummary);
  orderWizard.addEventListener('change', event => {
    if (event.target.id === 'jml_galon' || event.target.id === 'jml_gas') {
      event.target.value = getOrderQuantity(event.target.id);
    }
    renderLiveSummary();
  });

  orderWizard.addEventListener('submit', event => {
    event.preventDefault();
    orderFormAlert.hidden = true;

    if (!validateDeliveryDetails()) {
      orderFormAlert.textContent = 'Mohon lengkapi data pengiriman yang masih belum valid.';
      orderFormAlert.hidden = false;
      return;
    }

    const phone = normalizeWhatsAppNumber(selectedDepotInfo.dataset.depotPhone || '');
    if (!/^62\d{9,13}$/.test(phone)) {
      orderFormAlert.textContent =
        'Nomor WhatsApp depot belum tersedia. Kembali ke halaman pemesanan dan periksa depot yang dipilih.';
      orderFormAlert.hidden = false;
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

    window.location.href = `https://wa.me/${phone}?text=${encodeURIComponent(message)}`;
  });

  loadSelectedDepot();
  renderLiveSummary();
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
    const activeChip = adminFilterButtons.find(button => button.classList.contains('active'));
    return activeChip?.dataset.adminFilter || adminFilterControl?.value || 'semua';
  }

  function applyAdminFilters() {
    const searchTerm = adminSearch?.value.trim().toLowerCase() || '';
    const filterValue = getSelectedAdminFilter();
    const filterField = adminFilterControl?.dataset.filterField || 'status';
    let visibleCount = 0;

    allAdminRows.forEach(row => {
      const matchesSearch = !searchTerm || row.dataset.search.includes(searchTerm);
      const rowFilter = row.dataset.filter || row.dataset[filterField] || '';
      const matchesFilter = filterValue === 'semua' || rowFilter.split(' ').includes(filterValue);

      row.hidden = !(matchesSearch && matchesFilter);
      if (!row.hidden) visibleCount += 1;
    });

    if (adminEmpty) adminEmpty.hidden = visibleCount > 0;
    if (adminCountText) {
      const label = adminRows.closest('.hf-card')?.querySelector('h2')?.textContent.toLowerCase() || 'data';
      adminCountText.textContent = `Menampilkan ${visibleCount} dari ${allAdminRows.length} ${label}`;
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
      verificationConfirm.className = isApproval ? 'btn btn-success btn-sm' : 'btn btn-danger btn-sm';
      verificationModal.show();
    });
  });

  verificationConfirm.addEventListener('click', () => {
    if (!selectedVerificationRow) return;

    const isApproval = selectedVerificationAction === 'approve';
    const newStatus = isApproval ? 'disetujui' : 'ditolak';
    const approveButton = selectedVerificationRow.querySelector('[data-action="approve"]');
    const rejectButton = selectedVerificationRow.querySelector('[data-action="reject"]');
    const statusBadge = selectedVerificationRow.querySelector('[data-status-badge]');

    selectedVerificationRow.dataset.status = newStatus;
    approveButton.disabled = isApproval;
    rejectButton.disabled = !isApproval;
    approveButton.classList.toggle('selected', isApproval);
    rejectButton.classList.toggle('selected', !isApproval);

    if (statusBadge) {
      statusBadge.textContent = isApproval ? 'Disetujui' : 'Ditolak';
      statusBadge.className = `hf-badge ${isApproval ? 'is-success' : 'is-danger'}`;
    }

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
    const statusBadge = row.querySelector('[data-user-status]');
    const isActive = row.dataset.status === 'aktif';

    row.dataset.status = isActive ? 'dinonaktifkan' : 'aktif';
    if (statusBadge) {
      statusBadge.textContent = isActive ? 'Dinonaktifkan' : 'Aktif';
      statusBadge.className = `hf-badge ${isActive ? 'is-danger' : 'is-success'}`;
    }
    button.textContent = isActive ? 'Aktifkan' : 'Nonaktifkan';
    button.classList.toggle('btn-outline-danger', !isActive);
    button.classList.toggle('btn-outline-success', isActive);
  });
});

// Profile forms: save feedback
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

    successMessage.hidden = false;
    successMessage.focus();
  });
}
