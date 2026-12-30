@extends('layouts.app')
@section('title', $product->name)
@section('content')
<div class="page-head"><h1 class="page-title">{{ $product->name }}</h1>@can('manage-catalog')<a class="btn btn-brand" href="{{ route('articles.edit', $product) }}">Modifier</a>@endcan</div>
<p>{{ $product->brand->name }} · {{ $product->sku }}</p><p class="fs-5">{{ $product->stockLabel() }}</p>
<p>Balle {{ number_format($product->price_bale_xof, 0, ',', ' ') }} F · Pièce {{ number_format($product->price_piece_xof, 0, ',', ' ') }} F · Demi-pièce {{ number_format($product->price_half_piece_xof, 0, ',', ' ') }} F</p>
@can('view-costs')<p>Valeur au coût : {{ number_format($product->stock_value_xof, 0, ',', ' ') }} F</p>@endcan
@include('movements.table', ['showProduct' => false])
@endsection
