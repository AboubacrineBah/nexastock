<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    private const ABILITIES = ['sortie' => 'issue-stock', 'ajustement' => 'adjust-stock', 'initial' => 'receive-stock'];

    public function index(): View
    {
        return view('movements.index', ['movements' => StockMovement::with(['product', 'user'])->latest('id')->paginate(20)]);
    }

    public function create(): View
    {
        return view('movements.form', ['products' => Product::with(['brand', 'baleStocks'])->orderBy('name')->get()]);
    }

    public function store(Request $request, StockService $stock): RedirectResponse
    {
        $type = (string) $request->input('type');
        abort_unless(isset(self::ABILITIES[$type]), 422);
        Gate::authorize(self::ABILITIES[$type]);

        $counted = ['required', 'integer', 'min:0', 'max:100000'];
        $loose = ['required', 'numeric', 'min:0', 'max:100000', 'multiple_of:0.5'];

        $data = $request->validate([
            'product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $request->user()->tenant_id)],
            'notes' => ['nullable', 'string', 'max:255'],
        ] + match ($type) {
            'sortie' => ['packaging' => ['required', 'in:bale,piece,half_piece'], 'quantity' => ['required', 'integer', 'min:1', 'max:100000'], 'pieces_per_bale' => ['nullable', 'integer', 'min:1']],
            'ajustement' => ['pieces_per_bale' => ['required', 'integer', 'min:1', 'max:500'], 'bales' => $counted, 'loose_pieces' => $loose],
            'initial' => ['pieces_per_bale' => ['required', 'integer', 'min:1', 'max:500'], 'bales' => $counted, 'loose_pieces' => $loose, 'stock_value' => ['required', 'integer', 'min:0', 'max:1000000000']],
        });

        $user = $request->user();
        $id = (int) $data['product_id'];
        $ppb = isset($data['pieces_per_bale']) ? (int) $data['pieces_per_bale'] : null;
        $half = (int) round(2 * (float) ($data['loose_pieces'] ?? 0));

        match ($type) {
            'sortie' => $stock->issue($user, $id, $data['packaging'], (int) $data['quantity'], $ppb, $data['notes'] ?? null),
            'ajustement' => $stock->adjust($user, $id, $ppb, (int) $data['bales'], $half, $data['notes'] ?? null),
            'initial' => $stock->initial($user, $id, $ppb, (int) $data['bales'], $half, (int) $data['stock_value']),
        };

        return redirect()->route('mouvements.index')->with('success', 'Mouvement enregistré et stock mis à jour.');
    }
}
