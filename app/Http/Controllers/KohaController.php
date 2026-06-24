<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;

class KohaController extends Controller
{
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
    ];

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
        $selectedBorrower = $request->input('borrowernumber', '');
        $filterModule     = $request->input('module', '');
        $filterAction     = $request->input('action', '');
        $startDate        = $request->input('start_date', now()->subMonths(6)->format('Y-m-d'));
        $endDate          = $request->input('end_date', now()->format('Y-m-d'));

        $librarians = $this->getLibrarians();

        // ------------------------------------------------------------------
        // 1. QUERY UTAMA — JOIN action_logs + borrowers, hanya LIBRARIAN
        // ------------------------------------------------------------------
        $query = DB::connection('mysql2')
            ->table('action_logs as al')
            ->join('borrowers as b', 'b.borrowernumber', '=', 'al.user')
            ->where('b.categorycode', 'LIBRARIAN')
            ->whereDate('al.timestamp', '>=', $startDate)
            ->whereDate('al.timestamp', '<=', $endDate)
            ->select([
                'al.action_id',
                'al.user',
                'al.module',
                'al.action',
                'al.info',
                'al.timestamp',
                'b.cardnumber',
                'b.surname',
                'b.firstname',
                'b.categorycode',
            ]);

        if ($selectedBorrower) {
            $query->where('al.user', $selectedBorrower);
        }

        if ($filterModule) {
            $query->where('al.module', $filterModule);
        }

        if ($filterAction) {
            $query->where('al.action', $filterAction);
        }

        $allData = $query->orderBy('al.timestamp', 'desc')->get();

        // Tambahkan nama lengkap staff
        $allData = $allData->map(function ($item) {
            $nama = trim(($item->firstname ?? '') . ' ' . ($item->surname ?? ''));
            $item->staff_name = $nama ?: $item->cardnumber;
            return $item;
        });

        // ------------------------------------------------------------------
        // 2. CHART — breakdown per Module (pie)
        // ------------------------------------------------------------------
        $moduleSummary = $allData->groupBy('module')
            ->map(fn($rows) => $rows->count())
            ->sortDesc();

        $moduleLabels = $moduleSummary->keys()->toArray();
        $moduleValues = $moduleSummary->values()->toArray();
        $moduleColors = [];
        foreach ($moduleLabels as $i => $label) {
            $moduleColors[] = $this->palette[$i % count($this->palette)];
        }

        // ------------------------------------------------------------------
        // 3. CHART — breakdown per Action (bar)
        // ------------------------------------------------------------------
        $actionSummary = $allData->groupBy('action')
            ->map(fn($rows) => $rows->count())
            ->sortDesc();

        $actionChartLabels = $actionSummary->keys()->toArray();
        $actionChartValues = $actionSummary->values()->toArray();
        $actionColors = [];
        foreach ($actionChartLabels as $i => $label) {
            $actionColors[] = $this->palette[$i % count($this->palette)];
        }

        // ------------------------------------------------------------------
        // 4. CHART BARU — Aktivitas per Bulan (line chart, per pustakawan)
        //    Mengikuti rentang tanggal start_date - end_date
        // ------------------------------------------------------------------
        $startYM = \Carbon\Carbon::parse($startDate)->startOfMonth();
        $endYM   = \Carbon\Carbon::parse($endDate)->startOfMonth();

        // Buat daftar bulan dari start sampai end
        $monthKeys = [];
        $cursor = $startYM->copy();
        while ($cursor <= $endYM) {
            $monthKeys[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        $chartMonthLabels = array_map(function ($ym) {
            [$y, $m] = explode('-', $ym);
            return ($this->monthNames[(int)$m] ?? $m) . ' ' . $y;
        }, $monthKeys);

        // Group data per cardnumber per bulan (label lebih singkat dibanding nama lengkap)
        $monthlyPerStaff = $allData->groupBy('cardnumber')->map(function ($rows) use ($monthKeys) {
            $perMonth = array_fill_keys($monthKeys, 0);
            foreach ($rows as $row) {
                $ym = \Carbon\Carbon::parse($row->timestamp)->format('Y-m');
                if (isset($perMonth[$ym])) $perMonth[$ym]++;
            }
            return $perMonth;
        });

        $monthlyDatasets = [];
        $pi = 0;
        foreach ($monthlyPerStaff as $name => $perMonth) {
            $color = $this->palette[$pi % count($this->palette)];
            $monthlyDatasets[] = [
                'label'           => $name,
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
        // 5. SUMMARY CARDS
        // ------------------------------------------------------------------
        $totalAktivitas = $allData->count();
        $totalStaff     = $allData->pluck('user')->unique()->count();

        $topEntry = $allData->groupBy('staff_name')
            ->map(fn($r) => $r->count())
            ->sortDesc();
        $topStaff      = $topEntry->keys()->first() ?? '-';
        $topStaffCount = $topEntry->first() ?? 0;

        // ------------------------------------------------------------------
        // 6. TABEL RINGKASAN per staff
        // ------------------------------------------------------------------
        $summaryTable = $allData->groupBy('staff_name')->map(function ($rows, $name) {
            return [
                'name'        => $name,
                'cardnumber'  => $rows->first()->cardnumber ?? '-',
                'total'       => $rows->count(),
                'modules'     => $rows->groupBy('module')->map->count()->sortDesc()->take(3),
                'last_active' => optional($rows->first()->timestamp)
                    ? \Carbon\Carbon::parse($rows->first()->timestamp)->format('Y-m-d H:i')
                    : '-',
            ];
        })->sortByDesc('total')->values();

        // ------------------------------------------------------------------
        // 7. FILTER OPTIONS
        // ------------------------------------------------------------------
        $availableModules = DB::connection('mysql2')
            ->table('action_logs as al')
            ->join('borrowers as b', 'b.borrowernumber', '=', 'al.user')
            ->where('b.categorycode', 'LIBRARIAN')
            ->whereNotNull('al.module')
            ->distinct()
            ->orderBy('al.module')
            ->pluck('al.module')
            ->toArray();

        $availableActions = DB::connection('mysql2')
            ->table('action_logs as al')
            ->join('borrowers as b', 'b.borrowernumber', '=', 'al.user')
            ->where('b.categorycode', 'LIBRARIAN')
            ->whereNotNull('al.action')
            ->distinct()
            ->orderBy('al.action')
            ->pluck('al.action')
            ->toArray();

        // ------------------------------------------------------------------
        // 8. PAGINASI detail aktivitas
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

        return view('skripsi.koha', [
            'dataAktivitas'      => $paginatedData,
            'summaryTable'       => $summaryTable,
            'moduleLabels'       => $moduleLabels,
            'moduleValues'       => $moduleValues,
            'moduleColors'       => $moduleColors,
            'actionChartLabels'  => $actionChartLabels,
            'actionChartValues'  => $actionChartValues,
            'actionColors'       => $actionColors,
            'chartMonthLabels'   => $chartMonthLabels,
            'monthlyDatasets'    => $monthlyDatasets,
            'totalAktivitas'     => $totalAktivitas,
            'totalStaff'         => $totalStaff,
            'topStaff'           => $topStaff,
            'topStaffCount'      => $topStaffCount,
            'librarians'         => $librarians,
            'availableModules'   => $availableModules,
            'availableActions'   => $availableActions,
            'selectedBorrower'   => $selectedBorrower,
            'filterModule'       => $filterModule,
            'filterAction'       => $filterAction,
            'startDate'          => $startDate,
            'endDate'            => $endDate,
        ]);
    }
}
