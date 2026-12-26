<!DOCTYPE html>
<html lang="id" class="">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Sistem Penyiraman Tanaman Otomatis</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' };
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.6.3/dist/chart.umd.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 dark:bg-slate-950 dark:text-slate-100 min-h-screen transition-colors">
    <div class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6">

        <!-- Header -->
        <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200 dark:border-slate-800 pb-5">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight">Sistem Penyiraman Tanaman Otomatis</h1>
                <p id="deviceSubtitle" class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Memuat perangkat...
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <span id="statusBadge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-200 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <span id="statusDot" class="w-2 h-2 rounded-full bg-slate-400"></span>
                    <span id="statusText">Offline</span>
                </span>
                <span id="lastUpdateText" class="text-xs text-slate-500 dark:text-slate-400">Update: --:--:-- WIB</span>
                <button id="themeToggle" type="button"
                    class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-medium bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                    Mode Gelap
                </button>
            </div>
        </header>

        <!-- Error Banner -->
        <div id="errorBanner" class="hidden rounded-xl border border-rose-300 bg-rose-50 dark:border-rose-900 dark:bg-rose-950/60 px-4 py-3 text-sm text-rose-700 dark:text-rose-300"></div>

        <!-- 4 Kartu Ringkasan -->
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Kelembapan -->
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 sm:p-5 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">Kelembapan Tanah</p>
                <div class="mt-2 flex items-baseline gap-2">
                    <span id="moistureValue" class="text-3xl font-bold">--%</span>
                </div>
                <div class="mt-3 h-2 w-full rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                    <div id="moistureBar" class="h-full rounded-full bg-emerald-500 transition-all duration-500" style="width: 0%"></div>
                </div>
                <p id="moistureStatus" class="mt-2 text-xs text-slate-500 dark:text-slate-400">Belum ada data</p>
            </div>

            <!-- Pompa Air -->
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 sm:p-5 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">Pompa Air</p>
                <div class="mt-3">
                    <span id="pumpBadge" class="inline-flex px-3 py-1 rounded-full text-sm font-semibold bg-slate-200 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        MATI
                    </span>
                </div>
                <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">Relay Channel 1</p>
                <p id="pumpCaption" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Kondisi: Siaga</p>
            </div>

            <!-- Solenoid Valve -->
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 sm:p-5 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">Solenoid Valve</p>
                <div class="mt-3">
                    <span id="valveBadge" class="inline-flex px-3 py-1 rounded-full text-sm font-semibold bg-slate-200 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        TERTUTUP
                    </span>
                </div>
                <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">Relay Channel 2</p>
                <p id="valveCaption" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Kondisi: Tutup</p>
            </div>

            <!-- Ambang Aktif -->
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 sm:p-5 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">Ambang Aktif</p>
                <div class="mt-2 space-y-1 text-xs sm:text-sm font-medium">
                    <p class="text-amber-600 dark:text-amber-400">&lt; <span id="activeMin">40</span>% : Alat ON</p>
                    <p class="text-sky-600 dark:text-sky-400">&ge; <span id="activeMax">60</span>% : Alat OFF</p>
                    <p class="text-slate-600 dark:text-slate-300">Maks : <span id="activeDur">30</span> dtk</p>
                </div>
            </div>
        </section>

        <!-- Grafik + Pengaturan -->
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Grafik Kelembapan -->
            <div class="lg:col-span-2 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm flex flex-col">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <h2 class="text-base font-semibold">Grafik Kelembapan Tanah</h2>
                    <div class="inline-flex rounded-lg border border-slate-200 dark:border-slate-700 p-0.5 bg-slate-100 dark:bg-slate-800">
                        <button type="button" data-range="1h" class="range-btn px-3 py-1 text-xs font-semibold rounded-md transition">1J</button>
                        <button type="button" data-range="24h" class="range-btn px-3 py-1 text-xs font-semibold rounded-md transition">24J</button>
                        <button type="button" data-range="7d" class="range-btn px-3 py-1 text-xs font-semibold rounded-md transition">7H</button>
                    </div>
                </div>
                <div class="relative h-64 sm:h-72 w-full">
                    <canvas id="moistureChart"></canvas>
                    <div id="chartEmpty" class="hidden absolute inset-0 flex items-center justify-center text-sm text-slate-400 dark:text-slate-500 pointer-events-none">
                        Belum ada data sensor pada rentang waktu ini.
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">
                    Nilai sensor ADC terakhir: <span id="adcValue" class="font-mono font-semibold text-slate-700 dark:text-slate-200">-</span>
                    <span class="mx-1.5">&bull;</span>
                    Terakhir terlihat: <span id="lastSeenText">-</span>
                </p>
            </div>

            <!-- Form Pengaturan -->
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm">
                <h2 class="text-base font-semibold mb-1">Pengaturan Otomatis</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">
                    Gunakan dua batas (<em>hysteresis</em>) agar relay tidak cepat cetak-cetek on/off.
                </p>
                <form id="settingsForm" class="space-y-4">
                    <div>
                        <label for="inputMin" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">
                            Batas Nyala — Min (%)
                        </label>
                        <input id="inputMin" name="threshold_min" type="number" min="1" max="98" required
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <div>
                        <label for="inputMax" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">
                            Batas Mati — Max (%)
                        </label>
                        <input id="inputMax" name="threshold_max" type="number" min="2" max="99" required
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <div>
                        <label for="inputDur" class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">
                            Durasi Maksimal Siram (detik)
                        </label>
                        <input id="inputDur" name="max_watering_sec" type="number" min="5" max="300" required
                            class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <button id="saveBtn" type="submit"
                        class="w-full rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-sm font-semibold py-2.5 transition">
                        Simpan Pengaturan
                    </button>
                    <p id="formFeedback" class="hidden text-xs font-medium leading-relaxed"></p>
                </form>
            </div>
        </section>

        <!-- Tabel Riwayat Penyiraman -->
        <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm">
            <h2 class="text-base font-semibold mb-4">Riwayat Penyiraman Otomatis (10 Terbaru)</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="py-2.5 pr-4 font-semibold">Waktu Mulai</th>
                            <th class="py-2.5 px-4 font-semibold">Durasi</th>
                            <th class="py-2.5 px-4 font-semibold">Sebelum &rarr; Sesudah</th>
                            <th class="py-2.5 pl-4 font-semibold">Status Berhenti</th>
                        </tr>
                    </thead>
                    <tbody id="logsTableBody" class="divide-y divide-slate-100 dark:divide-slate-800">
                        <tr>
                            <td colspan="4" class="py-6 text-center text-slate-400 dark:text-slate-500">
                                Belum ada riwayat penyiraman.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <script>
        let currentRange = '1h';
        let chart = null;
        let currentDeviceCode = null;
        let formInitialized = false;
        let formDirty = false;

        const el = (id) => document.getElementById(id);

        function esc(value) {
            return String(value ?? '').replace(/[&<>"']/g, (ch) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[ch]));
        }

        function isDark() {
            return document.documentElement.classList.contains('dark');
        }

        function syncThemeButton() {
            el('themeToggle').textContent = isDark() ? 'Mode Terang' : 'Mode Gelap';
        }

        function setRangeButtonStyles() {
            document.querySelectorAll('.range-btn').forEach((btn) => {
                const active = btn.dataset.range === currentRange;
                btn.className = active
                    ? 'range-btn px-3 py-1 text-xs font-semibold rounded-md transition bg-white dark:bg-slate-900 text-emerald-600 dark:text-emerald-400 shadow-sm'
                    : 'range-btn px-3 py-1 text-xs font-semibold rounded-md transition text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200';
            });
        }

        function showError(msg) {
            const banner = el('errorBanner');
            if (!msg) {
                banner.classList.add('hidden');
                banner.textContent = '';
                return;
            }
            banner.textContent = msg;
            banner.classList.remove('hidden');
        }

        function showFeedback(msg, isError = false) {
            const fb = el('formFeedback');
            fb.textContent = msg;
            fb.className = 'text-xs font-medium leading-relaxed ' + (isError
                ? 'text-rose-600 dark:text-rose-400'
                : 'text-emerald-600 dark:text-emerald-400');
            fb.classList.remove('hidden');
        }

        function getChartPalette() {
            return isDark()
                ? { tick: '#94a3b8', grid: '#1e293b', legend: '#cbd5e1' }
                : { tick: '#64748b', grid: '#e2e8f0', legend: '#334155' };
        }

        function renderChart(readings, minThreshold, maxThreshold) {
            const hasData = readings.length > 0;
            el('chartEmpty').classList.toggle('hidden', hasData);

            const labels = hasData ? readings.map((r) => r.label) : [];
            const values = hasData ? readings.map((r) => r.moisture_percent) : [];
            const minLine = labels.map(() => minThreshold);
            const maxLine = labels.map(() => maxThreshold);
            const palette = getChartPalette();

            if (!chart) {
                const ctx = el('moistureChart').getContext('2d');
                chart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels,
                        datasets: [
                            {
                                label: 'Kelembapan (%)',
                                data: values,
                                borderColor: '#10b981',
                                backgroundColor: 'rgba(16, 185, 129, 0.14)',
                                borderWidth: 2.5,
                                pointRadius: 3,
                                pointHoverRadius: 5,
                                tension: 0.3,
                                fill: true,
                            },
                            {
                                label: `Batas Nyala (${minThreshold}%)`,
                                data: minLine,
                                borderColor: '#d97706',
                                borderWidth: 1.5,
                                borderDash: [6, 5],
                                pointRadius: 0,
                                fill: false,
                            },
                            {
                                label: `Batas Mati (${maxThreshold}%)`,
                                data: maxLine,
                                borderColor: '#0284c7',
                                borderWidth: 1.5,
                                borderDash: [6, 5],
                                pointRadius: 0,
                                fill: false,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: { color: palette.legend, boxWidth: 14, font: { size: 11 } },
                            },
                        },
                        scales: {
                            y: {
                                min: 0,
                                max: 100,
                                ticks: { color: palette.tick, callback: (v) => `${v}%` },
                                grid: { color: palette.grid },
                            },
                            x: {
                                ticks: { color: palette.tick, maxTicksLimit: 8 },
                                grid: { display: false },
                            },
                        },
                    },
                });
                return;
            }

            chart.data.labels = labels;
            chart.data.datasets[0].data = values;
            chart.data.datasets[1].data = minLine;
            chart.data.datasets[1].label = `Batas Nyala (${minThreshold}%)`;
            chart.data.datasets[2].data = maxLine;
            chart.data.datasets[2].label = `Batas Mati (${maxThreshold}%)`;
            chart.options.plugins.legend.labels.color = palette.legend;
            chart.options.scales.y.ticks.color = palette.tick;
            chart.options.scales.y.grid.color = palette.grid;
            chart.options.scales.x.ticks.color = palette.tick;
            chart.update('none');
        }

        function renderLogs(logs) {
            const tbody = el('logsTableBody');
            if (!logs.length) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="4" class="py-6 text-center text-slate-400 dark:text-slate-500">
                            Belum ada riwayat penyiraman.
                        </td>
                    </tr>`;
                return;
            }

            tbody.innerHTML = logs.map((log) => {
                const dur = log.duration_sec !== null ? `${log.duration_sec} dtk` : '-';
                const after = log.moisture_after !== null ? `${log.moisture_after}%` : '-';
                let reasonBadge = '<span class="text-slate-400">-</span>';
                if (log.stop_reason === 'threshold_reached') {
                    reasonBadge = '<span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">Target tercapai</span>';
                } else if (log.stop_reason === 'safety_timeout') {
                    reasonBadge = '<span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300">Batas waktu pengaman</span>';
                }

                return `
                    <tr>
                        <td class="py-3 pr-4 font-mono text-xs sm:text-sm whitespace-nowrap">${esc(log.started_label)}</td>
                        <td class="py-3 px-4 whitespace-nowrap">${esc(dur)}</td>
                        <td class="py-3 px-4 whitespace-nowrap">${esc(log.moisture_before)}% &rarr; ${esc(after)}</td>
                        <td class="py-3 pl-4 whitespace-nowrap">${reasonBadge}</td>
                    </tr>`;
            }).join('');
        }

        function updateUI(payload) {
            const d = payload.device;
            currentDeviceCode = d.device_code;

            el('deviceSubtitle').textContent = `Perangkat: ${d.name} (${d.device_code})`;
            el('lastUpdateText').textContent = `Update: ${payload.server_time} WIB`;

            // Status Online/Offline
            const badge = el('statusBadge');
            const dot = el('statusDot');
            el('statusText').textContent = d.is_online ? 'Online' : 'Offline';
            if (d.is_online) {
                badge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300';
                dot.className = 'w-2 h-2 rounded-full bg-emerald-500';
            } else {
                badge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-200 text-slate-600 dark:bg-slate-800 dark:text-slate-300';
                dot.className = 'w-2 h-2 rounded-full bg-slate-400';
            }

            // Kartu Kelembapan
            const moisture = d.last_moisture;
            if (moisture === null) {
                el('moistureValue').textContent = '--%';
                el('moistureBar').style.width = '0%';
                el('moistureStatus').textContent = 'Belum ada data';
            } else {
                el('moistureValue').textContent = `${moisture}%`;
                el('moistureBar').style.width = `${Math.max(0, Math.min(100, moisture))}%`;
                if (moisture < d.threshold_min) {
                    el('moistureBar').className = 'h-full rounded-full bg-amber-500 transition-all duration-500';
                    el('moistureStatus').textContent = 'Status: Kering (perlu siram)';
                } else if (moisture >= d.threshold_max) {
                    el('moistureBar').className = 'h-full rounded-full bg-sky-500 transition-all duration-500';
                    el('moistureStatus').textContent = 'Status: Basah (cukup air)';
                } else {
                    el('moistureBar').className = 'h-full rounded-full bg-emerald-500 transition-all duration-500';
                    el('moistureStatus').textContent = 'Status: Ideal';
                }
            }

            // Kartu Pompa & Valve
            el('pumpBadge').textContent = d.pump_state ? 'MENYALA' : 'MATI';
            el('pumpBadge').className = d.pump_state
                ? 'inline-flex px-3 py-1 rounded-full text-sm font-semibold bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'
                : 'inline-flex px-3 py-1 rounded-full text-sm font-semibold bg-slate-200 text-slate-600 dark:bg-slate-800 dark:text-slate-300';
            el('pumpCaption').textContent = d.pump_state ? 'Kondisi: Aktif menyiram' : 'Kondisi: Siaga';

            el('valveBadge').textContent = d.valve_state ? 'TERBUKA' : 'TERTUTUP';
            el('valveBadge').className = d.valve_state
                ? 'inline-flex px-3 py-1 rounded-full text-sm font-semibold bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300'
                : 'inline-flex px-3 py-1 rounded-full text-sm font-semibold bg-slate-200 text-slate-600 dark:bg-slate-800 dark:text-slate-300';
            el('valveCaption').textContent = d.valve_state ? 'Kondisi: Aliran dibuka' : 'Kondisi: Tutup';

            // Kartu Ambang Aktif
            el('activeMin').textContent = d.threshold_min;
            el('activeMax').textContent = d.threshold_max;
            el('activeDur').textContent = d.max_watering_sec;

            // Sinkronkan form hanya jika user belum/tidak sedang mengedit
            const isEditing = ['inputMin', 'inputMax', 'inputDur'].includes(document.activeElement?.id);
            if (!formInitialized || (!formDirty && !isEditing)) {
                el('inputMin').value = d.threshold_min;
                el('inputMax').value = d.threshold_max;
                el('inputDur').value = d.max_watering_sec;
                formInitialized = true;
            }

            el('adcValue').textContent = d.last_raw_value !== null ? d.last_raw_value : '-';
            el('lastSeenText').textContent = d.last_seen_at ? `${d.last_seen_at} WIB` : 'belum pernah';

            renderChart(payload.readings, d.threshold_min, d.threshold_max);
            renderLogs(payload.watering_logs);
        }

        async function loadDashboard() {
            try {
                const res = await fetch(`/api/v1/dashboard?range=${encodeURIComponent(currentRange)}`, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (!res.ok) {
                    throw new Error(data.message || 'Gagal memuat data dashboard.');
                }
                showError('');
                updateUI(data);
            } catch (err) {
                showError(`Gagal terhubung ke server API: ${err.message}`);
            }
        }

        // Event: tombol rentang grafik
        document.querySelectorAll('.range-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                currentRange = btn.dataset.range;
                setRangeButtonStyles();
                loadDashboard();
            });
        });

        // Event: toggle mode gelap/terang
        el('themeToggle').addEventListener('click', () => {
            const nextDark = !isDark();
            document.documentElement.classList.toggle('dark', nextDark);
            localStorage.setItem('theme', nextDark ? 'dark' : 'light');
            syncThemeButton();
            if (chart) {
                const p = getChartPalette();
                chart.options.plugins.legend.labels.color = p.legend;
                chart.options.scales.y.ticks.color = p.tick;
                chart.options.scales.y.grid.color = p.grid;
                chart.options.scales.x.ticks.color = p.tick;
                chart.update('none');
            }
        });

        // Deteksi perubahan form
        ['inputMin', 'inputMax', 'inputDur'].forEach((id) => {
            el(id).addEventListener('input', () => { formDirty = true; });
        });

        // Event: simpan pengaturan ambang batas
        el('settingsForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const min = Number(el('inputMin').value);
            const max = Number(el('inputMax').value);
            const dur = Number(el('inputDur').value);

            if (min >= max) {
                showFeedback('Batas nyala (min) harus lebih kecil dari batas mati (max).', true);
                return;
            }

            const btn = el('saveBtn');
            btn.disabled = true;
            btn.textContent = 'Menyimpan...';

            try {
                const res = await fetch('/api/v1/settings', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({
                        device_code: currentDeviceCode,
                        threshold_min: min,
                        threshold_max: max,
                        max_watering_sec: dur,
                    }),
                });
                const data = await res.json();
                if (!res.ok) {
                    throw new Error(data.message || 'Gagal menyimpan pengaturan.');
                }
                formDirty = false;
                showFeedback(data.message || 'Pengaturan disimpan.');
                await loadDashboard();
            } catch (err) {
                showFeedback(err.message, true);
            } finally {
                btn.disabled = false;
                btn.textContent = 'Simpan Pengaturan';
            }
        });

        syncThemeButton();
        setRangeButtonStyles();
        loadDashboard();
        setInterval(loadDashboard, 10000);
    </script>
</body>
</html>
