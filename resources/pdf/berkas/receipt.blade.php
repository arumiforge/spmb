{{-- Paper-document receipt of a registration (D-253). Every value comes from the data; nothing is per school. --}}
@extends('pdf::layouts.document')

@section('content')
<table>
    <tr>
        <td>
            <p class="bold">{{ $school['name'] }}</p>
            @if ($school['address'] !== '')<p class="small muted">{{ $school['address'] }}</p>@endif
            @if ($school['contact'] !== '')<p class="small muted">{{ $school['contact'] }}</p>@endif
        </td>
        <td class="right"><h1>{{ $documentTitle }}</h1></td>
    </tr>
</table>

<table class="fields">
    <tr><td class="label">{{ $labels['number'] }}</td><td class="bold">{{ $number }}</td></tr>
    <tr><td class="label">{{ $labels['name'] }}</td><td>{{ $studentName }}</td></tr>
    @if ($wave !== null)<tr><td class="label">{{ $labels['wave'] }}</td><td>{{ $wave }}</td></tr>@endif
</table>

@if ($rows === [])
<p class="mt">{{ $labels['none'] }}</p>
@else
<table class="grid">
    <tr><th>{{ $labels['document'] }}</th><th>{{ $labels['date'] }}</th><th>{{ $labels['by'] }}</th><th>{{ $labels['rowNote'] }}</th></tr>
    @foreach ($rows as $row)
    <tr><td>{{ $row['name'] }}</td><td>{{ $row['receivedOn'] }}</td><td>{{ $row['receivedBy'] }}</td><td>{{ $row['note'] }}</td></tr>
    @endforeach
</table>
@endif

@if ($note !== '')
<div class="box">
    <p>{{ $note }}</p>
</div>
@endif

<table class="mt">
    <tr>
        <td class="small muted">{{ str_replace('{date}', $printedOn, $labels['printed']) }}</td>
        <td class="right">
            <p>{{ $labels['signature'] }}</p>
            <p class="mt">&nbsp;</p>
            <p class="bold">{{ $printedBy }}</p>
        </td>
    </tr>
</table>
@endsection
