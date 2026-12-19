@extends('layouts.app-mobile')

@section('title', 'Arah Kiblat: DKM Hub')
@section('header_title', 'Kompas Arah Kiblat')

@section('content')
<div class="px-4 py-4 flex flex-col gap-5 max-w-md mx-auto">

    <!-- 1. Hero Card: Ka'bah & Status Kiblat (Model Al-Hikmah) -->
    <section class="relative overflow-hidden rounded-3xl bg-primary text-on-primary shadow-[0_12px_32px_-6px_rgba(22,78,59,0.22)] p-5">
        <!-- Sacred Architectural Watermark Pattern (Al-Hikmah Heritage) -->
        <div class="absolute inset-0 pointer-events-none opacity-10 flex items-center justify-center" aria-hidden="true">
            <svg class="w-full h-full" fill="none" viewBox="0 0 400 320" xmlns="http://www.w3.org/2000/svg">
                <path d="M200 16C120 70 80 140 80 280H320C320 140 280 70 200 16Z" stroke="#fed488" stroke-width="2.5"></path>
                <path d="M200 48C136 94 104 154 104 280H296C296 154 264 94 200 48Z" stroke="#fed488" stroke-dasharray="6 4" stroke-width="1.5"></path>
                <circle cx="200" cy="180" r="54" stroke="#fed488" stroke-width="1.5"></circle>
                <polygon fill="none" points="200,136 212,170 248,170 219,191 230,224 200,203 170,224 181,191 152,170 188,170" stroke="#fed488" stroke-width="1.2"></polygon>
            </svg>
        </div>

        <div class="relative z-10 flex flex-col gap-2">
            <!-- Top Badges Row -->
            <div class="flex items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-secondary-container text-on-secondary-container shadow-sm">
                    <span>Ka'bah, Makkah</span>
                </span>
                <span id="gpsBadge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-medium bg-white/15 text-white/95 border border-white/10 backdrop-blur-sm">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span id="gpsBadgeText">Bandung (Acuan Default)</span>
                </span>
            </div>

            <!-- Degree Display & Direction -->
            <div class="mt-2 text-center">
                <span class="text-xs font-medium uppercase tracking-wider text-secondary-fixed/90">Sudut Arah Kiblat</span>
                <div class="flex items-baseline justify-center gap-1 my-0.5">
                    <h2 id="qiblaDegreeText" class="text-5xl font-black tracking-tight text-white font-mono">295,1°</h2>
                </div>
                <p id="qiblaSubText" class="text-xs font-semibold text-secondary-fixed">
                    Barat Laut (295° dari Utara Sejati)
                </p>

                <!-- Alignment Status Indicator -->
                <div class="mt-3 flex justify-center">
                    <div id="alignmentBadge" class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs font-semibold bg-white/15 text-white/95 border border-white/20 transition-all duration-300">
                        <span class="material-symbols-outlined text-[16px] text-secondary-fixed">screen_rotation</span>
                        <span id="alignmentText">Posisikan ponsel mendatar dan putar</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Interactive Compass Dial (SVG Vector Dial with M3 Elevation) -->
    <section class="flex flex-col items-center justify-center my-1">
        <div class="relative w-72 h-72 sm:w-80 sm:h-80 flex items-center justify-center select-none">
            
            <!-- Outer Compass Bezel / Base Shadow -->
            <div id="compassBezel" class="absolute inset-0 rounded-full bg-surface-container-lowest shadow-[0_12px_36px_-6px_rgba(0,54,38,0.12)] border border-outline-variant/60 flex items-center justify-center p-3 transition-shadow duration-300">
                
                <!-- Rotating Dial (Follows Device Azimuth) -->
                <svg id="compassDial" viewBox="0 0 320 320" class="w-full h-full will-change-transform transition-transform duration-75 ease-out" role="img" aria-label="Dial Kompas Kiblat">
                    <!-- Concentric Guiding Rings -->
                    <circle cx="160" cy="160" r="150" fill="none" stroke="#C0C9C2" stroke-width="1.5" />
                    <circle cx="160" cy="160" r="140" fill="none" stroke="#E5E2DB" stroke-width="1" />
                    <circle cx="160" cy="160" r="115" fill="none" stroke="#C0C9C2" stroke-opacity="0.4" stroke-width="1" stroke-dasharray="2 4" />

                    <!-- Graduation Degree Ticks (360 degrees) -->
                    <!-- Major Ticks (every 30 deg) -->
                    @foreach(range(0, 330, 30) as $deg)
                        <line x1="160" y1="12" x2="160" y2="24" stroke="#404944" stroke-width="2.5" stroke-linecap="round" transform="rotate({{ $deg }} 160 160)" />
                    @endforeach

                    <!-- Medium Ticks (every 10 deg) -->
                    @foreach(range(0, 350, 10) as $deg)
                        @if($deg % 30 !== 0)
                            <line x1="160" y1="12" x2="160" y2="20" stroke="#707974" stroke-width="1.5" stroke-linecap="round" transform="rotate({{ $deg }} 160 160)" />
                        @endif
                    @endforeach

                    <!-- Degree Numbers -->
                    <text x="160" y="44" text-anchor="middle" font-size="11" font-weight="700" fill="#BA1A1A">0°</text>
                    <text x="220" y="60" text-anchor="middle" font-size="9" font-weight="600" fill="#707974">30°</text>
                    <text x="264" y="104" text-anchor="middle" font-size="9" font-weight="600" fill="#707974">60°</text>
                    <text x="276" y="164" text-anchor="middle" font-size="11" font-weight="700" fill="#404944">90°</text>
                    <text x="264" y="224" text-anchor="middle" font-size="9" font-weight="600" fill="#707974">120°</text>
                    <text x="220" y="268" text-anchor="middle" font-size="9" font-weight="600" fill="#707974">150°</text>
                    <text x="160" y="284" text-anchor="middle" font-size="11" font-weight="700" fill="#404944">180°</text>
                    <text x="100" y="268" text-anchor="middle" font-size="9" font-weight="600" fill="#707974">210°</text>
                    <text x="56" y="224" text-anchor="middle" font-size="9" font-weight="600" fill="#707974">240°</text>
                    <text x="44" y="164" text-anchor="middle" font-size="11" font-weight="700" fill="#404944">270°</text>
                    <text x="56" y="104" text-anchor="middle" font-size="9" font-weight="600" fill="#707974">300°</text>
                    <text x="100" y="60" text-anchor="middle" font-size="9" font-weight="600" fill="#707974">330°</text>

                    <!-- Cardinal Directions -->
                    <!-- North (U) in Error/Rose -->
                    <text x="160" y="58" text-anchor="middle" font-size="16" font-weight="800" fill="#BA1A1A">U</text>
                    <polygon points="160,14 165,24 155,24" fill="#BA1A1A" />

                    <!-- East (T) -->
                    <text x="262" y="165" text-anchor="middle" font-size="14" font-weight="700" fill="#404944">T</text>
                    <!-- South (S) -->
                    <text x="160" y="268" text-anchor="middle" font-size="14" font-weight="700" fill="#404944">S</text>
                    <!-- West (B) -->
                    <text x="58" y="165" text-anchor="middle" font-size="14" font-weight="700" fill="#404944">B</text>

                    <!-- KA'BAH PIN INDICATOR ON DIAL (Bearing: 295° default, dynamic) -->
                    <g id="kaabaMarkerGroup" transform="rotate(295.1 160 160)">
                        <!-- Ray of Light to Center -->
                        <line x1="160" y1="36" x2="160" y2="120" stroke="#FFDEA5" stroke-width="2" stroke-dasharray="4 4" stroke-opacity="0.8" />
                        
                        <!-- Ka'bah Pin Circle with Gold Ripple -->
                        <circle id="kaabaRipple" cx="160" cy="22" r="14" fill="#FED488" stroke="#775A19" stroke-width="2" />
                        <!-- Miniature Ka'bah Cube -->
                        <rect x="153" y="15" width="14" height="14" rx="2" fill="#1C1C18" />
                        <!-- Gold Kiswah Band -->
                        <line x1="153" y1="19" x2="167" y2="19" stroke="#FFDEA5" stroke-width="1.8" />
                    </g>
                </svg>

                <!-- FIXED CENTER OVERLAY (Phone Reticle & Sights) -->
                <!-- Top Notch Aiming Sights (Device Heading Indicator) -->
                <div class="absolute -top-3 left-1/2 -translate-x-1/2 flex flex-col items-center pointer-events-none z-20">
                    <div class="w-3 h-3 bg-primary rotate-45 rounded-[2px] shadow-sm"></div>
                    <div class="w-1 h-3 bg-primary -mt-1 rounded-full"></div>
                </div>

                <!-- Central Precision Compass Needle (North pointing green/gold, South pointing muted) -->
                <div id="compassNeedle" class="absolute inset-0 pointer-events-none z-10 flex items-center justify-center">
                    <svg viewBox="0 0 320 320" class="w-full h-full">
                        <!-- Crosshair center guides -->
                        <line x1="160" y1="135" x2="160" y2="185" stroke="#C0C9C2" stroke-width="1" stroke-dasharray="2 3" />
                        <line x1="135" y1="160" x2="185" y2="160" stroke="#C0C9C2" stroke-width="1" stroke-dasharray="2 3" />

                        <!-- North Needle (Deep Forest Green with Gold Accent) -->
                        <path d="M160 56 L169 152 L160 144 L151 152 Z" fill="#003626" />
                        <path d="M160 56 L165 92 L155 92 Z" fill="#FED488" />

                        <!-- South Needle (Muted Outline Variant) -->
                        <path d="M160 264 L169 168 L160 176 L151 168 Z" fill="#C0C9C2" />

                        <!-- Brass Center Jewel Pivot -->
                        <circle cx="160" cy="160" r="14" fill="#FED488" stroke="#775A19" stroke-width="2" />
                        <circle cx="160" cy="160" r="5" fill="#003626" />
                    </svg>
                </div>

                <!-- Flat Level Indicator Prompt (Displays when phone is tilted) -->
                <div id="tiltWarning" class="hidden absolute bottom-5 inset-x-8 text-center bg-surface-container-high/95 text-on-surface-variant text-[11px] font-semibold py-1 px-3 rounded-full shadow-sm border border-outline-variant/60 backdrop-blur-sm z-30">
                    <span>📐 Posisikan HP mendatar (rata)</span>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. Primary Actions: Sensor Permission & GPS Refresh -->
    <section class="flex flex-col gap-2.5 w-full">
        <!-- iOS Sensor Permission Button -->
        <button id="requestSensorBtn"
            type="button"
            class="hidden w-full min-h-[44px] bg-primary hover:bg-primary-container text-on-primary font-bold px-6 py-3 rounded-2xl shadow-sm items-center justify-center gap-2 active:scale-98 transition-all cursor-pointer">
            <span class="material-symbols-outlined text-[20px]">explore</span>
            <span>Aktifkan Sensor Kompas</span>
        </button>

        <button id="refreshGpsBtn"
            type="button"
            class="w-full min-h-[44px] bg-surface-container-low hover:bg-surface-container text-on-surface border border-outline-variant/70 font-semibold px-5 py-2.5 rounded-2xl shadow-sm flex items-center justify-center gap-2 active:scale-98 transition-all cursor-pointer">
            <span class="material-symbols-outlined text-[18px] text-secondary">my_location</span>
            <span id="gpsBtnText">Deteksi Lokasi GPS Saya</span>
        </button>
    </section>

    <!-- 4. Location & Qibla Stats Card (M3 Surface Container) -->
    <section class="grid grid-cols-3 gap-2 bg-surface-container-lowest rounded-2xl p-4 border border-surface-container-high shadow-sm text-center">
        <div class="flex flex-col">
            <span class="text-[11px] font-semibold text-on-surface-variant">Sudut Kiblat</span>
            <span id="statBearing" class="text-base font-extrabold text-on-surface font-mono mt-0.5">295,1°</span>
            <span class="text-[10px] text-secondary font-medium">Barat Laut</span>
        </div>
        <div class="flex flex-col border-x border-outline-variant/50 px-1">
            <span class="text-[11px] font-semibold text-on-surface-variant">Jarak Ka'bah</span>
            <span id="statDistance" class="text-base font-extrabold text-on-surface font-mono mt-0.5">7.914 km</span>
            <span class="text-[10px] text-secondary font-medium">Garis Lurus</span>
        </div>
        <div class="flex flex-col">
            <span class="text-[11px] font-semibold text-on-surface-variant">Posisi Acuan</span>
            <span id="statLocation" class="text-base font-bold text-on-surface truncate mt-0.5" title="Bandung, ID">Bandung</span>
            <span id="statCoord" class="text-[10px] text-on-surface-variant truncate font-mono">-6.92, 107.62</span>
        </div>
    </section>

    <!-- 5. Calibration Tips Card (Anti-Slop Helpful Guidance) -->
    <section class="flex flex-col gap-2 rounded-2xl bg-surface-container-low p-4 border border-outline-variant/40">
        <div class="flex items-center gap-2 text-secondary">
            <span class="material-symbols-outlined text-[20px]">lightbulb</span>
            <h3 class="text-xs font-bold text-on-surface uppercase tracking-wider">Tips Akurasi Sensor Kompas</h3>
        </div>
        <ul class="text-xs text-on-surface-variant space-y-1.5 list-disc list-inside leading-relaxed">
            <li>Gerakkan ponsel membentuk <strong>pola angka 8</strong> di udara untuk mengkalibrasi sensor magnetik.</li>
            <li>Jauhkan ponsel dari casing magnetik, benda logam tebal, atau perangkat elektronik lain.</li>
            <li>Pegang ponsel dalam posisi <strong>mendatar sejajar tanah</strong> menghadap ke atas.</li>
        </ul>
    </section>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    // DOM Elements
    const compassDial = document.getElementById('compassDial');
    const compassBezel = document.getElementById('compassBezel');
    const kaabaMarkerGroup = document.getElementById('kaabaMarkerGroup');
    const qiblaDegreeText = document.getElementById('qiblaDegreeText');
    const qiblaSubText = document.getElementById('qiblaSubText');
    const alignmentBadge = document.getElementById('alignmentBadge');
    const alignmentText = document.getElementById('alignmentText');
    const gpsBadge = document.getElementById('gpsBadge');
    const gpsBadgeText = document.getElementById('gpsBadgeText');
    const requestSensorBtn = document.getElementById('requestSensorBtn');
    const refreshGpsBtn = document.getElementById('refreshGpsBtn');
    const gpsBtnText = document.getElementById('gpsBtnText');
    const tiltWarning = document.getElementById('tiltWarning');
    const statBearing = document.getElementById('statBearing');
    const statDistance = document.getElementById('statDistance');
    const statLocation = document.getElementById('statLocation');
    const statCoord = document.getElementById('statCoord');

    // Ka'bah Coordinates (Masjidil Haram, Makkah)
    const KAABA_LAT = 21.422487;
    const KAABA_LNG = 39.826206;

    // Default Fallback Coordinates (Masjid Al-Hikmah PCV, Kota Bandung)
    let currentLat = -6.917464;
    let currentLng = 107.619123;
    let qiblaBearing = 295.14; // Default Bandung
    let currentDeviceHeading = 0;
    let targetDeviceHeading = 0;
    let animationFrameId = null;
    let isCompassActive = false;
    let lastVibrateTime = 0;

    // Calculate Great-Circle Bearing
    function calculateQibla(lat, lng) {
        const phi1 = lat * Math.PI / 180.0;
        const phi2 = KAABA_LAT * Math.PI / 180.0;
        const deltaLambda = (KAABA_LNG - lng) * Math.PI / 180.0;

        const y = Math.sin(deltaLambda);
        const x = Math.cos(phi1) * Math.tan(phi2) - Math.sin(phi1) * Math.cos(deltaLambda);
        let bearing = Math.atan2(y, x) * 180.0 / Math.PI;
        return (bearing + 360) % 360;
    }

    // Calculate Haversine Distance in Kilometers
    function calculateDistance(lat, lng) {
        const R = 6371; // km
        const dLat = (KAABA_LAT - lat) * Math.PI / 180.0;
        const dLng = (KAABA_LNG - lng) * Math.PI / 180.0;
        const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                  Math.cos(lat * Math.PI / 180.0) * Math.cos(KAABA_LAT * Math.PI / 180.0) *
                  Math.sin(dLng / 2) * Math.sin(dLng / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return Math.round(R * c);
    }

    function updateQiblaDisplay(lat, lng, locationLabel = 'Lokasi Terdeteksi') {
        qiblaBearing = calculateQibla(lat, lng);
        const distance = calculateDistance(lat, lng);

        const roundedBearing = qiblaBearing.toFixed(1).replace('.', ',');
        qiblaDegreeText.innerText = `${roundedBearing}°`;
        qiblaSubText.innerText = `Barat Laut (${Math.round(qiblaBearing)}° dari Utara Sejati)`;
        statBearing.innerText = `${roundedBearing}°`;
        statDistance.innerText = `${distance.toLocaleString('id-ID')} km`;
        statLocation.innerText = locationLabel;
        statCoord.innerText = `${lat.toFixed(2)}, ${lng.toFixed(2)}`;

        // Update Kaaba Marker Pin rotation on Dial
        if (kaabaMarkerGroup) {
            kaabaMarkerGroup.setAttribute('transform', `rotate(${qiblaBearing.toFixed(2)} 160 160)`);
        }
    }

    // Geolocation Retrieval
    function requestGeolocation() {
        if (!navigator.geolocation) {
            if (window.showToast) window.showToast('Geolocation tidak didukung pada peramban ini.', 'error');
            return;
        }

        gpsBtnText.innerText = 'Mencari Lokasi GPS...';
        refreshGpsBtn.disabled = true;

        navigator.geolocation.getCurrentPosition(
            (pos) => {
                currentLat = pos.coords.latitude;
                currentLng = pos.coords.longitude;
                updateQiblaDisplay(currentLat, currentLng, 'Lokasi GPS');

                gpsBadgeText.innerText = 'GPS Terhubung';
                gpsBadge.classList.remove('bg-white/15');
                gpsBadge.classList.add('bg-emerald-500/25', 'border-emerald-400/40');
                gpsBtnText.innerText = 'Perbarui Lokasi GPS';
                refreshGpsBtn.disabled = false;
                if (window.showToast) window.showToast('Lokasi GPS berhasil diperbarui.', 'my_location');
            },
            (err) => {
                gpsBtnText.innerText = 'Deteksi Lokasi GPS Saya';
                refreshGpsBtn.disabled = false;
                let errMsg = 'Gagal mengakses GPS. Menggunakan acuan Bandung.';
                if (err.code === 1) errMsg = 'Izin lokasi ditolak. Menggunakan acuan Bandung.';
                if (window.showToast) window.showToast(errMsg, 'location_off');
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
        );
    }

    // Orientation Event Handler
    function handleOrientation(e) {
        let heading = null;

        // iOS Safari webkitCompassHeading (0 to 360, clockwise from magnetic/true north)
        if (typeof e.webkitCompassHeading === 'number' && !isNaN(e.webkitCompassHeading)) {
            heading = e.webkitCompassHeading;
        }
        // Standard Android DeviceOrientation
        else if (e.alpha !== null && !isNaN(e.alpha)) {
            heading = (360 - e.alpha) % 360;
        }

        if (heading !== null) {
            targetDeviceHeading = heading;
            isCompassActive = true;
        }

        // Tilt detection (beta = front-to-back tilt, gamma = left-to-right tilt)
        if (tiltWarning && typeof e.beta === 'number' && typeof e.gamma === 'number') {
            const tilt = Math.max(Math.abs(e.beta), Math.abs(e.gamma));
            if (tilt > 35) {
                tiltWarning.classList.remove('hidden');
            } else {
                tiltWarning.classList.add('hidden');
            }
        }
    }

    // Smooth Interpolation Animation Loop (60fps)
    function renderLoop() {
        if (isCompassActive) {
            // Shortest angle difference
            let diff = (targetDeviceHeading - currentDeviceHeading + 540) % 360 - 180;
            currentDeviceHeading = (currentDeviceHeading + diff * 0.18 + 360) % 360;

            // Rotate compass dial so that real North aligns with the top notch
            compassDial.style.transform = `rotate(${-currentDeviceHeading}deg)`;

            // Calculate offset to Ka'bah
            const diffToQibla = Math.abs(((currentDeviceHeading - qiblaBearing + 540) % 360) - 180);
            const isAligned = diffToQibla <= 3.5;

            if (isAligned) {
                alignmentBadge.className = 'inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs font-bold bg-secondary text-on-secondary shadow-md animate-pulse transition-all duration-300';
                alignmentText.innerText = 'Tepat Menghadap Kiblat!';
                compassBezel.classList.add('ring-4', 'ring-secondary/40', 'border-secondary');

                // Throttled Haptic Feedback (every 2.5s)
                const now = Date.now();
                if (now - lastVibrateTime > 2500) {
                    if (navigator.vibrate) {
                        navigator.vibrate([40, 50, 40]);
                    }
                    lastVibrateTime = now;
                }
            } else {
                alignmentBadge.className = 'inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs font-semibold bg-white/15 text-white/95 border border-white/20 transition-all duration-300';
                compassBezel.classList.remove('ring-4', 'ring-secondary/40', 'border-secondary');
                
                const turnLeft = ((qiblaBearing - currentDeviceHeading + 360) % 360) > 180;
                const turnDeg = Math.round(diffToQibla);
                if (turnLeft) {
                    alignmentText.innerText = `Putar ke kiri ±${turnDeg}°`;
                } else {
                    alignmentText.innerText = `Putar ke kanan ±${turnDeg}°`;
                }
            }
        }

        animationFrameId = requestAnimationFrame(renderLoop);
    }

    function startCompassListeners() {
        if ('ondeviceorientationabsolute' in window) {
            window.addEventListener('deviceorientationabsolute', handleOrientation, true);
        } else if ('ondeviceorientation' in window) {
            window.addEventListener('deviceorientation', handleOrientation, true);
        } else {
            alignmentText.innerText = 'Sensor kompas tidak tersedia di peramban ini';
        }
    }

    // Check if iOS 13+ permission request is needed
    if (typeof DeviceOrientationEvent !== 'undefined' && typeof DeviceOrientationEvent.requestPermission === 'function') {
        requestSensorBtn.classList.remove('hidden');
        requestSensorBtn.classList.add('flex');

        requestSensorBtn.addEventListener('click', () => {
            DeviceOrientationEvent.requestPermission()
                .then(state => {
                    if (state === 'granted') {
                        requestSensorBtn.classList.add('hidden');
                        requestSensorBtn.classList.remove('flex');
                        startCompassListeners();
                        if (window.showToast) window.showToast('Sensor kompas berhasil diaktifkan.', 'check_circle');
                    } else {
                        alignmentText.innerText = 'Izin sensor kompas ditolak';
                        if (window.showToast) window.showToast('Izin sensor kompas ditolak.', 'error');
                    }
                })
                .catch(err => {
                    console.error(err);
                    alignmentText.innerText = 'Galat meminta izin sensor';
                });
        });
    } else {
        // Android / Desktop auto-start
        startCompassListeners();
    }

    refreshGpsBtn.addEventListener('click', () => {
        requestGeolocation();
    });

    // Initialize display with default coordinates
    updateQiblaDisplay(currentLat, currentLng, 'Bandung');
    renderLoop();

    // Try passive geolocation on load
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                currentLat = pos.coords.latitude;
                currentLng = pos.coords.longitude;
                updateQiblaDisplay(currentLat, currentLng, 'Lokasi GPS');
                gpsBadgeText.innerText = 'GPS Terhubung';
                gpsBadge.classList.remove('bg-white/15');
                gpsBadge.classList.add('bg-emerald-500/25', 'border-emerald-400/40');
            },
            () => { /* Silent fallback to Bandung */ },
            { timeout: 5000, maximumAge: 300000 }
        );
    }
});
</script>
@endpush
