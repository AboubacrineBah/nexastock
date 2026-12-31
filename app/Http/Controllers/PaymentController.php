<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\CustomerPayment;
use App\Models\Reception;
use App\Models\Sale;
use App\Models\SupplierPayment;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function sale(Request $request, Sale $sale, SaleService $sales): RedirectResponse
    {
        $sales->pay($request->user(), $sale, $this->validated($request));

        return back()->with('success', 'Paiement enregistré.');
    }

    public function reception(Request $request, Reception $reception, SaleService $sales): RedirectResponse
    {
        $sales->pay($request->user(), $reception, $this->validated($request));

        return back()->with('success', 'Règlement enregistré.');
    }

    /** Annulation tracée : un paiement n’est jamais supprimé. */
    public function void(Request $request, string $kind, int $id): RedirectResponse
    {
        $model = $kind === 'client' ? CustomerPayment::class : SupplierPayment::class;
        $model::whereNull('voided_at')->findOrFail($id)->update(['voided_at' => now(), 'voided_by' => $request->user()->id]);

        return back()->with('success', 'Paiement annulé.');
    }

    /** @return array{client_uuid:string, amount_xof:int, method:string, reference:?string} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'client_uuid' => ['required', 'uuid'],
            'amount_xof' => ['required', 'integer', 'min:1'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        return ['client_uuid' => $data['client_uuid'], 'amount_xof' => (int) $data['amount_xof'], 'method' => $data['method'], 'reference' => $data['reference'] ?? null];
    }
}
