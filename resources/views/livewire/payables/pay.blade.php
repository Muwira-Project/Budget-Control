<div class="py-12">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <h2 class="text-xl font-semibold text-gray-800 leading-tight">{{ __('Payable Payment') }}</h2>

        <div class="mt-6 max-w-2xl bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <form wire:submit="save" class="p-6">
                <div class="mt-6 grid grid-cols-1 gap-6">
                    <div class="rounded-xl bg-gray-50 p-4 text-sm">
                        <p class="text-gray-500">Project: <span class="font-medium text-gray-900">{{ $this->payable->project ? ($this->payable->project->kode . ' - ' . $this->payable->project->nama) : 'Non-Project' }}</span></p>
                        <p class="mt-1 text-gray-500">Party: <span class="font-medium text-gray-900">{{ $this->payable->pihak }}</span></p>
                        <p class="mt-1 text-gray-500">Amount Payable: <span class="font-medium text-gray-900">{{ format_idr($this->payable->nominal) }}</span></p>
                        <p class="mt-1 text-gray-500">Paid to date: <span class="font-medium text-gray-900">{{ format_idr($this->payable->nominal_dibayar) }}</span></p>
                        <p class="mt-1 text-gray-500">Remaining: <span class="font-medium text-gray-900">{{ format_idr($this->payable->sisa) }}</span></p>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <x-input-label for="tanggal" :value="__('Date')" />
                            <x-text-input id="tanggal" class="mt-1 block w-full" type="date" wire:model="tanggal" required />
                            <x-input-error :messages="$errors->get('tanggal')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="nominal" :value="__('Cash Paid (Rp)')" />
                            <x-text-input id="nominal" class="mt-1 block w-full" type="text" wire:model="nominal" placeholder="e.g. 25000000" required />
                            <x-input-error :messages="$errors->get('nominal')" class="mt-2" />
                        </div>
                    </div>

                    <div class="rounded-lg border border-gray-200 p-4">
                        <div class="mb-3 flex items-center justify-between">
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900">Settlement Adjustments</h3>
                                <p class="text-xs text-gray-500">Add discount, tax, or another adjustment separate from cash paid. COA is a reference; this does not post an accounting journal.</p>
                            </div>
                            <button type="button" wire:click="addAdjustment" class="text-sm font-medium text-blue-700 hover:text-blue-900">+ Add</button>
                        </div>
                        @foreach ($adjustments as $index => $adjustment)
                            <div wire:key="ap-adjustment-{{ $index }}" class="mb-3 grid grid-cols-1 gap-3 rounded-lg bg-gray-50 p-3 sm:grid-cols-2">
                                <div>
                                    <x-input-label for="adjustment-type-{{ $index }}" :value="__('Type')" />
                                    <select id="adjustment-type-{{ $index }}" wire:model="adjustments.{{ $index }}.jenis" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                        @foreach ($this->adjustmentTypes() as $type)
                                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('adjustments.'.$index.'.jenis')" class="mt-1" />
                                </div>
                                <div>
                                    <x-input-label for="adjustment-amount-{{ $index }}" :value="__('Amount (Rp)')" />
                                    <x-text-input id="adjustment-amount-{{ $index }}" class="mt-1 block w-full" type="number" min="0.01" step="0.01" wire:model="adjustments.{{ $index }}.nominal" />
                                    <x-input-error :messages="$errors->get('adjustments.'.$index.'.nominal')" class="mt-1" />
                                </div>
                                <div>
                                    <x-input-label for="adjustment-account-{{ $index }}" :value="__('COA (optional)')" />
                                    <select id="adjustment-account-{{ $index }}" wire:model="adjustments.{{ $index }}.akun_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                        <option value="">-- Not mapped --</option>
                                        @foreach ($this->akuns() as $akun)
                                            <option value="{{ $akun->id }}">{{ $akun->kode_akun }} - {{ $akun->nama_akun }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <x-input-label for="adjustment-note-{{ $index }}" :value="__('Description / reference')" />
                                    <div class="mt-1 flex gap-2">
                                        <x-text-input id="adjustment-note-{{ $index }}" class="block w-full" type="text" wire:model="adjustments.{{ $index }}.keterangan" />
                                        <button type="button" wire:click="removeAdjustment({{ $index }})" class="rounded px-2 text-sm text-red-600 hover:bg-red-50">Remove</button>
                                    </div>
                                    <x-input-error :messages="$errors->get('adjustments.'.$index.'.akun_id')" class="mt-1" />
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @php
                        $cashAmount = (float) $nominal;
                        $adjustmentTotal = collect($adjustments)->sum(fn ($adjustment) => (float) ($adjustment['nominal'] ?? 0));
                        $appliedAmount = $cashAmount + $adjustmentTotal;
                        $remainingAfter = max(0, $this->payable->sisa - $appliedAmount);
                    @endphp
                    <div class="rounded-lg bg-blue-50 p-4 text-sm text-blue-900">
                        <p>Total settlement: <strong>{{ format_idr($appliedAmount) }}</strong> (cash {{ format_idr($cashAmount) }} + adjustments {{ format_idr($adjustmentTotal) }}).</p>
                        <p class="mt-1">Remaining: <strong>{{ format_idr($remainingAfter) }}</strong> — {{ $remainingAfter <= 0 ? 'Paid' : 'Partial' }}.</p>
                    </div>

                    <div>
                        <x-input-label for="keterangan" :value="__('Description (optional)')" />
                        <textarea id="keterangan" wire:model="keterangan" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                        <x-input-error :messages="$errors->get('keterangan')" class="mt-2" />
                    </div>
                </div>

                <div class="mt-6 flex items-center gap-4">
                    <x-primary-button>{{ __('Save Payment') }}</x-primary-button>
                    <a href="{{ route('payables.index') }}" wire:navigate class="text-sm text-gray-600 hover:text-gray-900">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
