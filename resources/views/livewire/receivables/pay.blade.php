<div class="py-12">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <h2 class="text-xl font-semibold text-gray-800 leading-tight">{{ __('Receivable Payment') }}</h2>

        <div class="mt-6 max-w-2xl bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <form wire:submit="save" class="p-6">
                <div class="mt-6 grid grid-cols-1 gap-6">
                    <div class="rounded-xl bg-gray-50 p-4 text-sm">
                        <p class="text-gray-500">Project: <span class="font-medium text-gray-900">{{ $this->receivable->project ? ($this->receivable->project->kode . ' - ' . $this->receivable->project->nama) : 'Non-Project' }}</span></p>
                        <p class="mt-1 text-gray-500">Amount Receivable: <span class="font-medium text-gray-900">{{ format_idr($this->receivable->nominal) }}</span></p>
                        <p class="mt-1 text-gray-500">Paid to date: <span class="font-medium text-gray-900">{{ format_idr($this->receivable->nominal_dibayar) }}</span></p>
                        <p class="mt-1 text-gray-500">Remaining: <span class="font-medium text-gray-900">{{ format_idr($this->receivable->sisa) }}</span></p>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <x-input-label for="tanggal" :value="__('Date')" />
                            <x-text-input id="tanggal" class="mt-1 block w-full" type="date" wire:model="tanggal" required />
                            <x-input-error :messages="$errors->get('tanggal')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="nominal" :value="__('Cash Received (Rp)')" />
                            <x-text-input id="nominal" class="mt-1 block w-full" type="text" wire:model="nominal" placeholder="e.g. 25000000" required />
                            <x-input-error :messages="$errors->get('nominal')" class="mt-2" />
                        </div>
                    </div>

                    <div class="rounded-lg border border-gray-200 p-4">
                        <div class="mb-3 flex items-center justify-between">
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900">Penyesuaian Pelunasan</h3>
                                <p class="text-xs text-gray-500">Tambahkan diskon, pajak, atau penyesuaian lain. Nilai ini bukan kas diterima; COA hanya referensi dan belum membuat jurnal otomatis.</p>
                            </div>
                            <button type="button" wire:click="addAdjustment" class="text-sm font-medium text-blue-700 hover:text-blue-900">+ Tambah</button>
                        </div>
                        @foreach ($adjustments as $index => $adjustment)
                            <div wire:key="ar-adjustment-{{ $index }}" class="mb-3 grid grid-cols-1 gap-3 rounded-lg bg-gray-50 p-3 sm:grid-cols-2">
                                <div>
                                    <x-input-label for="adjustment-type-{{ $index }}" :value="__('Jenis')" />
                                    <select id="adjustment-type-{{ $index }}" wire:model="adjustments.{{ $index }}.jenis" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                        @foreach ($this->adjustmentTypes() as $type)
                                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('adjustments.'.$index.'.jenis')" class="mt-1" />
                                </div>
                                <div>
                                    <x-input-label for="adjustment-amount-{{ $index }}" :value="__('Nominal (Rp)')" />
                                    <x-text-input id="adjustment-amount-{{ $index }}" class="mt-1 block w-full" type="number" min="0.01" step="0.01" wire:model="adjustments.{{ $index }}.nominal" />
                                    <x-input-error :messages="$errors->get('adjustments.'.$index.'.nominal')" class="mt-1" />
                                </div>
                                <div>
                                    <x-input-label for="adjustment-account-{{ $index }}" :value="__('Akun COA (opsional)')" />
                                    <select id="adjustment-account-{{ $index }}" wire:model="adjustments.{{ $index }}.akun_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                        <option value="">-- Belum dipetakan --</option>
                                        @foreach ($this->akuns() as $akun)
                                            <option value="{{ $akun->id }}">{{ $akun->kode_akun }} - {{ $akun->nama_akun }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <x-input-label for="adjustment-note-{{ $index }}" :value="__('Keterangan / referensi')" />
                                    <div class="mt-1 flex gap-2">
                                        <x-text-input id="adjustment-note-{{ $index }}" class="block w-full" type="text" wire:model="adjustments.{{ $index }}.keterangan" />
                                        <button type="button" wire:click="removeAdjustment({{ $index }})" class="rounded px-2 text-sm text-red-600 hover:bg-red-50">Hapus</button>
                                    </div>
                                    <x-input-error :messages="$errors->get('adjustments.'.$index.'.akun_id')" class="mt-1" />
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div>
                        <x-input-label for="akun_id" :value="__('Akun Pendapatan (COA)')" />
                        <select id="akun_id" wire:model="akunId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" @if ($this->receivable->akun_id) disabled @endif>
                            <option value="">-- Pilih Akun --</option>
                            @foreach ($this->akuns() as $akun)
                                <option value="{{ $akun->id }}">{{ $akun->kode_akun }} - {{ $akun->nama_akun }}</option>
                            @endforeach
                        </select>
                        @if ($this->receivable->akun)
                            <p class="mt-1 text-xs text-gray-500">Menggunakan Akun invoice: {{ $this->receivable->akun->kode_akun }} - {{ $this->receivable->akun->nama_akun }}</p>
                        @endif
                        <x-input-error :messages="$errors->get('akun_id')" class="mt-2" />
                    </div>

                    @php
                        $cashAmount = (float) $nominal;
                        $adjustmentTotal = collect($adjustments)->sum(fn ($adjustment) => (float) ($adjustment['nominal'] ?? 0));
                        $appliedAmount = $cashAmount + $adjustmentTotal;
                        $remainingAfter = max(0, $this->receivable->sisa - $appliedAmount);
                    @endphp
                    <div class="rounded-lg bg-blue-50 p-4 text-sm text-blue-900">
                        <p>Total pelunasan: <strong>{{ format_idr($appliedAmount) }}</strong>
                            (kas {{ format_idr($cashAmount) }} + penyesuaian {{ format_idr($adjustmentTotal) }}).</p>
                        <p class="mt-1">Sisa setelah pembayaran: <strong>{{ format_idr($remainingAfter) }}</strong> — {{ $remainingAfter <= 0 ? 'Lunas' : 'Dibayar sebagian' }}.</p>
                    </div>

                    <div>
                        <x-input-label for="keterangan" :value="__('Description (optional)')" />
                        <textarea id="keterangan" wire:model="keterangan" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                        <x-input-error :messages="$errors->get('keterangan')" class="mt-2" />
                    </div>
                </div>

                <div class="mt-6 flex items-center gap-4">
                    <x-primary-button>{{ __('Save Payment') }}</x-primary-button>
                    <a href="{{ route('receivables.index') }}" wire:navigate class="text-sm text-gray-600 hover:text-gray-900">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
