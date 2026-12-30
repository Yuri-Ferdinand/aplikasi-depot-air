(() => {
  const DEFAULT_CENTER = [1.1301, 104.0529];
  const DEFAULT_ZOOM = 12;
  const PICKED_ZOOM = 16;
  const mapInstances = [];

  function parseCoord(value) {
    if (value === null || value === undefined) return null;
    const trimmed = String(value).trim();
    if (trimmed === '') return null;
    const num = Number(trimmed);
    return Number.isFinite(num) ? num : null;
  }

  function formatCoord(num) {
    return Number(num).toFixed(7);
  }

  function initDepotMapPicker(container) {
    if (!container || typeof window.L === 'undefined') return;

    const canvas = container.querySelector('[data-map-canvas]');
    const latInput = container.querySelector('[data-map-lat]');
    const lngInput = container.querySelector('[data-map-lng]');
    const locateBtn = container.querySelector('[data-map-locate]');
    const statusEl = container.querySelector('[data-map-status]');

    if (!canvas || !latInput || !lngInput) return;

    const initialLat = parseCoord(latInput.value);
    const initialLng = parseCoord(lngInput.value);
    const hasInitial =
      initialLat !== null &&
      initialLng !== null &&
      !(initialLat === 0 && initialLng === 0);

    const map = window.L.map(canvas).setView(
      hasInitial ? [initialLat, initialLng] : DEFAULT_CENTER,
      hasInitial ? PICKED_ZOOM : DEFAULT_ZOOM
    );

    window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);

    let marker = null;

    function setStatus(message, isError = false) {
      if (!statusEl) return;
      statusEl.textContent = message;
      statusEl.classList.toggle('is-error', isError);
    }

    function setCoordinates(lat, lng, shouldCenter = false, zoomLevel = PICKED_ZOOM) {
      const formattedLat = formatCoord(lat);
      const formattedLng = formatCoord(lng);
      latInput.value = formattedLat;
      lngInput.value = formattedLng;
      container.classList.remove('is-invalid');
      latInput.setAttribute('aria-invalid', 'false');
      lngInput.setAttribute('aria-invalid', 'false');

      const latLng = [Number(formattedLat), Number(formattedLng)];
      if (!marker) {
        marker = window.L.marker(latLng, { draggable: true }).addTo(map);
        marker.on('dragend', () => {
          const pos = marker.getLatLng();
          setCoordinates(pos.lat, pos.lng, false);
        });
      } else {
        marker.setLatLng(latLng);
      }

      if (shouldCenter) {
        map.setView(latLng, Math.max(map.getZoom(), zoomLevel));
      }

      setStatus(`Lokasi dipilih: ${formattedLat}, ${formattedLng}`);
    }

    if (hasInitial) {
      setCoordinates(initialLat, initialLng, false);
    } else {
      setStatus('Klik pada peta atau tekan "Gunakan lokasi saya" untuk menandai titik depot.');
    }

    map.on('click', event => {
      setCoordinates(event.latlng.lat, event.latlng.lng, false);
    });

    if (locateBtn) {
      locateBtn.addEventListener('click', () => {
        if (!navigator.geolocation) {
          setStatus('Browser Anda tidak mendukung deteksi lokasi otomatis. Silakan klik langsung pada peta.', true);
          return;
        }

        const originalHtml = locateBtn.innerHTML;
        locateBtn.disabled = true;
        locateBtn.innerHTML = '<i class="bi bi-arrow-repeat" aria-hidden="true"></i> Mendeteksi lokasi...';
        setStatus('Meminta izin lokasi perangkat...');

        navigator.geolocation.getCurrentPosition(
          position => {
            locateBtn.disabled = false;
            locateBtn.innerHTML = originalHtml;
            setCoordinates(position.coords.latitude, position.coords.longitude, true, PICKED_ZOOM);
          },
          error => {
            locateBtn.disabled = false;
            locateBtn.innerHTML = originalHtml;
            let message = 'Gagal mendeteksi lokasi. Silakan klik langsung pada peta.';
            if (error.code === error.PERMISSION_DENIED) {
              message = 'Izin lokasi ditolak. Aktifkan izin lokasi browser atau klik langsung pada peta.';
            } else if (error.code === error.TIMEOUT) {
              message = 'Waktu deteksi lokasi habis. Silakan coba lagi atau klik pada peta.';
            }
            setStatus(message, true);
          },
          { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
      });
    }

    mapInstances.push(map);
  }

  document.querySelectorAll('[data-depot-map-picker]').forEach(initDepotMapPicker);

  window.refreshDepotMapPickers = () => {
    mapInstances.forEach(map => {
      setTimeout(() => map.invalidateSize(), 60);
    });
  };
})();
