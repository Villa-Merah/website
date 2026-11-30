@php
    use App\Support\SkorEeat;
    use Illuminate\Support\Str;

    $skor = $hasil['skor'];
    $warna = match (SkorEeat::warna($skor)) {
        'success' => '#16a34a',
        'warning' => '#d97706',
        default => '#dc2626',
    };
    $grup = collect($hasil['cek'])->groupBy('grup');
    $redup = 'opacity:.7;';
@endphp

{{-- Style inline: panel admin Filament tidak memuat CSS Tailwind situs. --}}
<div style="display:flex;flex-direction:column;gap:1.1rem;font-size:.875rem;line-height:1.4">
    <div style="display:flex;align-items:center;gap:1rem">
        <div style="flex-shrink:0;width:5rem;height:5rem;border-radius:9999px;display:grid;place-items:center;background:conic-gradient({{ $warna }} {{ $skor * 3.6 }}deg, rgba(127,127,127,.25) 0deg)">
            <div style="width:4rem;height:4rem;border-radius:9999px;display:grid;place-items:center;background:var(--color-white, #fff)" class="dark:bg-gray-900">
                <span style="font-size:1.35rem;font-weight:700;color:{{ $warna }}">{{ $skor }}</span>
            </div>
        </div>
        <div>
            <p style="font-size:1rem;font-weight:600;color:{{ $warna }}">{{ SkorEeat::predikat($skor) }}</p>
            <p style="{{ $redup }}">Skor kelengkapan dari 100. Diperbarui setiap Anda selesai mengisi sebuah kolom.</p>
        </div>
    </div>

    @foreach ($grup as $namaGrup => $daftar)
        <div>
            <p style="margin-bottom:.35rem;font-size:.7rem;font-weight:600;letter-spacing:.05em;text-transform:uppercase;{{ $redup }}">
                {{ $namaGrup }} · {{ $daftar->sum('poin') }}/{{ $daftar->sum('maks') }}
            </p>
            <ul style="display:flex;flex-direction:column;gap:.4rem">
                @foreach ($daftar as $cek)
                    @php($lulus = $cek['poin'] >= $cek['maks'])
                    <li style="display:flex;gap:.5rem">
                        <span aria-hidden="true" style="color:{{ $lulus ? '#16a34a' : ($cek['poin'] > 0 ? '#d97706' : '#9ca3af') }}">{{ $lulus ? '✔' : ($cek['poin'] > 0 ? '◐' : '○') }}</span>
                        <span>
                            <span style="font-weight:500">{{ $cek['label'] }}</span>
                            <span style="{{ $redup }}">({{ $cek['poin'] }}/{{ $cek['maks'] }})</span>
                            @unless ($lulus)
                                <span style="display:block;font-size:.75rem;{{ $redup }}">{{ $cek['saran'] }}</span>
                            @endunless
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach

    <div>
        <p style="margin-bottom:.4rem;font-size:.7rem;font-weight:600;letter-spacing:.05em;text-transform:uppercase;{{ $redup }}">Pratinjau di Google</p>
        <div style="border:1px solid #e5e7eb;border-radius:.5rem;background:#fff;padding:.75rem;color:#202124">
            <p style="font-size:.75rem;color:#4d5156;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $pratinjau['url'] }}</p>
            <p style="font-size:1.05rem;color:#1a0dab;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ Str::limit($pratinjau['judul'], 62) }}</p>
            <p style="font-size:.8rem;color:#4d5156">{{ Str::limit($pratinjau['deskripsi'], 160) }}</p>
        </div>
    </div>

    <p style="font-size:.75rem;{{ $redup }}">Catatan: Google tidak memberi skor E-E-A-T resmi. Skor ini checklist internal agar sinyal keahlian & kepercayaan tidak terlewat.</p>
</div>
