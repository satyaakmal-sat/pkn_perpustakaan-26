<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Aktivitas Pustakawan - Koha</title>
    @vite('resources/css/app.css')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            min-height: 100vh;
            background-image: url('{{ asset("images/grafis-footer-news-ums.jpg") }}');
            background-size: cover;
            background-position: center bottom;
            background-repeat: no-repeat;
            background-attachment: fixed;
        }
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 60, 0.55);
            backdrop-filter: blur(1px);
            z-index: 0;
        }
        .content-wrapper { position: relative; z-index: 1; padding-left: 210px; }
        @media (max-width: 768px) { .content-wrapper { padding-left: 0; padding-top: 90px; } }

        .ums-logo {
            position: fixed; top: 16px; left: 16px; z-index: 50;
            display: flex; align-items: center; gap: 10px;
            background: rgba(255,255,255,0.15); backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.25); border-radius: 12px;
            padding: 8px 14px 8px 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.25);
        }
        .ums-logo img { width: 44px; height: 44px; object-fit: contain; border-radius: 6px; }
        .ums-logo-text { display: flex; flex-direction: column; line-height: 1.2; }
        .ums-logo-text span:first-child { font-size: 11px; font-weight: 700; color: #fff; }
        .ums-logo-text span:last-child  { font-size: 10px; color: rgba(255,255,255,0.75); }

        .glass-card {
            background: rgba(255,255,255,0.65);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.4);
        }
        .stat-card {
            background: rgba(255,255,255,0.18); backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.3); border-radius: 12px; padding: 16px 20px;
        }
        .stat-card .stat-value { font-size: 28px; font-weight: 700; color: #fff; line-height: 1; }
        .stat-card .stat-label { font-size: 12px; color: rgba(255,255,255,0.75); margin-top: 4px; }
        .stat-card .stat-sub   { font-size: 11px; color: rgba(255,255,255,0.55); margin-top: 2px; }

        .page-header h1 { color: #fff; text-shadow: 0 2px 8px rgba(0,0,0,0.4); }
        .page-header p  { color: rgba(255,255,255,0.8); }

        .nav-link {
            display: inline-flex; align-items: center; gap: 6px; font-size: 13px;
            color: rgba(255,255,255,0.75); background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.2); border-radius: 8px;
            padding: 6px 14px; text-decoration: none; transition: all 0.2s;
        }
        .nav-link:hover  { background: rgba(255,255,255,0.2); color: #fff; }
        .nav-link.active { background: rgba(255,255,255,0.25); color: #fff; border-color: rgba(255,255,255,0.4); font-weight: 600; }

        .filter-form {
            background: rgba(255,255,255,0.15); backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.25); border-radius: 12px; padding: 12px 16px;
        }
        .filter-form select,
        .filter-form input[type="text"],
        .filter-form input[type="date"] {
            background: rgba(255,255,255,0.95) !important;
            color: #1f2937 !important;
        }
        .filter-form select option { color: #1f2937; background: #fff; }

        .badge-action { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 11px; font-weight: 600; }
        .badge-modify  { background: #fef9c3; color: #a16207; }
        .badge-create  { background: #dcfce7; color: #15803d; }
        .badge-delete  { background: #fee2e2; color: #b91c1c; }
        .badge-upgrade { background: #ede9fe; color: #6d28d9; }
        .badge-update  { background: #dbeafe; color: #1d4ed8; }
        .badge-default { background: #f3f4f6; color: #374151; }

        .badge-module { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 11px; font-weight: 600; background: #e0f2fe; color: #0369a1; }
    </style>
</head>

<body class="text-gray-800 font-sans p-6">

    <div class="ums-logo">
        <img src="{{ asset('images/logo.jpg') }}" alt="Logo UMS">
        <div class="ums-logo-text">
            <span>Universitas Muhammadiyah</span>
            <span>Surakarta</span>
        </div>
    </div>

    <div class="content-wrapper max-w-7xl mx-auto pt-4">

        {{-- Navigasi --}}
        <div class="flex flex-col gap-3 mb-6">
            <div class="flex items-center gap-3 flex-wrap">
                @include('skripsi.partials.navbar', ['active' => 'koha'])
            </div>
            <div class="page-header">
                <h1 class="text-2xl font-bold">Monitoring Aktivitas Pustakawan</h1>
                <p class="text-sm mt-1">Action Logs Sistem Koha — Kategori Librarian</p>
            </div>
        </div>

        {{-- Summary Cards --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <div class="stat-card">
                <div class="stat-value">{{ number_format($totalAktivitas) }}</div>
                <div class="stat-label">Total Aktivitas</div>
                <div class="stat-sub">{{ $startDate }} – {{ $endDate }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ $totalStaff }}</div>
                <div class="stat-label">Pustakawan Aktif</div>
                <div class="stat-sub">dalam periode ini</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ number_format($topStaffCount) }}</div>
                <div class="stat-label">Aksi Terbanyak</div>
                <div class="stat-sub">{{ Str::limit($topStaff, 20) }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">{{ count($moduleLabels) }}</div>
                <div class="stat-label">Jenis Module</div>
                <div class="stat-sub">tercatat di sistem</div>
            </div>
        </div>

        {{-- Filter --}}
        <div class="filter-form w-full mb-6">
            <form method="GET" action="{{ url('/koha') }}" class="flex flex-wrap gap-3 items-center w-full">

                <select name="borrowernumber" class="flex-1 min-w-45 px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none">
                    <option value="">Semua Pustakawan</option>
                    @foreach($librarians as $lib)
                        @php
                            $nama = trim(($lib->firstname ?? '') . ' ' . ($lib->surname ?? ''));
                            $nama = $nama ?: $lib->cardnumber;
                        @endphp
                        <option value="{{ $lib->borrowernumber }}" {{ $selectedBorrower == $lib->borrowernumber ? 'selected' : '' }}>
                            {{ $nama }}
                        </option>
                    @endforeach
                </select>

                <select name="module" class="px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none">
                    <option value="">Semua Module</option>
                    @foreach($availableModules as $mod)
                        <option value="{{ $mod }}" {{ $filterModule == $mod ? 'selected' : '' }}>{{ $mod }}</option>
                    @endforeach
                </select>

                <select name="action" class="px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none">
                    <option value="">Semua Aksi</option>
                    @foreach($availableActions as $act)
                        <option value="{{ $act }}" {{ $filterAction == $act ? 'selected' : '' }}>{{ $act }}</option>
                    @endforeach
                </select>

                <div class="flex items-center gap-1">
                    <input type="date" name="start_date" value="{{ $startDate }}"
                        class="px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none">
                    <span class="text-white font-medium">–</span>
                    <input type="date" name="end_date" value="{{ $endDate }}"
                        class="px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none">
                </div>

                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition">
                    Filter
                </button>

                @if($selectedBorrower || $filterModule || $filterAction)
                <a href="{{ url('/koha') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium transition">
                    Reset
                </a>
                <a href="{{ url('/monitoring') }}" class="nav-link">Monitoring Terpadu</a>
                @endif
            </form>
        </div>

        {{-- Chart per bulan --}}
        <div class="glass-card rounded-xl shadow-sm p-6 mb-6">
            <h2 class="text-lg font-bold text-gray-800 mb-1">
                Aktivitas per Bulan
                @if($selectedBorrower)
                    @php
                        $selName = $librarians->firstWhere('borrowernumber', (int) $selectedBorrower);
                        $selNameStr = $selName ? trim(($selName->firstname ?? '').' '.($selName->surname ?? '')) : '';
                    @endphp
                    — <span class="text-blue-600">{{ $selNameStr ?: '-' }}</span>
                @endif
            </h2>
            <p class="text-xs text-gray-500 mb-4">Jumlah aktivitas yang tercatat per bulan dalam rentang {{ $startDate }} – {{ $endDate }}</p>
            <div class="relative w-full" style="height: 300px;">
                <canvas id="monthlyChart"></canvas>
            </div>
        </div>

        {{-- Charts: Module (pie) + Action (bar) --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <div class="glass-card rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-bold text-gray-800 mb-1">Breakdown per Module</h2>
                <p class="text-xs text-gray-500 mb-4">Distribusi aktivitas berdasarkan modul Koha</p>
                <div class="relative w-full" style="height: 280px;">
                    <canvas id="moduleChart"></canvas>
                </div>
            </div>

            <div class="glass-card rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-bold text-gray-800 mb-1">Breakdown per Aksi</h2>
                <p class="text-xs text-gray-500 mb-4">Jumlah tiap jenis aksi (CREATE, MODIFY, DELETE, dll)</p>
                <div class="relative w-full" style="height: 280px;">
                    <canvas id="actionChart"></canvas>
                </div>
            </div>
        </div>

        {{-- Tabel Ringkasan per Staff --}}
        @if(!$selectedBorrower)
        <div class="glass-card rounded-xl shadow-sm overflow-hidden mb-6">
            <div class="p-4 border-b border-gray-200">
                <h2 class="text-base font-bold text-gray-800">Ringkasan per Pustakawan</h2>
                <p class="text-xs text-gray-500 mt-0.5">Total aktivitas masing-masing pustakawan dalam periode yang dipilih</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-100 text-gray-600 text-xs uppercase tracking-wider border-b border-gray-200">
                            <th class="p-4 font-semibold">#</th>
                            <th class="p-4 font-semibold">Nama</th>
                            <th class="p-4 font-semibold">Cardnumber</th>
                            <th class="p-4 font-semibold text-center">Total Aksi</th>
                            <th class="p-4 font-semibold">Module Terbanyak</th>
                            <th class="p-4 font-semibold">Terakhir Aktif</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 text-sm">
                        @foreach($summaryTable as $i => $row)
                        <tr class="hover:bg-blue-50 transition">
                            <td class="p-4 text-gray-400 text-xs">{{ $i + 1 }}</td>
                            <td class="p-4 font-medium text-gray-900">{{ $row['name'] }}</td>
                            <td class="p-4 text-gray-600 text-xs">{{ $row['cardnumber'] }}</td>
                            <td class="p-4 text-center font-bold text-gray-900">{{ number_format($row['total']) }}</td>
                            <td class="p-4">
                                @foreach($row['modules'] as $mod => $cnt)
                                    <span class="badge-module">{{ $mod }} ({{ $cnt }})</span>
                                @endforeach
                            </td>
                            <td class="p-4 text-xs text-gray-500 whitespace-nowrap">{{ $row['last_active'] }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- Tabel Detail Aktivitas --}}
        <div class="glass-card rounded-xl shadow-sm overflow-hidden mb-6">
            <div class="p-4 border-b border-gray-200">
                <h2 class="text-base font-bold text-gray-800">Detail Aktivitas</h2>
                <p class="text-xs text-gray-500 mt-0.5">{{ $dataAktivitas->total() }} aktivitas ditemukan</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-100 text-gray-600 text-xs uppercase tracking-wider border-b border-gray-200">
                            <th class="p-4 font-semibold">Pustakawan</th>
                            <th class="p-4 font-semibold">Module</th>
                            <th class="p-4 font-semibold">Aksi</th>
                            <th class="p-4 font-semibold">Info</th>
                            <th class="p-4 font-semibold whitespace-nowrap">Waktu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 text-sm">
                        @forelse($dataAktivitas as $item)
                        <tr class="hover:bg-blue-50 transition">
                            <td class="p-4">
                                <div class="font-medium text-gray-900">{{ $item->staff_name }}</div>
                                <div class="text-gray-400 text-xs mt-0.5">{{ $item->cardnumber }}</div>
                            </td>
                            <td class="p-4">
                                <span class="badge-module">{{ $item->module ?? '-' }}</span>
                            </td>
                            <td class="p-4">
                                @php
                                    $ak = strtolower($item->action ?? '');
                                    $known = ['modify','create','delete','upgrade','update'];
                                    $bc = in_array($ak, $known) ? 'badge-'.$ak : 'badge-default';
                                @endphp
                                <span class="badge-action {{ $bc }}">{{ $item->action ?? '-' }}</span>
                            </td>
                            <td class="p-4 max-w-sm">
                                <div class="text-gray-700 text-xs truncate" title="{{ $item->info }}">
                                    {{ $item->info ? Str::limit($item->info, 80) : '-' }}
                                </div>
                            </td>
                            <td class="p-4 whitespace-nowrap">
                                <div class="text-gray-900 text-xs font-medium">
                                    {{ \Carbon\Carbon::parse($item->timestamp)->format('Y-m-d H:i') }}
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="p-8 text-center text-gray-400 text-sm">
                                Tidak ada data aktivitas untuk filter yang dipilih.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-gray-200 text-sm text-gray-500">
                {{ $dataAktivitas->links() }}
            </div>
        </div>

    </div>

    <script>
        // Chart 0: Aktivitas per Bulan (Line)
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: @json($chartMonthLabels),
                datasets: @json($monthlyDatasets)
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: {
                        ticks: {
                            maxRotation: 45,
                            autoSkip: true,
                            maxTicksLimit: 24,
                            font: { size: 10 }
                        }
                    },
                    y: { beginAtZero: true, ticks: { precision: 0 } }
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: { boxWidth: 12, font: { size: 11 } }
                    }
                }
            }
        });

        // Chart 1: Module (Pie)
        const moduleCtx = document.getElementById('moduleChart').getContext('2d');
        new Chart(moduleCtx, {
            type: 'pie',
            data: {
                labels: @json($moduleLabels),
                datasets: [{
                    data: @json($moduleValues),
                    backgroundColor: @json($moduleColors),
                    borderWidth: 1,
                    borderColor: '#ffffff',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right', labels: { boxWidth: 12, font: { size: 11 } } }
                }
            }
        });

        // Chart 2: Action (Bar)
        const actionCtx = document.getElementById('actionChart').getContext('2d');
        new Chart(actionCtx, {
            type: 'bar',
            data: {
                labels: @json($actionChartLabels),
                datasets: [{
                    label: 'Jumlah Aksi',
                    data: @json($actionChartValues),
                    backgroundColor: @json($actionColors),
                    borderRadius: 5,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: @json($actionChartLabels).length > 5 ? 'y' : 'x',
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0 } },
                    y: { beginAtZero: true, ticks: { precision: 0 } }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    </script>

</body>
</html>