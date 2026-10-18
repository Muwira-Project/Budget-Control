<div class="py-12">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-gray-800 leading-tight">{{ __('Cash Activity') }}</h2>
                <p class="mt-1 text-sm text-gray-500">Cash In, Cash Out, dan Fund Transfer dalam satu tempat. Voucher diakses lewat tombol aksi per transaksi.</p>
            </div>
            @if (in_array($this->tab, ['cash-in', 'cash-out'], true))
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <a href="{{ route('exports.cashflows', array_filter(['jenis' => $this->jenisForTab, 'start_date' => $this->startDate, 'end_date' => $this->endDate, 'sumber' => $this->sumberFilter ?: null, 'cash_account_id' => $this->cashAccountId]) + ['format' => 'xlsx']) }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        <x-icon name="download" class="h-4 w-4 mr-2" />
                        Export
                    </a>
                    <a href="{{ route('imports.cashflows') }}" wire:navigate class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        <x-icon name="upload" class="h-4 w-4 mr-2" />
                        Import
                    </a>
                    <a href="{{ route('cashflows.create', ['mode' => $this->tab === 'cash-in' ? 'masuk' : 'keluar']) }}" wire:navigate class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        + {{ $this->tab === 'cash-in' ? 'Add Cash In' : 'Add Cash Out' }}
                    </a>
                </div>
            @endif
        </div>

        @if (session('status'))
            <div class="mt-4 rounded-lg bg-blue-50 p-4 text-sm text-blue-700">{{ session('status') }}</div>
        @endif

        @if (session('error'))
            <div class="mt-4 rounded-lg bg-red-50 p-4 text-sm text-red-700">{{ session('error') }}</div>
        @endif

        <div class="mt-6 flex flex-wrap gap-2">
            @foreach ([
                'cash-in' => 'Cash In',
                'cash-out' => 'Cash Out',
                'fund-transfer' => 'Fund Transfer',
                'cash-account' => 'Cash Account',
            ] as $key => $label)
                @if (in_array($key, ['fund-transfer', 'cash-account'], true) && ! auth()->user()->isAdmin())
                    @continue
                @endif
                <button type="button" wire:click="$set('tab', '{{ $key }}')"
                    class="inline-flex items-center rounded-lg px-4 py-2 text-sm font-semibold transition {{ $this->tab === $key ? 'bg-brand-600 text-white shadow-sm' : 'bg-white text-gray-600 ring-1 ring-gray-200 hover:bg-gray-50' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        @if (in_array($this->tab, ['cash-in', 'cash-out'], true))
        <div class="mt-6 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-200">
            <div class="border-b border-gray-100 p-6">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    <div>
                        <x-input-label for="start_date" :value="__('Start Date')" />
                        <x-text-input id="start_date" class="mt-1 block w-full" type="date" wire:model.live="startDate" />
                    </div>
                    <div>
                        <x-input-label for="end_date" :value="__('End Date')" />
                        <x-text-input id="end_date" class="mt-1 block w-full" type="date" wire:model.live="endDate" />
                    </div>
                    <div>
                        <x-input-label for="cash_account_id" :value="__('Lokasi Dana')" />
                        <select id="cash_account_id" wire:model.live="cashAccountId" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">All Accounts</option>
                            @foreach ($this->cashAccounts as $account)
                                <option value="{{ $account->id }}">{{ $account->kode }} - {{ $account->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="sumber_filter" :value="__('Source')" />
                        <select id="sumber_filter" wire:model.live="sumberFilter" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">All Sources</option>
                            @foreach ($this->sumberOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="budget_number_filter" :value="__('Budget Number')" />
                        <select id="budget_number_filter" wire:model.live="budgetNumberFilter" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">All Budget Numbers</option>
                            @foreach ($this->budgetNumberOptions as $bn)
                                <option value="{{ $bn }}">{{ $bn }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            @if ($this->dateRangeInvalid)
                <p class="p-6 text-sm text-red-600">Invalid date range: start date is later than end date.</p>
            @elseif ($this->cashflows->isEmpty())
                <p class="p-6 text-sm text-gray-500">
                    {{ $this->startDate !== null || $this->endDate !== null || $this->sumberFilter !== '' || $this->cashAccountId !== null ? 'No cash records match the filter.' : 'No ' . strtolower($this->tab === 'cash-in' ? 'cash in' : 'cash out') . ' records yet. Click the add button to create one.' }}
                </p>
            @else
                <x-confirm-modal message="Are you sure you want to delete this cash record?">
                    @php
                        $selectableIds = $this->selectableIds;
                        $selectedIds = array_map('intval', is_array($this->selectedIds) ? $this->selectedIds : []);
                        $selectedOnPage = count(array_intersect($selectableIds, $selectedIds));
                        $allSelectableOnPageSelected = count($selectableIds) > 0 && $selectedOnPage === count($selectableIds);
                    @endphp
                    <x-bulk-actions :paginator="$this->cashflows" :selected-ids="$this->selectedIds" :selectable-ids="$selectableIds" :postable-count="$this->postableSelectedCount" />
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100 text-sm">
                            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="w-8 px-6 py-3">
                                        <input
                                            type="checkbox"
                                            wire:key="cashflow-header-select-all-{{ $this->tab }}"
                                            wire:click="toggleAllVisible"
                                            @checked($allSelectableOnPageSelected)
                                            @disabled(empty($selectableIds))
                                            class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 {{ empty($selectableIds) ? 'cursor-not-allowed opacity-50' : 'cursor-pointer' }}"
                                            aria-label="Select all selectable rows on this page"
                                        />
                                    </th>
                                    <th class="px-6 py-3">Date</th>
                                    <th class="px-6 py-3">Type</th>
                                    <th class="px-6 py-3">Source</th>
                                    <th class="px-6 py-3">Budget No.</th>
                                    <th class="px-6 py-3">Account</th>
                                    <th class="px-6 py-3">Status</th>
                                    <th class="px-6 py-3">Description</th>
                                    <th class="px-6 py-3 text-right">Amount</th>
                                    <th class="px-6 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($this->cashflows as $entry)
                                    <tr wire:key="cashflow-row-{{ $entry->id }}" class="hover:bg-gray-50">
                                        <td class="w-8 px-6 py-4">
                                            @if ($entry->isManual())
                                                <input
                                                    type="checkbox"
                                                    wire:key="cashflow-cb-{{ $entry->id }}"
                                                    wire:click="toggleSelected({{ $entry->id }})"
                                                    @checked(in_array((int) $entry->id, $selectedIds, true))
                                                    class="rounded border-gray-300 text-blue-600 focus:ring-blue-500 cursor-pointer"
                                                />
                                            @else
                                                <input
                                                    type="checkbox"
                                                    wire:key="cashflow-cb-disabled-{{ $entry->id }}"
                                                    disabled
                                                    title="Records created automatically from settlements cannot be deleted"
                                                    class="rounded border-gray-200 bg-gray-100 text-gray-300 cursor-not-allowed opacity-40"
                                                />
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-gray-700 whitespace-nowrap">{{ $entry->tanggal->format('d M Y') }}</td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $entry->jenis->value === 'masuk' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                                {{ $entry->jenis->label() }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-gray-700">{{ $entry->sumber->label() }}</td>
                                        <td class="px-6 py-4 text-gray-700">{{ $entry->budget_number ?? '-' }}</td>
                                        <td class="px-6 py-4 text-gray-500">{{ $entry->cashAccount?->kode ?? '-' }}</td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ match ($entry->status->value) {
                                                'posted' => 'bg-green-100 text-green-700',
                                                'rejected' => 'bg-red-100 text-red-700',
                                                default => 'bg-gray-200 text-gray-600',
                                            } }}">
                                                {{ $entry->status->label() }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-gray-500">{{ $entry->keterangan }}</td>
                                        <td class="px-6 py-4 text-right font-medium {{ $entry->jenis->value === 'masuk' ? 'text-green-600' : 'text-red-600' }}">
                                            {{ $entry->jenis->value === 'masuk' ? '+' : '-' }}{{ format_idr($entry->nominal) }}
                                        </td>
                                        <td class="px-6 py-4 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                @if ($entry->status->value === 'draft' && $entry->isManual() && auth()->user()->isAdmin())
                                                    <button type="button" wire:click="postDraft({{ $entry->id }})" title="Post Draft" class="inline-flex h-8 items-center justify-center rounded-lg border border-green-200 bg-green-50 px-2 text-xs font-medium text-green-700 hover:bg-green-100">Post</button>
                                                @endif
                                                <a href="{{ route('cashflows.edit', $entry) }}" wire:navigate title="Edit Transaksi" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-blue-600 shadow-sm transition hover:border-blue-400 hover:bg-blue-50 hover:text-blue-700">
                                                    <x-icon name="edit" class="h-4 w-4" />
                                                </a>
                                                @if ($entry->isPosted())
                                                    <button type="button" onclick="openPrintPreview('{{ route('cashflows.print', $entry) }}')" title="Cetak Voucher" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 shadow-sm transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600">
                                                        <x-icon name="printer" class="h-4 w-4" />
                                                    </button>
                                                @endif
                                                @if ($entry->payment_id !== null)
                                                    {{-- 
                                                        Auto-generated entries from settlements (linked via payment_id).
                                                        Cannot be directly deleted. Use void workflow instead:
                                                        - Staff: Request cancellation (reason required)
                                                        - Admin: Approve/reject void request
                                                        Void restores balances to AR/AP invoices.
                                                    --}}
                                                    {{-- Void settlement for auto-generated entries --}}
                                                    @php
                                                        $payment = $entry->payment;
                                                        $paymentStatus = $payment?->status->value;
                                                    @endphp
                                                    @if ($payment === null)
                                                        <span class="text-xs text-amber-700" title="Settlement record is unavailable">
                                                            Settlement unavailable
                                                        </span>
                                                    @elseif ($paymentStatus === 'active')
                                                        @if (auth()->user()->isAdmin())
                                                            {{-- Admin can directly approve void --}}
                                                            <button type="button" wire:click="approveVoid({{ $payment->id }})" title="Void Settlement (Admin)" class="inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-red-300 bg-red-50 px-3 text-xs font-medium text-red-700 transition hover:border-red-400 hover:bg-red-100 hover:text-red-800">
                                                                <x-icon name="x-circle" class="h-4 w-4" />
                                                                <span>Void</span>
                                                            </button>
                                                        @else
                                                            {{-- Staff requests void --}}
                                                            <button type="button" wire:click="requestVoid({{ $entry->id }})" title="Request Void Settlement" class="inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-amber-300 bg-amber-50 px-3 text-xs font-medium text-amber-700 transition hover:border-amber-400 hover:bg-amber-100 hover:text-amber-800">
                                                                <x-icon name="x-mark" class="h-4 w-4" />
                                                                <span>Request Void</span>
                                                            </button>
                                                        @endif
                                                    @elseif ($paymentStatus === 'pending_cancel' && auth()->user()->isAdmin())
                                                        {{-- Admin can approve pending void --}}
                                                        <button type="button" wire:click="approveVoid({{ $payment->id }})" title="Approve Void Settlement" class="inline-flex h-10 items-center justify-center gap-2 rounded-lg border border-green-300 bg-green-50 px-3 text-xs font-medium text-green-700 transition hover:border-green-400 hover:bg-green-100 hover:text-green-800">
                                                            <x-icon name="check" class="h-4 w-4" />
                                                            <span>Approve Void</span>
                                                        </button>
                                                    @endif
                                                @else
                                                    {{-- Direct delete for manual entries --}}
                                                    <x-action-buttons :delete-id="$entry->id" />
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="border-t border-gray-100 px-6 py-4">
                        <x-pagination-footer :paginator="$this->cashflows" />
                    </div>
                </x-confirm-modal>
            @endif
        </div>
        @elseif ($this->tab === 'fund-transfer')
            <div class="mt-6">
                <livewire:fund-transfers.index />
            </div>
        @elseif ($this->tab === 'cash-account')
            <div class="mt-6">
                <livewire:cash-accounts.index />
            </div>
        @endif

        {{-- Request void settlement modal --}}
        @if ($this->voidingId !== null)
            <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
                <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                    <div class="fixed inset-0 bg-gray-500/75 transition-opacity" aria-hidden="true" wire:click="$set('voidingId', null)"></div>
                    <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-md">
                        <div class="px-6 pt-6 pb-4">
                            <h3 class="text-base font-semibold text-gray-900">Request Void Settlement</h3>
                            <p class="mt-1 text-sm text-gray-500">Alasan pembatalan akan direview admin sebelum diproses.</p>
                            <textarea wire:model="voidReason" rows="3" placeholder="Alasan pembatalan..." class="mt-4 block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                            <x-input-error :messages="$errors->get('voidReason')" class="mt-2" />
                        </div>
                        <div class="flex justify-end gap-3 bg-gray-50 px-6 py-4">
                            <button type="button" wire:click="$set('voidingId', null)" class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">Cancel</button>
                            <button type="button" wire:click="confirmVoid" class="inline-flex items-center rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-500">Request Cancellation</button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

@push('scripts')
<script>
    function openPrintPreview(url) {
        const win = window.open(url, '_blank', 'width=800,height=900');
        if (win) {
            win.onload = function() {
                win.print();
            };
        }
    }
</script>
@endpush
</div>
