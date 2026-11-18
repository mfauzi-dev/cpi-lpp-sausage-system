<?php

namespace App\Http\Controllers;

use App\Imports\StandarParameterProdukImport;
use App\Models\Product;
use App\Models\StandarParameterProduk;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class StandarParameterProdukController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query()->withCount('standarParameterProduks');

        if ($request->filled('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }

        $products = $query
            ->whereHas('standarParameterProduks')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('pages.operator.standar-parameter-produk.index', compact('products'));
    }

    public function create()
    {
        // hanya tampilkan produk yang belum punya data standar parameter
        $products = Product::whereDoesntHave('standarParameterProduks')
            ->orderBy('name')
            ->get();

        return view('pages.operator.standar-parameter-produk.create', compact('products'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_id' => ['required', 'exists:products,id', 'unique:standar_parameter_produks,product_id'],
            'diameter' => ['nullable'],
            'panjang' => ['nullable'],
            'berat_per_pcs' => ['nullable', 'numeric', 'min:0'],
            'berat_kulit' => ['nullable', 'numeric', 'min:0'],
            'berat_adonan' => ['nullable', 'numeric', 'min:0'],
        ], [
            'product_id.unique' => 'Produk ini sudah memiliki data standar parameter.',
        ]);

        try {
            StandarParameterProduk::create($request->only([
                'product_id',
                'diameter',
                'panjang',
                'berat_per_pcs',
                'berat_kulit',
                'berat_adonan',
            ]));

            return redirect()
                ->route('operator.standar-parameter-produk.index')
                ->with('success', 'Standar parameter produk berhasil disimpan.');
        } catch (\Throwable $e) {
            return back()
                ->withInput()
                ->with('error', 'Gagal menyimpan standar parameter produk: ' . $e->getMessage());
        }
    }

    public function importPage()
    {
        $products = Product::whereDoesntHave('standarParameterProduks')
            ->orderBy('name')
            ->get();

        return view('pages.operator.standar-parameter-produk.import', compact('products'));
    }

    public function upload(Request $request)
    {
        $request->validate([
            'product_id' => ['required', 'exists:products,id', 'unique:standar_parameter_produks,product_id'],
            'file' => ['required', 'file', 'mimes:xlsx,xls'],
        ]);

        try {
            $import = new StandarParameterProdukImport((int) $request->product_id);

            Excel::import($import, $request->file('file'));

            return redirect()
                ->route('operator.standar-parameter-produk.detail', $request->product_id)
                ->with('success', 'Import selesai, data standar parameter tersimpan.');
        } catch (\Throwable $e) {
            return back()
                ->withInput()
                ->with('error', 'Gagal mengimpor data: ' . $e->getMessage());
        }
    }

    public function detail($productId)
    {
        $product = Product::findOrFail($productId);

        $standarParameterProduk = StandarParameterProduk::where('product_id', $product->id)->first();

        abort_if(!$standarParameterProduk, 404);

        return view(
            'pages.operator.standar-parameter-produk.detail',
            compact('product', 'standarParameterProduk')
        );
    }

    public function edit($id)
    {
        $standarParameterProduk = StandarParameterProduk::findOrFail($id);

        $products = Product::where(function ($q) use ($standarParameterProduk) {
            $q->whereDoesntHave('standarParameterProduks')
                ->orWhere('id', $standarParameterProduk->product_id);
        })->orderBy('name')->get();

        return view(
            'pages.operator.standar-parameter-produk.edit',
            compact('standarParameterProduk', 'products')
        );
    }

    public function update(Request $request, $id)
    {
        $standarParameterProduk = StandarParameterProduk::findOrFail($id);

        $request->validate([
            'product_id' => [
                'required',
                'exists:products,id',
                'unique:standar_parameter_produks,product_id,' . $standarParameterProduk->id,
            ],
            'diameter' => ['nullable'],
            'panjang' => ['nullable'],
            'berat_per_pcs' => ['nullable', 'numeric', 'min:0'],
            'berat_kulit' => ['nullable', 'numeric', 'min:0'],
            'berat_adonan' => ['nullable', 'numeric', 'min:0'],
        ]);

        $standarParameterProduk->update($request->only([
            'product_id',
            'diameter',
            'panjang',
            'berat_per_pcs',
            'berat_kulit',
            'berat_adonan',
        ]));

        return redirect()
            ->route('operator.standar-parameter-produk.detail', $standarParameterProduk->product_id)
            ->with('success', 'Standar parameter produk berhasil diperbarui.');
    }

    public function destroy($id)
    {
        try {
            $standarParameterProduk = StandarParameterProduk::findOrFail($id);
            $standarParameterProduk->delete();

            return redirect()
                ->route('operator.standar-parameter-produk.index')
                ->with('success', 'Standar parameter produk berhasil dihapus.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menghapus standar parameter produk: ' . $e->getMessage());
        }
    }

    public function managerIndex(Request $request)
    {
        $query = Product::query()->withCount('standarParameterProduks');

        if ($request->filled('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }

        $products = $query
            ->whereHas('standarParameterProduks')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('pages.manager.standar-parameter-produk.index', compact('products'));
    }

    public function managerDetail($productId)
    {
        $product = Product::findOrFail($productId);

        $standarParameterProduk = StandarParameterProduk::where('product_id', $product->id)->first();

        abort_if(!$standarParameterProduk, 404);

        return view(
            'pages.manager.standar-parameter-produk.detail',
            compact('product', 'standarParameterProduk')
        );
    }
}