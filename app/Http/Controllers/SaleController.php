<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Services\SaleService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(): View
    {
        return view('sales.index', ['sales' => Sale::with(['customer', 'payments'])->latest('id')->paginate(20)]);
    }

    public function create(): View
    {
        return view('sales.form', [
            'products' => Product::with(['brand', 'baleStocks'])->orderBy('name')->get(),
            'customers' => Customer::orderBy('name')->get(),
            'uuid' => old('client_uuid', (string) Str::uuid()),
        ]);
    }

    public function store(Request $request, SaleService $sales): RedirectResponse
    {
        $request->merge(['lines' => array_values(array_filter((array) $request->input('lines'), fn ($l): bool => filled($l['product_id'] ?? null)))]);
        $tenantId = $request->user()->tenant_id;

        $data = $request->validate([
            'client_uuid' => ['required', 'uuid'],
            'customer_id' => ['nullable', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)],
            'customer_name' => ['nullable', 'string', 'max:150'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'pay_full' => ['nullable', 'boolean'],
            'amount' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:100'],
            'lines' => ['required', 'array', 'min:1', 'max:20'],
            'lines.*.product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'lines.*.packaging' => ['required', 'in:bale,piece,half_piece'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'lines.*.pieces_per_bale' => ['nullable', 'integer', 'min:1'],
        ]);

        $lines = array_map(fn (array $l): array => [
            'product_id' => (int) $l['product_id'], 'packaging' => $l['packaging'], 'quantity' => (int) $l['quantity'],
            'pieces_per_bale' => isset($l['pieces_per_bale']) ? (int) $l['pieces_per_bale'] : null,
        ], $data['lines']);

        $sale = $sales->sell($request->user(), [
            'client_uuid' => $data['client_uuid'],
            'customer_id' => isset($data['customer_id']) ? (int) $data['customer_id'] : null,
            'customer_name' => $data['customer_name'] ?? null,
            'customer_phone' => $data['customer_phone'] ?? null,
            'pay_full' => (bool) ($data['pay_full'] ?? false),
            'amount' => (int) ($data['amount'] ?? 0),
            'method' => $data['method'],
            'reference' => $data['reference'] ?? null,
        ], $lines);

        return redirect()->route('ventes.show', $sale)->with('success', 'Vente enregistrée.');
    }

    public function show(Sale $sale): View
    {
        $sale->load(['customer', 'lines.product', 'payments']);

        return view('sales.show', ['sale' => $sale, 'whatsapp' => $this->whatsappUrl($sale)]);
    }

    public function cancel(Request $request, Sale $sale, SaleService $sales): RedirectResponse
    {
        $sales->cancel($request->user(), $sale);

        return back()->with('success', 'Vente annulée et stock remis.');
    }

    public function ticket(Sale $sale): Response
    {
        $sale->load(['customer', 'lines.product', 'payments']);
        // 80 mm de large ; hauteur ajustée au contenu.
        $height = 300 + 34 * $sale->lines->count() + 26 * $sale->payments->count();

        return Pdf::loadView('documents.ticket', compact('sale'))->setPaper([0, 0, 226.77, $height])->download("ticket-{$sale->number}.pdf");
    }

    public function delivery(Request $request, Sale $sale): Response
    {
        $sale->load(['customer', 'lines.product', 'payments']);
        $format = $request->query('format') === 'a4' ? 'a4' : 'a5';

        return Pdf::loadView('documents.delivery', compact('sale'))->setPaper($format)->download("bon-livraison-{$sale->number}.pdf");
    }

    private function whatsappUrl(Sale $sale): string
    {
        $phone = preg_replace('/\D/', '', (string) $sale->customer?->phone);
        // Numéro ivoirien à 10 chiffres : ajout de l’indicatif.
        $phone = strlen($phone) === 10 && $phone[0] === '0' ? '225'.$phone : $phone;
        $money = fn (int $v): string => number_format($v, 0, ',', ' ').' F';
        $text = "{$sale->tenant()->value('name')} - {$sale->number}\nTotal : {$money($sale->total_xof)}\nRéglé : {$money($sale->paid())}\nReste : {$money($sale->balance())}";

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($text);
    }
}
