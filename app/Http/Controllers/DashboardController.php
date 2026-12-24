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
                return $this->operatorDashboard($request);

            default:
                abort(403);
        }
    }

    public function operatorDashboard(Request $request)
    {
        $user    = auth()->user();
        $tanggal = Carbon::parse($request->query('date') ?: Carbon::today()->toDateString());

        // Urutan dan pengelompokan sama kaya sidebar.
        // Format: relasi => [judul kolom, nama route]
        $menuPerArea = [
            'Meat Preparation' => [
                'produksiBahanBaku'    => ['Produksi Bahan Baku', 'produksi-bahan-baku'],
                'pengguaanMesins'      => ['Penggunaan Mesin', 'penggunaan-mesin'],
                'parameterProduks'     => ['Parameter Produk', 'parameter-produk'],
                'suhuAreas'            => ['Suhu Area', 'suhu-area'],
                'parameterPemasakans'  => ['Parameter Pemasakan', 'parameter-pemasakan'],
                'monitoringPemasakans' => ['Monitoring Pemasakan', 'monitoring-pemasakan'],
                'monitoringLineBasos'  => ['Monitoring Line Baso', 'monitoring-line-baso'],
            ],
            'Reject' => [
                'rejects' => ['Reject', 'reject'],
            ],
            'Packing Dalam' => [
                'packingDalams'                  => ['Packing Dalam', 'packing-dalam'],
                'standarMesinPackingDalams'      => ['Standar Mesin', 'standar-mesin-packing-dalam'],
                'pengemasanPlastikPackingDalams' => ['Pengemasan Plastik', 'pengemasan-plastik-packing-dalam'],
                'metalDetectors'                 => ['Metal Detector', 'metal-detector'],
                'samplingPackingDalams'          => ['Sampling', 'sampling-packing-dalam'],
            ],
            'Packing Luar' => [
                'packingLuars'             => ['Packing Luar', 'packing-luar'],
                'pengemasanPackingLuars'   => ['Pengemasan', 'pengemasan-packing-luar'],
                'samplingPackingLuars'     => ['Sampling', 'sampling-packing-luar'],
                'rekapitulasiPackingLuars' => ['Rekapitulasi', 'rekapitulasi-packing-luar'],
                'kartonBoxPackingLuar'     => ['Karton Box', 'karton-box-packing-luar'],
            ],
        ];

        $relations = ['product'];

        foreach ($menuPerArea as $menus) {
            foreach ($menus as $relation => $menu) {
                $relations[] = $relation;
            }
        }

        $batches = ProductionBatch::with($relations)
            ->whereDate('tanggal', $tanggal)
            ->orderBy('shift')
            ->orderBy('kode_batch')
            ->get();

        $areas          = [];
        $totalMenu      = 0;
        $completedCount = 0;
        $recentInputs   = [];

        foreach ($menuPerArea as $area => $menus) {
            $columns = [];
            $rows    = [];
            $pending = 0;

            foreach ($menus as $menu) {
                $columns[] = $menu[0];
            }

            foreach ($batches as $batch) {
                $cells  = [];
                $kurang = 0;

                foreach ($menus as $relation => $menu) {
                    $data     = $batch->{$relation}->first();
                    $inputted = false;
                    $url      = null;

                    $totalMenu++;

                    if ($data) {
                        $inputted = true;
                        $completedCount++;

                        $detailRoute = 'operator.' . $menu[1] . '.detail';

                        if (Route::has($detailRoute)) {
                            // Menu sampling detailnya pakai id batch
                            if ($relation == 'samplingPackingDalams' || $relation == 'samplingPackingLuars') {
                                $url = route($detailRoute, $batch->id);
                            } else {
                                $url = route($detailRoute, $data->id);
                            }
                        }

                        foreach ($batch->{$relation} as $item) {
                            $recentInputs[] = [
                                'area'  => $area,
                                'menu'  => $menu[0],
                                'batch' => $batch->kode_batch,
                                'sort'  => $item->created_at,
                            ];
                        }
                    } else {
                        $kurang++;
                        $pending++;

                        $createRoute = 'operator.' . $menu[1] . '.create';

                        if (Route::has($createRoute)) {
                            $url = route($createRoute, ['production_batch_id' => $batch->id]);
                        }
                    }

                    $cells[] = [
                        'label'    => $menu[0],
                        'inputted' => $inputted,
                        'url'      => $url,
                    ];
                }

                $rows[] = [
                    'kode'   => $batch->kode_batch,
                    'produk' => $batch->product->name ?? 'Produk tidak diketahui',
                    'shift'  => $batch->shift,
                    'cells'  => $cells,
                    'kurang' => $kurang,
                ];
            }

            $areas[$area] = [
                'columns' => $columns,
                'rows'    => $rows,
                'pending' => $pending,
            ];
        }

        // Input terbaru di atas, ambil 5
        usort($recentInputs, function ($a, $b) {
            return $b['sort'] <=> $a['sort'];
        });

        $recentInputs = array_slice($recentInputs, 0, 5);

        $progressPct = 0;

        if ($totalMenu > 0) {
            $progressPct = (int) round(($completedCount / $totalMenu) * 100);
        }

        return view('pages.dashboard.operator', [
            'user'           => $user,
            'date'           => $tanggal->toDateString(),
            'totalBatch'     => count($batches),
            'totalMenu'      => $totalMenu,
            'completedCount' => $completedCount,
            'pendingCount'   => $totalMenu - $completedCount,
            'progressPct'    => $progressPct,
            'areas'          => $areas,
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
