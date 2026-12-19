@php use App\Support\LaporanPeriode as L; $tanpaKonversi ??= false; @endphp
<table class="data tanpa-pecah">
    <tr>
        <th>{{ $judul }}</th>
        <th class="kanan" style="width: 12%;">Lead</th>
        <th style="width: 26%;">Porsi</th>
        @unless ($tanpaKonversi)
            <th class="kanan" style="width: 12%;">Daftar</th>
            <th class="kanan" style="width: 14%;">Closing</th>
        @endunless
    </tr>
    @forelse ($baris as $b)
        <tr>
            <td class="kunci">{{ $b['nama'] }}</td>
            <td class="kanan">{{ L::angka($b['jumlah']) }}</td>
            <td><div class="bar-luar"><div class="bar" style="width: {{ min(100, $b['persen']) }}%;"></div></div><span class="kecil muted">{{ L::persen($b['persen']) }}</span></td>
            @unless ($tanpaKonversi)
                <td class="kanan">{{ L::angka($b['daftar']) }}</td>
                <td class="kanan">{{ L::persen($b['konversi']) }}</td>
            @endunless
        </tr>
    @empty
        <tr><td colspan="{{ $tanpaKonversi ? 3 : 5 }}" class="muted">Belum ada lead di periode ini.</td></tr>
    @endforelse
</table>
