@extends('layouts.app')
@section('title', 'Marques')
@section('content')
<div class="page-head"><h1 class="page-title">Marques</h1></div>
<form class="panel form-panel d-flex gap-2 mb-3" method="post" action="{{ route('marques.store') }}">@csrf
<input class="form-control" name="name" aria-label="Nom de la marque" placeholder="Nouvelle marque" maxlength="100" required><button class="btn btn-brand">Ajouter</button></form>
<section class="panel"><div class="table-responsive"><table class="table"><thead><tr><th scope="col">Marque</th><th scope="col">Articles</th></tr></thead><tbody>
@forelse($brands as $brand)<tr><td>{{ $brand->name }}</td><td>{{ $brand->products_count }}</td></tr>@empty<tr><td colspan="2">Aucune marque.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
