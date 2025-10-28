<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = Product::with('category')->latest()->get();
            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('category', function ($row) {
                    return $row->category->name ?? '-';
                })
                ->addColumn('action', function ($row) {
                    $btn = '<a href="' . route('products.edit', $row->barcode) . '" class="btn btn-primary"><i class="fas fa-edit"></i></a> ';
                    $btn .= '<button data-id="' . $row->barcode . '" class="btn btn-danger delete-btn"><i class="fas fa-trash"></i></button>';
                    return $btn;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('products.index');
    }

    public function create()
    {
        $categories = Category::all();
        return view('products.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'barcode' => 'required|string|unique:products,barcode',
            'name' => 'required|string|max:100',
            'unit' => 'required|string|max:3',
            'category_id' => 'required|exists:categories,id',
            'stocks' => 'required|numeric',
            'purchase_price' => 'required|numeric',
            'sell_price' => 'required|numeric',
            'image' => 'nullable|image|max:2048'
        ]);

        $data = $request->all();

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        } else {
            unset($data['image']);
        }

        Product::create($data);

        return redirect()->route('products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function show($barcode)
    {
        $product = Product::where('barcode', $barcode)->firstOrFail();
        return view('products.show', compact('product'));
    }

    public function edit($barcode)
    {
        $product = Product::findOrFail($barcode);
        $categories = Category::all();
        return view('products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, $barcode)
    {
        $product = Product::findOrFail($barcode);

        $request->validate([
            'name' => 'required|string|max:100',
            'unit' => 'required|string|max:3',
            'category_id' => 'required|exists:categories,id',
            'stocks' => 'required|numeric',
            'purchase_price' => 'required|numeric',
            'sell_price' => 'required|numeric',
            'image' => 'nullable|image|max:2048'
        ]);

        $data = $request->all();

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $data['image'] = $request->file('image')->store('products', 'public');
        } else {
            unset($data['image']);
        }

        $product->update($data);

        return redirect()->route('products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy($barcode)
    {
        $product = Product::findOrFail($barcode);
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }
        $product->delete();

        return response()->json(['success' => true]);
    }

    public function deleteSelected(Request $request)
    {
        $barcodes = $request->ids;

        if ($barcodes) {
            Product::whereIn('barcode', $barcodes)->delete();
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false], 400);
    }

    public function restockPage(Request $request)
    {
        $barcodes = (array) $request->query('barcode');
        if (empty($barcodes)) {
            abort(404, 'No product selected');
        }

        $products = Product::whereIn('barcode', $barcodes)->get();

        if ($products->isEmpty()) {
            abort(404, 'Products not found');
        }

        return view('products.restock', compact('products'));
    }

    public function submitRestock(Request $request)
    {
        $barcodes = $request->barcode;
        $addStocks = $request->add_stock;

        foreach ($barcodes as $index => $barcode) {
            $product = Product::where('barcode', $barcode)->first();
            if ($product) {
                $product->stocks += (int) $addStocks[$index];
                $product->save();
            }
        }

        return redirect()->route('products.index')->with('success', 'Stok produk berhasil diperbarui!');
    }
}
