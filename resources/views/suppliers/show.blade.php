@extends('layouts.app')
@section('title', $supplier->name)
@section('content')
<div class="page-head"><h1 class="page-title">{{ $supplier->name }}</h1>@can('manage-catalog')<a class="btn btn-brand" href="{{ route('fournisseurs.edit', $supplier) }}">Modifier</a>@endcan</div>
<p class="fs-5">Total dû : {{ number_format($supplier->receptions->sum->balance(), 0, ',', ' ') }} F</p>
<p>{{ $supplier->phone ?? 'Téléphone non renseigné' }} · {{ $supplier->address }}</p>
<section class="panel"><div class="table-responsive"><table class="table"><thead><tr><th scope="col">Réception</th><th scope="col">Date</th><th scope="col">Marchandises</th><th scope="col">Reste dû</th></tr></thead><tbody>
@forelse($supplier->receptions as $reception)<tr><td><a href="{{ route('receptions.show', $reception) }}">{{ $reception->number }}</a></td><td>{{ $reception->received_on->format('d/m/Y') }}</td><td>{{ number_format($reception->goods_total_xof, 0, ',', ' ') }} F</td><td>@if($reception->cancelled_at) Annulée @else {{ number_format($reception->balance(), 0, ',', ' ') }} F @endif</td></tr>@empty<tr><td colspan="4">Aucune réception.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
