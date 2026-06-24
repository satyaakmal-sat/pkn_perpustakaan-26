<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;

class MonitoringController extends Controller
{
    private array $staffList = [
        'mhn188',
        'hdh973',
        'gat132',
        'kry164',
        'sm249',
        'aw118',
        'ckw144',
        'eh155',
        'sp110',
        'afa118',
        'mh246',
        'nnf190',
        'sua123',
        'mul130',
        'es107',
        'mun128',
        'ha540',
        'nr359',
        'qr334',
        'mam708',
        'knw164',
        'zfh712',
        'arr241',
    ];

    private array $monthNames = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    private array $palette = [
        '#3b82f6',
        '#10b981',
        '#f59e0b',
        '#ef4444',
        '#8b5cf6',
        '#ec4899',
        '#0ea5e9',
        '#f97316',
        '#84cc16',
        '#06b6d4',
        '#6366f1',
        '#d946ef',
        '#14b8a6',
        '#e11d48',
        '#78716c',
        '#64748b',
        '#a3e635',
        '#fbbf24',
        '#f43f5e',
        '#7c3aed',
        '#0891b2',
        '#be185d',
        '#059669',
        '#facc15',
        '#fb7185',
        '#a78bfa',
        '#34d399',
        '#60a5fa',
        '#f87171',
        '#fbbf24',
        '#4ade80',
        '#38bdf8',
        '#e879f9',
        '#fb923c',
        '#a3e635',
        '#2dd4bf',
        '#818cf8',
        '#f472b6',
        '#fb7185',
        '#fde68a',
        '#6ee7b7',
        '#93c5fd',
        '#c4b5fd',
        '#fdba74',
        '#86efac',
    ];

    private function getStaffData(): array
    {
        $rows = DB::table('user')
            ->whereIn('username', $this->staffList)
            ->select(['username', 'name_given', 'name_family'])
            ->get();
        $result = [];
        foreach ($rows as $r) {
            $nama = trim(($r->name_given ?? '') . ' ' . ($r->name_family ?? ''));
            $result[$r->username] = $nama ?: $r->username;
        }
        return $result;
    }

    private function getLibrarians()
    {
        return DB::connection('mysql2')
            ->table('borrowers')
            ->where('categorycode', 'LIBRARIAN')
            ->select(['borrowernumber', 'cardnumber', 'surname', 'firstname'])
            ->orderBy('surname')
            ->get();
    }

    public function index(Request $request)
    {
        $startYear        = (int) $request->input('start_year', date('Y'));
        $endYear          = (int) $request->input('end_year',   date('Y'));
        $startDate        = $startYear . '-01-01';
        $endDate          = $endYear   . '-12-31';
        $selectedUsername = $request->input('username', '');
        $selectedBorrower = $request->input('borrowernumber', '');
        $kohaLimit        = 50000;

        $staffData  = $this->getStaffData();
        $librarians = $this->getLibrarians();

        // Label bulan untuk sumbu X chart
        $monthKeys = [];
        for ($y = $startYear; $y <= $endYear; $y++) {
            for ($m = 1; $m <= 12; $m++) {
                $monthKeys[] = "$y-$m";
            }
        }
        $chartMonthLabels = array_map(function ($ym) {
            [$y, $m] = explode('-', $ym);
            return ($this->monthNames[(int)$m] ?? $m) . ' ' . $y;
        }, $monthKeys);

        // ==================================================================
        // EPRINTS — GROUP BY di SQL
        // ==================================================================
        $eprintsBase = DB::table('history as h')
            ->join('user as u', 'u.userid', '=', 'h.userid')
            ->whereIn('u.username', $this->staffList)
            ->whereBetween('h.timestamp_year', [$startYear, $endYear]);

        if ($selectedUsername) {
            $eprintsBase->where('u.username', $selectedUsername);
        }

        $eprintsTotalAktivitas = (clone $eprintsBase)->count();
        $eprintsTotalStaff     = (clone $eprintsBase)->distinct()->count('u.username');

        $eprintsTopRow = (clone $eprintsBase)
            ->select('u.username', DB::raw('COUNT(*) as total'))
            ->groupBy('u.username')->orderByDesc('total')->first();
        $eprintsTopStaff = $eprintsTopRow
            ? ($staffData[$eprintsTopRow->username] ?? $eprintsTopRow->username) : '-';
        $eprintsTopCount = $eprintsTopRow->total ?? 0;

        // Chart per bulan per staff
        $eMonthlyRaw = (clone $eprintsBase)
            ->select(
                'u.username',
                'h.timestamp_year',
                'h.timestamp_month',
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('u.username', 'h.timestamp_year', 'h.timestamp_month')
            ->get();

        $ePerStaffMonth = [];
        foreach ($eMonthlyRaw as $row) {
            $key = "{$row->timestamp_year}-{$row->timestamp_month}";
            $ePerStaffMonth[$row->username][$key] = $row->total;
        }

        // Breakdown aksi Eprints
        $eActionRaw = (clone $eprintsBase)
            ->select('h.action', DB::raw('COUNT(*) as total'))
            ->groupBy('h.action')->orderByDesc('total')->get();
        $eActionLabels = $eActionRaw->pluck('action')->toArray();
        $eActionValues = $eActionRaw->pluck('total')->toArray();
        $eActionColors = array_map(
            fn($i) => $this->palette[$i % count($this->palette)],
            array_keys($eActionLabels)
        );

        // Ringkasan per staff
        $eprintsSummaryRaw = (clone $eprintsBase)
            ->select(
                'u.username',
                'u.name_given',
                'u.name_family',
                'u.usertype',
                DB::raw('COUNT(*) as total'),
                DB::raw("CONCAT(MAX(h.timestamp_year),'-',LPAD(MAX(h.timestamp_month),2,'0'),'-',
                    LPAD(MAX(h.timestamp_day),2,'0'),' ',LPAD(MAX(h.timestamp_hour),2,'0'),':',
                    LPAD(MAX(h.timestamp_minute),2,'0')) as last_active")
            )
            ->groupBy('u.username', 'u.name_given', 'u.name_family', 'u.usertype')
            ->orderByDesc('total')->get();

        $eprintsSummary = $eprintsSummaryRaw->map(fn($r) => [
            'username'    => $r->username,
            'nama'        => $staffData[$r->username] ?? $r->username,
            'usertype'    => $r->usertype ?? '-',
            'total'       => $r->total,
            'last_active' => $r->last_active ?? '-',
        ]);

        // ==================================================================
        // KOHA — GROUP BY di SQL, dibatasi $kohaLimit record terbaru
        // ==================================================================

        // Subquery: ambil max $kohaLimit record terbaru dulu
        $kohaSubIds = DB::connection('mysql2')
            ->table('action_logs as al')
            ->join('borrowers as b', 'b.borrowernumber', '=', 'al.user')
            ->where('b.categorycode', 'LIBRARIAN')
            ->whereDate('al.timestamp', '>=', $startDate)
            ->whereDate('al.timestamp', '<=', $endDate)
            ->when($selectedBorrower, fn($q) => $q->where('al.user', $selectedBorrower))
            ->orderBy('al.timestamp', 'desc')
            ->limit($kohaLimit)
            ->pluck('al.action_id');

        $kohaBase = DB::connection('mysql2')
            ->table('action_logs as al')
            ->join('borrowers as b', 'b.borrowernumber', '=', 'al.user')
            ->whereIn('al.action_id', $kohaSubIds);

        $kohaTotalAktivitas = (clone $kohaBase)->count();
        $kohaTotalStaff     = (clone $kohaBase)->distinct()->count('al.user');
        $isKohaLimited      = $kohaSubIds->count() >= $kohaLimit;

        $kohaTopRow = (clone $kohaBase)
            ->select('b.cardnumber', DB::raw('COUNT(*) as total'))
            ->groupBy('b.cardnumber')->orderByDesc('total')->first();
        $kohaTopStaff = $kohaTopRow->cardnumber ?? '-';
        $kohaTopCount = $kohaTopRow->total ?? 0;

        // Chart per bulan per cardnumber
        $kMonthlyRaw = (clone $kohaBase)
            ->select(
                'b.cardnumber',
                DB::raw('YEAR(al.timestamp) as y'),
                DB::raw('MONTH(al.timestamp) as m'),
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('b.cardnumber', DB::raw('YEAR(al.timestamp)'), DB::raw('MONTH(al.timestamp)'))
            ->get();

        $kPerCardMonth = [];
        foreach ($kMonthlyRaw as $row) {
            $key = "{$row->y}-{$row->m}";
            $kPerCardMonth[$row->cardnumber][$key] = $row->total;
        }

        // Breakdown module Koha
        $kModuleRaw = (clone $kohaBase)
            ->select('al.module', DB::raw('COUNT(*) as total'))
            ->groupBy('al.module')->orderByDesc('total')->get();
        $kModuleLabels = $kModuleRaw->pluck('module')->toArray();
        $kModuleValues = $kModuleRaw->pluck('total')->toArray();
        $kModuleColors = array_values(array_map(
            fn($i) => $this->palette[$i % count($this->palette)],
            array_keys($kModuleLabels)
        ));

        // Breakdown aksi Koha
        $kActionRaw = (clone $kohaBase)
            ->select('al.action', DB::raw('COUNT(*) as total'))
            ->groupBy('al.action')->orderByDesc('total')->get();
        $kActionLabels = $kActionRaw->pluck('action')->toArray();
        $kActionValues = $kActionRaw->pluck('total')->toArray();
        $kActionColors = array_values(array_map(
            fn($i) => $this->palette[$i % count($this->palette)],
            array_keys($kActionLabels)
        ));

        // ==================================================================
        // BREAKDOWN KOMPARASI — aksi Eprints + module Koha jadi 1 chart
        // Kategori beda jenis, jadi disatukan lewat 1 sumbu kategori,
        // diurutkan dari total terbesar, dibedakan warna per source.
        // ==================================================================
        $breakdownCombined = [];
        foreach ($eActionLabels as $i => $label) {
            $breakdownCombined[] = ['label' => $label, 'value' => $eActionValues[$i], 'source' => 'eprints'];
        }
        foreach ($kModuleLabels as $i => $label) {
            $breakdownCombined[] = ['label' => $label, 'value' => $kModuleValues[$i], 'source' => 'koha'];
        }
        usort($breakdownCombined, fn($a, $b) => $b['value'] <=> $a['value']);

        $breakdownLabels = array_map(fn($r) => $r['label'], $breakdownCombined);
        $breakdownValues = array_map(fn($r) => $r['value'], $breakdownCombined);
        $breakdownColors = array_map(
            fn($r) => $r['source'] === 'eprints' ? '#3b82f6' : '#10b981',
            $breakdownCombined
        );

        // Ringkasan per pustakawan
        $kohaSummaryRaw = (clone $kohaBase)
            ->select(
                'al.user as borrowernumber',
                'b.cardnumber',
                'b.firstname',
                'b.surname',
                DB::raw('COUNT(*) as total'),
                DB::raw('MAX(al.timestamp) as last_active')
            )
            ->groupBy('al.user', 'b.cardnumber', 'b.firstname', 'b.surname')
            ->orderByDesc('total')->get();

        $kohaSummary = $kohaSummaryRaw->map(fn($r) => [
            'borrowernumber' => $r->borrowernumber,
            'cardnumber'     => $r->cardnumber,
            'nama'           => trim(($r->firstname ?? '') . ' ' . ($r->surname ?? '')) ?: $r->cardnumber,
            'total'          => $r->total,
            'last_active'    => $r->last_active
                ? \Carbon\Carbon::parse($r->last_active)->format('Y-m-d H:i') : '-',
        ]);

        // ==================================================================
        // RINGKASAN GABUNGAN — staff Eprints + pustakawan Koha jadi 1 list,
        // dipakai di tab "Ringkasan" pada card Detail Aktivitas
        // ==================================================================
        $ringkasanGabungan = collect();

        foreach ($eprintsSummary as $row) {
            $ringkasanGabungan->push([
                'source'      => 'eprints',
                'identifier'  => $row['username'],
                'nama'        => $row['nama'],
                'role'        => $row['usertype'],
                'total'       => $row['total'],
                'last_active' => $row['last_active'],
            ]);
        }

        foreach ($kohaSummary as $row) {
            $ringkasanGabungan->push([
                'source'      => 'koha',
                'identifier'  => $row['borrowernumber'],
                'nama'        => $row['nama'],
                'role'        => $row['cardnumber'],
                'total'       => $row['total'],
                'last_active' => $row['last_active'],
            ]);
        }

        $ringkasanGabungan = $ringkasanGabungan->sortByDesc('total')->values();

        // ==================================================================
        // CHART GABUNGAN — semua staff Eprints + semua pustakawan Koha
        // ==================================================================
        $combinedDatasets = [];
        $pi = 0;

        // Dataset Eprints (label = username)
        foreach ($ePerStaffMonth as $uname => $perMonth) {
            $color = $this->palette[$pi % count($this->palette)];
            $combinedDatasets[] = [
                'label'           => $uname . ' (E)',
                'data'            => array_map(fn($mk) => $perMonth[$mk] ?? 0, $monthKeys),
                'borderColor'     => $color,
                'backgroundColor' => $color . '22',
                'borderWidth'     => 2,
                'pointRadius'     => 3,
                'tension'         => 0.3,
                'fill'            => false,
                'borderDash'      => [],
            ];
            $pi++;
        }

        // Dataset Koha (label = cardnumber, garis putus-putus)
        foreach ($kPerCardMonth as $cnum => $perMonth) {
            $color = $this->palette[$pi % count($this->palette)];
            $combinedDatasets[] = [
                'label'           => $cnum . ' (K)',
                'data'            => array_map(fn($mk) => $perMonth[$mk] ?? 0, $monthKeys),
                'borderColor'     => $color,
                'backgroundColor' => $color . '22',
                'borderWidth'     => 2,
                'pointRadius'     => 3,
                'tension'         => 0.3,
                'fill'            => false,
                'borderDash'      => [5, 3],
            ];
            $pi++;
        }

        // ==================================================================
        // TABEL GABUNGAN — Eprints + Koha, kolom Source
        // ==================================================================
        $eprintsRows = (clone $eprintsBase)
            ->select(
                'u.username',
                'u.name_given',
                'u.name_family',
                'h.action as action_module',
                'h.details as info',
                DB::raw("'eprints' as source"),
                DB::raw("CONCAT(LPAD(h.timestamp_year,4,'0'),'-',LPAD(h.timestamp_month,2,'0'),'-',
                    LPAD(h.timestamp_day,2,'0'),' ',LPAD(h.timestamp_hour,2,'0'),':',
                    LPAD(h.timestamp_minute,2,'0')) AS waktu")
            )
            ->orderBy('h.timestamp_year', 'desc')
            ->orderBy('h.timestamp_month', 'desc')
            ->orderBy('h.timestamp_day', 'desc')
            ->limit(500)
            ->get()
            ->map(fn($r) => (object)[
                'source'       => 'eprints',
                'nama'         => trim(($r->name_given ?? '') . ' ' . ($r->name_family ?? '')) ?: $r->username,
                'identifier'   => $r->username,
                'action_module' => $r->action_module,
                'info'         => $r->info,
                'waktu'        => $r->waktu,
            ]);

        $kohaRows = (clone $kohaBase)
            ->select(
                'b.cardnumber',
                'b.firstname',
                'b.surname',
                DB::raw("CONCAT(al.module, ' / ', al.action) as action_module"),
                'al.info',
                DB::raw("'koha' as source"),
                DB::raw('al.timestamp as waktu')
            )
            ->orderBy('al.timestamp', 'desc')
            ->limit(500)
            ->get()
            ->map(fn($r) => (object)[
                'source'       => 'koha',
                'nama'         => trim(($r->firstname ?? '') . ' ' . ($r->surname ?? '')) ?: $r->cardnumber,
                'identifier'   => $r->cardnumber,
                'action_module' => $r->action_module,
                'info'         => $r->info,
                'waktu'        => \Carbon\Carbon::parse($r->waktu)->format('Y-m-d H:i'),
            ]);

        // Gabung, urutkan by waktu desc
        $combinedRows = $eprintsRows->concat($kohaRows)
            ->sortByDesc('waktu')
            ->values();

        // Paginasi tabel gabungan
        $perPage     = 20;
        $currentPage = $request->input('page', 1);
        $combinedPaginated = new LengthAwarePaginator(
            $combinedRows->forPage($currentPage, $perPage),
            $combinedRows->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $availableYears = DB::table('history as h')
            ->join('user as u', 'u.userid', '=', 'h.userid')
            ->whereIn('u.username', $this->staffList)
            ->distinct()->orderBy('h.timestamp_year')
            ->pluck('h.timestamp_year')->toArray();

        return view('skripsi.monitoring', [
            'startYear'             => $startYear,
            'endYear'               => $endYear,
            'availableYears'        => $availableYears,
            'selectedUsername'      => $selectedUsername,
            'selectedBorrower'      => $selectedBorrower,
            'staffList'             => $this->staffList,
            'staffData'             => $staffData,
            'librarians'            => $librarians,
            'chartMonthLabels'      => $chartMonthLabels,
            'combinedDatasets'      => $combinedDatasets,
            'eprintsTotalAktivitas' => $eprintsTotalAktivitas,
            'eprintsTotalStaff'     => $eprintsTotalStaff,
            'eprintsTopStaff'       => $eprintsTopStaff,
            'eprintsTopCount'       => $eprintsTopCount,
            'eActionLabels'         => $eActionLabels,
            'eActionValues'         => $eActionValues,
            'eActionColors'         => $eActionColors,
            'eprintsSummary'        => $eprintsSummary,
            'kohaTotalAktivitas'    => $kohaTotalAktivitas,
            'kohaTotalStaff'        => $kohaTotalStaff,
            'kohaTopStaff'          => $kohaTopStaff,
            'kohaTopCount'          => $kohaTopCount,
            'isKohaLimited'         => $isKohaLimited,
            'kohaLimit'             => number_format($kohaLimit),
            'kModuleLabels'         => $kModuleLabels,
            'kModuleValues'         => $kModuleValues,
            'kModuleColors'         => $kModuleColors,
            'kActionLabels'         => $kActionLabels,
            'kActionValues'         => $kActionValues,
            'kActionColors'         => $kActionColors,
            'kohaSummary'           => $kohaSummary,
            'breakdownLabels'       => $breakdownLabels,
            'breakdownValues'       => $breakdownValues,
            'breakdownColors'       => $breakdownColors,
            'ringkasanGabungan'     => $ringkasanGabungan,
            'combinedDetail'        => $combinedPaginated,
        ]);
    }

    // ==================================================================
    // AJAX: filter breakdown chart + detail aktivitas per individu
    // GET /monitoring/breakdown-filter?filter=eprints:afa118&start_year=2026&end_year=2026
    // filter = "all" | "eprints:{username}" | "koha:{borrowernumber}"
    // ==================================================================
    public function breakdownFilter(Request $request)
    {
        $startYear = (int) $request->input('start_year', date('Y'));
        $endYear   = (int) $request->input('end_year',   date('Y'));
        $filter    = $request->input('filter', 'all');
        $kohaLimit = 50000;
        $startDate = $startYear . '-01-01';
        $endDate   = $endYear   . '-12-31';

        // Parse "eprints:afa118" → ['eprints', 'afa118']
        [$filterSource, $filterId] = str_contains($filter, ':')
            ? explode(':', $filter, 2)
            : [$filter, ''];

        $staffData = $this->getStaffData();

        // ---- Eprints base ----
        $eprintsBase = DB::table('history as h')
            ->join('user as u', 'u.userid', '=', 'h.userid')
            ->whereIn('u.username', $this->staffList)
            ->whereBetween('h.timestamp_year', [$startYear, $endYear]);

        if ($filterSource === 'eprints' && $filterId) {
            $eprintsBase->where('u.username', $filterId);
        } elseif ($filterSource === 'koha' && $filterId) {
            $eprintsBase->whereRaw('1 = 0'); // hanya tampilkan orang Koha yang dipilih
        }

        // ---- Koha base ----
        $kohaSubQ = DB::connection('mysql2')
            ->table('action_logs as al')
            ->join('borrowers as b', 'b.borrowernumber', '=', 'al.user')
            ->where('b.categorycode', 'LIBRARIAN')
            ->whereDate('al.timestamp', '>=', $startDate)
            ->whereDate('al.timestamp', '<=', $endDate);

        if ($filterSource === 'koha' && $filterId) {
            $kohaSubQ->where('al.user', (int)$filterId);
        } elseif ($filterSource === 'eprints' && $filterId) {
            $kohaSubQ->whereRaw('1 = 0'); // hanya tampilkan orang Eprints yang dipilih
        }

        $kohaSubIds = $kohaSubQ->orderBy('al.timestamp', 'desc')
            ->limit($kohaLimit)->pluck('al.action_id');

        $kohaBase = DB::connection('mysql2')
            ->table('action_logs as al')
            ->join('borrowers as b', 'b.borrowernumber', '=', 'al.user')
            ->whereIn('al.action_id', $kohaSubIds);

        // ---- Breakdown ----
        $eActionRaw = (clone $eprintsBase)
            ->select('h.action', DB::raw('COUNT(*) as total'))
            ->groupBy('h.action')->orderByDesc('total')->get();

        $kModuleRaw = (clone $kohaBase)
            ->select('al.module', DB::raw('COUNT(*) as total'))
            ->groupBy('al.module')->orderByDesc('total')->get();

        $breakdownCombined = [];
        foreach ($eActionRaw as $r) {
            $breakdownCombined[] = ['label' => $r->action, 'value' => $r->total, 'source' => 'eprints'];
        }
        foreach ($kModuleRaw as $r) {
            $breakdownCombined[] = ['label' => $r->module, 'value' => $r->total, 'source' => 'koha'];
        }
        usort($breakdownCombined, fn($a, $b) => $b['value'] <=> $a['value']);

        // ---- Ringkasan ----
        $eprintsSumRaw = (clone $eprintsBase)
            ->select(
                'u.username',
                'u.name_given',
                'u.name_family',
                'u.usertype',
                DB::raw('COUNT(*) as total'),
                DB::raw("CONCAT(MAX(h.timestamp_year),'-',LPAD(MAX(h.timestamp_month),2,'0'),'-',
                    LPAD(MAX(h.timestamp_day),2,'0'),' ',LPAD(MAX(h.timestamp_hour),2,'0'),':',
                    LPAD(MAX(h.timestamp_minute),2,'0')) as last_active")
            )
            ->groupBy('u.username', 'u.name_given', 'u.name_family', 'u.usertype')
            ->orderByDesc('total')->get();

        $kohaSumRaw = (clone $kohaBase)
            ->select(
                'al.user as borrowernumber',
                'b.cardnumber',
                'b.firstname',
                'b.surname',
                DB::raw('COUNT(*) as total'),
                DB::raw('MAX(al.timestamp) as last_active')
            )
            ->groupBy('al.user', 'b.cardnumber', 'b.firstname', 'b.surname')
            ->orderByDesc('total')->get();

        $ringkasan = collect();
        foreach ($eprintsSumRaw as $r) {
            $ringkasan->push([
                'source'      => 'eprints',
                'identifier'  => $r->username,
                'nama'        => $staffData[$r->username] ?? $r->username,
                'role'        => $r->usertype ?? '-',
                'total'       => $r->total,
                'last_active' => $r->last_active ?? '-',
            ]);
        }
        foreach ($kohaSumRaw as $r) {
            $ringkasan->push([
                'source'      => 'koha',
                'identifier'  => $r->borrowernumber,
                'nama'        => trim(($r->firstname ?? '') . ' ' . ($r->surname ?? '')) ?: $r->cardnumber,
                'role'        => $r->cardnumber,
                'total'       => $r->total,
                'last_active' => $r->last_active
                    ? \Carbon\Carbon::parse($r->last_active)->format('Y-m-d H:i') : '-',
            ]);
        }
        $ringkasan = $ringkasan->sortByDesc('total')->values();

        // ---- Log rows (20 terbaru untuk preview di tab Log) ----
        $eprintsLog = (clone $eprintsBase)
            ->select(
                'u.username',
                'u.name_given',
                'u.name_family',
                'h.action as action_module',
                'h.details as info',
                DB::raw("CONCAT(LPAD(h.timestamp_year,4,'0'),'-',LPAD(h.timestamp_month,2,'0'),'-',
                    LPAD(h.timestamp_day,2,'0'),' ',LPAD(h.timestamp_hour,2,'0'),':',
                    LPAD(h.timestamp_minute,2,'0')) AS waktu")
            )
            ->orderBy('h.timestamp_year', 'desc')->orderBy('h.timestamp_month', 'desc')
            ->orderBy('h.timestamp_day', 'desc')->limit(500)->get()
            ->map(fn($r) => [
                'source'        => 'eprints',
                'nama'          => trim(($r->name_given ?? '') . ' ' . ($r->name_family ?? '')) ?: $r->username,
                'identifier'    => $r->username,
                'action_module' => $r->action_module,
                'info'          => $r->info ? \Illuminate\Support\Str::limit($r->info, 80) : '-',
                'waktu'         => $r->waktu,
            ]);

        $kohaLog = (clone $kohaBase)
            ->select(
                'b.cardnumber',
                'b.firstname',
                'b.surname',
                DB::raw("CONCAT(al.module,' / ',al.action) as action_module"),
                'al.info',
                DB::raw('al.timestamp as waktu')
            )
            ->orderBy('al.timestamp', 'desc')->limit(500)->get()
            ->map(fn($r) => [
                'source'        => 'koha',
                'nama'          => trim(($r->firstname ?? '') . ' ' . ($r->surname ?? '')) ?: $r->cardnumber,
                'identifier'    => $r->cardnumber,
                'action_module' => $r->action_module,
                'info'          => $r->info ? \Illuminate\Support\Str::limit($r->info, 80) : '-',
                'waktu'         => \Carbon\Carbon::parse($r->waktu)->format('Y-m-d H:i'),
            ]);

        $allLog   = $eprintsLog->concat($kohaLog)->sortByDesc('waktu')->values();
        $logTotal = $allLog->count();
        $logRows  = $allLog->take(20);

        return response()->json([
            'breakdown' => [
                'labels' => array_map(fn($r) => $r['label'], $breakdownCombined),
                'values' => array_map(fn($r) => $r['value'], $breakdownCombined),
                'colors' => array_map(
                    fn($r) => $r['source'] === 'eprints' ? '#3b82f6' : '#10b981',
                    $breakdownCombined
                ),
            ],
            'ringkasan'   => $ringkasan,
            'logRows'     => $logRows->values(),
            'logTotal'    => $logTotal,
            'personCount' => $ringkasan->count(),
        ]);
    }

    public function detailEprints(Request $request)
    {
        $username  = $request->input('username');
        $startYear = (int) $request->input('start_year', date('Y'));
        $endYear   = (int) $request->input('end_year',   date('Y'));

        if (!$username || !in_array($username, $this->staffList)) {
            return response()->json(['error' => 'Username tidak valid'], 400);
        }

        $data = DB::table('history as h')
            ->join('user as u', 'u.userid', '=', 'h.userid')
            ->where('u.username', $username)
            ->whereBetween('h.timestamp_year', [$startYear, $endYear])
            ->select([
                'h.action',
                'h.details',
                'u.username',
                'u.usertype',
                DB::raw("CONCAT(LPAD(h.timestamp_year,4,'0'),'-',LPAD(h.timestamp_month,2,'0'),'-',
                    LPAD(h.timestamp_day,2,'0'),' ',LPAD(h.timestamp_hour,2,'0'),':',
                    LPAD(h.timestamp_minute,2,'0')) AS formatted_time")
            ])
            ->orderBy('h.timestamp_year', 'desc')
            ->orderBy('h.timestamp_month', 'desc')
            ->orderBy('h.timestamp_day', 'desc')
            ->limit(200)->get();

        $staffRow = DB::table('user')->where('username', $username)->first();
        $nama = trim(($staffRow->name_given ?? '') . ' ' . ($staffRow->name_family ?? '')) ?: $username;
        return response()->json(['nama' => $nama, 'source' => 'eprints', 'data' => $data]);
    }

    public function detailKoha(Request $request)
    {
        $borrowernumber = (int) $request->input('borrowernumber');
        $startYear      = (int) $request->input('start_year', date('Y'));
        $endYear        = (int) $request->input('end_year',   date('Y'));

        if (!$borrowernumber) {
            return response()->json(['error' => 'Borrowernumber tidak valid'], 400);
        }

        $data = DB::connection('mysql2')
            ->table('action_logs as al')
            ->join('borrowers as b', 'b.borrowernumber', '=', 'al.user')
            ->where('al.user', $borrowernumber)
            ->where('b.categorycode', 'LIBRARIAN')
            ->whereDate('al.timestamp', '>=', $startYear . '-01-01')
            ->whereDate('al.timestamp', '<=', $endYear   . '-12-31')
            ->select(['al.module', 'al.action', 'al.info', 'al.timestamp', 'b.cardnumber', 'b.surname', 'b.firstname'])
            ->orderBy('al.timestamp', 'desc')
            ->limit(200)->get()
            ->map(function ($item) {
                $item->formatted_time = \Carbon\Carbon::parse($item->timestamp)->format('Y-m-d H:i');
                $item->staff_name = trim(($item->firstname ?? '') . ' ' . ($item->surname ?? '')) ?: $item->cardnumber;
                return $item;
            });

        $lib  = DB::connection('mysql2')->table('borrowers')->where('borrowernumber', $borrowernumber)->first();
        $nama = trim(($lib->firstname ?? '') . ' ' . ($lib->surname ?? '')) ?: ($lib->cardnumber ?? '-');
        return response()->json(['nama' => $nama, 'source' => 'koha', 'data' => $data]);
    }
}
