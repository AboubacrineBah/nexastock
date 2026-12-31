<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $products = $this->products();

        return view('dashboard', [
            'productCount' => $products->count(),
            'lowStock' => $products->filter->isLowStock(),
            'stockValue' => (int) $products->sum('stock_value_xof'),
            'movements' => StockMovement::with(['product', 'user'])->latest('id')->limit(8)->get(),
        ]);
    }

    public function reports(): View
    {
        return view('reports', $this->report());
    }

    public function stockPdf(): Response
    {
        return Pdf::loadView('reports.stock-pdf', $this->report())
            ->setPaper('a4', 'landscape')
            ->download('etat-stock-'.now()->format('Y-m-d').'.pdf');
    }

    /** @return Collection<int, Product> */
    private function products(): Collection
    {
        return Product::with(['brand', 'baleStocks'])->orderBy('name')->get();
    }

    /** @return array{products: Collection<int, Product>, stockValue: int} */
    private function report(): array
    {
        $products = $this->products();

        return ['products' => $products, 'stockValue' => (int) $products->sum('stock_value_xof')];
    }
}
