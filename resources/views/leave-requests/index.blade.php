@php
    $user = auth()->user();
    $isEmployee = $user->hasRole(App\Enums\Role::Employee);
    $statusTabs = ['' => 'Semua'] + App\Enums\LeaveStatus::options();
    $totalCount = (int) $statusCounts->sum();
    $openCreate = $errors->hasAny(['employee_id', 'leave_type', 'start_date', 'end_date', 'reason']) || request()->boolean('ajukan');
@endphp

<x-layouts.app title="Cuti" :breadcrumbs="['Cuti' => null]">
    <div x-data="{
            loading: false,
            form: {
                employee_id: @js((string) old('employee_id', '')),
                leave_type: @js(old('leave_type', 'tahunan')),
                start_date: @js(old('start_date', '')),
                end_date: @js(old('end_date', '')),
            },
            decision: { id: @js(old('_decide_id')), name: @js(old('_decide_name', '')), summary: @js(old('_decide_summary', '')) },
            get workingDays() {
                if (! this.form.start_date || ! this.form.end_date) return 0;
                let days = 0;
                const end = new Date(this.form.end_date + 'T00:00:00');
                for (let d = new Date(this.form.start_date + 'T00:00:00'); d <= end; d.setDate(d.getDate() + 1)) {
                    if (d.getDay() !== 0 && d.getDay() !== 6) days++;
                }
                return days;
            },
            openDecide(item) {
                this.decision = item;
                this.$dispatch('open-modal', 'decide-leave');
            },
         }"
         x-init="
            @if ($openCreate) $nextTick(() => $dispatch('open-modal', 'leave-form')); @endif
            @if ($errors->has('approval_note')) $nextTick(() => $dispatch('open-modal', 'decide-leave')); @endif
         ">

        <x-page-header title="Cuti" icon="plane"
                       :description="$isEmployee ? 'Ajukan dan pantau pengajuan cuti Anda' : 'Pengajuan dan persetujuan cuti pegawai'">
            @if ($canCreate)
                <x-slot:actions>
                    <x-button icon="plus" x-on:click="$dispatch('open-modal', 'leave-form')">Ajukan Cuti</x-button>
                </x-slot:actions>
            @endif
        </x-page-header>

        @if ($ownQuota)
            <section class="glass mb-6 grid grid-cols-1 gap-4 p-5 sm:grid-cols-3">
                <div>
                    <p class="text-sm font-medium text-corporate">Jatah cuti tahunan {{ today()->year }}</p>
                    <p class="text-2xl font-extrabold text-navy">{{ $ownQuota['quota'] }} hari</p>
                </div>
                <div>
                    <p class="text-sm font-medium text-corporate">Terpakai / diajukan</p>
                    <p class="text-2xl font-extrabold text-navy">{{ $ownQuota['taken'] }} hari</p>
                </div>
                <div>
                    <p class="text-sm font-medium text-corporate">Sisa</p>
                    <p class="text-2xl font-extrabold text-emerald-600">{{ $ownQuota['remaining'] }} hari</p>
                    <x-progress-bar :percent="$ownQuota['quota'] > 0 ? $ownQuota['remaining'] / $ownQuota['quota'] * 100 : 0" tone="green" class="mt-2" />
                </div>
            </section>
        @endif

        {{-- Tab status --}}
        <div class="glass-thin mb-4 inline-flex flex-wrap gap-1 rounded-2xl p-1.5">
            @foreach ($statusTabs as $value => $label)
                @php($active = (string) request('status') === (string) $value)
                <a href="{{ request()->fullUrlWithQuery(['status' => $value ?: null, 'page' => null]) }}" @class([
                    'flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition',
                    'bg-navy text-white shadow-lg shadow-navy/20' => $active,
                    'text-corporate hover:bg-white/70 hover:text-navy' => ! $active,
                ])>
                    {{ $label }}
                    <span @class(['rounded-full px-2 text-xs', 'bg-white/20' => $active, 'bg-mist text-navy' => ! $active])>
                        {{ $value === '' ? $totalCount : ($statusCounts[$value] ?? 0) }}
                    </span>
                </a>
            @endforeach
        </div>

        <form method="GET" class="glass mb-6 grid grid-cols-1 gap-3 p-4 md:grid-cols-3" @submit="loading = true">
            <input type="hidden" name="status" value="{{ request('status') }}">
            @unless ($isEmployee)
                <x-search-input placeholder="Cari nama atau NIP pegawai..." class="md:col-span-2" />
            @endunless
            <x-filter-select name="type" :options="$leaveTypes" placeholder="Semua jenis cuti" />
        </form>

        {{-- Daftar pengajuan --}}
        <div class="space-y-3 transition" :class="loading && 'opacity-50'">
            @forelse ($leaveRequests as $leaveRequest)
                <article class="glass flex flex-col gap-4 p-5 lg:flex-row lg:items-center">
                    <div class="flex min-w-0 flex-1 items-start gap-4">
                        <x-avatar :name="$leaveRequest->employee->full_name" :initials="$leaveRequest->employee->initials" :src="$leaveRequest->employee->photo_url" />
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-bold text-navy">{{ $leaveRequest->employee->full_name }}</p>
                                <x-badge :tone="$leaveRequest->leave_type->tone()">{{ $leaveRequest->leave_type->label() }}</x-badge>
                                <x-badge :tone="$leaveRequest->status->tone()">{{ $leaveRequest->status->label() }}</x-badge>
                            </div>
                            <p class="mt-0.5 text-sm text-corporate">
                                {{ $leaveRequest->employee->department->name }} ·
                                {{ $leaveRequest->start_date->translatedFormat('d M') }} – {{ $leaveRequest->end_date->translatedFormat('d M Y') }}
                                · <strong class="text-navy">{{ $leaveRequest->days }} hari kerja</strong>
                            </p>
                            <p class="mt-2 text-sm text-ink/80">{{ $leaveRequest->reason }}</p>
                            @if ($leaveRequest->approver)
                                <p class="mt-2 text-xs text-corporate">
                                    {{ $leaveRequest->status->label() }} oleh {{ $leaveRequest->approver->name }} · {{ $leaveRequest->approved_at?->diffForHumans() }}
                                    @if ($leaveRequest->approval_note) — “{{ $leaveRequest->approval_note }}” @endif
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="flex shrink-0 gap-2">
                        @can('decide', $leaveRequest)
                            <x-button icon="gavel" size="sm"
                                      x-on:click="openDecide({{ Js::from([
                                          'id' => $leaveRequest->id,
                                          'name' => $leaveRequest->employee->full_name,
                                          'summary' => $leaveRequest->leave_type->label().' · '.$leaveRequest->start_date->translatedFormat('d M').' – '.$leaveRequest->end_date->translatedFormat('d M Y').' ('.$leaveRequest->days.' hari)',
                                      ]) }})">
                                Tinjau
                            </x-button>
                        @endcan
                        @can('delete', $leaveRequest)
                            <x-button variant="secondary" size="sm" icon="x" class="!text-rose-600"
                                      x-on:click="$dispatch('confirm-delete', {
                                          action: {{ Js::from(route('leave-requests.destroy', $leaveRequest)) }},
                                          title: 'Batalkan pengajuan cuti?',
                                          message: 'Pengajuan yang dibatalkan akan dihapus.',
                                          confirmLabel: 'Ya, batalkan'
                                      })">
                                Batalkan
                            </x-button>
                        @endcan
                    </div>
                </article>
            @empty
                <div class="glass"><x-empty-state icon="plane" title="Belum ada pengajuan cuti" /></div>
            @endforelse
        </div>

        <div class="mt-6">{{ $leaveRequests->links() }}</div>

        {{-- Modal pengajuan --}}
        @if ($canCreate)
            <x-modal name="leave-form" title="Ajukan Cuti">
                <form method="POST" action="{{ route('leave-requests.store') }}" class="space-y-4" x-data="{ saving: false }" @submit="saving = true">
                    @csrf
                    @if ($canChooseEmployee)
                        <x-form.select label="Pegawai" name="employee_id" x-model="form.employee_id"
                                       :placeholder="$user->employee ? 'Diri sendiri ('.$user->name.')' : 'Pilih pegawai'"
                                       :options="$employees->mapWithKeys(fn ($employee) => [$employee->id => $employee->full_name.' · '.$employee->nip])->all()" />
                    @endif
                    <x-form.select label="Jenis Cuti" name="leave_type" :options="$leaveTypes" x-model="form.leave_type" required />
                    <div class="grid grid-cols-2 gap-4">
                        <x-form.input label="Tanggal Mulai" name="start_date" type="date" x-model="form.start_date" required />
                        <x-form.input label="Tanggal Selesai" name="end_date" type="date" x-model="form.end_date" x-bind:min="form.start_date" required />
                    </div>
                    <p x-show="workingDays > 0" class="rounded-xl bg-mist/80 px-3 py-2 text-sm text-navy">
                        Lama cuti: <strong x-text="workingDays"></strong> hari kerja (Sabtu & Minggu tidak dihitung)
                    </p>
                    <x-form.textarea label="Alasan" name="reason" rows="3" required placeholder="Jelaskan keperluan cuti (minimal 10 karakter)" />

                    <div class="flex justify-end gap-2 pt-2">
                        <x-button variant="secondary" x-on:click="$dispatch('close-modal', 'leave-form')">Batal</x-button>
                        <x-button type="submit" icon="send" x-bind:disabled="saving">
                            <span x-text="saving ? 'Mengirim...' : 'Kirim Pengajuan'"></span>
                        </x-button>
                    </div>
                </form>
            </x-modal>
        @endif

        {{-- Modal persetujuan --}}
        <x-modal name="decide-leave" title="Tinjau Pengajuan Cuti">
            <form method="POST" class="space-y-4" x-data="{ saving: false, base: @js(url('cuti')) }"
                  :action="base + '/' + decision.id + '/setujui'" @submit="saving = true">
                @csrf
                @method('PATCH')
                <input type="hidden" name="_decide_id" :value="decision.id">
                <input type="hidden" name="_decide_name" :value="decision.name">
                <input type="hidden" name="_decide_summary" :value="decision.summary">

                <div class="rounded-2xl bg-white/60 p-4">
                    <p class="font-bold text-navy" x-text="decision.name"></p>
                    <p class="text-sm text-corporate" x-text="decision.summary"></p>
                </div>
                <x-form.textarea label="Catatan" name="approval_note" rows="3" placeholder="Wajib diisi jika menolak" />

                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <x-button type="submit" variant="danger" icon="circle-x" x-bind:formaction="base + '/' + decision.id + '/tolak'" x-bind:disabled="saving">Tolak</x-button>
                    <x-button type="submit" icon="circle-check" x-bind:formaction="base + '/' + decision.id + '/setujui'" x-bind:disabled="saving">Setujui</x-button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
