{{-- Pita penutup kuning selebar layar; footer menempel langsung di bawahnya (lihat layout). --}}
<section class="cta-penutup relative mt-24 overflow-hidden bg-kuning text-navy-gelap">
    <div class="absolute -top-24 -right-24 size-80 rounded-full border-[40px] border-navy-gelap/10" aria-hidden="true"></div>
    <div class="absolute -bottom-32 left-1/3 size-64 rounded-full border-[32px] border-navy-gelap/5" aria-hidden="true"></div>
    <div class="relative mx-auto flex max-w-6xl flex-col gap-8 px-4 py-16 md:flex-row md:items-center md:justify-between md:py-20">
        <div class="max-w-2xl">
            <p class="text-sm font-bold tracking-widest uppercase">Setiap Sabtu & Minggu</p>
            <h2 class="mt-3 text-3xl text-navy-gelap md:text-5xl">Coba dulu di trial class akhir pekan ini.</h2>
            <p class="mt-4 text-lg font-medium">Rasakan cara belajarnya, kenali jalur masukmu, lalu putuskan programnya.</p>
        </div>
        <a href="{{ route('kontak') }}#daftar" class="inline-flex min-h-14 shrink-0 items-center justify-center rounded-xl bg-navy-gelap px-8 py-3 text-lg font-bold text-putih shadow-xl shadow-navy-gelap/20 transition hover:-translate-y-0.5 hover:bg-navy-terang">Daftar Trial Class</a>
    </div>
</section>
