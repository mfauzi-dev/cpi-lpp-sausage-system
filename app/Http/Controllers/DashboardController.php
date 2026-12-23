<?php

namespace App\Http\Controllers;

use App\Models\KartonBoxPackingLuar;
use App\Models\MetalDetector;
use App\Models\MonitoringLineBaso;
use App\Models\MonitoringPemasakan;
use App\Models\PackingDalam;
use App\Models\PackingLuar;
use App\Models\ParameterPemasakan;
use App\Models\ParameterProduk;
use App\Models\PengemasanPackingLuar;
use App\Models\PengemasanPlastikPackingDalam;
use App\Models\PenggunaanMesin;
use App\Models\ProduksiBahanBaku;
use App\Models\ProductionBatch;
use App\Models\Reject;
use App\Models\RekapitulasiPackingLuar;
use App\Models\SamplingPackingDalam;
use App\Models\SamplingPackingLuar;
use App\Models\StandarMesinPackingDalam;
use App\Models\SuhuArea;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $role = auth()->user()->role->name;

        switch ($role) {
            case 'Admin':
                return $this->adminDashboard($request);

            case 'General Manager':
                return $this->generalManagerDashboard($request);

            case 'Manager':
                return $this->managerDashboard($request);

            case 'Admin Production':
                return $this->adminProductionDashboard();

            case 'Operator':
                return $this->operatorDashboard();

            default:
                abort(403);
        }
    }

    public function operatorDashboard()
    {
        $user    = auth()->user();
        $tanggal = Carbon::today();

        $menuDefinitions = [

            ['area' => 'Meat Preparation', 'label' => 'Produksi Bahan Baku', 'relation' => 'produksiBahanBaku', 'createRoute' => 'operator.produksi-bahan-baku.create', 'detailRoute' => 'operator.produksi-bahan-baku.detail', 'detailParam' => 'id'],
            ['area' => 'Meat Preparation', 'label' => 'Penggunaan Mesin', 'relation' => 'pengguaanMesins', 'createRoute' => 'operator.penggunaan-mesin.create', 'detailRoute' => 'operator.penggunaan-mesin.detail', 'detailParam' => 'id'],
            ['area' => 'Meat Preparation', 'label' => 'Parameter Produk', 'relation' => 'parameterProduks', 'createRoute' => 'operator.parameter-produk.create', 'detailRoute' => 'operator.parameter-produk.detail', 'detailParam' => 'id'],
            ['area' => 'Meat Preparation', 'label' => 'Suhu Area', 'relation' => 'suhuAreas', 'createRoute' => 'operator.suhu-area.create', 'detailRoute' => 'operator.suhu-area.detail', 'detailParam' => 'id'],
            ['area' => 'Meat Preparation', 'label' => 'Parameter Pemasakan', 'relation' => 'parameterPemasakans', 'createRoute' => 'operator.parameter-pemasakan.create', 'detailRoute' => 'operator.parameter-pemasakan.detail', 'detailParam' => 'id'],
            ['area' => 'Meat Preparation', 'label' => 'Monitoring Pemasakan', 'relation' => 'monitoringPemasakans', 'createRoute' => 'operator.monitoring-pemasakan.create', 'detailRoute' => 'operator.monitoring-pemasakan.detail', 'detailParam' => 'id'],
            ['area' => 'Meat Preparation', 'label' => 'Monitoring Line Baso', 'relation' => 'monitoringLineBasos', 'createRoute' => 'operator.monitoring-line-baso.create', 'detailRoute' => 'operator.monitoring-line-baso.detail', 'detailParam' => 'id'],

            ['area' => 'Reject', 'label' => 'Reject', 'relation' => 'rejects', 'createRoute' => 'operator.reject.create', 'detailRoute' => 'operator.reject.detail', 'detailParam' => 'id'],

            ['area' => 'Packing Dalam', 'label' => 'Packing Dalam', 'relation' => 'packingDalams', 'createRoute' => 'operator.packing-dalam.create', 'detailRoute' => 'operator.packing-dalam.detail', 'detailParam' => 'id'],
            ['area' => 'Packing Dalam', 'label' => 'Standar Mesin Packing Dalam', 'relation' => 'standarMesinPackingDalams', 'createRoute' => 'operator.standar-mesin-packing-dalam.create', 'detailRoute' => 'operator.standar-mesin-packing-dalam.detail', 'detailParam' => 'id'],
            ['area' => 'Packing Dalam', 'label' => 'Pengemasan Plastik Packing Dalam', 'relation' => 'pengemasanPlastikPackingDalams', 'createRoute' => 'operator.pengemasan-plastik-packing-dalam.create', 'detailRoute' => 'operator.pengemasan-plastik-packing-dalam.detail', 'detailParam' => 'id'],
            ['area' => 'Packing Dalam', 'label' => 'Metal Detector', 'relation' => 'metalDetectors', 'createRoute' => 'operator.metal-detector.create', 'detailRoute' => 'operator.metal-detector.detail', 'detailParam' => 'id'],
            ['area' => 'Packing Dalam', 'label' => 'Sampling Packing Dalam', 'relation' => 'samplingPackingDalams', 'createRoute' => 'operator.sampling-packing-dalam.create', 'detailRoute' => 'operator.sampling-packing-dalam.detail', 'detailParam' => 'production_batch_id'],

            // ================= Packing Luar =================
            ['area' => 'Packing Luar', 'label' => 'Packing Luar', 'relation' => 'packingLuars', 'createRoute' => 'operator.packing-luar.create', 'detailRoute' => 'operator.packing-luar.detail', 'detailParam' => 'id'],
            ['area' => 'Packing Luar', 'label' => 'Pengemasan Packing Luar', 'relation' => 'pengemasanPackingLuars', 'createRoute' => 'operator.pengemasan-packing-luar.create', 'detailRoute' => 'operator.pengemasan-packing-luar.detail', 'detailParam' => 'id'],
            ['area' => 'Packing Luar', 'label' => 'Sampling Packing Luar', 'relation' => 'samplingPackingLuars', 'createRoute' => 'operator.sampling-packing-luar.create', 'detailRoute' => 'operator.sampling-packing-luar.detail', 'detailParam' => 'production_batch_id'],
            ['area' => 'Packing Luar', 'label' => 'Rekapitulasi Packing Luar', 'relation' => 'rekapitulasiPackingLuars', 'createRoute' => 'operator.rekapitulasi-packing-luar.create', 'detailRoute' => 'operator.rekapitulasi-packing-luar.detail', 'detailParam' => 'id'],
            ['area' => 'Packing Luar', 'label' => 'Karton Box Packing Luar', 'relation' => 'kartonBoxPackingLuar', 'createRoute' => 'operator.karton-box-packing-luar.create', 'detailRoute' => 'operator.karton-box-packing-luar.detail', 'detailParam' => 'id'],
        ];

        $relationsToLoad = collect($menuDefinitions)->pluck('relation')->unique()->values()->all();

        $batches = ProductionBatch::with(array_merge(['product'], $relationsToLoad))
            ->whereDate('tanggal', $tanggal)
            ->orderBy('shift')
            ->orderBy('kode_batch')
            ->get();

        $menuList = [];

        foreach ($batches as $batch) {
            foreach ($menuDefinitions as $def) {

                /** @var Collection $relationData */
                $relationData = $batch->{$def['relation']};
                $inputted     = $relationData instanceof Collection
                    ? $relationData->isNotEmpty()
                    : (bool) $relationData;

                $detailUrl = null;

                if ($inputted && Route::has($def['detailRoute'])) {
                    if ($def['detailParam'] === 'production_batch_id') {
                        $detailUrl = route($def['detailRoute'], $batch->id);
                    } elseif ($relationData instanceof Collection && $relationData->isNotEmpty()) {
                        $detailUrl = route($def['detailRoute'], $relationData->first()->id);
                    }
                }

                $menuList[] = [
                    'area'       => $def['area'],
                    'menu'       => $def['label'],
                    'keterangan' => sprintf(
                        '%s - %s',
                        $batch->kode_batch,
                        optional($batch->product)->name ?? 'Produk tidak diketahui'
                    ),
                    'waktu'      => $batch->shift ? 'Shift ' . $batch->shift : '-',
                    'inputted'   => $inputted,
                    'createUrl'  => Route::has($def['createRoute'])
                        ? route($def['createRoute'], ['production_batch_id' => $batch->id])
                        : null,
                    'detailUrl'  => $detailUrl,
                ];
            }
        }

        usort($menuList, fn ($a, $b) => $a['inputted'] <=> $b['inputted']);

        $totalMenu      = count($menuList);
        $completedCount = collect($menuList)->where('inputted', true)->count();
        $pendingCount   = $totalMenu - $completedCount;
        $progressPct    = $totalMenu > 0 ? (int) round(($completedCount / $totalMenu) * 100) : 0;

        $recentModels = [
            'Meat Preparation' => [
                ProduksiBahanBaku::class   => 'Produksi Bahan Baku',
                PenggunaanMesin::class     => 'Penggunaan Mesin',
                ParameterProduk::class     => 'Parameter Produk',
                SuhuArea::class            => 'Suhu Area',
                ParameterPemasakan::class  => 'Parameter Pemasakan',
                MonitoringPemasakan::class => 'Monitoring Pemasakan',
                MonitoringLineBaso::class  => 'Monitoring Line Baso',
            ],
            'Reject' => [
                Reject::class => 'Reject',
            ],
            'Packing Dalam' => [
                PackingDalam::class                  => 'Packing Dalam',
                StandarMesinPackingDalam::class      => 'Standar Mesin Packing Dalam',
                PengemasanPlastikPackingDalam::class => 'Pengemasan Plastik Packing Dalam',
                MetalDetector::class                 => 'Metal Detector',
                SamplingPackingDalam::class          => 'Sampling Packing Dalam',
            ],
            'Packing Luar' => [
                PackingLuar::class            => 'Packing Luar',
                PengemasanPackingLuar::class  => 'Pengemasan Packing Luar',
                SamplingPackingLuar::class    => 'Sampling Packing Luar',
                RekapitulasiPackingLuar::class => 'Rekapitulasi Packing Luar',
                KartonBoxPackingLuar::class   => 'Karton Box Packing Luar',
            ],
        ];

        $recentInputs = collect();

        foreach ($recentModels as $area => $menus) {
            foreach ($menus as $modelClass => $label) {
                $modelClass::query()
                    ->latest()
                    ->take(5)
                    ->get(['id', 'created_at'])
                    ->each(function ($row) use (&$recentInputs, $area, $label) {
                        $recentInputs->push([
                            'area'  => $area,
                            'menu'  => $label,
                            'waktu' => optional($row->created_at)->translatedFormat('d M Y, H:i') ?? '-',
                            'sort'  => $row->created_at,
                        ]);
                    });
            }
        }

        $recentInputs = $recentInputs
            ->sortByDesc('sort')
            ->take(5)
            ->map(fn ($item) => collect($item)->except('sort')->all())
            ->values()
            ->all();

        return view('pages.dashboard.operator', [
            'user'           => $user,
            'date'           => $tanggal->toDateString(),
            'processName'    => $batches->count() === 1
                ? optional($batches->first()->product)->name
                : ($batches->count() > 1 ? $batches->count() . ' produk berjalan' : null),
            'line'           => $batches->count() === 1 ? ('Shift ' . $batches->first()->shift) : null,
            'totalMenu'      => $totalMenu,
            'completedCount' => $completedCount,
            'pendingCount'   => $pendingCount,
            'progressPct'    => $progressPct,
            'menuList'       => $menuList,
            'recentInputs'   => $recentInputs,
        ]);
    }

    public function managerDashboard(Request $request)
    {
        $tanggal = Carbon::parse($request->query('date', Carbon::today()->toDateString()));

        // Toleransi selisih suhu aktual vs standar (derajat) sebelum dianggap
        // "Rijek" di KPI Compliance Suhu. Ganti angka ini aja kalau standar
        // suhu-nya beda.
        $suhuTolerance = 2.0;

        // Dipakai 2x di bawah (hitung total Berhasil/Rijek & di tabel
        // Production Batch Terbaru), jadi cukup closure lokal di sini,
        // bukan method terpisah.
        $isBatchCompliant = function (ProductionBatch $batch) use ($suhuTolerance): ?bool {
            $suhu = $batch->suhuAreas instanceof Collection ? $batch->suhuAreas->first() : null;

            if (! $suhu) {
                return null; // belum ada data Suhu Area buat batch ini
            }

            $checkpoints = [
                'chillroom',
                'meatprep',
                'cooking',
                'seasoning',
                'cooling_down',
                'packing_dalam',
                'packing_luar',
            ];

            foreach ($checkpoints as $checkpoint) {
                $std = $suhu->{$checkpoint . '_std'};
                $act = $suhu->{$checkpoint . '_act'};

                if ($std === null || $act === null) {
                    continue; // data checkpoint ini belum lengkap, skip
                }

                if (abs((float) $act - (float) $std) > $suhuTolerance) {
                    return false;
                }
            }

            return true;
        };

        $menuDefinitions = [

            ['area' => 'Meat Preparation', 'label' => 'Produksi Bahan Baku', 'relation' => 'produksiBahanBaku'],
            ['area' => 'Meat Preparation', 'label' => 'Penggunaan Mesin', 'relation' => 'pengguaanMesins'],
            ['area' => 'Meat Preparation', 'label' => 'Parameter Produk', 'relation' => 'parameterProduks'],
            ['area' => 'Meat Preparation', 'label' => 'Suhu Area', 'relation' => 'suhuAreas'],
            ['area' => 'Meat Preparation', 'label' => 'Parameter Pemasakan', 'relation' => 'parameterPemasakans'],
            ['area' => 'Meat Preparation', 'label' => 'Monitoring Pemasakan', 'relation' => 'monitoringPemasakans'],
            ['area' => 'Meat Preparation', 'label' => 'Monitoring Line Baso', 'relation' => 'monitoringLineBasos'],

            ['area' => 'Reject', 'label' => 'Reject', 'relation' => 'rejects'],

            ['area' => 'Packing Dalam', 'label' => 'Packing Dalam', 'relation' => 'packingDalams'],
            ['area' => 'Packing Dalam', 'label' => 'Standar Mesin Packing Dalam', 'relation' => 'standarMesinPackingDalams'],
            ['area' => 'Packing Dalam', 'label' => 'Pengemasan Plastik Packing Dalam', 'relation' => 'pengemasanPlastikPackingDalams'],
            ['area' => 'Packing Dalam', 'label' => 'Metal Detector', 'relation' => 'metalDetectors'],
            ['area' => 'Packing Dalam', 'label' => 'Sampling Packing Dalam', 'relation' => 'samplingPackingDalams'],

            ['area' => 'Packing Luar', 'label' => 'Packing Luar', 'relation' => 'packingLuars'],
            ['area' => 'Packing Luar', 'label' => 'Pengemasan Packing Luar', 'relation' => 'pengemasanPackingLuars'],
            ['area' => 'Packing Luar', 'label' => 'Sampling Packing Luar', 'relation' => 'samplingPackingLuars'],
            ['area' => 'Packing Luar', 'label' => 'Rekapitulasi Packing Luar', 'relation' => 'rekapitulasiPackingLuars'],
            ['area' => 'Packing Luar', 'label' => 'Karton Box Packing Luar', 'relation' => 'kartonBoxPackingLuar'],
        ];

        $relationsToLoad = collect($menuDefinitions)->pluck('relation')->unique()->values()->all();

        $batches = ProductionBatch::with(array_merge(['product'], $relationsToLoad))
            ->whereDate('tanggal', $tanggal)
            ->get();

        $totalBatch = $batches->count();

        // ===== Compliance Suhu (Berhasil vs Rijek) =====
        $complianceResults = $batches->map(fn ($batch) => $isBatchCompliant($batch));

        $totalBerhasil = $complianceResults->filter(fn ($compliant) => $compliant === true)->count();
        $totalRijek    = $complianceResults->filter(fn ($compliant) => $compliant === false)->count();

        $persentaseBerhasil = $totalBatch > 0 ? ($totalBerhasil / $totalBatch) * 100 : 0;
        $persentaseRijek    = $totalBatch > 0 ? ($totalRijek / $totalBatch) * 100 : 0;

        // ===== Output & Average Yield =====
        $totalOutput = (float) $batches->sum('total_meat');

        $batchesWithYield = $batches->filter(fn ($batch) => $batch->yield_meat !== null);
        $averageYield = $batchesWithYield->isNotEmpty()
            ? $batchesWithYield->avg(fn ($batch) => $batch->yield_meat * 100)
            : null;

        // ===== Average Rijek Produk (dari tabel Reject) =====
        $rijekPercentages = $batches
            ->filter(fn ($batch) => $batch->rejects->isNotEmpty() && (float) $batch->total_meat > 0)
            ->map(function ($batch) {
                $totalRijekKg = $batch->rejects->sum(
                    fn ($reject) => (float) $reject->total_rijek_cooking_kg + (float) $reject->total_rijek_packing_kg
                );

                return ($totalRijekKg / (float) $batch->total_meat) * 100;
            });

        $averageRijek = $rijekPercentages->isNotEmpty() ? $rijekPercentages->avg() : null;

        // ===== Status Proses (checklist batch x menu, sama konsepnya kaya operator) =====
        $totalProcess     = 0;
        $completedProcess = 0;

        foreach ($batches as $batch) {
            foreach ($menuDefinitions as $def) {

                /** @var Collection $relationData */
                $relationData = $batch->{$def['relation']};
                $inputted     = $relationData instanceof Collection
                    ? $relationData->isNotEmpty()
                    : (bool) $relationData;

                $totalProcess++;

                if ($inputted) {
                    $completedProcess++;
                }
            }
        }

        $pendingProcess = $totalProcess - $completedProcess;

        // ===== Kemasan Rijek =====
        $batchIds = $batches->pluck('id');

        $kemasanRijekToday = PengemasanPlastikPackingDalam::whereIn('production_batch_id', $batchIds)->sum('reject_plastik')
            + KartonBoxPackingLuar::whereIn('production_batch_id', $batchIds)->sum('reject');

        // ===== Production Batch Terbaru =====
        $recentProduction = $batches
            ->sortByDesc('id')
            ->take(5)
            ->map(function ($batch) use ($isBatchCompliant) {
                // Field tambahan ini cuma buat tampilan, nggak disimpan ke DB
                $batch->no_batch     = $batch->kode_batch;
                $batch->line         = $batch->shift ? 'Shift ' . $batch->shift : '-';
                $batch->yield        = $batch->yield_meat !== null ? $batch->yield_meat * 100 : null;
                $batch->is_compliant = $isBatchCompliant($batch);

                return $batch;
            })
            ->values();

        return view('pages.dashboard.manager', [
            'date'               => $tanggal->toDateString(),
            'totalBatch'         => $totalBatch,
            'totalBerhasil'      => $totalBerhasil,
            'totalRijek'         => $totalRijek,
            'persentaseBerhasil' => $persentaseBerhasil,
            'persentaseRijek'    => $persentaseRijek,
            'totalOutput'        => $totalOutput,
            'averageYield'       => $averageYield,
            'averageRijek'       => $averageRijek,
            'completedProcess'   => $completedProcess,
            'pendingProcess'     => $pendingProcess,
            'totalProcess'       => $totalProcess,
            'kemasanRijekToday'  => $kemasanRijekToday,
            'recentProduction'   => $recentProduction,
        ]);
    }
}
