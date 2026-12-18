{{-- Sample document for the engine tests and the demo (R4). Every value comes from the data; nothing is per school. --}}
@extends('pdf::layouts.document')

@section('content')
<h1>{{ $schoolName }}</h1>
<p class="muted">Contoh dokumen PDF · {{ $printedAt }}</p>

<h2>Data Pendaftar</h2>
<table class="fields">
    <tr><td class="label">Nomor pendaftaran</td><td class="bold">{{ $registrationNumber }}</td></tr>
    <tr><td class="label">Nama lengkap</td><td>{{ $applicantName }}</td></tr>
    <tr><td class="label">Jalur</td><td>{{ $track }}</td></tr>
</table>

<h2>Jadwal Tes</h2>
<table class="grid">
    <tr><th>No</th><th>Kegiatan</th><th>Tanggal</th><th>Ruang</th></tr>
    @foreach ($schedule as $index => $row)
    <tr><td>{{ $index + 1 }}</td><td>{{ $row['activity'] }}</td><td>{{ $row['date'] }}</td><td>{{ $row['room'] }}</td></tr>
    @endforeach
</table>

<div class="box">
    <p class="bold">Catatan</p>
    <p>Bawa kartu ini saat tes. Datang 30 menit sebelum jadwal.</p>
</div>
@endsection
