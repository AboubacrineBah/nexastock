@extends('layouts.app')
@section('title', 'Tableau de bord')
@section('content')
<div class="page-head"><h1 class="page-title">Bonjour {{ auth()->user()->name }}</h1>@can('sell')<a class="btn btn-brand" href="{{ route('ventes.create') }}">Nouvelle vente</a>@else<a class="btn btn-brand" href="{{ route('mouvements.create') }}">Enregistrer un mouvement</a>@endcan</div>
<div class="row g-3 mb-3"><div class="col-6 col-xl-3"><div class="panel stat-card"><div class="label">Articles</div><div class="value">{{ $productCount }}</div></div></div>
<div class="col-6 col-xl-3"><div class="panel stat-card"><div class="label">Stocks faibles</div><div class="value">{{ $lowStock->count() }}</div></div></div>
@can('view-costs')<div class="col-12 col-xl-3"><div class="panel stat-card"><div class="label">Valeur du stock</div><div class="value">{{ number_format($stockValue, 0, ',', ' ') }} F</div></div></div>@endcan</div>
@if($lowStock->isNotEmpty())<section class="panel form-panel mb-3"><h2 class="h5">À réapprovisionner</h2><ul>@foreach($lowStock as $product)<li><a href="{{ route('articles.show', $product) }}">{{ $product->name }}</a> : {{ $product->stockLabel() }}</li>@endforeach</ul></section>@endif
@include('movements.table', ['showProduct' => true])
@endsection
