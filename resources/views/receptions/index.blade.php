@extends('layouts.app')
@section('title', 'Réceptions')
@section('content')
<div class="page-head"><h1 class="page-title">Réceptions</h1><a class="btn btn-brand" href="{{ route('receptions.create') }}">Nouvelle réception</a></div><section class="panel"><div class="table-responsive"><table class="table"><thead><tr><th scope="col">Numéro</th><th scope="col">Date</th><th scope="col">Fournisseur</th><th scope="col">Marchandises</th><th scope="col">Frais d’approche</th></tr></thead><tbody>
@forelse($receptions as $reception)<tr><td><a href="{{ route('receptions.show', $reception) }}">{{ $reception->number }}</a></td><td>{{ $reception->received_on->format('d/m/Y') }}</td><td>{{ $reception->supplier->name }}</td><td>{{ number_format($reception->goods_total_xof, 0, ',', ' ') }} F</td><td>{{ number_format($reception->fees(), 0, ',', ' ') }} F</td></tr>@empty<tr><td colspan="5">Aucune réception.</td></tr>@endforelse
</tbody></table></div></section>
{{ $receptions->links() }}
@endsection
