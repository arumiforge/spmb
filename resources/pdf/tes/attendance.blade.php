{{-- Attendance sheet of one test session (D-153). Pages are cut in SheetPages: each has its own table header and page
     number, so every engine prints them alike. Every value comes from the data; nothing is per school. --}}
@extends('pdf::layouts.document')

@section('content')
@php($t = static fn (string $key, array $values = []): string => (string) trans('TesDaftarHadir.'.$key, $values, 'id'))
@foreach ($pages as $index => $rows)
@if ($index === 0)
<p class="bold center">{{ $school['name'] }}</p>
@if ($school['address'] !== '')<p class="small muted center">{{ $school['address'] }}</p>@endif
@if ($school['contact'] !== '')<p class="small muted center">{{ $school['contact'] }}</p>@endif
<h2 class="center">{{ $t('heading') }}</h2>
<p class="center">{{ $year }}</p>

<table>
    @foreach (array_chunk($facts, 2) as $pair)
    <tr>
        @foreach ($pair as $fact)
        <td style="width: 15%">{{ $fact['label'] }}</td><td class="bold" style="width: 35%">{{ $fact['value'] }}</td>
        @endforeach
        @if (count($pair) === 1)
        <td style="width: 15%">&nbsp;</td><td style="width: 35%">&nbsp;</td>
        @endif
    </tr>
    @endforeach
</table>
@else
<p class="bold">{{ $t('continued') }}</p>
<p class="small">{{ implode(' · ', array_column($facts, 'value')) }}</p>
@endif

@if ($rows === [])
<p class="mt mb center">{{ $t('empty') }}</p>
@else
<table class="grid small" style="width: 99.6%">
    <tr>
        <th class="center" style="width: 8%">{{ $t('columns.seat') }}</th>
        <th style="width: 17%">{{ $t('columns.number') }}</th>
        <th style="width: 28%">{{ $t('columns.name') }}</th>
        <th class="center" style="width: 6%">{{ $t('columns.gender') }}</th>
        <th style="width: 13%">{{ $t('columns.classType') }}</th>
        <th style="width: 17%">{{ $t('columns.signature') }}</th>
        <th style="width: 11%">{{ $t('columns.note') }}</th>
    </tr>
    @foreach ($rows as $row)
    <tr>
        <td class="center">{{ $row['seat'] ?? '–' }}</td>
        <td>{{ $row['number'] }}</td>
        <td>{{ $row['name'] }}</td>
        <td class="center">{{ $row['gender'] }}</td>
        <td>{{ $row['classType'] }}</td>
        <td class="{{ $row['position'] % 2 === 0 ? 'center' : '' }}">{{ $row['seat'] ?? '–' }}.<br>&nbsp;</td>
        <td>{{ $row['note'] }}</td>
    </tr>
    @endforeach
</table>
@endif

@if ($loop->last)
<table>
    <tr>
        <td style="width: 60%">
            <p>{{ $t('total', $total) }}</p>
            <p>{{ $t('count') }}</p>
            <p class="small muted">{{ $t('printed', ['date' => $printedOn]) }}</p>
        </td>
        <td class="center" style="width: 40%">
            <p>{{ $t('place') }}</p>
            <p>{{ $t('supervisor') }}</p>
            <p>&nbsp;</p>
            <p>&nbsp;</p>
            <p>&nbsp;</p>
            <p>{{ $t('name') }}</p>
        </td>
    </tr>
</table>
@endif
<p class="small muted right">{{ $t('page', ['page' => $index + 1, 'pages' => count($pages)]) }}</p>
@if (! $loop->last)<div class="page-break"></div>@endif
@endforeach
@endsection
