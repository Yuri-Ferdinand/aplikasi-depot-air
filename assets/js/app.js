// Shared helpers
const selectAll = selector => [...document.querySelectorAll(selector)];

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
const depotList = document.getElementById('daftarDepot');

if (depotList) {
  const depotButtons = [...depotList.querySelectorAll('.depot-item')];
  const orderLink = document.getElementById('linkPesan');
  const selectedDepotMessage = document.getElementById('pilihInfo');
  const depotSearch = document.getElementById('cariDepot');
  const noDepotMessage = document.getElementById('depotKosong');
  const locationMessage = document.getElementById('lokasiInfo');
  const locationButton = document.getElementById('lokasi');

  depotButtons.forEach(depotButton => {
    depotButton.addEventListener('click', () => {
      depotButtons.forEach(otherButton => {
        otherButton.setAttribute('aria-pressed', otherButton === depotButton);
      });

      orderLink.href = `pesan.php?depot=${depotButton.dataset.i}`;
      selectedDepotMessage.textContent =
        `Pesan dari ${depotButton.dataset.nama}. Klik tombol + untuk mulai.`;
    });
  });

  depotSearch.addEventListener('input', event => {
    const searchTerm = event.target.value.trim().toLowerCase();
    let visibleDepotCount = 0;

    depotList.querySelectorAll('li[data-nama]').forEach(depotItem => {
      const matchesSearch = depotItem.dataset.nama.includes(searchTerm);
      depotItem.hidden = !matchesSearch;

      if (matchesSearch) {
        visibleDepotCount += 1;
      }
    });

    noDepotMessage.hidden = visibleDepotCount > 0;
  });

  locationButton.addEventListener('click', () => {
    locationMessage.hidden = false;

    if (!navigator.geolocation) {
      locationMessage.textContent = 'Browser ini tidak mendukung lokasi.';
      return;
    }

    locationMessage.textContent = 'Mencari lokasi...';

    navigator.geolocation.getCurrentPosition(
      () => {
        locationMessage.textContent =
          'Lokasi terdeteksi. Jarak depot di bawah masih data contoh.';
      },
      () => {
        locationMessage.textContent =
          'Izin lokasi ditolak. Anda tetap bisa memilih depot secara manual.';
      }
    );
  });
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
  const stepButtonLabels = [
    'Lanjut ke Pilih Layanan',
    'Lanjut ke Detail Pesanan',
    'Lanjut ke Konfirmasi',
    'Kirim Pesanan',
  ];
  let currentOrderStep = 1;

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
    }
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

  showOrderStep(1);
}
 