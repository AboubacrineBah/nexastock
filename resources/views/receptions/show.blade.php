@extends('layouts.app')
@section('title', $reception->number)
@section('content')
<div class="page-head"><h1 class="page-title">{{ $reception->number }}</h1><a class="btn btn-soft" href="{{ route('receptions.index') }}">Retour</a></div>
<p>{{ $reception->supplier->name }} · {{ $reception->received_on->format('d/m/Y') }}</p><p>Dû au fournisseur : {{ number_format($reception->goods_total_xof, 0, ',', ' ') }} F · Frais d’approche : {{ number_format($reception->fees(), 0, ',', ' ') }} F</p>
<section class="panel"><div class="table-responsive"><table class="table"><thead><tr><th scope="col">Article</th><th scope="col">Balles</th><th scope="col">Pièces / balle</th><th scope="col">Prix / balle</th><th scope="col">Frais répartis</th><th scope="col">Coût de revient / balle</th></tr></thead><tbody>
@foreach($reception->lines as $line)<tr><td>{{ $line->product->name }}</td><td>{{ $line->bales }}</td><td>{{ $line->pieces_per_bale }}</td><td>{{ number_format($line->bale_price_xof, 0, ',', ' ') }} F</td><td>{{ number_format($line->allocated_fees_xof, 0, ',', ' ') }} F</td><td>{{ number_format($line->bale_price_xof + $line->allocated_fees_xof / $line->bales, 0, ',', ' ') }} F</td></tr>@endforeach
</tbody></table></div></section>
@endsection
