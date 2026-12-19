{{-- Subscription payment receipt (kuitansi), D-233. Every value comes from the data; nothing is per school. --}}
@extends('pdf::layouts.document')

@section('content')
@include('pdf::billing._issuer', ['documentTitle' => 'Kuitansi'])

<table class="fields">
    <tr><td class="label">Diterima dari</td><td class="bold">{{ $schoolName }}</td></tr>
    @if ($payerName !== '')<tr><td class="label">Dibayar oleh</td><td>{{ $payerName }}</td></tr>@endif
    <tr><td class="label">Nomor kuitansi</td><td>{{ $number }}</td></tr>
    @if ($invoiceNumber !== null)<tr><td class="label">Untuk tagihan</td><td>{{ $invoiceNumber }}</td></tr>@endif
    <tr><td class="label">Tanggal bayar</td><td>{{ $paidOn }}</td></tr>
    <tr><td class="label">Cara bayar</td><td>{{ $method }}</td></tr>
    @if ($confirmedOn !== null)<tr><td class="label">Diterima pada</td><td>{{ $confirmedOn }}</td></tr>@endif
</table>

<h2>Rincian</h2>
<table class="grid">
    <tr><th>Paket</th><th>Masa langganan</th><th class="right">Jumlah</th></tr>
    <tr><td>{{ $planName ?? '-' }}</td><td>{{ $periodRange ?? '-' }}</td><td class="right">{{ $amount }}</td></tr>
    <tr><td colspan="2" class="right bold">Total dibayar</td><td class="right bold">{{ $amount }}</td></tr>
</table>

@if ($extendedTo !== null)
<div class="box">
    <p class="bold">Langganan aktif sampai {{ $extendedTo }}</p>
    <p>Terima kasih. Pembayaran ini sudah kami terima.</p>
</div>
@endif

@if ($footer !== '')
<p class="small muted mt">{{ $footer }}</p>
@endif
@endsection
