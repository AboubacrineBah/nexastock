@extends('layouts.app')
@section('title', $sale->number)
@section('content')
<div class="page-head"><h1 class="page-title">{{ $sale->number }}</h1><a class="btn btn-soft" href="{{ route('ventes.index') }}">Retour</a></div>
<p>{{ $sale->customer?->name ?? 'Vente comptoir' }} · {{ $sale->created_at->format('d/m/Y H:i') }} @if($sale->cancelled_at)<span class="badge text-bg-secondary">Annulée</span>@endif</p>
<section class="panel"><div class="table-responsive"><table class="table"><thead><tr><th scope="col">Article</th><th scope="col">Quantité</th><th scope="col">Prix unitaire</th><th scope="col">Montant</th></tr></thead><tbody>
@foreach($sale->lines as $line)<tr><td>{{ $line->product->name }}</td><td>{{ $line->quantity }} {{ $line->label() }}</td><td>{{ number_format($line->unit_price_xof, 0, ',', ' ') }} F</td><td>{{ number_format($line->line_total_xof, 0, ',', ' ') }} F</td></tr>@endforeach
</tbody></table></div></section>
<p class="fs-4 mt-2">Total : {{ number_format($sale->total_xof, 0, ',', ' ') }} F</p>
@unless($sale->cancelled_at)<div class="d-flex flex-wrap gap-2">
<a class="btn btn-brand" href="{{ route('ventes.ticket', $sale) }}">Ticket 80 mm</a><a class="btn btn-soft" href="{{ route('ventes.bl', $sale) }}">Bon de livraison A5</a><a class="btn btn-soft" href="{{ route('ventes.bl', [$sale, 'format' => 'a4']) }}">Bon A4</a>
<button type="button" class="btn btn-soft" data-share="{{ route('ventes.ticket', $sale) }}" data-filename="{{ $sale->number }}.pdf" hidden>Partager le PDF</button>
<a class="btn btn-soft" href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">Résumé par WhatsApp</a></div>
@include('payments.panel', ['document' => $sale, 'kind' => 'client', 'action' => route('ventes.paiements', $sale)])
@can('cancel-operations')<form class="mt-3" method="post" action="{{ route('ventes.annuler', $sale) }}">@csrf<button class="btn btn-outline-danger">Annuler la vente</button></form>@endcan @endunless
@endsection
