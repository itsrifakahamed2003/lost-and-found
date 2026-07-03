/* map.js — Leaflet + OpenStreetMap helpers (add_item / edit_item / browse) */
var _map = null;
var _marker = null;

var DEFAULT_LAT = 7.8731;
var DEFAULT_LNG = 80.7718;
var DEFAULT_ZOOM = 8;
var MAP_JS_VERSION = '2';

function configureLeafletIcons() {
  if (typeof L === 'undefined' || !L.Icon || !L.Icon.Default) return;
  var base = (window.MAP_ASSET_BASE || '') + 'css/leaflet/images/';
  L.Icon.Default.imagePath = base;
  delete L.Icon.Default.prototype._getIconUrl;
  L.Icon.Default.mergeOptions({
    iconUrl: base + 'marker-icon.png',
    iconRetinaUrl: base + 'marker-icon-2x.png',
    shadowUrl: base + 'marker-shadow.png'
  });
}

function handleMapError(msg) {
  console.warn('[Maps]', msg || 'Map unavailable');
  ['map', 'itemMap', 'popupMap'].forEach(function (id) {
    var el = document.getElementById(id);
    if (el && !el.dataset.fallbackShown) {
      el.dataset.fallbackShown = '1';
      el.innerHTML = '<div style="padding:12px 14px;background:#fffbeb;color:#854d0e;border:1px solid #fde047;border-radius:10px;font-size:.82rem;line-height:1.35">' +
        'Map preview unavailable.<br><small>Could not load the map (OpenStreetMap). Hard-refresh this page with <strong>Ctrl+Shift+R</strong>, check your internet connection, or use <strong>"Use my current location"</strong> / manual entry below.</small>' +
        '</div>';
    }
  });
}

function geocodeUrl(params) {
  var base = (window.MAP_API_BASE || '') + 'api/geocode.php';
  return base + '?' + new URLSearchParams(params).toString();
}

function shortName(name, fallback) {
  if (!name) return fallback || 'Selected location';
  var parts = name.split(',');
  return (parts[0] || name).trim() || fallback || 'Selected location';
}

function updateLocationFields(lat, lng, name) {
  var locInput = document.getElementById('locInput');
  var coordsDisp = document.getElementById('coordsDisp');
  var label = shortName(name, 'Selected location');

  if (locInput) {
    locInput.value = lat + ',' + lng + '|' + label;
  }
  if (coordsDisp) {
    coordsDisp.innerHTML = '<i class="fas fa-check-circle" style="color:var(--b1)"></i> Location set: ' +
      label + ' (' + Number(lat).toFixed(5) + ', ' + Number(lng).toFixed(5) + ')';
  }
}

function reverseGeocode(lat, lng, callback) {
  fetch(geocodeUrl({ lat: lat, lng: lng }))
    .then(function (r) { return r.json(); })
    .then(function (data) {
      callback(data.error ? 'Custom location' : (data.name || 'Custom location'));
    })
    .catch(function () { callback('Custom location'); });
}

/**
 * Initialize Leaflet map inside container
 */
function initMap(containerId, lat, lng, zoom) {
  lat = lat != null ? lat : DEFAULT_LAT;
  lng = lng != null ? lng : DEFAULT_LNG;
  zoom = zoom || DEFAULT_ZOOM;

  var container = document.getElementById(containerId);
  if (!container) return;

  if (typeof L === 'undefined') {
    handleMapError('Leaflet not loaded');
    return;
  }

  try {
    configureLeafletIcons();
    container.innerHTML = '';
    container.dataset.fallbackShown = '';

    _map = L.map(container, { scrollWheelZoom: true }).setView([lat, lng], zoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
      maxZoom: 19
    }).addTo(_map);

    _map.on('click', function (e) {
      reverseGeocode(e.latlng.lat, e.latlng.lng, function (name) {
        setMapMarker(e.latlng.lat, e.latlng.lng, name);
      });
    });

    if (zoom >= 12 || lat !== DEFAULT_LAT || lng !== DEFAULT_LNG) {
      setMapMarker(lat, lng, 'Selected location');
    }

    setTimeout(function () {
      if (_map) _map.invalidateSize();
    }, 150);
  } catch (e) {
    handleMapError('Map init failed: ' + e.message);
  }
}

/**
 * Read-only map with popup (item details page)
 */
function initReadOnlyMap(containerId, lat, lng, name, title) {
  var container = document.getElementById(containerId);
  if (!container || typeof L === 'undefined') {
    handleMapError('Leaflet not loaded');
    return;
  }

  try {
    configureLeafletIcons();
    container.innerHTML = '';
    var map = L.map(container, { scrollWheelZoom: false }).setView([lat, lng], 15);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap',
      maxZoom: 19
    }).addTo(map);

    var marker = L.marker([lat, lng]).addTo(map);
    marker.bindPopup('<strong>' + (title || 'Item') + '</strong><br>' + (name || 'Location')).openPopup();

    // Delay past any parent CSS animation (fadeUp is 400ms) so Leaflet
    // calculates tile positions against the final, un-transformed DOM state.
    setTimeout(function () { map.invalidateSize(); }, 500);

    // Re-anchor tiles on first scroll — catches any residual layout offset
    // caused by sticky navbar or late layout recalculation.
    window.addEventListener('scroll', function onFirstScroll() {
      map.invalidateSize();
      window.removeEventListener('scroll', onFirstScroll);
    }, { passive: true });
  } catch (e) {
    handleMapError('Read-only map error: ' + e.message);
  }
}

/**
 * Place a marker on the map and update coordinate displays.
 * The marker is draggable — whether it was placed by a map click,
 * a search result, or "use my current location", the user can always
 * fine-tune the exact spot by dragging the pin, and that manual
 * adjustment is captured (reverse-geocoded + saved) automatically.
 */
function setMapMarker(lat, lng, name) {
  if (typeof L !== 'undefined' && _map) {
    if (_marker) {
      _marker.setLatLng([lat, lng]);
    } else {
      _marker = L.marker([lat, lng], { draggable: true }).addTo(_map);
      _marker.on('dragend', function () {
        var pos = _marker.getLatLng();
        var coordsDisp = document.getElementById('coordsDisp');
        if (coordsDisp) {
          coordsDisp.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating pinned location...';
        }
        reverseGeocode(pos.lat, pos.lng, function (dragName) {
          updateLocationFields(pos.lat, pos.lng, dragName);
        });
      });
    }
    _map.setView([lat, lng], 15);
  }

  updateLocationFields(lat, lng, name);
}

/**
 * Search location using OpenStreetMap Nominatim (via server proxy)
 */
function searchLocation() {
  var input = document.getElementById('mapQ');
  if (!input) return;
  var q = input.value.trim();
  if (!q) return;

  var coordsDisp = document.getElementById('coordsDisp');
  if (coordsDisp) {
    coordsDisp.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Searching for location...';
  }

  fetch(geocodeUrl({ q: q }))
    .then(function (r) { return r.json(); })
    .then(function (data) {
      if (data.error) {
        alert(data.error);
        if (coordsDisp) coordsDisp.textContent = 'Click on the map, use search, or enter location manually below.';
        return;
      }
      setMapMarker(data.lat, data.lng, data.name);
    })
    .catch(function () {
      alert('Location search failed. Check your connection or use manual entry below.');
      if (coordsDisp) coordsDisp.textContent = 'Click on the map, use search, or enter location manually below.';
    });
}

/**
 * Display a popup modal with an interactive map
 */
function showPopupMap(lat, lng, name) {
  var existing = document.getElementById('mapPopupModal');
  if (existing) existing.remove();

  var modal = document.createElement('div');
  modal.className = 'map-popup';
  modal.id = 'mapPopupModal';
  modal.innerHTML = '<div class="map-popup-content">' +
    '<h3 style="color:var(--b1);margin-bottom:.4rem"><i class="fas fa-map-marker-alt"></i> Location</h3>' +
    '<p style="color:var(--tl);margin-bottom:.8rem;font-size:.9rem">' + (name || 'Selected') + '</p>' +
    '<div id="popupMap" style="width:100%;height:300px;border-radius:8px;"></div>' +
    '<button onclick="document.getElementById(\'mapPopupModal\').remove()" style="width:100%;padding:11px;border:none;border-radius:40px;cursor:pointer;font-weight:600;background:linear-gradient(135deg,var(--b1),var(--b2));color:#fff;font-size:.95rem;margin-top:.5rem;font-family:Inter,sans-serif">Close</button>' +
    '</div>';

  document.body.appendChild(modal);
  modal.addEventListener('click', function (e) {
    if (e.target === modal) modal.remove();
  });

  requestAnimationFrame(function () {
    initReadOnlyMap('popupMap', lat, lng, name, 'Location');
  });
}

/**
 * Open Google Maps in a new tab so the user can find and select the exact spot.
 * If they've typed something in the search box, we pre-search it on Google Maps.
 * After they drop/right-click a pin on Google Maps they copy the coordinates and
 * paste them back into the #gmapsCoords box, then click "Set location".
 */
function pickOnGoogleMaps() {
  var qEl = document.getElementById('mapQ');
  var q = qEl ? qEl.value.trim() : '';
  var url = q
    ? 'https://www.google.com/maps/search/' + encodeURIComponent(q)
    : 'https://www.google.com/maps';
  window.open(url, '_blank', 'noopener');

  var coordsDisp = document.getElementById('coordsDisp');
  if (coordsDisp) {
    coordsDisp.innerHTML = '<i class="fas fa-info-circle" style="color:var(--b1)"></i> ' +
      'Google Maps opened in a new tab. Right-click your exact spot, click the coordinates to copy them, ' +
      'then paste them below and click <strong>Set location</strong>.';
  }
}

/**
 * Take the coordinates the user pasted from Google Maps (#gmapsCoords),
 * validate them, drop the pin on our map and store them as the item location.
 * Accepts "lat, lng", "lat lng", or a full Google Maps URL containing @lat,lng.
 */
function useGoogleCoords() {
  var input = document.getElementById('gmapsCoords');
  if (!input) return;
  var raw = input.value.trim();
  if (!raw) {
    alert('Paste the coordinates from Google Maps first, e.g. 6.9271, 79.8612');
    return;
  }

  var lat = null, lng = null;
  var atMatch = raw.match(/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/);   // from a pasted maps URL
  var pairMatch = raw.match(/(-?\d+(?:\.\d+)?)[,\s]+(-?\d+(?:\.\d+)?)/); // plain "lat, lng"
  if (atMatch) {
    lat = parseFloat(atMatch[1]);
    lng = parseFloat(atMatch[2]);
  } else if (pairMatch) {
    lat = parseFloat(pairMatch[1]);
    lng = parseFloat(pairMatch[2]);
  }

  if (lat === null || isNaN(lat) || isNaN(lng) ||
      lat < -90 || lat > 90 || lng < -180 || lng > 180) {
    alert('Could not read valid coordinates. Paste something like: 6.9271, 79.8612');
    return;
  }

  var coordsDisp = document.getElementById('coordsDisp');
  if (typeof setMapMarker === 'function' && _map) {
    if (coordsDisp) {
      coordsDisp.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Setting location from Google Maps...';
    }
    reverseGeocode(lat, lng, function (name) {
      setMapMarker(lat, lng, name);
    });
  } else {
    // Map not available — still store the coordinates
    updateLocationFields(lat, lng, 'Google Maps location');
  }
}

/**
 * Auto-detect current location using browser Geolocation API
 */
function autoDetectLocation() {
  if (!navigator.geolocation) {
    alert('Geolocation is not supported by your browser (or permission denied). Please use the map or enter the location manually.');
    // Show manual fallback
    var fb = document.getElementById('mapFallback');
    if (fb) fb.style.display = 'block';
    return;
  }

  var locInput = document.getElementById('locInput');
  var coordsDisp = document.getElementById('coordsDisp');
  var mapQ = document.getElementById('mapQ');

  if (coordsDisp) {
    coordsDisp.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Detecting your current location...';
  }

  navigator.geolocation.getCurrentPosition(
    function (position) {
      var lat = position.coords.latitude;
      var lng = position.coords.longitude;
      var accuracy = Math.round(position.coords.accuracy || 0);

      fetch(geocodeUrl({ lat: lat, lng: lng }))
        .then(function (r) { return r.json(); })
        .then(function (data) {
          var name = data.error ? 'My current location' : (data.name || 'My current location');
          if (typeof setMapMarker === 'function') {
            setMapMarker(lat, lng, name);
          } else if (locInput) {
            locInput.value = lat + ',' + lng + '|' + name;
          }
          if (coordsDisp) {
            coordsDisp.innerHTML = '<i class="fas fa-check-circle" style="color:var(--b1)"></i> Auto-detected: ' +
              name + ' (accuracy ~' + accuracy + 'm)';
          }
          if (mapQ) mapQ.value = name;
        })
        .catch(function () {
          var fallback = 'My current location';
          if (typeof setMapMarker === 'function') {
            setMapMarker(lat, lng, fallback);
          } else if (locInput) {
            locInput.value = lat + ',' + lng + '|' + fallback;
          }
          if (coordsDisp) {
            coordsDisp.innerHTML = '<i class="fas fa-check-circle" style="color:var(--b1)"></i> Auto-detected: ' +
              lat.toFixed(5) + ', ' + lng.toFixed(5) + ' (accuracy ~' + accuracy + 'm)';
          }
        });
    },
    function (error) {
      var msg = 'Could not auto-detect location: ';
      if (error.code === error.PERMISSION_DENIED) {
        msg += 'Permission was denied. Please allow location access in your browser and try again.';
      } else if (error.code === error.POSITION_UNAVAILABLE) {
        msg += 'Location information is unavailable.';
      } else if (error.code === error.TIMEOUT) {
        msg += 'The request to get your location timed out. Try again.';
      } else {
        msg += error.message || 'Unknown error.';
      }
      alert(msg);
      if (coordsDisp) {
        coordsDisp.textContent = 'Click on the map, use search, or enter location manually below.';
      }
    },
    { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
  );
}