<x-layouts.app title="Jalur Masuk PTN Seni Rupa, Desain & Arsitektur" description="Panduan jalur masuk PTN jurusan Seni Rupa, Desain, dan Arsitektur: kapan pakai portofolio SNBP/SNBT dan kapan tes gambar jalur mandiri.">
    <section class="mx-auto max-w-6xl px-4 pt-14 md:pt-20">
        <x-section-heading label="Jalur masuk" as="h1">
            Portofolio atau tes gambar? <span class="sorot">Jalurmu</span> yang menentukan.
            <x-slot:description>Bentuk penilaian gambar ditentukan oleh jalur masuk, bukan oleh kampusnya. Ini peta singkatnya.</x-slot:description>
        </x-section-heading>
    </section>

    {{-- Tabel (desktop) --}}
    <section class="mx-auto mt-12 max-w-6xl px-4">
        <div class="hidden overflow-hidden rounded-2xl border border-garis md:block">
            <table class="w-full text-left">
                <caption class="sr-only">Peta jalur masuk dan bentuk penilaian gambar</caption>
                <thead class="bg-kuning text-navy-gelap">
                    <tr>
                        <th scope="col" class="px-5 py-4 font-extrabold">Jalur</th>
                        <th scope="col" class="px-5 py-4 font-extrabold">Bentuk penilaian</th>
                        <th scope="col" class="px-5 py-4 font-extrabold">Jurusan</th>
                        <th scope="col" class="px-5 py-4 font-extrabold">Waktu (acuan 2026)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis">
                    @foreach ($jalur as $item)
                        <tr class="bg-navy-gelap/60 even:bg-navy-kartu/60">
                            <th scope="row" class="bg-navy-kartu px-5 py-4 font-bold text-putih">{{ $item['nama'] }}</th>
                            <td class="px-5 py-4">{{ $item['penilaian'] }}</td>
                            <td class="px-5 py-4">{{ $item['jurusan'] }}</td>
                            <td class="px-5 py-4">{{ $item['waktu'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Kartu (mobile) --}}
        <div class="grid gap-4 md:hidden">
            @foreach ($jalur as $item)
                <div class="kartu">
                    <p class="text-lg font-extrabold text-kuning">{{ $item['nama'] }}</p>
                    <dl class="mt-3 grid gap-2 text-sm">
                        <div><dt class="font-bold text-putih">Penilaian</dt><dd>{{ $item['penilaian'] }}</dd></div>
                        <div><dt class="font-bold text-putih">Jurusan</dt><dd>{{ $item['jurusan'] }}</dd></div>
                        <div><dt class="font-bold text-putih">Waktu</dt><dd>{{ $item['waktu'] }}</dd></div>
                    </dl>
                </div>
            @endforeach
        </div>

        <p class="mt-4 text-sm">Aturan bisa berubah setiap tahun. Selalu cek sumber resmi: <a href="https://snpmb.id" class="font-semibold text-kuning underline underline-offset-4" target="_blank" rel="noopener">snpmb.id</a> dan <a href="https://admission.itb.ac.id" class="font-semibold text-kuning underline underline-offset-4" target="_blank" rel="noopener">admission.itb.ac.id</a>.</p>
    </section>

    <section class="mx-auto mt-20 grid max-w-6xl gap-5 px-4 md:grid-cols-3">
        <div class="kartu">
            <span class="label">FSRD</span>
            <h2 class="mt-4 text-xl">Bisa lewat dua-duanya</h2>
            <p class="mt-2">Siswa Seni Rupa &amp; Desain bisa mengirim portofolio di SNBP/SNBT, lalu ikut tes gambar di jalur mandiri. Persiapkan keduanya sekaligus.</p>
        </div>
        <div class="kartu">
            <span class="label">Arsitektur</span>
            <h2 class="mt-4 text-xl">Bukan portofolio SNPMB</h2>
            <p class="mt-2">Arsitektur tidak termasuk kelompok portofolio SNPMB. Penilaian gambar muncul di jalur mandiri, misalnya USM UNPAR atau SSU ITB.</p>
        </div>
        <div class="kartu">
            <span class="label">Kelas X–XI</span>
            <h2 class="mt-4 text-xl">Waktumu paling lega</h2>
            <p class="mt-2">Portofolio SNBP dikirim Februari kelas XII. Mulai dari sekarang supaya karya terbaikmu sempat jadi.</p>
        </div>
    </section>

    <x-cta-trial />
</x-layouts.app>
