let map;
let userMarker;
let accuracyCircle;
let selectors = {};
let watchId = null;
let currentPermissionState = null;
let nextAction = 'check_in';
let hasAvailableRooms = true;
let hasLocationFix = false;
let lastDistanceValue = null;
let hasOpenVisit = false;
let openVisits = [];
let buildingsData = [];
let defaultBuildingId = null;
let currentBuilding = null;
let referenceMarker;
let referenceCircle;
let currentReferenceLat = null;
let currentReferenceLng = null;
let currentAllowedRadius = null;
let formNotificationHideTimer = null;
let isFormReadOnly = false;

function getSelectedRoomIds() {
    if (!selectors.attendanceForm) {
        return [];
    }
    return Array.from(selectors.attendanceForm.querySelectorAll('input[name="rooms[]"]:checked')).map((input) => Number(input.value));
function showFormNotification(message, type = 'success') {
    if (!message || !selectors.formNotification || !selectors.formNotificationWrapper) {
        return;
    }

    const element = selectors.formNotification;
    const wrapper = selectors.formNotificationWrapper;

    wrapper.classList.remove('hidden');
    element.textContent = message;
    element.classList.remove('form-notification--success', 'form-notification--danger');

    if (type === 'danger') {
        element.classList.add('form-notification--danger');
    } else {
        element.classList.add('form-notification--success');
    }

    requestAnimationFrame(() => {
        element.classList.add('is-visible');
    });

    if (formNotificationHideTimer) {
        window.clearTimeout(formNotificationHideTimer);
    }

    formNotificationHideTimer = window.setTimeout(() => {
        element.classList.remove('is-visible');
        window.setTimeout(() => {
            wrapper.classList.add('hidden');
        }, 220);
    }, 4000);
}

const referenceLat = Number.parseFloat(window.REFERENCE_LAT ?? window.REFERENCE_LATITUDE ?? -6.2);
const referenceLng = Number.parseFloat(window.REFERENCE_LNG ?? window.REFERENCE_LONGITUDE ?? 106.816666);
const allowedRadius = Number.parseFloat(window.ALLOWED_RADIUS ?? window.ALLOWED_RADIUS_IN_METERS ?? 1000);

currentReferenceLat = referenceLat;
currentReferenceLng = referenceLng;
currentAllowedRadius = allowedRadius;

function initMap() {
    const mapElement = document.getElementById('map');
    const attendanceButton = document.getElementById('attendance-button');
    const attendanceForm = document.getElementById('attendance-form');

    if (!mapElement || !attendanceButton || !attendanceForm) {
        return;
    }

    if (typeof L === 'undefined') {
        window.setTimeout(initMap, 150);
        return;
    }

    selectors = {
        statusBadge: document.getElementById('status-badge'),
        currentCoordinates: document.getElementById('current-coordinates'),
        distanceInfo: document.getElementById('distance-info'),
        referenceCoordinates: document.getElementById('reference-coordinates'),
        referenceBuildingName: document.getElementById('reference-building-name'),
        radiusInfo: document.getElementById('reference-radius'),
        formNotificationWrapper: document.getElementById('form-notification-wrapper'),
        formNotification: document.getElementById('form-notification'),
        roomsWrapper: attendanceForm.querySelector('[data-rooms-wrapper]'),
        roomsContainer: attendanceForm.querySelector('[data-rooms-container]') ?? attendanceForm.querySelector('[data-rooms-wrapper] .checkbox-list'),
        attendanceButton,
        attendanceForm,
        typeField: document.getElementById('attendance-type'),
        buildingSelect: document.getElementById('building-select'),
        checkoutWrapper: document.getElementById('checkout-select-wrapper'),
        checkoutSelect: document.getElementById('checkout-visit-select'),
        deviceField: document.getElementById('device-id-field'),
        checkInFields: document.getElementById('checkin-fields'),
        latitudeField: document.getElementById('latitude-field'),
        longitudeField: document.getElementById('longitude-field'),
        distanceField: document.getElementById('distance-field'),
        permissionHint: document.getElementById('permission-hint'),
        enableLocationButton: document.getElementById('enable-location-button'),
    };

    hasAvailableRooms = attendanceForm.dataset.hasRooms !== '0';
    hasOpenVisit = attendanceForm.dataset.hasOpen === '1';
    nextAction = selectors.typeField ? selectors.typeField.value : 'check_in';
    try {
        openVisits = attendanceForm.dataset.openVisits ? JSON.parse(attendanceForm.dataset.openVisits) : [];
    } catch (error) {
        console.warn('Gagal membaca data kunjungan terbuka.', error);
        openVisits = [];
    }
    if (selectors.roomsWrapper) {
        selectors.roomsWrapper.dataset.currentBuilding = '';
    }
    try {
        buildingsData = attendanceForm.dataset.buildings ? JSON.parse(attendanceForm.dataset.buildings) : [];
        if (buildingsData.length > 0) {
            defaultBuildingId = String(buildingsData[0].id);
        }
    } catch (error) {
        console.warn('Gagal membaca data gedung.', error);
        buildingsData = [];
    }

    try {
        roomsList = [];
        roomsByBuilding = {};
        const parsedRooms = attendanceForm.dataset.roomsList ? JSON.parse(attendanceForm.dataset.roomsList) : [];
        if (Array.isArray(parsedRooms)) {
            roomsList = parsedRooms.map((room) => ({
                id: Number(room.id),
                building_id: String(room.building_id ?? room.buildingId ?? room.building),
                name: room.name ?? '',
                description: room.description ?? '',
                is_active: room.is_active ?? room.isActive ?? true,
            }));
            roomsList.forEach((room) => {
                const key = String(room.building_id);
                if (!roomsByBuilding[key]) {
                    roomsByBuilding[key] = [];
                }
                roomsByBuilding[key].push(room);
            });
        }
    } catch (error) {
        console.warn('Gagal membaca data ruangan per gedung.', error);
        roomsList = [];
        roomsByBuilding = {};
    }

    const initialSelectedRooms = getSelectedRoomIds();

    ensureDeviceId();
    bindFormValidationEvents();

    map = L.map(mapElement, {
        zoomControl: false,
    }).setView([referenceLat, referenceLng], 17);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/">OpenStreetMap</a> contributors',
        maxZoom: 19,
    }).addTo(map);

    referenceMarker = L.circleMarker([referenceLat, referenceLng], {
        radius: 8,
        color: '#4338ca',
        fillColor: '#4f46e5',
        fillOpacity: 1,
        weight: 2,
        interactive: false,
    }).addTo(map).bindTooltip('Gedung Acuan');

    referenceCircle = L.circle([referenceLat, referenceLng], {
        radius: allowedRadius,
        color: '#4f46e5',
        weight: 2,
        opacity: 0.35,
        fillColor: '#6366f1',
        fillOpacity: 0.1,
        interactive: false,
    }).addTo(map);

    if ('geolocation' in navigator) {
        setupPermissionHandling();
    } else {
        updateStatus('Perangkat tidak mendukung GPS.', 'danger');
    }

    if (selectors.enableLocationButton) {
        selectors.enableLocationButton.addEventListener('click', () => {
            requestGeolocationWatch(true);
        });
    }

    if (selectors.typeField) {
        selectors.typeField.addEventListener('change', () => {
            nextAction = selectors.typeField.value;
            configureMode(nextAction);
            refreshSubmissionState();
        });
    }

    if (selectors.checkoutSelect) {
        selectors.checkoutSelect.addEventListener('change', () => {
            const selectedId = selectors.checkoutSelect.value;
            if (selectedId) {
                const visit = openVisits.find((item) => String(item.id) === selectedId);
                if (visit) {
                    applyVisitDataToForm(visit);
                }
            } else {
                clearVisitData(true);
            }
            refreshSubmissionState();
        });
    }

    const initialBuildingId = selectors.buildingSelect ? selectors.buildingSelect.value : defaultBuildingId;
    if (initialBuildingId) {
        setCurrentBuilding(initialBuildingId, initialSelectedRooms);
    }

    configureMode(nextAction);
    refreshSubmissionState();
    const successMessage = attendanceForm.dataset.successMessage;
    const errorMessage = attendanceForm.dataset.errorMessage;

    if (successMessage) {
        showFormNotification(successMessage, 'success');
        attendanceForm.dataset.successMessage = '';
    } else if (errorMessage) {
        showFormNotification(errorMessage, 'danger');
        attendanceForm.dataset.errorMessage = '';
    }
}

function handlePositionSuccess(position) {
    const { latitude, longitude, accuracy } = position.coords;
    const currentLatLng = [latitude, longitude];

    if (!userMarker) {
        userMarker = L.circleMarker(currentLatLng, {
            radius: 6,
            color: '#047857',
            fillColor: '#10b981',
            fillOpacity: 1,
            weight: 2,
        }).addTo(map).bindTooltip('Posisi Anda');
    } else {
        userMarker.setLatLng(currentLatLng);
    }

    if (!accuracyCircle) {
        accuracyCircle = L.circle(currentLatLng, {
            radius: accuracy,
            color: '#10b981',
            weight: 1,
            opacity: 0.2,
            fillColor: '#34d399',
            fillOpacity: 0.1,
        }).addTo(map);
    } else {
        accuracyCircle.setLatLng(currentLatLng);
        accuracyCircle.setRadius(accuracy);
    }

    map.setView(currentLatLng, map.getZoom(), { animate: true });

    const distanceInMeters = calculateDistance(latitude, longitude, currentReferenceLat, currentReferenceLng);
    updateUI(latitude, longitude, distanceInMeters);
}

function handlePositionError(error) {
    console.error(error);
    switch (error.code) {
        case error.PERMISSION_DENIED:
            updateStatus('Izin lokasi ditolak. Aktifkan GPS dan berikan izin.', 'danger');
            break;
        case error.POSITION_UNAVAILABLE:
            updateStatus('Lokasi tidak tersedia. Coba ulang beberapa saat lagi.', 'danger');
            break;
        case error.TIMEOUT:
            updateStatus('Permintaan lokasi melebihi batas waktu.', 'danger');
            break;
        default:
            updateStatus('Terjadi kesalahan saat mendapatkan lokasi.', 'danger');
    }
}

function updateUI(lat, lng, distance) {
    if (!selectors.attendanceButton) return;

    if (selectors.currentCoordinates) {
        selectors.currentCoordinates.textContent = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
    }
    if (selectors.distanceInfo) {
        selectors.distanceInfo.textContent = `${distance.toFixed(2)} meter`;
    }
    if (selectors.latitudeField) {
        selectors.latitudeField.value = lat.toFixed(8);
    }
    if (selectors.longitudeField) {
        selectors.longitudeField.value = lng.toFixed(8);
    }
    if (selectors.distanceField) {
        selectors.distanceField.value = distance.toFixed(2);
    }

    lastDistanceValue = distance;
    hasLocationFix = true;
    refreshSubmissionState(distance);
}

function updateStatus(message, type = 'default') {
    if (!selectors.statusBadge) return;

    if (selectors.permissionHint) {
        if (type === 'danger' && currentPermissionState === 'denied') {
            selectors.permissionHint.classList.remove('hidden');
        } else if (currentPermissionState === 'granted') {
            selectors.permissionHint.classList.add('hidden');
        }
    }

    selectors.statusBadge.textContent = message;
    selectors.statusBadge.classList.remove('badge-success', 'badge-danger');

    if (type === 'success') {
        selectors.statusBadge.classList.add('badge-success');
    } else if (type === 'danger') {
        selectors.statusBadge.classList.add('badge-danger');
    }
}

function calculateDistance(lat1, lon1, lat2, lon2) {
    const R = 6371000;
    const toRad = (value) => (value * Math.PI) / 180;

    const dLat = toRad(lat2 - lat1);
    const dLon = toRad(lon2 - lon1);

    const a =
        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
        Math.sin(dLon / 2) * Math.sin(dLon / 2);

    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return R * c;
}

function bindFormValidationEvents() {
    if (!selectors.attendanceForm) return;

    const watchedElements = selectors.attendanceForm.querySelectorAll('[data-required-input], input[name="rooms[]"]');
    watchedElements.forEach((element) => {
        element.addEventListener('input', () => refreshSubmissionState());
        element.addEventListener('change', () => refreshSubmissionState());
    });

    if (selectors.checkoutSelect) {
        selectors.checkoutSelect.addEventListener('change', () => refreshSubmissionState());
    }
}

function getFormValidationState() {
    if (!selectors.attendanceForm) {
        return { valid: false, message: 'Form absensi tidak tersedia.' };
    }

    const action = selectors.typeField ? selectors.typeField.value : nextAction;

    if (action === 'check_out') {
        if (!hasOpenVisit || openVisits.length === 0) {
            return { valid: false, message: 'Tidak ada data check-in yang perlu diselesaikan hari ini.' };
        }
        if (!selectors.checkoutSelect || selectors.checkoutSelect.value === '') {
            return { valid: false, message: 'Pilih data check-in yang akan di-check-out.' };
        }
        return { valid: true, message: '' };
    }

    if (!hasAvailableRooms) {
        return { valid: false, message: 'Data ruangan belum tersedia. Hubungi admin.' };
    }

    if (buildingsData.length === 0) {
        return { valid: false, message: 'Data gedung belum tersedia. Hubungi admin.' };
    }

    const requiredInputs = selectors.attendanceForm.querySelectorAll('[data-required-input]');
    for (const input of requiredInputs) {
        if (input.disabled) {
            continue;
        }
        if (action === 'check_out' && input.readOnly) {
            continue;
        }
        if ((input.type === 'select-one' || input.type === 'text' || input.tagName === 'TEXTAREA') && input.value.trim() === '') {
            const label = input.closest('.form-field')?.querySelector('span')?.textContent ?? 'kolom';
            return { valid: false, message: `Lengkapi ${label.trim()} terlebih dahulu.` };
        }
    }

    const checkedRooms = selectors.attendanceForm.querySelectorAll('input[name="rooms[]"]:checked').length;
    if (checkedRooms === 0) {
        return { valid: false, message: 'Pilih minimal satu ruangan yang dikunjungi.' };
    }

    return { valid: true, message: '' };
}

function refreshSubmissionState(distance) {
    if (!selectors.attendanceButton) return;

    if (typeof distance === 'number') {
        lastDistanceValue = distance;
        hasLocationFix = true;
    }

    const action = selectors.typeField ? selectors.typeField.value : nextAction;
    nextAction = action;

    if (!hasLocationFix) {
        selectors.attendanceButton.disabled = true;
        return;
    }

    const withinRadius = lastDistanceValue !== null && lastDistanceValue <= currentAllowedRadius;
    if (!withinRadius) {
        updateStatus('Di luar radius gedung. Absensi dinonaktifkan.', 'danger');
        selectors.attendanceButton.disabled = true;
        return;
    }

    const validation = getFormValidationState();
    if (!validation.valid) {
        updateStatus(validation.message, 'danger');
        selectors.attendanceButton.disabled = true;
        return;
    }

    if (action === 'check_in') {
        updateStatus('Di dalam radius gedung. Siap untuk check-in.', 'success');
    } else {
        updateStatus('Di dalam radius gedung. Anda dapat check-out.', 'success');
    }

    selectors.attendanceButton.disabled = false;
}

function configureMode(action) {
    hasOpenVisit = openVisits.length > 0;

    if (action === 'check_out') {
        if (selectors.checkoutWrapper) {
            selectors.checkoutWrapper.classList.remove('hidden');
        }
        setFormReadOnly(true);
        if (selectors.checkoutSelect) {
            selectors.checkoutSelect.disabled = openVisits.length === 0;
            if (openVisits.length === 1) {
                selectors.checkoutSelect.value = String(openVisits[0].id);
                applyVisitDataToForm(openVisits[0]);
            } else {
                selectors.checkoutSelect.value = '';
                clearVisitData(true);
            }
        }
        if (!selectors.checkoutSelect || selectors.checkoutSelect.value === '') {
            setCurrentBuilding(defaultBuildingId, []);
        }
    } else {
        if (selectors.checkoutWrapper) {
            selectors.checkoutWrapper.classList.add('hidden');
        }
        setFormReadOnly(false);
        if (selectors.checkoutSelect) {
            selectors.checkoutSelect.value = '';
        }
        clearVisitData(true);
    }
}

function setFormReadOnly(isReadOnly) {
    isFormReadOnly = isReadOnly;
    const textInputs = selectors.attendanceForm.querySelectorAll('[data-required-input]');
    textInputs.forEach((input) => {
        input.readOnly = isReadOnly && input.tagName === 'INPUT';
    });

    const purposeInput = selectors.attendanceForm.querySelector('textarea[name="purpose"]');
    if (purposeInput) {
        purposeInput.readOnly = isReadOnly;
    }

    const checkboxes = selectors.attendanceForm.querySelectorAll('input[name="rooms[]"]');
    checkboxes.forEach((checkbox) => {
        checkbox.disabled = isReadOnly;
    });

    if (selectors.buildingSelect) {
        selectors.buildingSelect.disabled = isReadOnly;
    }
}

function applyVisitDataToForm(visit) {
    const nameInput = selectors.attendanceForm.querySelector('input[name="full_name"]');
    const npkInput = selectors.attendanceForm.querySelector('input[name="npk"]');
    const unitInput = selectors.attendanceForm.querySelector('input[name="unit"]');
    const purposeInput = selectors.attendanceForm.querySelector('textarea[name="purpose"]');

    if (nameInput) nameInput.value = visit.full_name ?? '';
    if (npkInput) npkInput.value = visit.npk ?? '';
    if (unitInput) unitInput.value = visit.unit ?? '';
    if (purposeInput) purposeInput.value = visit.purpose ?? '';

    const rooms = Array.isArray(visit.rooms) ? visit.rooms.map((id) => Number(id)) : [];

    if (selectors.buildingSelect && visit.building_id) {
        setCurrentBuilding(visit.building_id, rooms);
    }

    const checkboxes = selectors.attendanceForm.querySelectorAll('input[name="rooms[]"]');
    checkboxes.forEach((checkbox) => {
        checkbox.checked = rooms.includes(Number(checkbox.value));
    });
}

function clearVisitData(resetValues = true) {
    if (!resetValues) {
        return;
    }

    const nameInput = selectors.attendanceForm.querySelector('input[name="full_name"]');
    const npkInput = selectors.attendanceForm.querySelector('input[name="npk"]');
    const unitInput = selectors.attendanceForm.querySelector('input[name="unit"]');
    const purposeInput = selectors.attendanceForm.querySelector('textarea[name="purpose"]');

    if (nameInput && !nameInput.readOnly) nameInput.value = '';
    if (npkInput && !npkInput.readOnly) npkInput.value = '';
    if (unitInput && !unitInput.readOnly) unitInput.value = '';
    if (purposeInput && !purposeInput.readOnly) purposeInput.value = '';

    const checkboxes = selectors.attendanceForm.querySelectorAll('input[name="rooms[]"]');
    checkboxes.forEach((checkbox) => {
        if (!checkbox.disabled) {
            checkbox.checked = false;
        }
    });

    if (selectors.buildingSelect && !selectors.buildingSelect.disabled) {
        const buildingId = selectors.buildingSelect.value || defaultBuildingId;
        if (buildingId) {
            setCurrentBuilding(buildingId, []);
        }
    }
}

function setCurrentBuilding(buildingId, selectedRooms = []) {
    if (!buildingId) {
        buildingId = defaultBuildingId;
    }
    if (!buildingId) {
        return;
    }

    let building = buildingsData.find((item) => String(item.id) === String(buildingId));
    if (!building) {
        if (defaultBuildingId && String(buildingId) !== String(defaultBuildingId)) {
            building = buildingsData.find((item) => String(item.id) === String(defaultBuildingId));
        }
        if (!building) {
            return;
        }
    }

    currentBuilding = building;
    const parsedLat = Number.parseFloat(building.latitude);
    const parsedLng = Number.parseFloat(building.longitude);
    const parsedRadius = Number.parseFloat(building.radius_in_meters ?? allowedRadius);

    currentReferenceLat = Number.isFinite(parsedLat) ? parsedLat : referenceLat;
    currentReferenceLng = Number.isFinite(parsedLng) ? parsedLng : referenceLng;
    currentAllowedRadius = Number.isFinite(parsedRadius) ? parsedRadius : allowedRadius;

    if (selectors.buildingSelect && String(selectors.buildingSelect.value) !== String(building.id)) {
        selectors.buildingSelect.value = String(building.id);
    }

    updateReferenceDisplay();
    updateMapReference();
    renderRooms(building.id, selectedRooms);
    if (selectors.roomsWrapper) {
        selectors.roomsWrapper.dataset.currentBuilding = String(building.id);
    }
}

}

function updateReferenceDisplay() {
    if (selectors.referenceCoordinates) {
        selectors.referenceCoordinates.textContent = `${currentReferenceLat}, ${currentReferenceLng}`;
    }
    if (selectors.radiusInfo) {
        selectors.radiusInfo.textContent = `${currentAllowedRadius} meter`;
    }
    if (selectors.referenceBuildingName) {
        selectors.referenceBuildingName.textContent = currentBuilding?.name ?? '-';
    }
}

function updateMapReference() {
    if (!map) return;

    const latLng = [currentReferenceLat, currentReferenceLng];

    if (referenceMarker) {
        referenceMarker.setLatLng(latLng);
    }
    if (referenceCircle) {
        referenceCircle.setLatLng(latLng);
        referenceCircle.setRadius(currentAllowedRadius);
    }

    map.setView(latLng, map.getZoom());
}

function setupPermissionHandling() {
    if (navigator.permissions && navigator.permissions.query) {
        navigator.permissions.query({ name: 'geolocation' }).then((permissionStatus) => {
            currentPermissionState = permissionStatus.state;
            handlePermissionState(permissionStatus.state);

            permissionStatus.onchange = () => {
                currentPermissionState = permissionStatus.state;
                handlePermissionState(permissionStatus.state);
            };
        }).catch(() => {
            requestGeolocationWatch();
        });
    } else {
        requestGeolocationWatch();
    }
}

function handlePermissionState(state) {
    if (state === 'granted') {
        requestGeolocationWatch();
    } else if (state === 'prompt') {
        if (selectors.permissionHint) {
            selectors.permissionHint.classList.remove('hidden');
        }
        requestGeolocationWatch(true);
    } else if (state === 'denied') {
        updateStatus('Izin lokasi ditolak. Aktifkan GPS dan berikan izin.', 'danger');
        if (selectors.permissionHint) {
            selectors.permissionHint.classList.remove('hidden');
        }
    }
}

function requestGeolocationWatch(forcePrompt = false) {
    if (!('geolocation' in navigator)) {
        updateStatus('Perangkat tidak mendukung GPS.', 'danger');
        return;
    }

    if (watchId !== null) {
        navigator.geolocation.clearWatch(watchId);
        watchId = null;
    }

    const options = {
        enableHighAccuracy: true,
        maximumAge: 5000,
        timeout: 15000,
    };

    if (forcePrompt) {
        navigator.geolocation.getCurrentPosition(
            (position) => {
                handlePositionSuccess(position);
                watchId = navigator.geolocation.watchPosition(handlePositionSuccess, handlePositionError, options);
            },
            (error) => {
                handlePositionError(error);
            },
            options
        );
    } else {
        watchId = navigator.geolocation.watchPosition(handlePositionSuccess, handlePositionError, options);
    }
}

function ensureDeviceId() {
    if (!selectors.deviceField) return;

    const storageKey = 'absensivisitor_device_id';
    let deviceId = null;

    try {
        deviceId = localStorage.getItem(storageKey);
        if (!deviceId) {
            deviceId = self.crypto?.randomUUID ? self.crypto.randomUUID() : `dev-${Date.now()}-${Math.random().toString(16).slice(2)}`;
            localStorage.setItem(storageKey, deviceId);
        }
    } catch (error) {
        console.warn('Tidak bisa mengakses localStorage untuk device ID.', error);
        deviceId = `dev-${Date.now()}-${Math.random().toString(16).slice(2)}`;
    }

    selectors.deviceField.value = deviceId;
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMap);
} else {
    initMap();
}

