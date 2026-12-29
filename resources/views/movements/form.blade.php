@extends('layouts.app')
@section('title', 'Nouveau mouvement')
@section('content')
    <div class="page-head">
        <div>
            <div class="eyebrow">GESTION DU STOCK</div>
            <h1 class="page-title">Enregistrer un mouvement</h1>
            <p class="subtitle">Le stock sera recalculé dès validation.</p>
        </div>
        <a class="btn btn-soft" href="{{ route('mouvements.index') }}">← Retour à l’historique</a>
    </div>
    <div class="form-shell">
        <form class="panel form-panel" method="post" action="{{ route('mouvements.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="type">Type de mouvement *</label>
                    <select class="form-select" id="type" name="type" required>
                        @can('receive-stock')
                            <option value="entrée" @selected(old('type') === 'entrée')>Entrée</option>
                        @endcan
                        @can('issue-stock')
                            <option value="sortie" @selected(old('type') === 'sortie')>Sortie</option>
                        @endcan
                        @can('adjust-stock')
                            <option value="ajustement" @selected(old('type') === 'ajustement')>Ajustement au stock compté</option>
                        @endcan
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="product_id">Article *</label>
                    <select class="form-select" id="product_id" name="product_id" required>
                        <option value="">Sélectionner un article</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>{{ $product->name }} ·
                                {{ $product->sku }} (stock : {{ $product->quantity }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="quantity">Quantité *</label>
                    <input class="form-control" type="number" min="0" id="quantity" name="quantity"
                        value="{{ old('quantity', 0) }}" required>
                    <div class="form-text">Pour un ajustement, saisissez le nouveau stock compté.</div>
                    @error('quantity')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="occurred_at">Date et heure *</label>
                    <input class="form-control" type="datetime-local" id="occurred_at" name="occurred_at"
                        value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="reference">Référence</label>
                    <input class="form-control" id="reference" name="reference" value="{{ old('reference') }}"
                        placeholder="Ex. facture ou bon de livraison">
                </div>
                <div class="col-12">
                    <label class="form-label" for="notes">Notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="3">{{ old('notes') }}</textarea>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-4">
                <a class="btn btn-light" href="{{ route('mouvements.index') }}">Annuler</a>
                <button class="btn btn-brand">Enregistrer le mouvement</button>
            </div>
        </form>
    </div>
@endsection
