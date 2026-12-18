{{-- Subscription invoice (tagihan), D-233. Every value comes from the data; nothing is per school. --}}
@extends('pdf::layouts.document')

@section('content')
@include('pdf::billing._issuer', ['documentTitle' => 'Tagihan'])

<table class="fields">
    <tr><td class="label">Ditagihkan kepada</td><td class="bold">{{ $schoolName }}</td></tr>
    <tr><td class="label">Nomor tagihan</td><td>{{ $number }}</td></tr>
    <tr><td class="label">Tanggal tagihan</td><td>{{ $issuedOn }}</td></tr>
    <tr><td class="label">Jatuh tempo</td><td>{{ $dueOn }}</td></tr>
    <tr><td class="label">Status</td><td class="bold">{{ $status }}@if ($paid) pada {{ $paidOn }}@endif</td></tr>
</table>

<h2>Rincian</h2>
<table class="grid">
    <tr><th>Paket</th><th>Masa langganan</th><th class="right">Jumlah</th></tr>
    <tr><td>{{ $planName }} ({{ $periodLabel }})</td><td>{{ $periodRange }}</td><td class="right">{{ $amount }}</td></tr>
    <tr><td colspan="2" class="right bold">Total</td><td class="right bold">{{ $amount }}</td></tr>
</table>

@if ($unpaid)
<div class="box">
    <p class="bold">Cara membayar</p>
    <p>Bayar paling lambat {{ $dueOn }}, lalu kirim bukti pembayaran di halaman Langganan.</p>
    @foreach ($bankAccounts as $account)
    <p>{{ $account }}</p>
    @endforeach
</div>
@endif

@if ($footer !== '')
<p class="small muted mt">{{ $footer }}</p>
@endif
@endsection
