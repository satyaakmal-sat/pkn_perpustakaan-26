<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Terpadu — Perpustakaan UMS</title>
    @vite('resources/css/app.css')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            min-height: 100vh;
            background-image: url('{{ asset("images/grafis-footer-news-ums.jpg") }}');
            background-size: cover; background-position: center bottom;
            background-repeat: no-repeat; background-attachment: fixed;
        }
        body::before {
            content: ''; position: fixed; inset: 0;
            background: rgba(15,23,60,0.60); backdrop-filter: blur(1px); z-index: 0;
        }
        .content-wrapper { position: relative; z-index: 1; padding-left: 300px; }
        @media (max-width: 1024px) { .content-wrapper { padding-left: 0; padding-top: 90px; } }

        .ums-logo {
            position: fixed; top: 16px; left: 16px; z-index: 50;
            display: flex; align-items: center; gap: 10px; width: 264px;
            background: rgba(255,255,255,0.15); backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.25); border-radius: 12px;
            padding: 8px 14px 8px 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.25);
        }
        .ums-logo img { width: 44px; height: 44px; object-fit: contain; border-radius: 6px; flex-shrink: 0; }
        .ums-logo-text { display: flex; flex-direction: column; line-height: 1.2; white-space: nowrap; }
        .ums-logo-text span:first-child { font-size: 11px; font-weight: 700; color: #fff; }
        .ums-logo-text span:last-child  { font-size: 10px; color: rgba(255,255,255,0.75); }

        .glass-card {
            background: rgba(255,255,255,0.65);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.4);
        }
        .stat-card {
            background: rgba(255,255,255,0.15); backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.25); border-radius: 10px; padding: 14px 18px;
        }
        .stat-card .stat-value { font-size: 24px; font-weight: 700; color: #fff; line-height: 1; }
        .stat-card .stat-label { font-size: 11px; color: rgba(255,255,255,0.75); margin-top: 3px; }
        .stat-card .stat-sub   { font-size: 10px; color: rgba(255,255,255,0.5); margin-top: 2px; }

        .page-header h1 { color: #fff; text-shadow: 0 2px 8px rgba(0,0,0,0.4); }
        .page-header p  { color: rgba(255,255,255,0.8); }

        .nav-link {
            display: inline-flex; align-items: center; font-size: 13px;
            color: rgba(255,255,255,0.75); background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.2); border-radius: 8px;
            padding: 6px 14px; text-decoration: none; transition: all 0.2s;
        }
        .nav-link:hover  { background: rgba(255,255,255,0.2); color: #fff; }
        .nav-link.active { background: rgba(255,255,255,0.25); color: #fff; border-color: rgba(255,255,255,0.4); font-weight: 600; }

        .filter-form {
            background: rgba(255,255,255,0.15); backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.25); border-radius: 12px; padding: 14px 18px;
        }
        .filter-form select, .filter-form input {
            background: rgba(255,255,255,0.95) !important; color: #1f2937 !important;
        }
        .filter-form select option { color: #1f2937; background: #fff; }

        .badge-eprints { background: #dbeafe; color: #1d4ed8; }
        .badge-koha    { background: #dcfce7; color: #166534; }
        .badge-source  { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 700; }
        .badge-action  { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 600; background: #f3f4f6; color: #374151; }
        .badge-module  { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 600; background: #e0f2fe; color: #0369a1; }
        .badge-admin   { background: #dbeafe; color: #1e40af; }
        .badge-editor  { background: #dcfce7; color: #166534; }
        .badge-user    { background: #f3f4f6; color: #374151; }

        .koha-limit-notice {
            background: rgba(251,191,36,0.15); border: 1px solid rgba(251,191,36,0.4);
            border-radius: 8px; padding: 6px 12px; font-size: 11px; color: #fde68a;
        }
    </style>
</head>

<body class="text-gray-800 font-sans p-4">

    <div class="ums-logo">
        <img src="{{ asset('images/logo.jpg') }}" alt="Logo UMS">
        <div class="ums-logo-text">
            <span>Universitas Muhammadiyah</span>
            <span>Surakarta</span>
        </div>
    </div>

    <div class="content-wrapper max-w-screen-7xl mx-auto pt-4">

        {{-- Navigasi --}}
        <div class="flex items-center gap-3 flex-wrap mb-4">
            <a href="{{ url('/skripsi') }}"    class="nav-link">Repositori Skripsi</a>
            <a href="{{ url('/staff') }}"      class="nav-link">Kinerja Staff (Eprints)</a>
            <a href="{{ url('/koha') }}"       class="nav-link">Aktivitas Pustakawan (Koha)</a>
            <a href="{{ url('/monitoring') }}" class="nav-link active">Monitoring Terpadu</a>
        </div>

        {{-- Header --}}
        <div class="page-header mb-5">
            <h1 class="text-2xl font-bold">Monitoring Terpadu Perpustakaan</h1>
            <p class="text-sm mt-1">Kinerja Staff Eprints & Aktivitas Pustakawan Koha dalam satu tampilan</p>
        </div>

        {{-- Filter --}}
        <div class="filter-form mb-6">
            <form method="GET" action="{{ url('/monitoring') }}" class="flex flex-wrap gap-3 items-end w-full">
                <div class="flex flex-col gap-1">
                    <label class="text-xs text-white/70 font-medium">Rentang Tahun</label>
                    <div class="flex items-center gap-1">
                        <select name="start_year" class="px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none">
                            @foreach($availableYears as $y)
                                <option value="{{ $y }}" {{ $startYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endforeach
                        </select>
                        <span class="text-white font-medium">–</span>
                        <select name="end_year" class="px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none">
                            @foreach($availableYears as $y)
                                <option value="{{ $y }}" {{ $endYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex flex-col gap-1">
                    <label class="text-xs font-medium" style="color:#93c5fd;">Staff Eprints</label>
                    <select name="username" class="px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none min-w-37.5">
                        <option value="">Semua Staff</option>
                        @foreach($staffList as $uname)
                            <option value="{{ $uname }}" {{ $selectedUsername == $uname ? 'selected' : '' }}>
                                {{ $staffData[$uname] ?? $uname }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-col gap-1">
                    <label class="text-xs font-medium" style="color:#6ee7b7;">Pustakawan Koha</label>
                    <select name="borrowernumber" class="px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none min-w-37.5">
                        <option value="">Semua Pustakawan</option>
                        @foreach($librarians as $lib)
                            @php $namaLib = trim(($lib->firstname ?? '').' '.($lib->surname ?? '')) ?: $lib->cardnumber; @endphp
                            <option value="{{ $lib->borrowernumber }}" {{ $selectedBorrower == $lib->borrowernumber ? 'selected' : '' }}>
                                {{ $namaLib }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg text-sm font-medium transition">
                    Terapkan Filter
                </button>
                @if($selectedUsername || $selectedBorrower || $startYear != date('Y') || $endYear != date('Y'))
                <a href="{{ url('/monitoring') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium transition">Reset</a>
                @endif

                @if($isKohaLimited)
                <div class="koha-limit-notice">
                    ⚠ Data Koha dibatasi {{ $kohaLimit }} record terbaru
                </div>
                @endif
            </form>
        </div>

        {{-- Summary Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
            <div class="stat-card" style="border-left: 3px solid #3b82f6;">
                <div class="stat-value">{{ number_format($eprintsTotalAktivitas) }}</div>
                <div class="stat-label">Aktivitas Eprints</div>
                <div class="stat-sub">{{ $eprintsTopStaff }}</div>
            </div>
            <div class="stat-card" style="border-left: 3px solid #3b82f6;">
                <div class="stat-value">{{ $eprintsTotalStaff }}</div>
                <div class="stat-label">Staff Eprints Aktif</div>
                <div class="stat-sub">Terbanyak: {{ number_format($eprintsTopCount) }} aksi</div>
            </div>
            <div class="stat-card" style="border-left: 3px solid #10b981;">
                <div class="stat-value">{{ number_format($kohaTotalAktivitas) }}</div>
                <div class="stat-label">Aktivitas Koha</div>
                <div class="stat-sub">{{ $kohaTopStaff }}</div>
            </div>
            <div class="stat-card" style="border-left: 3px solid #10b981;">
                <div class="stat-value">{{ $kohaTotalStaff }}</div>
                <div class="stat-label">Pustakawan Koha Aktif</div>
                <div class="stat-sub">Terbanyak: {{ number_format($kohaTopCount) }} aksi</div>
            </div>
        </div>

        {{-- Chart Gabungan --}}
        <div class="glass-card rounded-xl shadow-sm p-6 mb-6">
            <div class="flex items-center justify-between mb-1 flex-wrap gap-2">
                <h2 class="text-lg font-bold text-gray-800">Aktivitas per Bulan — Gabungan</h2>
                <div class="flex items-center gap-3 text-xs text-gray-500">
                    <span class="flex items-center gap-1"><span style="display:inline-block;width:20px;height:2px;background:#3b82f6;"></span> Eprints (garis solid)</span>
                    <span class="flex items-center gap-1"><span style="display:inline-block;width:20px;height:2px;background:#10b981;border-top:2px dashed #10b981;"></span> Koha (garis putus)</span>
                </div>
            </div>
            <p class="text-xs text-gray-500 mb-4">Semua staff Eprints (E) dan pustakawan Koha (K) dalam satu grafik — {{ $startYear }}–{{ $endYear }}</p>
            <div style="height: 320px;"><canvas id="combinedChart"></canvas></div>
        </div>

        {{-- Chart Breakdown Komparasi --}}
        <div class="glass-card rounded-xl shadow-sm p-6 mb-6" id="breakdownCard">
            <div class="flex items-center justify-between mb-1 flex-wrap gap-3">
                <div>
                    <h2 class="text-lg font-bold text-gray-800">Breakdown Aktivitas — Aksi Eprints & Module Koha</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Jenis aksi Eprints dan module Koha disandingkan dalam satu chart, diurutkan dari yang paling sering terjadi</p>
                </div>
                <div class="flex items-center gap-3 flex-wrap">
                    {{-- Dropdown filter per orang --}}
                    <div class="flex flex-col gap-1">
                        <label class="text-xs text-gray-500 font-medium">Filter per orang</label>
                        <select id="breakdownFilter"
                            class="px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none bg-white text-gray-800 min-w-48"
                            onchange="applyBreakdownFilter()">
                            <option value="all">— Semua —</option>
                            <optgroup label="Staff Eprints">
                                @foreach($staffList as $uname)
                                <option value="eprints:{{ $uname }}">{{ $staffData[$uname] ?? $uname }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Pustakawan Koha">
                                @foreach($librarians as $lib)
                                @php $namaLib = trim(($lib->firstname ?? '').' '.($lib->surname ?? '')) ?: $lib->cardnumber; @endphp
                                <option value="koha:{{ $lib->borrowernumber }}">{{ $namaLib }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>
                    {{-- Legend warna --}}
                    <div class="flex items-center gap-3 text-xs text-gray-500 pt-4">
                        <span class="flex items-center gap-1"><span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:#3b82f6;"></span> Eprints</span>
                        <span class="flex items-center gap-1"><span style="display:inline-block;width:10px;height:10px;border-radius:2px;background:#10b981;"></span> Koha</span>
                    </div>
                </div>
            </div>
            {{-- Loading indicator --}}
            <div id="breakdownLoading" class="hidden items-center justify-center gap-2 py-4 text-sm text-gray-400">
                <svg class="animate-spin w-4 h-4 text-blue-500" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.4 0 0 5.4 0 12h4z"/>
                </svg>
                Memuat data…
            </div>
            <div style="height: 320px;"><canvas id="breakdownChart"></canvas></div>
        </div>

        {{-- Detail Aktivitas — gabungan Ringkasan & Log, mencakup Eprints + Koha --}}
        <div class="glass-card rounded-xl shadow-sm overflow-hidden mb-6">
            <div class="p-4 border-b border-gray-200 flex items-center justify-between flex-wrap gap-3">
                <div>
                    <h2 class="text-base font-bold text-gray-800">Detail Aktivitas</h2>
                    <p class="text-xs text-gray-500 mt-0.5" id="detailSubtitle">
                        {{ $ringkasanGabungan->count() }} orang aktif &middot; {{ $combinedDetail->total() }} log aktivitas (Eprints + Koha)
                    </p>
                </div>
                <div class="flex items-center gap-1 bg-gray-100 rounded-lg p-1">
                    <button type="button" id="tabBtnRingkasan" onclick="switchDetailTab('ringkasan')"
                        class="px-3 py-1.5 rounded-md text-xs font-semibold transition bg-white text-gray-800 shadow-sm">
                        Ringkasan
                    </button>
                    <button type="button" id="tabBtnLog" onclick="switchDetailTab('log')"
                        class="px-3 py-1.5 rounded-md text-xs font-semibold transition text-gray-500">
                        Log Aktivitas
                    </button>
                </div>
            </div>

            {{-- Tab: Ringkasan per orang (Eprints + Koha jadi 1 list) --}}
            <div id="tabRingkasan" class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-100 text-gray-500 uppercase tracking-wider border-b border-gray-200">
                        <tr>
                            <th class="p-3">Source</th>
                            <th class="p-3">Nama</th>
                            <th class="p-3">Role / Card</th>
                            <th class="p-3 text-center">Total</th>
                            <th class="p-3">Terakhir Aktif</th>
                        </tr>
                    </thead>
                    <tbody id="ringkasanTbody" class="divide-y divide-gray-200">
                        @forelse($ringkasanGabungan as $row)
                        <tr class="hover:bg-gray-50 transition cursor-pointer"
                            onclick="showDetail('{{ $row['source'] }}', '{{ $row['identifier'] }}', '{{ addslashes($row['nama']) }}')">
                            <td class="p-3">
                                <span class="badge-source {{ $row['source'] === 'eprints' ? 'badge-eprints' : 'badge-koha' }}">
                                    {{ strtoupper($row['source']) }}
                                </span>
                            </td>
                            <td class="p-3 font-medium text-gray-900 underline decoration-dotted">{{ $row['nama'] }}</td>
                            <td class="p-3 text-gray-500">
                                @if($row['source'] === 'eprints')
                                    <span class="badge-action badge-{{ $row['role'] }}">{{ $row['role'] }}</span>
                                @else
                                    {{ $row['role'] }}
                                @endif
                            </td>
                            <td class="p-3 text-center font-bold text-gray-900">{{ number_format($row['total']) }}</td>
                            <td class="p-3 text-gray-500 whitespace-nowrap">{{ $row['last_active'] }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="p-8 text-center text-gray-400">Tidak ada data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Tab: Log aktivitas mentah (sudah gabungan Eprints + Koha) --}}
            <div id="tabLog" class="overflow-x-auto hidden">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-100 text-gray-500 uppercase tracking-wider border-b border-gray-200">
                        <tr>
                            <th class="p-3">Source</th>
                            <th class="p-3">Nama</th>
                            <th class="p-3">ID</th>
                            <th class="p-3">Aksi / Module</th>
                            <th class="p-3">Info / Detail</th>
                            <th class="p-3 whitespace-nowrap">Waktu</th>
                        </tr>
                    </thead>
                    <tbody id="logTbody" class="divide-y divide-gray-200">
                        @forelse($combinedDetail as $row)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="p-3">
                                <span class="badge-source {{ $row->source === 'eprints' ? 'badge-eprints' : 'badge-koha' }}">
                                    {{ strtoupper($row->source) }}
                                </span>
                            </td>
                            <td class="p-3 font-medium text-gray-900">{{ $row->nama }}</td>
                            <td class="p-3 text-gray-400">{{ $row->identifier }}</td>
                            <td class="p-3">
                                <span class="badge-action">{{ $row->action_module ?? '-' }}</span>
                            </td>
                            <td class="p-3 text-gray-600 max-w-xs truncate" title="{{ $row->info }}">
                                {{ $row->info ? Str::limit($row->info, 60) : '-' }}
                            </td>
                            <td class="p-3 text-gray-500 whitespace-nowrap">{{ $row->waktu }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="p-8 text-center text-gray-400">Tidak ada data</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="p-4 border-t border-gray-200 text-sm text-gray-500">
                    {{ $combinedDetail->links() }}
                </div>
            </div>
        </div>

    </div>

    {{-- Modal Detail --}}
    <div id="detailModal" class="fixed inset-0 z-50 hidden" style="background: rgba(10,15,40,0.75); backdrop-filter: blur(4px);">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl max-h-[85vh] flex flex-col">
                <div id="modalHeader" class="flex justify-between items-center p-5 border-b border-gray-100 rounded-t-2xl">
                    <div>
                        <div id="modalTitle" class="text-lg font-bold text-gray-900"></div>
                        <div id="modalSubtitle" class="text-xs text-gray-500 mt-0.5"></div>
                    </div>
                    <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded-lg p-1.5 transition">
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                <div class="overflow-y-auto flex-1">
                    <div id="modalLoading" class="p-10 text-center text-gray-400 text-sm">Memuat data...</div>
                    <div id="modalContent" class="hidden">
                        <table class="w-full text-sm text-left">
                            <thead id="modalThead" class="sticky top-0 bg-gray-50 text-gray-500 text-xs uppercase tracking-wider border-b border-gray-200"></thead>
                            <tbody id="modalTbody" class="divide-y divide-gray-100"></tbody>
                        </table>
                    </div>
                    <div id="modalEmpty" class="hidden p-10 text-center text-gray-400 text-sm"></div>
                </div>
                <div class="p-3 border-t border-gray-100 text-xs text-gray-400 text-right rounded-b-2xl">Maks. 200 data terbaru</div>
            </div>
        </div>
    </div>

    <script>
        const activeStartYear = {{ $startYear }};
        const activeEndYear   = {{ $endYear }};

        // Chart Gabungan
        new Chart(document.getElementById('combinedChart'), {
            type: 'line',
            data: { labels: @json($chartMonthLabels), datasets: @json($combinedDatasets) },
            options: {
                responsive: true, maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { ticks: { maxRotation: 45, autoSkip: true, maxTicksLimit: 14, font: { size: 9 } } },
                    y: { beginAtZero: true, ticks: { precision: 0 } }
                },
                plugins: {
                    legend: { display: true, position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } }
                }
            }
        });

        // Breakdown komparasi: aksi Eprints + module Koha (1 chart)
        const breakdownChart = new Chart(document.getElementById('breakdownChart'), {
            type: 'bar',
            data: {
                labels: @json($breakdownLabels),
                datasets: [{ data: @json($breakdownValues), backgroundColor: @json($breakdownColors), borderRadius: 4 }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                indexAxis: 'y',
                scales: { x: { beginAtZero: true, ticks: { precision: 0 } } },
                plugins: { legend: { display: false } }
            }
        });

        // Filter breakdown chart + detail aktivitas per individu (AJAX, tanpa reload)
        async function applyBreakdownFilter() {
            const filter = document.getElementById('breakdownFilter').value;
            const loading = document.getElementById('breakdownLoading');
            loading.classList.remove('hidden');
            loading.classList.add('flex');

            try {
                const params = new URLSearchParams({
                    filter,
                    start_year: activeStartYear,
                    end_year:   activeEndYear,
                });
                const res  = await fetch(`/monitoring/breakdown-filter?${params}`);
                const data = await res.json();

                // Update chart
                breakdownChart.data.labels                  = data.breakdown.labels;
                breakdownChart.data.datasets[0].data        = data.breakdown.values;
                breakdownChart.data.datasets[0].backgroundColor = data.breakdown.colors;
                breakdownChart.update();

                // Update subtitle Detail Aktivitas
                document.getElementById('detailSubtitle').textContent =
                    `${data.personCount} orang aktif · ${data.logTotal} log aktivitas (hasil filter)`;

                // Update tab Ringkasan
                const badge = src => src === 'eprints'
                    ? '<span class="badge-source badge-eprints">EPRINTS</span>'
                    : '<span class="badge-source badge-koha">KOHA</span>';
                const role = (src, r) => src === 'eprints'
                    ? `<span class="badge-action badge-${r}">${r}</span>`
                    : `<span class="text-gray-500">${r}</span>`;

                document.getElementById('ringkasanTbody').innerHTML = data.ringkasan.length
                    ? data.ringkasan.map(r => `
                        <tr class="hover:bg-gray-50 transition cursor-pointer"
                            onclick="showDetail('${r.source}','${r.identifier}','${r.nama.replace(/'/g,"\\'")}')">
                            <td class="p-3">${badge(r.source)}</td>
                            <td class="p-3 font-medium text-gray-900 underline decoration-dotted">${r.nama}</td>
                            <td class="p-3">${role(r.source, r.role)}</td>
                            <td class="p-3 text-center font-bold text-gray-900">${r.total.toLocaleString('id-ID')}</td>
                            <td class="p-3 text-gray-500 whitespace-nowrap">${r.last_active}</td>
                        </tr>`).join('')
                    : '<tr><td colspan="5" class="p-8 text-center text-gray-400">Tidak ada data</td></tr>';

                // Update tab Log Aktivitas (preview 20 baris)
                const srcBadge = s => s === 'eprints'
                    ? '<span class="badge-source badge-eprints">EPRINTS</span>'
                    : '<span class="badge-source badge-koha">KOHA</span>';

                document.getElementById('logTbody').innerHTML = data.logRows.length
                    ? data.logRows.map(r => `
                        <tr class="hover:bg-gray-50 transition">
                            <td class="p-3">${srcBadge(r.source)}</td>
                            <td class="p-3 font-medium text-gray-900">${r.nama}</td>
                            <td class="p-3 text-gray-400">${r.identifier}</td>
                            <td class="p-3"><span class="badge-action">${r.action_module ?? '-'}</span></td>
                            <td class="p-3 text-gray-600 max-w-xs truncate" title="${r.info ?? ''}">${r.info ?? '-'}</td>
                            <td class="p-3 text-gray-500 whitespace-nowrap">${r.waktu}</td>
                        </tr>`).join('')
                    : '<tr><td colspan="6" class="p-8 text-center text-gray-400">Tidak ada data</td></tr>';

            } catch (e) {
                console.error('Gagal memuat data breakdown filter:', e);
            } finally {
                loading.classList.add('hidden');
                loading.classList.remove('flex');
            }
        }

        // Modal
        function showDetail(source, id, nama) {
            document.getElementById('detailModal').classList.remove('hidden');
            document.getElementById('modalLoading').classList.remove('hidden');
            document.getElementById('modalContent').classList.add('hidden');
            document.getElementById('modalEmpty').classList.add('hidden');
            document.getElementById('modalTitle').textContent = nama;
            document.getElementById('modalSubtitle').textContent = 'Detail aktivitas — ' + (source === 'eprints' ? 'Eprints' : 'Koha');
            document.getElementById('modalHeader').style.borderTop = '4px solid ' + (source === 'eprints' ? '#3b82f6' : '#10b981');

            const url = source === 'eprints'
                ? `/monitoring/detail-eprints?username=${encodeURIComponent(id)}&start_year=${activeStartYear}&end_year=${activeEndYear}`
                : `/monitoring/detail-koha?borrowernumber=${encodeURIComponent(id)}&start_year=${activeStartYear}&end_year=${activeEndYear}`;

            fetch(url).then(r => r.json()).then(res => {
                document.getElementById('modalLoading').classList.add('hidden');
                if (!res.data || res.data.length === 0) {
                    document.getElementById('modalEmpty').textContent = 'Tidak ada data ditemukan.';
                    document.getElementById('modalEmpty').classList.remove('hidden');
                    return;
                }
                if (source === 'eprints') {
                    document.getElementById('modalThead').innerHTML = `<tr><th class="p-3">Aksi</th><th class="p-3">Detail</th><th class="p-3 whitespace-nowrap">Waktu</th></tr>`;
                    document.getElementById('modalTbody').innerHTML = res.data.map(r => `
                        <tr class="hover:bg-blue-50">
                            <td class="p-3"><span style="background:#dbeafe;color:#1d4ed8;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:600;">${r.action ?? '-'}</span></td>
                            <td class="p-3 text-gray-600 text-xs max-w-sm truncate" title="${r.details ?? ''}">${r.details ? r.details.substring(0,100) : '-'}</td>
                            <td class="p-3 text-gray-500 text-xs whitespace-nowrap">${r.formatted_time}</td>
                        </tr>`).join('');
                } else {
                    document.getElementById('modalThead').innerHTML = `<tr><th class="p-3">Module</th><th class="p-3">Aksi</th><th class="p-3">Info</th><th class="p-3 whitespace-nowrap">Waktu</th></tr>`;
                    document.getElementById('modalTbody').innerHTML = res.data.map(r => `
                        <tr class="hover:bg-green-50">
                            <td class="p-3"><span style="background:#e0f2fe;color:#0369a1;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:600;">${r.module ?? '-'}</span></td>
                            <td class="p-3"><span style="background:#dcfce7;color:#166534;padding:2px 8px;border-radius:999px;font-size:10px;font-weight:600;">${r.action ?? '-'}</span></td>
                            <td class="p-3 text-gray-600 text-xs max-w-xs truncate" title="${r.info ?? ''}">${r.info ? r.info.substring(0,80) : '-'}</td>
                            <td class="p-3 text-gray-500 text-xs whitespace-nowrap">${r.formatted_time}</td>
                        </tr>`).join('');
                }
                document.getElementById('modalContent').classList.remove('hidden');
            }).catch(() => {
                document.getElementById('modalLoading').classList.add('hidden');
                document.getElementById('modalEmpty').textContent = 'Gagal memuat data.';
                document.getElementById('modalEmpty').classList.remove('hidden');
            });
        }

        function closeModal() { document.getElementById('detailModal').classList.add('hidden'); }
        document.getElementById('detailModal').addEventListener('click', e => { if (e.target === document.getElementById('detailModal')) closeModal(); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

        // Toggle tab Ringkasan <-> Log Aktivitas pada card Detail Aktivitas
        function switchDetailTab(tab) {
            const ring    = document.getElementById('tabRingkasan');
            const log     = document.getElementById('tabLog');
            const btnRing = document.getElementById('tabBtnRingkasan');
            const btnLog  = document.getElementById('tabBtnLog');
            const active  = ['bg-white', 'text-gray-800', 'shadow-sm'];

            const show = (panel, btn, other, otherBtn) => {
                panel.classList.remove('hidden');
                other.classList.add('hidden');
                btn.classList.add(...active);
                btn.classList.remove('text-gray-500');
                otherBtn.classList.remove(...active);
                otherBtn.classList.add('text-gray-500');
            };

            if (tab === 'ringkasan') show(ring, btnRing, log, btnLog);
            else show(log, btnLog, ring, btnRing);
        }
    </script>

</body>
</html>