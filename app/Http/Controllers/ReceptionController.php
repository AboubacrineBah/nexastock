<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Reception;
use App\Models\Supplier;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReceptionController extends Controller
{
    public function index(): View
    {
        return view('receptions.index', ['receptions' => Reception::with(['supplier', 'payments'])->latest('id')->paginate(15)]);
    }

    public function create(): View
    {
        return view('receptions.form', [
            'suppliers' => Supplier::orderBy('name')->get(),
            'products' => Product::with('brand')->orderBy('name')->get(),
            'uuid' => old('client_uuid', (string) Str::uuid()),
        ]);
    }

    public function store(Request $request, StockService $stock): RedirectResponse
    {
        // Les lignes laissées sans article sont ignorées.
        $request->merge(['lines' => array_values(array_filter((array) $request->input('lines'), fn ($l): bool => filled($l['product_id'] ?? null)))]);
        $tenantId = $request->user()->tenant_id;
        $fee = ['required', 'integer', 'min:0', 'max:100000000'];

        $data = $request->validate([
            'client_uuid' => ['required', 'uuid'],
            'supplier_id' => ['required', Rule::exists('suppliers', 'id')->where('tenant_id', $tenantId)],
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'transport_xof' => $fee,
            'truck_xof' => $fee,
            'handling_xof' => $fee,
            'lines' => ['required', 'array', 'min:1', 'max:20'],
            'lines.*.product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'lines.*.bales' => ['required', 'integer', 'min:1', 'max:1000'],
            'lines.*.pieces_per_bale' => ['required', 'integer', 'min:1', 'max:500'],
            'lines.*.bale_price_xof' => ['required', 'integer', 'min:0', 'max:100000000'],
        ]);

        $lines = array_map(fn (array $l): array => array_map('intval', $l), $data['lines']);
        unset($data['lines']);
        $reception = $stock->receive($request->user(), $data, $lines);

        return redirect()->route('receptions.show', $reception)->with('success', 'Réception enregistrée et stock mis à jour.');
    }

    public function show(Reception $reception): View
    {
        return view('receptions.show', ['reception' => $reception->load(['supplier', 'lines.product', 'payments'])]);
    }

    public function cancel(Request $request, Reception $reception, StockService $stock): RedirectResponse
    {
        $stock->cancelReception($request->user(), $reception->id);

        return back()->with('success', 'Réception annulée.');
    }
}
