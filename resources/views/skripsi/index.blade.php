<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Eprints Skripsi</title>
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

        /* Overlay gelap supaya konten tetap mudah dibaca */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 60, 0.55);
            backdrop-filter: blur(1px);
            z-index: 0;
        }

        .content-wrapper {
            position: relative;
            z-index: 1;
            padding-left: 210px;
        }

        @media (max-width: 768px) {
            .content-wrapper {
                padding-left: 0;
                padding-top: 90px;
            }
        }

        /* Logo UMS pojok kiri atas */
        .ums-logo {
            position: fixed;
            top: 16px;
            left: 16px;
            z-index: 50;
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 12px;
            padding: 8px 14px 8px 8px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
        }

        .ums-logo img {
            width: 44px;
            height: 44px;
            object-fit: contain;
            border-radius: 6px;
        }

        .ums-logo-text {
            display: flex;
            flex-direction: column;
            line-height: 1.2;
        }

        .ums-logo-text span:first-child {
            font-size: 11px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: 0.3px;
        }

        .ums-logo-text span:last-child {
            font-size: 10px;
            color: rgba(255, 255, 255, 0.75);
        }

        /* Card semi-transparan agar wallpaper terlihat */
        .glass-card {
            background: rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.4);
        }

        /* Header teks di atas wallpaper */
        .page-header h1 {
            color: #ffffff;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.4);
        }

        .page-header p {
            color: rgba(255, 255, 255, 0.8);
        }

        /* Navigasi antar halaman */
        .nav-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.75);
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            padding: 6px 14px;
            text-decoration: none;
            transition: all 0.2s;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.2);
            color: #ffffff;
        }

        .nav-link.active {
            background: rgba(255, 255, 255, 0.25);
            color: #ffffff;
            border-color: rgba(255, 255, 255, 0.4);
            font-weight: 600;
        }

        /* Filter form */
        .filter-form {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 12px;
            padding: 10px 14px;
        }

        /* Perbaikan: input & select dalam filter agar teks terbaca */
        .filter-form select,
        .filter-form input[type="number"],
        .filter-form input[type="text"] {
            background: rgba(255, 255, 255, 0.95) !important;
            color: #1f2937 !important;
        }

        .filter-form select option {
            color: #1f2937;
            background: #ffffff;
        }

        /* Tanda pemisah tahun */
        .filter-form .year-separator {
            color: #ffffff;
            font-weight: 600;
        }
    </style>
</head>

<body class="text-gray-800 font-sans p-6">

    {{-- Logo UMS pojok kiri atas --}}
    <div class="ums-logo">
        <img src="{{ asset('images/logo.jpg') }}" alt="Logo UMS">
        <div class="ums-logo-text">
            <span>Universitas Muhammadiyah</span>
            <span>Surakarta</span>
        </div>
    </div>

    <div class="content-wrapper max-w-7xl mx-auto pt-4">

        {{-- Navigasi antar halaman --}}
        <div class="flex items-center gap-3 flex-wrap mb-4">
            <a href="{{ url('/skripsi') }}" class="nav-link active">
                Repositori Skripsi
            </a>
            <a href="{{ url('/staff') }}" class="nav-link">
                Kinerja Staff (Eprints)
            </a>
            <a href="{{ url('/koha') }}" class="nav-link">
                Aktivitas Pustakawan (Koha)
            </a>
            <a href="{{ url('/monitoring') }}" class="nav-link">Monitoring Terpadu</a>
        </div>

        <div class="flex flex-col gap-4 mb-6">
            <div class="page-header">
                <h1 class="text-2xl font-bold">Data Repositori Skripsi</h1>
                <p class="text-sm mt-1">Sistem Pemantauan Dokumen Eprints Perpustakaan</p>
            </div>

            <div class="filter-form w-full">
                <form method="GET" action="{{ url('/skripsi') }}" class="flex flex-wrap gap-3 items-center justify-between w-full">

                    <select name="prodi" class="flex-1 min-w-45 px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none bg-white">
                        <option value="">Semua Prodi/Fakultas</option>
                        <option value="D500" {{ request('prodi') == 'D500' ? 'selected' : '' }}>Teknik Kimia (D500)</option>
                        <option value="D100" {{ request('prodi') == 'D100' ? 'selected' : '' }}>Teknik Sipil (D100)</option>
                        <option value="D200" {{ request('prodi') == 'D200' ? 'selected' : '' }}>Teknik Mesin (D200)</option>
                        <option value="L200" {{ request('prodi') == 'L200' ? 'selected' : '' }}>Teknik Informatika (L200)</option>
                        <option value="L100" {{ request('prodi') == 'L100' ? 'selected' : '' }}>Ilmu Komunikasi (L100)</option>
                        <option value="J500" {{ request('prodi') == 'J500' ? 'selected' : '' }}>Kedokteran (J500)</option>
                        <option value="K100" {{ request('prodi') == 'K100' ? 'selected' : '' }}>Farmasi (K100)</option>
                        <option value="B100" {{ request('prodi') == 'B100' ? 'selected' : '' }}>Manajemen (B100)</option>
                    </select>

                    <div class="flex items-center gap-1">
                        <input type="number" name="start_year" value="{{ request('start_year', '2015') }}" placeholder="Mulai" class="px-3 py-2 border border-gray-300 rounded-lg text-sm w-24 outline-none">
                        <span class="year-separator">-</span>
                        <input type="number" name="end_year" value="{{ request('end_year', '2026') }}" placeholder="Akhir" class="px-3 py-2 border border-gray-300 rounded-lg text-sm w-24 outline-none">
                    </div>

                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari NIM/Nama/Judul..." class="flex-1 min-w-40 px-3 py-2 border border-gray-300 rounded-lg text-sm outline-none">

                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition">
                        Filter Data
                    </button>

                    @if(request('search') || request('prodi') || request('start_year') != '2015' || request('end_year') != '2026')
                    <a href="{{ url('/skripsi') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium transition">
                        Reset
                    </a>
                    @endif
                </form>
            </div>
        </div>

        {{-- Chart --}}
        <div class="glass-card rounded-xl shadow-sm p-6 mb-6">
            <h2 class="text-lg font-bold text-gray-800 mb-4">
                Statistik Skripsi per Fakultas ({{ request('start_year', '2015') }} - {{ request('end_year', '2026') }})
            </h2>
            <div class="relative h-72 w-full">
                <canvas id="skripsiChart"></canvas>
            </div>
        </div>

        {{-- Tabel --}}
        <div class="glass-card rounded-xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-100 text-gray-600 text-xs uppercase tracking-wider border-b border-gray-200">
                            <th class="p-4 font-semibold">Mahasiswa</th>
                            <th class="p-4 font-semibold">Informasi Skripsi</th>
                            <th class="p-4 font-semibold">Akademik</th>
                            <th class="p-4 font-semibold text-center">Status</th>
                            <th class="p-4 font-semibold text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 text-sm">
                        @foreach($dataSkripsi as $skripsi)
                        <tr class="hover:bg-blue-50 transition">
                            <td class="p-4">
                                <div class="font-medium text-gray-900">{{ $skripsi->Mahasiswa }}</div>
                                <div class="text-gray-500 text-xs mt-0.5">NIM: {{ $skripsi->NIM }}</div>
                            </td>
                            <td class="p-4 max-w-md">
                                <div class="font-medium text-gray-900 truncate" title="{{ $skripsi->Judul }}">
                                    {{ $skripsi->Judul }}
                                </div>
                                <div class="text-gray-500 text-xs mt-0.5">Pembimbing: {{ $skripsi->Dosen_Pembimbing }}</div>
                            </td>
                            <td class="p-4">
                                <div class="text-gray-900">{{ $skripsi->Fakultas }}</div>
                                <div class="text-gray-500 text-xs mt-0.5">Tahun: {{ $skripsi->lastmod_year }}</div>
                            </td>
                            <td class="p-4 text-center">
                                <span class="px-2.5 py-1 text-xs font-medium {{ $skripsi->status_keterangan == 'Publish' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' }} rounded-full">
                                    {{ $skripsi->status_keterangan }}
                                </span>
                            </td>
                            <td class="p-4 text-center">
                                <a href="{{ $skripsi->Link }}" target="_blank" class="inline-block text-blue-600 hover:text-blue-800 bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-lg text-xs font-medium transition">
                                    Lihat Eprint
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-gray-200 text-sm text-gray-500 flex justify-between items-center">
                {{ $dataSkripsi->links() }}
            </div>
        </div>
    </div>

    <script>
        const ctx = document.getElementById('skripsiChart').getContext('2d');

        const labels = @json($chartLabels);
        const dataValues = @json($chartValues);

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Jumlah Skripsi',
                    data: dataValues,
                    backgroundColor: 'rgba(59, 130, 246, 0.15)',
                    borderColor: 'rgba(37, 99, 235, 1)',
                    borderWidth: 3,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: 'rgba(37, 99, 235, 1)',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    </script>
</body>

</html>