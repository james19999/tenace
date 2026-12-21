@extends('layouts.admin')

@section('content')
<main class="commercial-courier-page">
    <header class="commercial-courier-heading">
        <div>
            <span class="commercial-courier-kicker">RESPONSABLE COMMERCIAL</span>
            <h1>Enregistrer un livreur</h1>
            <p>Crée un accès livreur avec ses informations de contact et son mot de passe.</p>
        </div>
    </header>

    @if(session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    <section class="commercial-courier-card">
        <form method="POST" action="{{ route('commercial-manager.couriers.store') }}">
            @csrf

            <div class="commercial-courier-fields">
                <div class="form-group">
                    <label for="name">Nom complet</label>
                    <input id="name" name="name" type="text" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" autocomplete="name" required maxlength="255">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label for="phone">Téléphone</label>
                    <input id="phone" name="phone" type="tel" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" autocomplete="tel" required maxlength="32">
                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label for="email">Adresse e-mail de connexion</label>
                    <input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" autocomplete="email" required maxlength="255">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label for="adresse">Adresse <span>(facultatif)</span></label>
                    <input id="adresse" name="adresse" type="text" class="form-control @error('adresse') is-invalid @enderror" value="{{ old('adresse') }}" autocomplete="street-address" maxlength="255">
                    @error('adresse')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label for="password">Mot de passe temporaire</label>
                    <input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" required minlength="8">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <small>Au moins 8 caractères.</small>
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Confirmer le mot de passe</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" required minlength="8">
                </div>
            </div>

            <div class="commercial-courier-actions">
                <a class="btn btn-outline-secondary" href="{{ route('finance.dashboard') }}">Annuler</a>
                <button class="btn btn-primary" type="submit">Créer le compte livreur</button>
            </div>
        </form>
    </section>
</main>

<style>
.commercial-courier-page{max-width:1040px;margin:0 auto;padding:24px;color:var(--app-text,#273142)}
.commercial-courier-heading{margin-bottom:17px;padding:23px 25px;background:var(--app-surface,#fff);border:1px solid var(--app-border,#e2e7eb)}
.commercial-courier-kicker{font-size:11px;font-weight:850;letter-spacing:.1em;color:var(--app-primary,#811515)}
.commercial-courier-heading h1{margin:6px 0;font-size:clamp(25px,3vw,34px);font-weight:850}
.commercial-courier-heading p{margin:0;color:var(--app-muted,#778397)}
.commercial-courier-card{padding:24px;background:var(--app-surface,#fff);border:1px solid var(--app-border,#e2e7eb)}
.commercial-courier-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:17px 20px}
.commercial-courier-fields .form-group{min-width:0;margin:0}
.commercial-courier-fields label{margin-bottom:7px;font-weight:750}
.commercial-courier-fields label span,.commercial-courier-fields small{color:var(--app-muted,#778397);font-weight:500}
.commercial-courier-fields small{display:block;margin-top:5px}
.commercial-courier-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:23px;padding-top:18px;border-top:1px solid var(--app-border,#e2e7eb)}
@media(max-width:620px){.commercial-courier-page{padding:12px}.commercial-courier-heading,.commercial-courier-card{padding:17px}.commercial-courier-fields{grid-template-columns:1fr}.commercial-courier-actions{flex-direction:column-reverse}.commercial-courier-actions .btn{width:100%}}
</style>
@endsection
