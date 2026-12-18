<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }} — Pemeriksaan Fondasi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen p-6 md:p-12">
    <div class="mx-auto max-w-3xl space-y-6">

        <header class="glass flex items-center gap-4 p-6">
            <div class="flex size-12 items-center justify-center rounded-2xl bg-navy text-white">
                <i data-lucide="building-2" class="size-6"></i>
            </div>
            <div>
                <h1 class="text-2xl font-extrabold text-navy">{{ config('app.name') }}</h1>
                <p class="text-sm text-corporate">Mohalka Company · Pemeriksaan fondasi Phase 1</p>
            </div>
        </header>

        <section class="glass p-6">
            <h2 class="mb-4 flex items-center gap-2 font-bold text-navy">
                <i data-lucide="server" class="size-5"></i> Lingkungan
            </h2>
            <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                @foreach ($checks as $label => $value)
                    <div class="rounded-xl bg-white/60 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-corporate">{{ $label }}</dt>
                        <dd class="font-semibold text-ink">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="glass p-6" x-data="{ count: 0 }">
            <h2 class="mb-4 flex items-center gap-2 font-bold text-navy">
                <i data-lucide="mouse-pointer-click" class="size-5"></i> Uji Alpine.js
            </h2>
            <div class="flex items-center gap-4">
                <button type="button" @click="count++"
                        class="rounded-xl bg-navy px-4 py-2 font-semibold text-white transition hover:bg-corporate">
                    Klik saya
                </button>
                <span class="text-ink">Diklik <strong x-text="count"></strong> kali</span>
            </div>
        </section>

        <section class="glass p-6">
            <h2 class="mb-4 flex items-center gap-2 font-bold text-navy">
                <i data-lucide="bar-chart-3" class="size-5"></i> Uji Chart.js
            </h2>
            <canvas id="setupChart" height="110"></canvas>
        </section>

        <p class="text-center text-sm text-corporate">
            Kalau keempat bagian di atas tampil dan tombol bisa diklik, fondasi siap.
        </p>
    </div>

    <script type="module">
        new Chart(document.getElementById('setupChart'), {
            type: 'bar',
            data: {
                labels: ['Navy', 'Corporate', 'Soft', 'Mist'],
                datasets: [{
                    label: 'Palet Mohalka',
                    data: [4, 3, 2, 1],
                    backgroundColor: ['#26345B', '#6979A9', '#B9C8E8', '#E9EDF7'],
                    borderRadius: 8,
                }],
            },
            options: { plugins: { legend: { display: false } } },
        });
    </script>
</body>
</html>
