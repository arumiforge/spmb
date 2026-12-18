{{-- Issuer block of the billing PDFs (D-233): the platform's business identity (`platform.identity.*`). --}}
<table>
    <tr>
        <td>
            <p class="bold">{{ $issuer['name'] }}</p>
            @if ($issuer['address'] !== '')<p class="small muted">{{ $issuer['address'] }}</p>@endif
            @if ($issuer['email'] !== '' || $issuer['phone'] !== '')
            <p class="small muted">{{ implode(' · ', array_filter([$issuer['email'], $issuer['phone']])) }}</p>
            @endif
        </td>
        <td class="right"><h1>{{ $documentTitle }}</h1><p class="bold">{{ $number }}</p></td>
    </tr>
</table>
