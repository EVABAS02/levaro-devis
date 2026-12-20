{{-- Identité de l'émetteur : raison sociale, forme juridique, adresse, contact, IFU, RCCM. Les champs vides sont omis.
     Variables : $user (l'émetteur), $style (style du paragraphe, facultatif) --}}
@php
    $name = $user->company_name ?: $user->name;
    $line = fn($value) => trim((string) $value) !== '';
    $style = $style ?? 'margin:2px 0 0; font-size:13px; color:#4A4D4B; line-height:1.5;';
@endphp
<p style="margin:0; font-size:14px; color:#1B1E1D; font-weight:bold;">
    {{ $name }}{{ $line($user->legal_form) ? ' (' . $user->legal_form . ')' : '' }}</p>
@if ($line($user->address))
    <p style="{{ $style }}">{{ $user->address }}</p>
@endif
@if ($line($user->phone))
    <p style="{{ $style }}">Tél : {{ $user->phone }}</p>
@endif
<p style="{{ $style }} word-break:break-all;">{{ $user->email }}</p>
@if ($line($user->tax_id))
    <p style="{{ $style }}">IFU : {{ $user->tax_id }}</p>
@endif
@if ($line($user->registration_number))
    <p style="{{ $style }}">RCCM : {{ $user->registration_number }}</p>
@endif
