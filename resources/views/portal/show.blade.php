<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Levaro — Votre devis</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@700;800&family=Inter:wght@400;500&display=swap"
        rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #F5F0E6;
            color: #1B1E1D;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
        }

        .card {
            background: white;
            border-radius: 18px;
            padding: 36px;
            max-width: 560px;
            width: 100%;
        }

        h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 20px;
            margin: 0 0 6px;
        }

        .amount {
            font-family: 'Poppins', sans-serif;
            font-size: 32px;
            font-weight: 700;
            margin: 20px 0;
            color: #0F5257;
        }

        .label {
            font-size: 13px;
            color: #8A8D8B;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .actions {
            display: flex;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 28px;
        }

        button {
            flex: 1;
            padding: 14px;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 500;
            cursor: pointer;
            border: none;
        }

        .btn-accept {
            background: #0F5257;
            color: white;
        }

        .btn-decline {
            background: white;
            color: #1B1E1D;
            border: 1px solid #D3D1C7;
        }

        #decline-form {
            display: none;
            margin-top: 16px;
        }

        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #D3D1C7;
            border-radius: 10px;
            font-family: inherit;
            min-height: 80px;
            margin-bottom: 12px;
        }
    </style>
</head>

<body>
    <div class="card">
        <p class="label">{{ \App\Support\QuoteTypes::label($quote?->type, $quote?->custom_type) }} ·
            {{ $invitation->project->name }}</p>
        <h1>{{ $invitation->project->user->name }} vous a envoyé un devis</h1>
        <div style="margin:10px 0 4px;">
            @include('partials.issuer', ['user' => $invitation->project->user])
        </div>
        @php $quote->loadMissing('items'); @endphp
        @if ($quote->items->isNotEmpty())
            <div style="margin-top:20px;">
                @include('partials.quote-lines', [
                    'quote' => $quote,
                    'colors' => \App\Support\InvoiceColors::shades($invitation->project->color),
                    'fallbackLabel' => $invitation->project->name,
                ])
            </div>
            <p class="label" style="margin-top:20px;">Total à payer</p>
        @endif
        <p class="amount">{{ number_format($quote->amount, 0, ',', ' ') }} {{ $quote->currency }}</p>

        @include('partials.quote-conditions', ['quote' => $quote, 'user' => $invitation->project->user])

        @if ($quote->status === 'pending')
            <div class="actions">
                <form method="POST" action="{{ $acceptUrl }}" style="flex:1;">
                    @csrf
                    <label for="accepted_by_name" class="label" style="display:block; margin-bottom:6px;">Bon pour
                        accord</label>
                    <input type="text" id="accepted_by_name" name="accepted_by_name" required minlength="2"
                        maxlength="120" value="{{ old('accepted_by_name') }}" placeholder="Tapez votre nom complet"
                        style="width:100%; padding:12px; border:1px solid #D3D1C7; border-radius:10px; font-family:inherit; margin-bottom:6px; box-sizing:border-box;">
                    <p style="font-size:12px; color:#8A8D8B; margin:0 0 10px;">En acceptant, vous confirmez votre accord
                        sur ce devis.
                        Votre nom et la date sont enregistrés.</p>
                    @if (!empty($quote->payment_methods))
                        <p class="label" style="margin:0 0 6px;">Votre moyen de paiement</p>
                        <div style="margin-bottom:12px;">
                            @foreach ($quote->payment_methods as $method)
                                <label style="display:block; margin-bottom:6px; font-size:14px;">
                                    <input type="radio" name="payment_method" value="{{ $method }}" required
                                        @checked(old('payment_method') === $method)> {{ $method }}
                                </label>
                            @endforeach
                        </div>
                        @error('payment_method')
                            <p style="color:#B3261E; font-size:13px; margin:0 0 10px;">{{ $message }}</p>
                        @enderror
                    @endif
                    @error('accepted_by_name')
                        <p style="color:#B3261E; font-size:13px; margin:0 0 10px;">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="btn-accept" style="width:100%;">Accepter</button>
                </form>
                <button type="button" class="btn-decline"
                    onclick="document.getElementById('decline-form').style.display='block'">Décliner</button>
            </div>

            <form id="decline-form" method="POST" action="{{ $declineUrl }}">
                @csrf
                <textarea name="reason" placeholder="Pourquoi déclinez-vous ce devis ?" required></textarea>
                <button type="submit" class="btn-decline" style="width:100%;">Confirmer le refus</button>
            </form>
        @else
            <p style="color:#8A8D8B;">Ce devis a déjà été traité.</p>
        @endif
    </div>
</body>

</html>
