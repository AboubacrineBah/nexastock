@extends('layouts.app')
@section('title', $customer->name)
@section('content')
<div class="page-head"><h1 class="page-title">{{ $customer->name }}</h1></div><p class="fs-5">Reste à payer : {{ number_format($customer->sales->sum->balance(), 0, ',', ' ') }} F</p><section class="panel"><div class="table-responsive"><table class="table"><thead><tr><th scope="col">Vente</th><th scope="col">Date</th><th scope="col">Total</th><th scope="col">Reste</th></tr></thead><tbody>
@foreach($customer->sales->sortByDesc('id') as $sale)<tr><td><a href="{{ route('ventes.show', $sale) }}">{{ $sale->number }}</a>@if($sale->cancelled_at) (annulée)@endif</td><td>{{ $sale->created_at->format('d/m/Y') }}</td><td>{{ number_format($sale->total_xof, 0, ',', ' ') }} F</td><td>{{ number_format($sale->balance(), 0, ',', ' ') }} F</td></tr>@endforeach
</tbody></table></div></section>
@endsection
