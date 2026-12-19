@php $warnaPrioritas = ['Tinggi' => '#C2410C', 'Sedang' => '#B7791F', 'Rendah' => '#1B398F']; @endphp
<table class="data">
    <tr>
        <th style="width: 11%;">Prioritas</th>
        <th style="width: 14%;">Area</th>
        <th style="width: 25%;">Temuan</th>
        <th>Tindakan</th>
        <th style="width: 17%;">Ukuran berhasil</th>
    </tr>
    @forelse ($baris as $r)
        <tr class="tanpa-pecah">
            <td><span class="lencana" style="background: {{ $warnaPrioritas[$r['prioritas']] }};">{{ $r['prioritas'] }}</span></td>
            <td class="kunci">{{ $r['area'] }}</td>
            <td>{{ $r['temuan'] }}</td>
            <td>{{ $r['tindakan'] }}</td>
            <td class="muted">{{ $r['ukuran'] }}</td>
        </tr>
    @empty
        <tr><td colspan="5" class="muted">{{ $kosong }}</td></tr>
    @endforelse
</table>
