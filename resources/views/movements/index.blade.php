@extends('layouts.app')
@section('title', 'Mouvements')
@section('content')
<div class="page-head"><h1 class="page-title">Mouvements</h1><a class="btn btn-brand" href="{{ route('mouvements.create') }}">Nouveau mouvement</a></div>
@include('movements.table', ['showProduct' => true])
{{ $movements->links() }}
@endsection
