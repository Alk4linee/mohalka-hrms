{{-- Slip gaji. Membutuhkan variabel Alpine `slip` dan fungsi `rupiah()` dari halaman induk. --}}
<x-modal name="payroll-slip" max-width="max-w-md">
    <template x-if="slip">
        <div>
            <div class="mb-5 flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-corporate">Slip Gaji · Mohalka Company</p>
                    <h3 class="mt-1 text-lg font-extrabold text-navy" x-text="slip.period"></h3>
                </div>
                <button type="button" x-on:click="$dispatch('close-modal', 'payroll-slip')" class="rounded-xl p-1.5 text-corporate hover:bg-white/70" aria-label="Tutup">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="mb-4 rounded-2xl bg-white/60 p-4">
                <p class="font-bold text-navy" x-text="slip.name"></p>
                <p class="text-sm text-corporate" x-text="slip.nip + ' · ' + slip.position"></p>
            </div>

            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-ink/70">Gaji pokok</dt><dd class="font-semibold tabular-nums text-ink" x-text="rupiah(slip.basic_salary)"></dd></div>
                <div class="flex justify-between"><dt class="text-ink/70">Tunjangan</dt><dd class="font-semibold tabular-nums text-emerald-700" x-text="'+ ' + rupiah(slip.allowance)"></dd></div>
                <div class="flex justify-between"><dt class="text-ink/70">Potongan (BPJS & keterlambatan)</dt><dd class="font-semibold tabular-nums text-rose-600" x-text="'− ' + rupiah(slip.deduction)"></dd></div>
            </dl>

            <div class="mt-4 flex items-center justify-between rounded-2xl bg-navy px-4 py-3 text-white">
                <span class="text-sm">Total diterima</span>
                <span class="text-xl font-extrabold tabular-nums" x-text="rupiah(slip.total)"></span>
            </div>

            <p class="mt-3 text-xs text-corporate">
                Status: <strong x-text="slip.status"></strong>
                <span x-show="slip.paid_at" x-text="' · dibayar ' + slip.paid_at"></span>
            </p>
            <p x-show="slip.note" class="mt-1 text-xs text-ink/60" x-text="'Catatan: ' + slip.note"></p>
        </div>
    </template>
</x-modal>
