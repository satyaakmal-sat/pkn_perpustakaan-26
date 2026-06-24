<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;

class StaffController extends Controller
{
    // Daftar staff perpustakaan beserta nama lengkap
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

    // Ambil data staff lengkap dari DB (username => nama lengkap)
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

    private array $bulanNames = [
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

    public function index(Request $request)
    {
        $selectedUsername = $request->input('username', '');
        $staffData        = $this->getStaffData(); // username => nama lengkap
        $startYear        = (int) $request->input('start_year', date('Y'));
        $endYear          = (int) $request->input('end_year',   date('Y'));
        $filterAction     = $request->input('action', '');

        // ------------------------------------------------------------------
        // 1. QUERY UTAMA — JOIN history + user, filter staff list
        // ------------------------------------------------------------------
        $query = DB::table('history as h')
            ->join('user as u', 'u.userid', '=', 'h.userid')
            ->select([
                'h.historyid',
                'h.action',
                'h.details',
                'h.timestamp_year',
                'h.timestamp_month',
                'h.timestamp_day',
                'h.timestamp_hour',
                'h.timestamp_minute',
                'u.userid',
                'u.username',
                'u.usertype',
                DB::raw("CONCAT(
                    LPAD(h.timestamp_year,  4, '0'), '-',
                    LPAD(h.timestamp_month, 2, '0'), '-',
                    LPAD(h.timestamp_day,   2, '0'), ' ',
                    LPAD(h.timestamp_hour,  2, '0'), ':',
                    LPAD(h.timestamp_minute,2, '0')
                ) AS formatted_time"),
            ])
            ->whereIn('u.username', $this->staffList)
            ->whereBetween('h.timestamp_year', [$startYear, $endYear]);

        if ($selectedUsername) {
            $query->where('u.username', $selectedUsername);
        }

        if ($filterAction) {
            $query->where('h.action', $filterAction);
        }

        $allData = $query
            ->orderBy('h.timestamp_year',   'desc')
            ->orderBy('h.timestamp_month',  'desc')
            ->orderBy('h.timestamp_day',    'desc')
            ->orderBy('h.timestamp_hour',   'desc')
            ->orderBy('h.timestamp_minute', 'desc')
            ->get();

        // ------------------------------------------------------------------
        // 2. CHART — aksi per bulan
        //    Sumbu X = label bulan (Jan 2024, Feb 2024, ...)
        //    Dataset = per staff (atau satu staff kalau filter aktif)
        // ------------------------------------------------------------------
        $monthlyData = $allData->groupBy('username')->map(function ($rows) use ($startYear, $endYear) {
            $perMonth = [];
            for ($y = $startYear; $y <= $endYear; $y++) {
                for ($m = 1; $m <= 12; $m++) {
                    $perMonth["$y-$m"] = 0;
                }
            }
            foreach ($rows as $row) {
                $key = "{$row->timestamp_year}-{$row->timestamp_month}";
                if (isset($perMonth[$key])) $perMonth[$key]++;
            }
            return $perMonth;
        });

        // Label bulan untuk sumbu X
        $chartMonthLabels = [];
        for ($y = $startYear; $y <= $endYear; $y++) {
            for ($m = 1; $m <= 12; $m++) {
                $chartMonthLabels[] = ($this->bulanNames[$m] ?? $m) . ' ' . $y;
            }
        }

        // Dataset per staff
        $palette = [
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
        ];

        $chartDatasets = [];
        $pi = 0;
        foreach ($monthlyData as $uname => $perMonth) {
            $color = $palette[$pi % count($palette)];
            $chartDatasets[] = [
                'label'           => $uname,
                'data'            => array_values($perMonth),
                'borderColor'     => $color,
                'backgroundColor' => $color . '22',
                'borderWidth'     => 2,
                'pointRadius'     => 3,
                'tension'         => 0.3,
                'fill'            => false,
            ];
            $pi++;
        }

        // ------------------------------------------------------------------
        // 2b. CHART BARU — breakdown per jenis Aksi (pie + bar)
        // ------------------------------------------------------------------
        $actionSummary = $allData->groupBy('action')
            ->map(fn($rows) => $rows->count())
            ->sortDesc();

        $actionLabels = $actionSummary->keys()->toArray();
        $actionValues = $actionSummary->values()->toArray();
        $actionColors = [];
        foreach ($actionLabels as $i => $label) {
            $actionColors[] = $palette[$i % count($palette)];
        }

        // ------------------------------------------------------------------
        // 3. SUMMARY CARDS
        // ------------------------------------------------------------------
        $totalAktivitas = $allData->count();
        $totalStaff     = $allData->pluck('username')->unique()->count();

        $topEntry = $allData->groupBy('username')
            ->map(fn($r) => $r->count())
            ->sortDesc();
        $topStaff      = $topEntry->keys()->first() ?? '-';
        $topStaffCount = $topEntry->first() ?? 0;

        // ------------------------------------------------------------------
        // 4. TABEL RINGKASAN per staff (untuk tampilan keseluruhan)
        // ------------------------------------------------------------------
        $summaryTable = $allData->groupBy('username')->map(function ($rows, $uname) {
            return [
                'username'   => $uname,
                'usertype'   => $rows->first()->usertype ?? '-',
                'total'      => $rows->count(),
                'actions'    => $rows->groupBy('action')->map->count()->sortDesc()->take(3),
                'last_active' => $rows->first()->formatted_time ?? '-',
            ];
        })->sortByDesc('total')->values();

        // ------------------------------------------------------------------
        // 5. FILTER OPTIONS
        // ------------------------------------------------------------------
        $availableActions = DB::table('history as h')
            ->join('user as u', 'u.userid', '=', 'h.userid')
            ->whereIn('u.username', $this->staffList)
            ->whereNotNull('h.action')
            ->distinct()
            ->orderBy('h.action')
            ->pluck('h.action')
            ->toArray();

        $availableYears = DB::table('history as h')
            ->join('user as u', 'u.userid', '=', 'h.userid')
            ->whereIn('u.username', $this->staffList)
            ->whereNotNull('h.timestamp_year')
            ->distinct()
            ->orderBy('h.timestamp_year')
            ->pluck('h.timestamp_year')
            ->toArray();

        // ------------------------------------------------------------------
        // 6. PAGINASI detail aktivitas
        // ------------------------------------------------------------------
        $perPage     = 15;
        $currentPage = $request->input('page', 1);
        $collection  = collect($allData);

        $paginatedData = new LengthAwarePaginator(
            $collection->forPage($currentPage, $perPage),
            $collection->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('skripsi.staff', [
            'dataAktivitas'     => $paginatedData,
            'summaryTable'      => $summaryTable,
            'chartMonthLabels'  => $chartMonthLabels,
            'chartDatasets'     => $chartDatasets,
            'actionLabels'      => $actionLabels,
            'actionValues'      => $actionValues,
            'actionColors'      => $actionColors,
            'totalAktivitas'    => $totalAktivitas,
            'totalStaff'        => $totalStaff,
            'topStaff'          => $topStaff,
            'topStaffCount'     => $topStaffCount,
            'availableActions'  => $availableActions,
            'availableYears'    => $availableYears,
            'staffList'         => $this->staffList,
            'staffData'         => $staffData,
            'selectedUsername'  => $selectedUsername,
            'startYear'         => $startYear,
            'endYear'           => $endYear,
            'filterAction'      => $filterAction,
        ]);
    }
}
