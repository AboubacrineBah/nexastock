<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::with(['category', 'supplier'])->when($request->filled('q'), fn ($query) => $query->where(fn ($q) => $q->where('name', 'like', '%'.$request->q.'%')->orWhere('sku', 'like', '%'.$request->q.'%')))->latest()->paginate(12)->withQueryString();

        return view('products.index', compact('products'));
    }

    public function create(): View
    {
        return view('products.form', ['product' => new Product, 'categories' => Category::orderBy('name')->get(), 'suppliers' => Supplier::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data, $request): void {
            $product = Product::create($data);
            if ($product->quantity > 0) {
                $product->movements()->create(['user_id' => $request->user()->id, 'type' => 'entrée', 'quantity' => $product->quantity, 'reference' => 'Stock initial', 'occurred_at' => now()]);
            }
        });

        return redirect()->route('articles.index')->with('success', 'Article ajouté au catalogue.');
    }

    public function show(Product $article): View
    {
        return view('products.show', ['product' => $article->load(['category', 'supplier', 'movements.user'])]);
    }

    public function edit(Product $article): View
    {
        return view('products.form', ['product' => $article, 'categories' => Category::orderBy('name')->get(), 'suppliers' => Supplier::orderBy('name')->get()]);
    }

    public function update(Request $request, Product $article): RedirectResponse
    {
        $data = $this->validated($request, $article);
        unset($data['quantity']);
        $article->update($data);

        return redirect()->route('articles.show', $article)->with('success', 'Article mis à jour.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $tenantId = $request->user()->tenant_id;

        return $request->validate([
            'name' => ['required', 'string', 'max:255'], 'sku' => ['required', 'string', 'max:255', Rule::unique('products', 'sku')->where('tenant_id', $tenantId)->ignore($product)],
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('tenant_id', $tenantId)], 'supplier_id' => ['nullable', Rule::exists('suppliers', 'id')->where('tenant_id', $tenantId)],
            'quantity' => [$product ? 'sometimes' : 'required', 'integer', 'min:0'], 'minimum_stock' => ['required', 'integer', 'min:0'],
            'unit_cost' => ['required', 'numeric', 'min:0'], 'unit_price' => ['required', 'numeric', 'min:0'],
            'unit' => ['required', 'string', 'max:30'], 'description' => ['nullable', 'string'],
        ]);
    }
}
