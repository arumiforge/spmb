{{--
    Registration card (D-035, D-247, D-248): the top half of an A4 sheet, black on white so any printer copes, then a
    cut line. Simple tables in the base.css subset only (column widths in %, since html-to-pdfmake cannot read mm on cells), so mPDF, Gotenberg and the browser engine (pdfmake) draw it alike. The QR
    code is inline SVG and carries only the check-page URL; no NIK, NISN, KK or income ever appears here.
--}}
@extends('pdf::layouts.document')

@section('content')
<table class="box">
    <tr>
        <td>
            <table>
                <tr>
                    @if ($logo)
                        <td style="width: 10%;"><img src="{{ $logo }}" alt="" width="60" height="60"></td>
                    @endif
                    <td>
                        <div class="bold" style="font-size: 13pt;">{{ $school }}</div>
                        <div style="font-size: 11pt;">{{ __('Kartu.pdf.heading', ['year' => $year], 'id') }}</div>
                    </td>
                </tr>
            </table>

            <table>
                <tr>
                    <td style="width: 20%;">
                        @if ($photo)
                            <img src="{{ $photo }}" alt="" width="113" height="151">
                        @else
                            <table><tr><td class="box small" style="text-align: center;"><br><br><br>{{ __('Kartu.pdf.photo', [], 'id') }}<br><br><br><br></td></tr></table>
                        @endif
                    </td>
                    <td>
                        <table class="fields">
                            <tr><td class="label">{{ __('Kartu.pdf.number', [], 'id') }}</td><td class="bold" style="font-size: 14pt;">{{ $number }}</td></tr>
                            <tr><td>{{ __('Kartu.pdf.name', [], 'id') }}</td><td class="bold">{{ $name }}</td></tr>
                            @if ($birth !== '')
                                <tr><td>{{ __('Kartu.pdf.birth', [], 'id') }}</td><td>{{ $birth }}</td></tr>
                            @endif
                            <tr><td>{{ __('Kartu.pdf.classType', [], 'id') }}</td><td>{{ $classType }}</td></tr>
                            <tr><td>{{ __('Kartu.pdf.wave', [], 'id') }}</td><td>{{ $wave }}</td></tr>
                            @if ($schedule !== null)
                                <tr><td>{{ __('Kartu.pdf.schedule', [], 'id') }}</td><td>{{ $schedule }}</td></tr>
                            @endif
                        </table>
                    </td>
                    <td style="width: 22%; text-align: center;">
                        <div class="qr">{!! $qr !!}</div>
                        <div class="small">{{ __('Kartu.pdf.scan', [], 'id') }}</div>
                    </td>
                </tr>
            </table>

            @if ($note !== '')
                <div class="box small">{{ $note }}</div>
            @endif
        </td>
    </tr>
</table>

<p class="small" style="text-align: center;">- - - - - - - - - - - - - - - - - - - - {{ __('Kartu.pdf.cut', [], 'id') }} - - - - - - - - - - - - - - - - - - - -</p>
@endsection
