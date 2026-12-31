@extends('layouts.app')
@section('title', 'Rapports')
@section('content')
<div class="page-head"><h1 class="page-title">Rapports</h1><a class="btn btn-brand" href="{{ route('rapports.stock.pdf') }}">Télécharger le PDF</a></div><p>Valeur totale au coût : {{ number_format($stockValue, 0, ',', ' ') }} F</p><section class="panel"><div class="table-responsive"><table class="table"><thead><tr><th scope="col">Marque</th><th scope="col">Article</th><th scope="col">Référence</th><th scope="col">Stock</th><th scope="col">Valeur</th></tr></thead><tbody>
@forelse($products as $product)<tr><td>{{ $product->brand->name }}</td><td>{{ $product->name }}</td><td>{{ $product->sku }}</td><td>{{ $product->stockLabel() }}</td><td>{{ number_format($product->stock_value_xof, 0, ',', ' ') }} F</td></tr>@empty<tr><td colspan="5">Aucun article.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
