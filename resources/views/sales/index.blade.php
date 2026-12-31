@extends('layouts.app')
@section('title', 'Ventes')
@section('content')
<div class="page-head"><h1 class="page-title">Ventes</h1><a class="btn btn-brand" href="{{ route('ventes.create') }}">Nouvelle vente</a></div><section class="panel"><div class="table-responsive"><table class="table"><thead><tr><th scope="col">Numéro</th><th scope="col">Date</th><th scope="col">Cliente</th><th scope="col">Total</th><th scope="col">Reste</th></tr></thead><tbody>
@forelse($sales as $sale)<tr><td><a href="{{ route('ventes.show', $sale) }}">{{ $sale->number }}</a>@if($sale->cancelled_at) <span class="badge text-bg-secondary">Annulée</span>@endif</td><td>{{ $sale->created_at->format('d/m/Y H:i') }}</td><td>{{ $sale->customer?->name ?? 'Comptoir' }}</td><td>{{ number_format($sale->total_xof, 0, ',', ' ') }} F</td><td>{{ number_format($sale->balance(), 0, ',', ' ') }} F</td></tr>@empty<tr><td colspan="5">Aucune vente.</td></tr>@endforelse
</tbody></table></div></section>
{{ $sales->links() }}
@endsection
