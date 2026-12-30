<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(): View
    {
        return view('brands.index', ['brands' => Brand::withCount('products')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Brand::create($request->validate(['name' => ['required', 'string', 'max:100', Rule::unique('brands')->where('tenant_id', $request->user()->tenant_id)]]));

        return back()->with('success', 'Marque ajoutée.');
    }
}
