<div class="mt-6 grid grid-cols-1 gap-6">
    <div>
        <x-input-label for="project_id" :value="__('Project (optional)')" />
        <select id="project_id" wire:model.live="projectId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
            <option value="">-- No Project (Non-Project) --</option>
            @foreach ($this->projects as $project)
                <option value="{{ $project->id }}">{{ $project->kode }} - {{ $project->nama }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500">Kosongkan untuk transaksi AR di luar project.</p>
        <x-input-error :messages="$errors->get('project_id')" class="mt-2" />
    </div>

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        <div>
            <x-input-label for="pihak_type_id" :value="__('Party Type (optional)' )" />
            <select id="pihak_type_id" wire:model.live="pihakTypeId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">-- No Party --</option>
                @foreach ($this->partyTypes as $type)
                    <option value="{{ $type->id }}">{{ $type->nama }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('pihak_type_id')" class="mt-2" />
        </div>

        @if ($this->pihakTypeId !== null)
            <div>
                <x-input-label for="pihak_item_id" :value="__('Party' )" />
                <select id="pihak_item_id" wire:model="pihakItemId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">-- Select Party --</option>
                    @foreach ($this->partyItems as $item)
                        <option value="{{ $item->id }}">{{ $item->kode }} - {{ $item->nama }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('pihak_item_id')" class="mt-2" />
                <p class="mt-1 text-xs text-gray-500">Hanya menampilkan item dengan flag AR (dikelompokkan sebagai piutang) atau netral.</p>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        <div>
            <x-input-label for="tanggal" :value="__('Date')" />
            <x-text-input id="tanggal" class="mt-1 block w-full" type="date" wire:model="tanggal" required />
            <x-input-error :messages="$errors->get('tanggal')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="nomor_invoice" :value="__('Invoice No. (optional)')" />
            <x-text-input id="nomor_invoice" class="mt-1 block w-full" type="text" wire:model="nomorInvoice" placeholder="e.g. INV-2026-001" />
            <x-input-error :messages="$errors->get('nomor_invoice')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="akun_id" :value="__('Akun Pendapatan (COA, optional)')" />
        <select id="akun_id" wire:model="akunId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
            <option value="">-- Pilih saat pembayaran AR --</option>
            @foreach ($this->akuns as $akun)
                <option value="{{ $akun->id }}">{{ $akun->kode_akun }} - {{ $akun->nama_akun }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500">Jika dikosongkan, Akun wajib dipilih saat mencatat penerimaan AR.</p>
        <x-input-error :messages="$errors->get('akun_id')" class="mt-2" />
    </div>

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        <div>
            <x-input-label for="jatuh_tempo" :value="__('Due Date (optional)')" />
            <x-text-input id="jatuh_tempo" class="mt-1 block w-full" type="date" wire:model="jatuhTempo" />
            <x-input-error :messages="$errors->get('jatuh_tempo')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="nominal" :value="__('Amount (Rp)')" />
            <x-text-input id="nominal" class="mt-1 block w-full" type="text" wire:model="nominal" placeholder="e.g. 500000000" required />
            <p class="mt-1 text-xs text-gray-500">Masukkan nominal tagihan secara manual. Nilai tidak otomatis mengikuti nilai kontrak proyek.</p>
            <x-input-error :messages="$errors->get('nominal')" class="mt-2" />
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        <div>
            <x-input-label for="jenis_pajak" :value="__('Tax Type (optional)')" />
            <select id="jenis_pajak" wire:model="jenisPajak" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">None</option>
                <option value="ppn">PPN</option>
                <option value="pph">PPh</option>
            </select>
            <x-input-error :messages="$errors->get('jenis_pajak')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="discount_percent" :value="__('Discount %')" />
            <x-text-input id="discount_percent" class="mt-1 block w-full" type="number" step="0.01" wire:model="discountPercent" placeholder="0.00" />
            <x-input-error :messages="$errors->get('discount_percent')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="pajak_amount" :value="__('Tax Amount (Rp) - auto')" />
        <x-text-input id="pajak_amount" class="mt-1 block w-full bg-gray-100" type="text" wire:model="pajakAmount" disabled />
        <p class="mt-1 text-xs text-gray-500">Calculated from amount + tax type.</p>
    </div>

    <div>
        <x-input-label for="keterangan" :value="__('Description (optional)')" />
        <textarea id="keterangan" wire:model="keterangan" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
        <x-input-error :messages="$errors->get('keterangan')" class="mt-2" />
    </div>

    @if ($this->showCashflowOptions)
    <div class="mt-6 p-4 bg-gray-50 rounded-lg border">
        <h4 class="font-medium text-gray-800">Buat Cashflow Terkait (Opsional)</h4>
        <p class="mt-1 text-sm text-gray-600">Centang untuk membuat entri Cash In (Pendapatan) yang terhubung ke Receivable ini.</p>

        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="inline-flex items-center">
                    <input type="checkbox" wire:model="createCashflow" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500" />
                    <span class="ms-2 text-sm text-gray-700">Buat Cashflow (Masuk / Pendapatan)</span>
                </label>
            </div>

            <div>
                <x-input-label for="cash_account_id" :value="__('Rekening Kas/Bank')" />
                <select id="cash_account_id" wire:model="cashAccountId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" {{ !$this->createCashflow ? 'disabled' : '' }}>
                    <option value="">-- Pilih Rekening --</option>
                    @foreach ($this->cashAccounts as $account)
                        <option value="{{ $account->id }}">{{ $account->kode }} - {{ $account->nama }} ({{ $account->jenis?->label() ?? 'Kas/Bank' }})</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('cash_account_id')" class="mt-2" />
            </div>
        </div>
    </div>
    @endif
</div>