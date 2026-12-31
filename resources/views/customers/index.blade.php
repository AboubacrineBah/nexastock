@extends('layouts.app')
@section('title', 'Clientes')
@section('content')
<div class="page-head"><h1 class="page-title">Clientes</h1></div><section class="panel"><div class="table-responsive"><table class="table"><thead><tr><th scope="col">Cliente</th><th scope="col">Téléphone</th><th scope="col">Doit</th></tr></thead><tbody>
@forelse($customers as $customer)<tr><td><a href="{{ route('clientes.show', $customer) }}">{{ $customer->name }}</a></td><td>{{ $customer->phone }}</td><td>{{ number_format($customer->sales->sum->balance(), 0, ',', ' ') }} F</td></tr>@empty<tr><td colspan="3">Aucune cliente.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
