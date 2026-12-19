{{--
    Registration card (D-035, D-247, D-248): the top half of an A4 sheet, black on white so any printer copes, then a
    dashed cut line. Simple tables only, so mPDF, Gotenberg and the browser engine (pdfmake) draw it alike. The QR
    code is inline SVG and carries only the check-page URL; no NIK, NISN, KK or income ever appears here.
--}}
@extends('pdf::layouts.document')

@section('content')
<div class="card" style="height: 128mm; border: 1px solid #000; padding: 4mm;">
    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            @if ($logo)
                <td style="width: 18mm; vertical-align: middle;"><img src="{{ $logo }}" alt="" style="width: 16mm; height: 16mm;"></td>
            @endif
            <td style="vertical-align: middle;">
                <div class="bold" style="font-size: 13pt;">{{ $school }}</div>
                <div style="font-size: 11pt;">{{ __('Kartu.pdf.heading', ['year' => $year], 'id') }}</div>
            </td>
        </tr>
    </table>

    <hr style="border: 0; border-top: 1px solid #000; margin: 3mm 0;">

    <table style="width: 100%; border-collapse: collapse;">
        <tr>
            <td style="width: 34mm; vertical-align: top;">
                @if ($photo)
                    <img src="{{ $photo }}" alt="" style="width: 30mm; height: 40mm;">
                @else
                    <div style="width: 30mm; height: 40mm; border: 1px dashed #000; text-align: center; font-size: 8pt;">
                        <br><br><br><br>{{ __('Kartu.pdf.photo', [], 'id') }}
                    </div>
                @endif
            </td>
            <td style="vertical-align: top;">
                <table class="fields" style="width: 100%; border-collapse: collapse; font-size: 10pt;">
                    <tr><td style="width: 34mm; padding: 1mm 0;">{{ __('Kartu.pdf.number', [], 'id') }}</td><td class="bold" style="font-size: 14pt;">{{ $number }}</td></tr>
                    <tr><td style="padding: 1mm 0;">{{ __('Kartu.pdf.name', [], 'id') }}</td><td class="bold">{{ $name }}</td></tr>
                    @if ($birth !== '')
                        <tr><td style="padding: 1mm 0;">{{ __('Kartu.pdf.birth', [], 'id') }}</td><td>{{ $birth }}</td></tr>
                    @endif
                    <tr><td style="padding: 1mm 0;">{{ __('Kartu.pdf.classType', [], 'id') }}</td><td>{{ $classType }}</td></tr>
                    <tr><td style="padding: 1mm 0;">{{ __('Kartu.pdf.wave', [], 'id') }}</td><td>{{ $wave }}</td></tr>
                </table>
            </td>
            <td style="width: 36mm; vertical-align: top; text-align: center;">
                <div class="qr" style="width: 32mm; height: 32mm;">{!! $qr !!}</div>
                <div style="font-size: 7pt;">{{ __('Kartu.pdf.scan', [], 'id') }}</div>
            </td>
        </tr>
    </table>

    @if ($note !== '')
        <div style="margin-top: 3mm; padding: 2mm; border: 1px solid #000; font-size: 9pt;">{{ $note }}</div>
    @endif
</div>

<div class="cut" style="margin-top: 4mm; border-top: 1px dashed #000; text-align: center; font-size: 8pt;">
    &#9986; {{ __('Kartu.pdf.cut', [], 'id') }}
</div>
@endsection
