@php /** @var \App\Models\Sale|\App\Models\Reception $document */ @endphp
<section class="panel form-panel mt-3"><h2 class="h5">Paiements</h2>
<p>Réglé : {{ number_format($document->paid(), 0, ',', ' ') }} F · <strong>Reste : {{ number_format($document->balance(), 0, ',', ' ') }} F</strong></p>
<ul>@foreach($document->payments as $payment)<li @class(['text-decoration-line-through' => $payment->voided_at])>{{ $payment->created_at->format('d/m/Y') }} · {{ number_format($payment->amount_xof, 0, ',', ' ') }} F · {{ $payment->method->label() }} {{ $payment->reference }}
@if($payment->voided_at) (annulé) @else @can('cancel-operations')<form class="d-inline" method="post" action="{{ route('paiements.annuler', [$kind, $payment->id]) }}">@csrf<button class="btn btn-sm btn-light">Annuler ce paiement</button></form>@endcan @endif</li>@endforeach</ul>
@if($document->balance() > 0)<form class="row g-2" method="post" action="{{ $action }}">@csrf<input type="hidden" name="client_uuid" value="{{ \Illuminate\Support\Str::uuid() }}">
<div class="col-md-3"><input class="form-control" type="number" name="amount_xof" min="1" max="{{ $document->balance() }}" aria-label="Montant en F" placeholder="Montant" required></div>
<div class="col-md-3"><select class="form-select" name="method" aria-label="Mode de paiement">@foreach(\App\Enums\PaymentMethod::cases() as $m)<option value="{{ $m->value }}" @selected(old('method') === $m->value)>{{ $m->label() }}</option>@endforeach</select></div>
<div class="col-md-4"><input class="form-control" name="reference" maxlength="100" aria-label="Référence de transaction" placeholder="Référence (facultatif)"></div>
<div class="col-md-2"><button class="btn btn-brand w-100">{{ $kind === 'client' ? 'Encaisser' : 'Régler' }}</button></div></form>@endif</section>
