const mapElement = document.querySelector('[data-report-map]');
if (mapElement) {
  const fallback = document.querySelector('[data-map-fallback]');
  try {
    if (!window.L) throw new Error('Leaflet unavailable');
    const reportData = JSON.parse(document.querySelector('#report-map-data')?.textContent || '[]');
    const map = window.L.map(mapElement, { scrollWheelZoom: false }).setView([-2.5, 118], 4.5);
    window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 18,
      attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);
    const markers = [];
    for (const report of reportData) {
      const marker = window.L.marker([report.lat, report.lng]).bindPopup(
        `${String(report.category)} · ${String(report.status).replaceAll('_', ' ')}`
      );
      marker.addTo(map);
      markers.push({ marker, category: report.category });
    }
    const fitMarkers = (visibleMarkers) => {
      if (visibleMarkers.length === 1) map.setView(visibleMarkers[0].getLatLng(), 14);
      if (visibleMarkers.length > 1) map.fitBounds(window.L.featureGroup(visibleMarkers).getBounds().pad(0.15));
      if (visibleMarkers.length === 0) map.setView([-2.5, 118], 4.5);
    };
    fitMarkers(markers.map(({ marker }) => marker));
    document.querySelector('[data-map-filter]')?.addEventListener('change', (event) => {
      const selectedCategory = event.currentTarget.value;
      const visibleMarkers = [];
      for (const item of markers) {
        const shouldShow = !selectedCategory || item.category === selectedCategory;
        if (shouldShow) {
          item.marker.addTo(map);
          visibleMarkers.push(item.marker);
        } else {
          item.marker.removeFrom(map);
        }
      }
      fitMarkers(visibleMarkers);
    });
    mapElement.dataset.mapReady = 'true';
  } catch {
    mapElement.hidden = true;
    if (fallback) fallback.hidden = false;
  }
}

document.querySelectorAll('[data-geolocate]').forEach((button) => {
  button.addEventListener('click', () => {
    const latitude = document.querySelector('input[name="latitude"]');
    const longitude = document.querySelector('input[name="longitude"]');
    if (!navigator.geolocation || !latitude || !longitude) {
      window.alert('Lokasi perangkat tidak tersedia. Isi koordinat secara manual.');
      return;
    }
    button.disabled = true;
    button.textContent = 'Mengambil lokasi...';
    navigator.geolocation.getCurrentPosition(
      ({ coords }) => {
        latitude.value = coords.latitude.toFixed(7);
        longitude.value = coords.longitude.toFixed(7);
        button.textContent = 'Lokasi berhasil diambil';
        button.disabled = false;
      },
      () => {
        button.textContent = 'Lokasi tidak tersedia';
        button.disabled = false;
      },
      { enableHighAccuracy: false, timeout: 8000, maximumAge: 60000 }
    );
  });
});
