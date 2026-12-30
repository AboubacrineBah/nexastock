<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::with(['brand', 'baleStocks'])
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($q) => $q->where('name', 'like', '%'.$request->q.'%')->orWhere('sku', 'like', '%'.$request->q.'%')))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('products.index', compact('products'));
    }

    public function create(): View
    {
        $product = new Product(['price_bale_xof' => 200000, 'price_piece_xof' => 4500, 'price_half_piece_xof' => 2500, 'min_pieces' => 0]);

        return view('products.form', ['product' => $product, 'brands' => Brand::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $product = Product::create($this->validated($request));

        return redirect()->route('articles.show', $product)->with('success', 'Article ajouté au catalogue.');
    }

    public function show(Product $article): View
    {
        return view('products.show', [
            'product' => $article->load(['brand', 'baleStocks']),
            'movements' => $article->movements()->with('user')->latest('id')->limit(30)->get(),
        ]);
    }

    public function edit(Product $article): View
    {
        return view('products.form', ['product' => $article, 'brands' => Brand::orderBy('name')->get()]);
    }

    public function update(Request $request, Product $article): RedirectResponse
    {
        $article->update($this->validated($request, $article));

        return redirect()->route('articles.show', $article)->with('success', 'Article mis à jour.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Product $product = null): array
    {
        $tenantId = $request->user()->tenant_id;
        $price = ['required', 'integer', 'min:0', 'max:100000000'];

        return $request->validate([
            'brand_id' => ['required', Rule::exists('brands', 'id')->where('tenant_id', $tenantId)],
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['required', 'string', 'max:60', Rule::unique('products')->where('tenant_id', $tenantId)->ignore($product)],
            'min_pieces' => ['required', 'integer', 'min:0'],
            'price_bale_xof' => $price,
            'price_piece_xof' => $price,
            'price_half_piece_xof' => $price,
        ]);
    }
}
