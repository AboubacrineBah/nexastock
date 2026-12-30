@extends('layouts.app')
@section('title', 'Articles')
@section('content')
<div class="page-head"><h1 class="page-title">Articles</h1>@can('manage-catalog')<a class="btn btn-brand" href="{{ route('articles.create') }}">Nouvel article</a>@endcan</div>
<form class="d-flex gap-2 mb-3" method="get" role="search"><input class="form-control" name="q" value="{{ request('q') }}" aria-label="Nom ou référence" placeholder="Nom ou référence…"><button class="btn btn-soft">Chercher</button></form>
<section class="panel"><div class="table-responsive"><table class="table"><thead><tr><th scope="col">Article</th><th scope="col">Marque</th><th scope="col">Stock</th><th scope="col">Balle</th><th scope="col">Pièce</th><th scope="col">Demi-pièce</th></tr></thead><tbody>
@forelse($products as $product)<tr><td><a class="item-name" href="{{ route('articles.show', $product) }}">{{ $product->name }}</a><span class="item-sub">{{ $product->sku }}</span></td><td>{{ $product->brand->name }}</td><td>{{ $product->stockLabel() }}@if($product->isLowStock()) <span class="badge text-bg-warning">Stock faible</span>@endif</td><td>{{ number_format($product->price_bale_xof, 0, ',', ' ') }} F</td><td>{{ number_format($product->price_piece_xof, 0, ',', ' ') }} F</td><td>{{ number_format($product->price_half_piece_xof, 0, ',', ' ') }} F</td></tr>@empty<tr><td colspan="6">Aucun article.</td></tr>@endforelse
</tbody></table></div></section>
{{ $products->links() }}
@endsection
