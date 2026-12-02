<x-slot name="header">
  <div class="relative flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
    <div>
      <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
        Mutasi & Pengajuan Syirkah
      </h2>
    </div>
    <div class="flex items-center gap-2">
      <x-secondary-button type="button" x-data @click.prevent="$dispatch('trigger-export-excel')" wire:loading.attr="disabled" wire:target="exportExcel" class="!bg-emerald-600 hover:!bg-emerald-700 !text-white !border-transparent shadow-xs cursor-pointer disabled:opacity-50">
        <svg wire:loading.remove wire:target="exportExcel" xmlns="http://www.w3.org/2000/svg" class="mr-1.5 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
        </svg>
        <svg wire:loading wire:target="exportExcel" class="animate-spin mr-1.5 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
        </svg>
        <span wire:loading.remove wire:target="exportExcel">Export Excel</span>
        <span wire:loading wire:target="exportExcel">Mengekspor...</span>
      </x-secondary-button>
      <x-button type="button" class="bg-indigo-600 hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-800" x-data @click.prevent="$dispatch('open-deposit-modal')">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="mr-1.5 h-4 w-4">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
        Setoran Langsung
      </x-button>
      <x-button type="button" x-data @click.prevent="$dispatch('open-withdrawal-modal')">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="mr-1.5 h-4 w-4">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        Pencairan Langsung
      </x-button>
      <x-secondary-button href="#" x-data @click.prevent="$dispatch('open-filter')">
        <x-heroicon-o-funnel class="mr-1.5 h-4 w-4 text-sky-500" />
        Filter
      </x-secondary-button>
    </div>
  </div>
</x-slot>

<div class="pt-3.5 pb-6 sm:py-6" x-data="{ filterOpen: false }" @open-filter.window="filterOpen = true" @open-deposit-modal.window="$wire.openDepositModal()" @open-withdrawal-modal.window="$wire.openWithdrawalModal()" @trigger-export-excel.window="$wire.exportExcel()">

  <div class="w-full sm:px-6 lg:px-8">

    <!-- SIDEBAR FILTER -->
    <x-filter-sidebar maxWidth="sm">
      <x-slot name="title">Filter Data Syirkah</x-slot>
      <x-slot name="actions">
        <button type="button" wire:click="resetFilters" class="rounded-md border p-1 text-gray-400 transition duration-150 ease-in-out hover:bg-gray-100 hover:text-gray-500 focus:outline-none dark:border-gray-600 dark:hover:bg-gray-700" title="Reset Filters">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
          </svg>
        </button>
      </x-slot>
      
      <x-slot name="content">
        <div class="flex flex-col gap-6">
          @if($activeTab === 'transactions')
            <div>
              <x-label for="status_filter" value="Status Persetujuan Mutasi" class="mb-1"></x-label>
              <x-select id="status_filter" class="w-full" wire:model.live="statusFilter">
                <option value="">Semua Status</option>
                <option value="pending">Menunggu Persetujuan (Pending)</option>
                <option value="approved">Disetujui (Approved)</option>
                <option value="rejected">Ditolak (Rejected)</option>
              </x-select>
            </div>

            <div>
              <x-label for="month_filter" value="Pilih Bulan" class="mb-1"></x-label>
              <x-input type="month" id="month_filter" class="w-full block" wire:model.live="month" />
            </div>

            <div>
              <x-label for="type_filter" value="Jenis Mutasi" class="mb-1"></x-label>
              <x-select id="type_filter" class="w-full" wire:model.live="type">
                <option value="">Semua Transaksi</option>
                <option value="deposit">Penambahan (Deposit)</option>
                <option value="withdrawal">Pencairan (Withdrawal)</option>
              </x-select>
            </div>

            @if(!$isDivisionScoped)
              <div>
                <x-label for="division_filter" value="Divisi" class="mb-1"></x-label>
                <x-select id="division_filter" class="w-full" wire:model.live="division">
                  <option value="">Semua Divisi</option>
                  @foreach ($divisionsList as $div)
                    <option value="{{ $div->id }}">{{ $div->name }}</option>
                  @endforeach
                </x-select>
              </div>
            @endif
          @else
            <div>
              <x-label for="wd_status_filter" value="Status Pengajuan Penarikan" class="mb-1"></x-label>
              <x-select id="wd_status_filter" class="w-full" wire:model.live="withdrawalStatusFilter">
                <option value="">Semua Status</option>
                <option value="pending">PENDING (Menunggu Persetujuan)</option>
                <option value="accepted">ACCEPTED (Disetujui, Belum Bayar)</option>
                <option value="paid">PAID (Selesai Dibayar)</option>
                <option value="rejected">REJECTED (Ditolak)</option>
              </x-select>
            </div>

            <div>
              <x-label for="wd_month_filter" value="Pilih Bulan Pengajuan" class="mb-1"></x-label>
              <x-input type="month" id="wd_month_filter" class="w-full block" wire:model.live="withdrawalMonth" />
            </div>

            @if(!$isDivisionScoped)
              <div>
                <x-label for="wd_division_filter" value="Divisi Karyawan" class="mb-1"></x-label>
                <x-select id="wd_division_filter" class="w-full" wire:model.live="withdrawalDivision">
                  <option value="">Semua Divisi</option>
                  @foreach ($divisionsList as $div)
                    <option value="{{ $div->id }}">{{ $div->name }}</option>
                  @endforeach
                </x-select>
              </div>
            @endif
          @endif

          <div class="pt-2 border-t border-gray-200 dark:border-gray-700">
            <x-secondary-button type="button" wire:click="resetFilters" class="w-full justify-center">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="mr-1.5 h-4 w-4 text-gray-500">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
              </svg>
              Reset Semua Filter
            </x-secondary-button>
          </div>
        </div>
      </x-slot>
    </x-filter-sidebar>

    <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-xl border-t border-b sm:border border-white/90 dark:border-white/15 ring-1 ring-black/5 dark:ring-white/10 shadow-2xl shadow-slate-900/10 dark:shadow-black/50 rounded-none sm:rounded-2xl overflow-hidden p-4 sm:p-6 lg:p-8">
      
      @if($isDivisionScoped)
        <!-- Scope Divisi Banner -->
        <div class="mb-5 rounded-xl bg-sky-50 dark:bg-sky-950/50 border border-sky-200 dark:border-sky-800 p-3.5 flex items-center justify-between gap-3 shadow-xs">
          <div class="flex items-center gap-2.5">
            <div class="rounded-lg bg-sky-500 text-white p-2 shrink-0">
              <x-heroicon-s-building-office-2 class="h-5 w-5" />
            </div>
            <div>
              <div class="flex items-center gap-2">
                <h4 class="text-sm font-bold text-gray-900 dark:text-white">Cakupan Data: Divisi {{ $adminDivisionName }}</h4>
                <span class="inline-flex items-center rounded-full bg-sky-100 dark:bg-sky-900 text-sky-800 dark:text-sky-300 px-2 py-0.5 text-[10px] font-bold">Admin Divisi</span>
              </div>
              <p class="text-xs text-gray-500 dark:text-gray-400">Menampilkan mutasi saldo syirkah dan pengajuan penarikan khusus karyawan di divisi Anda.</p>
            </div>
          </div>
        </div>
      @endif

      @php
        $statusLabel = match($statusFilter) {
            'pending' => 'Menunggu',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            default => ($type === '' ? 'Disetujui' : 'Semua Status'),
        };
        $periodLabel = $month ? \Carbon\Carbon::parse($month)->locale('id')->translatedFormat('F Y') : 'Semua Periode';
        $divLabel = $isDivisionScoped ? $adminDivisionName : ($selectedDivisionName ?? null);
        $netPeriodCashFlow = $totalCredit - $totalDebit;
      @endphp

      <!-- 1. SUMMARY CARDS -->
      <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @if($activeTab === 'transactions')
          <!-- 1. Saldo Akhir Wajib -->
          <div class="overflow-hidden rounded-xl bg-indigo-50/80 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800/50 p-4 sm:p-5 shadow-xs flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between gap-2">
                <dt class="text-[11px] font-bold uppercase tracking-wide text-indigo-700 dark:text-indigo-300">
                  {{ $type === 'deposit' ? 'Setoran Wajib' : ($type === 'withdrawal' ? 'Ditarik Wajib' : 'Saldo Wajib') }}
                </dt>
                <span class="inline-flex items-center rounded-md bg-indigo-100 dark:bg-indigo-900/60 px-1.5 py-0.5 text-[10px] font-bold text-indigo-800 dark:text-indigo-200 shrink-0">
                  {{ $month ? $refMonthLabel : $statusLabel }}
                </span>
              </div>
              <dd class="mt-2 text-xl sm:text-2xl font-bold tracking-tight text-gray-900 dark:text-white">
                Rp {{ number_format($totalWajib, 0, ',', '.') }}
              </dd>
              @if($isBalanceMode && $wajibMom)
                <div class="mt-1 flex items-center gap-1.5 text-xs" title="Selisih saldo akhir {{ $refMonthLabel }} dibanding {{ $prevMonthLabel }}: {{ $wajibMom['diff'] >= 0 ? '+' : '-' }}Rp {{ number_format($wajibMom['abs_diff'], 0, ',', '.') }}">
                  <span class="font-bold {{ $wajibMom['is_up'] ? 'text-emerald-600 dark:text-emerald-400' : ($wajibMom['is_down'] ? 'text-rose-600 dark:text-rose-400' : 'text-gray-500 dark:text-gray-400') }}">
                    {{ $wajibMom['is_up'] ? '↑' : ($wajibMom['is_down'] ? '↓' : '') }} {{ $wajibMom['percent_text'] }}
                  </span>
                  <span class="text-gray-500 dark:text-gray-400">vs {{ $prevMonthLabel }}</span>
                </div>
              @endif

              <!-- Setoran (↑) & Ditarik (↓) -->
              <div class="mt-3 pt-4 border-t border-indigo-200 dark:border-indigo-800/50 space-y-2.5 text-xs">
                <div>
                  <div class="flex items-center justify-between gap-2 text-[11px]">
                    <div class="flex items-center gap-1.5 min-w-0">
                      <span class="flex h-3.5 w-3.5 items-center justify-center rounded-full bg-emerald-600 text-white text-[9px] font-black shrink-0">↑</span>
                      <span class="font-medium text-gray-600 dark:text-gray-300 truncate">Setoran Wajib</span>
                    </div>
                    @if($wajibInflowMom)
                      <span class="font-bold shrink-0 {{ $wajibInflowMom['is_up'] ? 'text-emerald-600 dark:text-emerald-400' : ($wajibInflowMom['is_down'] ? 'text-rose-600 dark:text-rose-400' : 'text-gray-500 dark:text-gray-400') }}" title="Setoran Wajib {{ $refMonthLabel }} vs {{ $prevMonthLabel }}">
                        {{ $wajibInflowMom['is_up'] ? '↑' : ($wajibInflowMom['is_down'] ? '↓' : '') }} {{ $wajibInflowMom['percent_text'] }}
                      </span>
                    @endif
                  </div>
                  <div class="mt-1 text-sm font-bold text-emerald-600 dark:text-emerald-400">
                    + Rp {{ number_format($wajibCredit, 0, ',', '.') }}
                  </div>
                </div>
                <div>
                  <div class="flex items-center justify-between gap-2 text-[11px]">
                    <div class="flex items-center gap-1.5 min-w-0">
                      <span class="flex h-3.5 w-3.5 items-center justify-center rounded-full bg-rose-600 text-white text-[9px] font-black shrink-0">↓</span>
                      <span class="font-medium text-gray-600 dark:text-gray-300 truncate">Ditarik</span>
                    </div>
                    @if($wajibOutflowMom)
                      <span class="font-bold shrink-0 {{ $wajibOutflowMom['is_down'] ? 'text-emerald-600 dark:text-emerald-400' : ($wajibOutflowMom['is_up'] ? 'text-rose-600 dark:text-rose-400' : 'text-gray-500 dark:text-gray-400') }}" title="Penarikan Wajib {{ $refMonthLabel }} vs {{ $prevMonthLabel }}">
                        {{ $wajibOutflowMom['is_up'] ? '↑' : ($wajibOutflowMom['is_down'] ? '↓' : '') }} {{ $wajibOutflowMom['percent_text'] }}
                      </span>
                    @endif
                  </div>
                  <div class="mt-1 text-sm font-bold text-rose-600 dark:text-rose-400">
                    - Rp {{ number_format($wajibDebit, 0, ',', '.') }}
                  </div>
                </div>
              </div>
            </div>
            <div class="mt-3 flex items-center justify-between gap-1.5 text-[11px] text-gray-500 dark:text-gray-400 truncate">
              <span>{{ $periodLabel }}</span>
              @if($divLabel)
                <span class="shrink-0">• {{ $divLabel }}</span>
              @endif
            </div>
          </div>

          <!-- 2. Saldo Akhir Sukarela -->
          <div class="overflow-hidden rounded-xl bg-emerald-50/80 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/50 p-4 sm:p-5 shadow-xs flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between gap-2">
                <dt class="text-[11px] font-bold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">
                  {{ $type === 'deposit' ? 'Setoran Sukarela' : ($type === 'withdrawal' ? 'Ditarik Sukarela' : 'Saldo SSR') }}
                </dt>
                <span class="inline-flex items-center rounded-md bg-emerald-100 dark:bg-emerald-900/60 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800 dark:text-emerald-200 shrink-0">
                  {{ $month ? $refMonthLabel : $statusLabel }}
                </span>
              </div>
              <dd class="mt-2 text-xl sm:text-2xl font-bold tracking-tight text-gray-900 dark:text-white">
                Rp {{ number_format($totalSukarela, 0, ',', '.') }}
              </dd>
              @if($isBalanceMode && $sukarelaMom)
                <div class="mt-1 flex items-center gap-1.5 text-xs" title="Selisih saldo akhir {{ $refMonthLabel }} dibanding {{ $prevMonthLabel }}: {{ $sukarelaMom['diff'] >= 0 ? '+' : '-' }}Rp {{ number_format($sukarelaMom['abs_diff'], 0, ',', '.') }}">
                  <span class="font-bold {{ $sukarelaMom['is_up'] ? 'text-emerald-600 dark:text-emerald-400' : ($sukarelaMom['is_down'] ? 'text-rose-600 dark:text-rose-400' : 'text-gray-500 dark:text-gray-400') }}">
                    {{ $sukarelaMom['is_up'] ? '↑' : ($sukarelaMom['is_down'] ? '↓' : '') }} {{ $sukarelaMom['percent_text'] }}
                  </span>
                  <span class="text-gray-500 dark:text-gray-400">vs {{ $prevMonthLabel }}</span>
                </div>
              @endif

              <!-- Setoran (↑) & Ditarik (↓) -->
              <div class="mt-3 pt-4 border-t border-emerald-200 dark:border-emerald-800/50 space-y-2.5 text-xs">
                <div>
                  <div class="flex items-center justify-between gap-2 text-[11px]">
                    <div class="flex items-center gap-1.5 min-w-0">
                      <span class="flex h-3.5 w-3.5 items-center justify-center rounded-full bg-emerald-600 text-white text-[9px] font-black shrink-0">↑</span>
                      <span class="font-medium text-gray-600 dark:text-gray-300 truncate">Setoran Sukarela</span>
                    </div>
                    @if($sukarelaInflowMom)
                      <span class="font-bold shrink-0 {{ $sukarelaInflowMom['is_up'] ? 'text-emerald-600 dark:text-emerald-400' : ($sukarelaInflowMom['is_down'] ? 'text-rose-600 dark:text-rose-400' : 'text-gray-500 dark:text-gray-400') }}" title="Setoran Sukarela {{ $refMonthLabel }} vs {{ $prevMonthLabel }}">
                        {{ $sukarelaInflowMom['is_up'] ? '↑' : ($sukarelaInflowMom['is_down'] ? '↓' : '') }} {{ $sukarelaInflowMom['percent_text'] }}
                      </span>
                    @endif
                  </div>
                  <div class="mt-1 text-sm font-bold text-emerald-600 dark:text-emerald-400">
                    + Rp {{ number_format($sukarelaCredit, 0, ',', '.') }}
                  </div>
                </div>
                <div>
                  <div class="flex items-center justify-between gap-2 text-[11px]">
                    <div class="flex items-center gap-1.5 min-w-0">
                      <span class="flex h-3.5 w-3.5 items-center justify-center rounded-full bg-rose-600 text-white text-[9px] font-black shrink-0">↓</span>
                      <span class="font-medium text-gray-600 dark:text-gray-300 truncate">Ditarik</span>
                    </div>
                    @if($sukarelaOutflowMom)
                      <span class="font-bold shrink-0 {{ $sukarelaOutflowMom['is_down'] ? 'text-emerald-600 dark:text-emerald-400' : ($sukarelaOutflowMom['is_up'] ? 'text-rose-600 dark:text-rose-400' : 'text-gray-500 dark:text-gray-400') }}" title="Penarikan Sukarela {{ $refMonthLabel }} vs {{ $prevMonthLabel }}">
                        {{ $sukarelaOutflowMom['is_up'] ? '↑' : ($sukarelaOutflowMom['is_down'] ? '↓' : '') }} {{ $sukarelaOutflowMom['percent_text'] }}
                      </span>
                    @endif
                  </div>
                  <div class="mt-1 text-sm font-bold text-rose-600 dark:text-rose-400">
                    - Rp {{ number_format($sukarelaDebit, 0, ',', '.') }}
                  </div>
                </div>
              </div>
            </div>
            <div class="mt-3 flex items-center justify-between gap-1.5 text-[11px] text-gray-500 dark:text-gray-400 truncate">
              <span>{{ $periodLabel }}</span>
              @if($divLabel)
                <span class="shrink-0">• {{ $divLabel }}</span>
              @endif
            </div>
          </div>

          <!-- 3. Saldo Total -->
          <div class="overflow-hidden rounded-xl bg-sky-50/80 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800/50 p-4 sm:p-5 shadow-xs flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between gap-2">
                <dt class="text-[11px] font-bold uppercase tracking-wide text-sky-700 dark:text-sky-300">
                  {{ $type === 'deposit' ? 'Total Setoran (Kredit)' : ($type === 'withdrawal' ? 'Total Penarikan (Debit)' : 'Saldo Total') }}
                </dt>
                <span class="inline-flex items-center rounded-md bg-sky-100 dark:bg-sky-900/60 px-1.5 py-0.5 text-[10px] font-bold text-sky-800 dark:text-sky-200 shrink-0">
                  {{ $filteredTransactionsCount }} Data
                </span>
              </div>
              <dd class="mt-2 text-xl sm:text-2xl font-bold tracking-tight text-gray-900 dark:text-white">
                Rp {{ number_format($totalMutasiAmount, 0, ',', '.') }}
              </dd>
              @if($isBalanceMode && $totalSaldoMom)
                <div class="mt-1 flex items-center gap-1.5 text-xs" title="Selisih saldo total {{ $refMonthLabel }} dibanding {{ $prevMonthLabel }}: {{ $totalSaldoMom['diff'] >= 0 ? '+' : '-' }}Rp {{ number_format($totalSaldoMom['abs_diff'], 0, ',', '.') }}">
                  <span class="font-bold {{ $totalSaldoMom['is_up'] ? 'text-emerald-600 dark:text-emerald-400' : ($totalSaldoMom['is_down'] ? 'text-rose-600 dark:text-rose-400' : 'text-gray-500 dark:text-gray-400') }}">
                    {{ $totalSaldoMom['is_up'] ? '↑' : ($totalSaldoMom['is_down'] ? '↓' : '') }} {{ $totalSaldoMom['percent_text'] }}
                  </span>
                  <span class="text-gray-500 dark:text-gray-400">vs {{ $prevMonthLabel }}</span>
                </div>
              @endif

              <!-- Total Setoran (↑) & Total Ditarik (↓) -->
              <div class="mt-3 pt-4 border-t border-sky-200 dark:border-sky-800/50 space-y-2.5 text-xs">
                <div>
                  <div class="flex items-center justify-between gap-2 text-[11px]">
                    <div class="flex items-center gap-1.5 min-w-0">
                      <span class="flex h-3.5 w-3.5 items-center justify-center rounded-full bg-emerald-600 text-white text-[9px] font-black shrink-0">↑</span>
                      <span class="font-medium text-gray-600 dark:text-gray-300 truncate">Total Setoran</span>
                    </div>
                    @if($totalInflowMom)
                      <span class="font-bold shrink-0 {{ $totalInflowMom['is_up'] ? 'text-emerald-600 dark:text-emerald-400' : ($totalInflowMom['is_down'] ? 'text-rose-600 dark:text-rose-400' : 'text-gray-500 dark:text-gray-400') }}" title="Total Setoran {{ $refMonthLabel }} vs {{ $prevMonthLabel }}">
                        {{ $totalInflowMom['is_up'] ? '↑' : ($totalInflowMom['is_down'] ? '↓' : '') }} {{ $totalInflowMom['percent_text'] }}
                      </span>
                    @endif
                  </div>
                  <div class="mt-1 text-sm font-bold text-emerald-600 dark:text-emerald-400">
                    + Rp {{ number_format($totalCredit, 0, ',', '.') }}
                  </div>
                </div>
                <div>
                  <div class="flex items-center justify-between gap-2 text-[11px]">
                    <div class="flex items-center gap-1.5 min-w-0">
                      <span class="flex h-3.5 w-3.5 items-center justify-center rounded-full bg-rose-600 text-white text-[9px] font-black shrink-0">↓</span>
                      <span class="font-medium text-gray-600 dark:text-gray-300 truncate">Total Ditarik</span>
                    </div>
                    @if($totalOutflowMom)
                      <span class="font-bold shrink-0 {{ $totalOutflowMom['is_down'] ? 'text-emerald-600 dark:text-emerald-400' : ($totalOutflowMom['is_up'] ? 'text-rose-600 dark:text-rose-400' : 'text-gray-500 dark:text-gray-400') }}" title="Total Penarikan {{ $refMonthLabel }} vs {{ $prevMonthLabel }}">
                        {{ $totalOutflowMom['is_up'] ? '↑' : ($totalOutflowMom['is_down'] ? '↓' : '') }} {{ $totalOutflowMom['percent_text'] }}
                      </span>
                    @endif
                  </div>
                  <div class="mt-1 text-sm font-bold text-rose-600 dark:text-rose-400">
                    - Rp {{ number_format($totalDebit, 0, ',', '.') }}
                  </div>
                </div>
              </div>
            </div>
            <div class="mt-3 flex items-center justify-between gap-1.5 text-[11px] text-gray-500 dark:text-gray-400 truncate">
              <span>{{ $periodLabel }}</span>
              <span class="shrink-0">{{ $filteredTransactionsCount }} Tx</span>
            </div>
          </div>

          <!-- 4. Pinjaman / Cicilan Karyawan (Melibatkan Saving Syirkah) -->
          @php
            $loanOutMom = $loanSyirkah['outstanding_mom'] ?? null;
            $loanPaidMom = $loanSyirkah['paid_mom'] ?? null;
            $loanDisbMom = $loanSyirkah['disbursed_mom'] ?? null;
          @endphp
          <div class="overflow-hidden rounded-xl bg-purple-50/80 dark:bg-purple-950/40 border border-purple-200 dark:border-purple-800/50 p-4 sm:p-5 shadow-xs flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between gap-2">
                <dt class="text-[11px] font-bold uppercase tracking-wide text-purple-700 dark:text-purple-300">
                  Pinjaman Syirkah
                </dt>
                <span class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[10px] font-bold shrink-0 {{ $loanSyirkah['outstanding_display'] > 0 ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200' }}">
                  {{ $loanSyirkah['outstanding_display'] > 0 ? 'Terhutang' : ($loanSyirkah['total_loans_count'] > 0 ? 'Lunas' : '0 Data') }}
                </span>
              </div>
              <dd class="mt-2 text-xl sm:text-2xl font-bold tracking-tight text-gray-900 dark:text-white" title="Sisa pinjaman syirkah belum terbayar ({{ $periodLabel }})">
                Rp {{ number_format($loanSyirkah['outstanding_display'], 0, ',', '.') }}
              </dd>
              @if($loanOutMom)
                <div class="mt-1 flex items-center gap-1.5 text-xs" title="Perubahan sisa terhutang {{ $refMonthLabel }} dibanding {{ $prevMonthLabel }}: {{ $loanOutMom['diff'] >= 0 ? '+' : '-' }}Rp {{ number_format($loanOutMom['abs_diff'], 0, ',', '.') }}">
                  <span class="font-bold {{ $loanOutMom['is_down'] ? 'text-emerald-600 dark:text-emerald-400' : ($loanOutMom['is_up'] ? 'text-rose-600 dark:text-rose-400' : 'text-gray-500 dark:text-gray-400') }}">
                    {{ $loanOutMom['is_up'] ? '↑' : ($loanOutMom['is_down'] ? '↓' : '') }} {{ $loanOutMom['percent_text'] }}
                  </span>
                  <span class="text-gray-500 dark:text-gray-400">vs {{ $prevMonthLabel }}</span>
                </div>
              @endif

              <!-- Masuk Terbayar (↑) & Pinjaman Keluar (↓) -->
              <div class="mt-3 pt-4 border-t border-purple-200 dark:border-purple-800/50 space-y-2.5 text-xs">
                <div>
                  <div class="flex items-center justify-between gap-2 text-[11px]">
                    <div class="flex items-center gap-1.5 min-w-0">
                      <span class="flex h-3.5 w-3.5 items-center justify-center rounded-full bg-emerald-600 text-white text-[9px] font-black shrink-0">↑</span>
                      <span class="font-medium text-gray-600 dark:text-gray-300 truncate">Masuk Terbayar ({{ $loanSyirkah['paid_count'] }})</span>
                    </div>
                    @if($loanPaidMom)
                      <span class="font-bold shrink-0 {{ $loanPaidMom['is_up'] ? 'text-emerald-600 dark:text-emerald-400' : ($loanPaidMom['is_down'] ? 'text-rose-600 dark:text-rose-400' : 'text-gray-500 dark:text-gray-400') }}" title="Cicilan terbayar {{ $refMonthLabel }} vs {{ $prevMonthLabel }}">
                        {{ $loanPaidMom['is_up'] ? '↑' : ($loanPaidMom['is_down'] ? '↓' : '') }} {{ $loanPaidMom['percent_text'] }}
                      </span>
                    @endif
                  </div>
                  <div class="mt-1 text-sm font-bold text-emerald-600 dark:text-emerald-400">
                    + Rp {{ number_format($loanSyirkah['paid_display'], 0, ',', '.') }}
                  </div>
                </div>
                <div>
                  <div class="flex items-center justify-between gap-2 text-[11px]">
                    <div class="flex items-center gap-1.5 min-w-0">
                      <span class="flex h-3.5 w-3.5 items-center justify-center rounded-full bg-rose-600 text-white text-[9px] font-black shrink-0">↓</span>
                      <span class="font-medium text-gray-600 dark:text-gray-300 truncate">Pinjaman Keluar ({{ $loanSyirkah['disbursed_count'] }})</span>
                    </div>
                    @if($loanDisbMom)
                      <span class="font-bold shrink-0 {{ $loanDisbMom['is_down'] ? 'text-emerald-600 dark:text-emerald-400' : ($loanDisbMom['is_up'] ? 'text-rose-600 dark:text-rose-400' : 'text-gray-500 dark:text-gray-400') }}" title="Pinjaman baru dicairkan {{ $refMonthLabel }} vs {{ $prevMonthLabel }}">
                        {{ $loanDisbMom['is_up'] ? '↑' : ($loanDisbMom['is_down'] ? '↓' : '') }} {{ $loanDisbMom['percent_text'] }}
                      </span>
                    @endif
                  </div>
                  <div class="mt-1 text-sm font-bold text-rose-600 dark:text-rose-400">
                    - Rp {{ number_format($loanSyirkah['disbursed_display'], 0, ',', '.') }}
                  </div>
                </div>
              </div>
            </div>
            <div class="mt-3 flex items-center justify-between gap-1.5 text-[11px] text-gray-500 dark:text-gray-400 truncate">
              <span>{{ $periodLabel }}@if($divLabel) • {{ $divLabel }}@endif</span>
              <span class="shrink-0">{{ $loanSyirkah['active_count'] }} Aktif • {{ $loanSyirkah['paid_off_count'] }} Lunas</span>
            </div>
          </div>
        @else
          <!-- ==================== WITHDRAWALS TAB CARDS ==================== -->
          @php
            $wdPeriodLabel = $withdrawalMonth ? \Carbon\Carbon::parse($withdrawalMonth)->translatedFormat('F Y') : 'Semua Periode';
            $wdDivLabel = $isDivisionScoped ? $adminDivisionName : ($selectedWithdrawalDivisionName ?? null);
          @endphp

          <!-- 1. Antrean Pengajuan Tarik (Pending) -->
          <div class="overflow-hidden rounded-xl {{ $pendingWithdrawalsCount > 0 ? 'bg-amber-50/90 dark:bg-amber-950/40 border-amber-300 dark:border-amber-700/60 ring-2 ring-amber-400/40' : 'bg-gray-50/80 dark:bg-gray-900/40 border-gray-200 dark:border-gray-700' }} border p-4 sm:p-5 shadow-xs">
            <div class="flex items-center justify-between gap-1">
              <dt class="truncate text-xs font-semibold uppercase tracking-wider {{ $pendingWithdrawalsCount > 0 ? 'text-amber-700 dark:text-amber-300' : 'text-gray-600 dark:text-gray-400' }}">
                Antrean Pengajuan Tarik
              </dt>
              @if($pendingWithdrawalsCount > 0)
                <span class="inline-flex items-center rounded-full bg-amber-200/90 px-2 py-0.5 text-xs font-bold text-amber-900 dark:bg-amber-900/80 dark:text-amber-200 animate-pulse shrink-0">
                  {{ $pendingWithdrawalsCount }} Baru
                </span>
              @endif
            </div>
            <dd class="mt-2 text-xl sm:text-2xl font-bold tracking-tight {{ $pendingWithdrawalsCount > 0 ? 'text-amber-950 dark:text-amber-100' : 'text-gray-700 dark:text-gray-300' }}">
              Rp {{ number_format($pendingWithdrawalsNominal, 0, ',', '.') }}
            </dd>
            <div class="mt-1 text-[11px] {{ $pendingWithdrawalsCount > 0 ? 'text-amber-800/80 dark:text-amber-300/80' : 'text-gray-500 dark:text-gray-400' }} truncate">
              {{ $pendingWithdrawalsCount }} Pengajuan Menunggu Approval
            </div>
          </div>

          <!-- 2. Pengajuan Disetujui (Belum Bayar) -->
          <div class="overflow-hidden rounded-xl {{ $acceptedWithdrawalsCount > 0 ? 'bg-blue-50/90 dark:bg-blue-950/40 border-blue-300 dark:border-blue-700/60' : 'bg-gray-50/80 dark:bg-gray-900/40 border-gray-200 dark:border-gray-700' }} border p-4 sm:p-5 shadow-xs">
            <div class="flex items-center justify-between gap-1">
              <dt class="truncate text-xs font-semibold uppercase tracking-wider {{ $acceptedWithdrawalsCount > 0 ? 'text-blue-700 dark:text-blue-300' : 'text-gray-600 dark:text-gray-400' }}">
                Disetujui (Belum Bayar)
              </dt>
              @if($acceptedWithdrawalsCount > 0)
                <span class="inline-flex items-center rounded-full bg-blue-200 px-2 py-0.5 text-xs font-bold text-blue-900 dark:bg-blue-900/80 dark:text-blue-200 shrink-0">
                  {{ $acceptedWithdrawalsCount }} ACC
                </span>
              @endif
            </div>
            <dd class="mt-2 text-xl sm:text-2xl font-bold tracking-tight {{ $acceptedWithdrawalsCount > 0 ? 'text-blue-950 dark:text-blue-100' : 'text-gray-700 dark:text-gray-300' }}">
              Rp {{ number_format($acceptedWithdrawalsNominal, 0, ',', '.') }}
            </dd>
            <div class="mt-1 text-[11px] {{ $acceptedWithdrawalsCount > 0 ? 'text-blue-800/80 dark:text-blue-300/80' : 'text-gray-500 dark:text-gray-400' }} truncate">
              {{ $acceptedWithdrawalsCount }} Pengajuan Siap Ditransfer
            </div>
          </div>

          <!-- 3. Selesai Dibayar (Paid) -->
          <div class="overflow-hidden rounded-xl bg-emerald-50/80 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/50 p-4 sm:p-5 shadow-xs">
            <div class="flex items-center justify-between gap-1">
              <dt class="truncate text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                Selesai Dibayar (Paid)
              </dt>
              @if($paidWithdrawalsCount > 0)
                <span class="inline-flex items-center rounded-full bg-emerald-200 px-2 py-0.5 text-xs font-bold text-emerald-900 dark:bg-emerald-900/80 dark:text-emerald-200 shrink-0">
                  {{ $paidWithdrawalsCount }} Selesai
                </span>
              @endif
            </div>
            <dd class="mt-2 text-xl sm:text-2xl font-bold tracking-tight text-emerald-950 dark:text-emerald-100">
              Rp {{ number_format($paidWithdrawalsNominal, 0, ',', '.') }}
            </dd>
            <div class="mt-1 text-[11px] text-emerald-700/80 dark:text-emerald-300/80 truncate">
              {{ $paidWithdrawalsCount }} Pengajuan Selesai Ditransfer
            </div>
          </div>

          <!-- 4. Total Pengajuan Penarikan / Ditolak -->
          <div class="overflow-hidden rounded-xl bg-violet-50/80 dark:bg-violet-950/40 border border-violet-200 dark:border-violet-800/50 p-4 sm:p-5 shadow-xs">
            <div class="flex items-center justify-between gap-1">
              <dt class="truncate text-xs font-semibold uppercase tracking-wider text-violet-600 dark:text-violet-400">
                @if($withdrawalStatusFilter === 'rejected')
                  Pengajuan Ditolak
                @else
                  Total Pengajuan Penarikan
                @endif
              </dt>
              <span class="inline-flex items-center rounded-md bg-violet-100 dark:bg-violet-900/60 px-1.5 py-0.5 text-[10px] font-bold text-violet-800 dark:text-violet-300 shrink-0">
                {{ $totalWithdrawalsCount }} Total
              </span>
            </div>
            <dd class="mt-2 text-xl sm:text-2xl font-bold tracking-tight text-violet-950 dark:text-violet-100">
              @if($withdrawalStatusFilter === 'rejected')
                Rp {{ number_format($rejectedWithdrawalsNominal, 0, ',', '.') }}
              @else
                Rp {{ number_format($totalWithdrawalsNominal, 0, ',', '.') }}
              @endif
            </dd>
            <div class="mt-1 text-[11px] text-violet-700/80 dark:text-violet-300/80 truncate">
              @if($withdrawalStatusFilter === 'rejected')
                {{ $rejectedWithdrawalsCount }} Pengajuan Ditolak
              @else
                {{ $wdPeriodLabel }}{{ $wdDivLabel ? ' • Divisi ' . $wdDivLabel : '' }} ({{ $rejectedWithdrawalsCount }} Ditolak)
              @endif
            </div>
          </div>
        @endif
      </div>

      <!-- 2. PRIMARY NAVIGATION TABS (MUTASI VS PENGAJUAN PENARIKAN) -->
      <div class="mb-5 border-b border-gray-200 dark:border-gray-700">
        <nav class="-mb-px flex space-x-4 sm:space-x-8">
          <!-- Tab 1: Mutasi Rekening Syirkah (Buku Kas) -->
          <button
            type="button"
            wire:click="setActiveTab('transactions')"
            class="whitespace-nowrap py-3 px-1 border-b-2 font-bold text-xs sm:text-sm flex items-center gap-2 transition {{ $activeTab === 'transactions' ? 'border-emerald-500 text-emerald-600 dark:text-emerald-400' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-200' }}"
          >
            <x-heroicon-o-queue-list class="h-4 w-4 sm:h-5 sm:w-5" />
            <span>Mutasi Rekening (Buku Kas)</span>
            @if($pendingCount > 0)
              <span class="rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-300 px-2 py-0.5 text-[11px] font-bold">
                {{ $pendingCount }}
              </span>
            @endif
          </button>

          <!-- Tab 2: Pengajuan Penarikan Karyawan -->
          <button
            type="button"
            wire:click="setActiveTab('withdrawals')"
            class="whitespace-nowrap py-3 px-1 border-b-2 font-bold text-xs sm:text-sm flex items-center gap-2 transition {{ $activeTab === 'withdrawals' ? 'border-teal-500 text-teal-600 dark:text-teal-400' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-200' }}"
          >
            <x-heroicon-o-arrow-up-tray class="h-4 w-4 sm:h-5 sm:w-5" />
            <span>Pengajuan Penarikan Karyawan</span>
            @if($pendingWithdrawalsCount > 0)
              <span class="rounded-full bg-amber-500 text-white px-2 py-0.5 text-[11px] font-extrabold animate-pulse">
                {{ $pendingWithdrawalsCount }} Baru
              </span>
            @endif
          </button>
        </nav>
      </div>

      <!-- =========================================================================
           TAB 1: MUTASI REKENING (BUKU KAS)
           ========================================================================= -->
      @if($activeTab === 'transactions')
        <!-- Status Filter Tabs & Search Bar (Bersebelahan) -->
        <div class="mb-4 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
          <!-- Status & Type Tabs -->
          <div class="inline-flex items-center rounded-xl bg-gray-100 dark:bg-gray-900 p-1 text-xs font-medium overflow-x-auto shrink-0">
            <button type="button" 
                    wire:click="$set('statusFilter', '')" 
                    class="rounded-lg px-3 py-1.5 transition-colors whitespace-nowrap {{ $statusFilter === '' ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 font-semibold shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200' }}">
              Semua
            </button>
            <button type="button" 
                    wire:click="$set('statusFilter', 'pending')" 
                    class="relative rounded-lg px-3 py-1.5 transition-colors whitespace-nowrap {{ $statusFilter === 'pending' ? 'bg-amber-500 text-white font-semibold shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-amber-600 dark:hover:text-amber-400' }}">
              Menunggu
              @if($pendingCount > 0)
                <span class="ml-1 rounded-full bg-amber-100 px-1.5 py-0.2 text-[10px] font-bold text-amber-800 {{ $statusFilter === 'pending' ? 'bg-white text-amber-900' : '' }}">
                  {{ $pendingCount }}
                </span>
              @endif
            </button>
            <button type="button" 
                    wire:click="$set('statusFilter', 'approved')" 
                    class="rounded-lg px-3 py-1.5 transition-colors whitespace-nowrap {{ $statusFilter === 'approved' ? 'bg-emerald-600 text-white font-semibold shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-emerald-600 dark:hover:text-emerald-400' }}">
              Disetujui
            </button>
            <button type="button" 
                    wire:click="$set('statusFilter', 'rejected')" 
                    class="rounded-lg px-3 py-1.5 transition-colors whitespace-nowrap {{ $statusFilter === 'rejected' ? 'bg-rose-600 text-white font-semibold shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-rose-600 dark:hover:text-rose-400' }}">
              Ditolak
            </button>

            <span class="h-4 w-px bg-gray-300 dark:bg-gray-700 mx-1"></span>

            <button type="button" 
                    wire:click="$set('type', '{{ $type === 'withdrawal' ? '' : 'withdrawal' }}')" 
                    class="rounded-lg px-3 py-1.5 transition-colors whitespace-nowrap flex items-center gap-1 {{ $type === 'withdrawal' ? 'bg-rose-600 text-white font-bold shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-rose-600 dark:hover:text-rose-400' }}"
                    title="Filter khusus mutasi Penarikan / Pencairan">
              <span>Penarikan</span>
              @if($withdrawalTxCount > 0)
                <span class="rounded-full px-1.5 py-0.2 text-[10px] font-bold {{ $type === 'withdrawal' ? 'bg-white text-rose-700' : 'bg-rose-100 text-rose-800 dark:bg-rose-900/60 dark:text-rose-300' }}">
                  {{ $withdrawalTxCount }}
                </span>
              @endif
            </button>
          </div>

          <!-- Search Bar & Export (Bersebelahan, flex-1) -->
          <div class="flex items-center gap-2 flex-1 min-w-[220px]">
            <div class="relative flex-1">
              <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
              </div>
              <x-input type="text" class="block w-full pl-9 pr-8 text-xs sm:text-sm rounded-xl border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 focus:ring-emerald-500 focus:border-emerald-500 shadow-2xs" name="search" id="search" autocomplete="off" wire:model.live.debounce.300ms="search" placeholder="Cari Karyawan, NIP..." />
              @if ($search)
                <button type="button" wire:click="$set('search', '')" class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 focus:outline-none">
                  <x-heroicon-o-x-mark class="size-4" />
                </button>
              @endif
            </div>
            <button type="button" wire:click="exportExcel" wire:loading.attr="disabled" wire:target="exportExcel" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold border border-emerald-300 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 bg-emerald-50/80 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/60 shadow-2xs transition whitespace-nowrap cursor-pointer disabled:opacity-50" title="Export Excel Data Mutasi">
              <svg wire:loading.remove wire:target="exportExcel" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
              </svg>
              <svg wire:loading wire:target="exportExcel" class="animate-spin h-4 w-4 text-emerald-600 dark:text-emerald-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
              </svg>
              <span class="hidden sm:inline" wire:loading.remove wire:target="exportExcel">Export Excel</span>
              <span class="hidden sm:inline" wire:loading wire:target="exportExcel">Mengekspor...</span>
            </button>
          </div>
        </div>

        <!-- Bulk Actions Bar -->
        @if(count($selectedTransactions) > 0)
          <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 p-3 text-xs">
            <div class="flex items-center gap-2 font-medium text-amber-900 dark:text-amber-200">
              <span class="flex h-5 w-5 items-center justify-center rounded-full bg-amber-500 text-white font-bold text-[11px]">
                {{ count($selectedTransactions) }}
              </span>
              <span>Transaksi Dipilih</span>
            </div>
            <div class="flex items-center gap-2">
              <button type="button" wire:click="bulkApprove" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1.5 font-semibold text-white hover:bg-emerald-700">
                <x-heroicon-o-check class="h-4 w-4" /> Setujui Semua
              </button>
              <button type="button" wire:click="openBulkRejectModal" class="inline-flex items-center gap-1 rounded-lg bg-rose-600 px-2.5 py-1.5 font-semibold text-white hover:bg-rose-700">
                <x-heroicon-o-x-mark class="h-4 w-4" /> Tolak Semua
              </button>
              <button type="button" wire:click="openBulkDeleteModal" class="inline-flex items-center gap-1 rounded-lg bg-gray-600 px-2.5 py-1.5 font-semibold text-white hover:bg-gray-700">
                <x-heroicon-o-trash class="h-4 w-4" /> Hapus Semua
              </button>
            </div>
          </div>
        @endif

        <!-- Transactions Table (Desktop & Tablet) -->
        <div class="hidden md:block overflow-x-auto rounded-xl border border-gray-100 dark:border-gray-700">
          <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-xs">
            <thead class="bg-gray-50 dark:bg-gray-700/50 uppercase tracking-wider text-[11px] text-gray-500 dark:text-gray-400">
              <tr>
                <th scope="col" class="py-3 px-3 w-8 text-center">
                  <input type="checkbox" wire:model.live="selectAll" class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500" />
                </th>
                <th scope="col" class="py-3 px-3 font-bold text-left">Tanggal</th>
                <th scope="col" class="py-3 px-3 font-bold text-left">Karyawan</th>
                <th scope="col" class="py-3 px-3 font-bold text-left">Keterangan</th>
                <th scope="col" class="py-3 px-3 font-bold text-right">Syirkah Wajib</th>
                <th scope="col" class="py-3 px-3 font-bold text-right">Sukarela (SSR)</th>
                <th scope="col" class="py-3 px-3 font-bold text-right">Nominal</th>
                <th scope="col" class="py-3 px-3 font-bold text-center">Status</th>
                <th scope="col" class="py-3 px-3 font-bold text-center">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 bg-white dark:bg-gray-800">
              @forelse ($transactions as $tx)
                @php
                  $isDep = $tx->transaction_type === 'deposit';
                  $totNom = (float) ($tx->mandatory_amount + $tx->secondary_amount);
                @endphp
                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30 transition">
                  <td class="py-3 px-3 text-center">
                    <input type="checkbox" value="{{ $tx->id }}" wire:model.live="selectedTransactions" class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500" />
                  </td>
                  <td class="py-3 px-3 whitespace-nowrap">
                    <div class="font-bold text-gray-900 dark:text-white">
                      {{ \Carbon\Carbon::parse($tx->created_at)->translatedFormat('d M Y') }}
                    </div>
                    <div class="text-[11px] text-gray-400">
                      {{ \Carbon\Carbon::parse($tx->created_at)->format('H:i') }} WIB
                    </div>
                    @if(!empty($tx->effective_period_month) && $tx->effective_period_month !== \Carbon\Carbon::parse($tx->created_at)->format('Y-m'))
                      <span class="mt-0.5 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-sky-100 text-sky-800 dark:bg-sky-900/60 dark:text-sky-300">
                        Periode {{ \Carbon\Carbon::createFromFormat('Y-m', $tx->effective_period_month)->locale('id')->translatedFormat('M Y') }}
                      </span>
                    @endif
                  </td>
                  <td class="py-3 px-3 whitespace-nowrap">
                    <div class="font-bold text-gray-900 dark:text-white">{{ $tx->user->name ?? '-' }}</div>
                    <div class="text-[11px] text-gray-400">NIP: {{ $tx->user->nip ?? '-' }} • {{ $tx->user->division->name ?? '-' }}</div>
                  </td>
                  <td class="py-3 px-3">
                    <div class="font-medium text-gray-800 dark:text-gray-200">{{ $tx->description ?: ($isDep ? 'Setoran Syirkah' : 'Pencairan Syirkah') }}</div>
                    <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-semibold {{ $isDep ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' }}">
                      {{ $isDep ? 'Setoran (Kredit)' : 'Penarikan (Debit)' }}
                    </span>
                  </td>
                  <td class="py-3 px-3 text-right whitespace-nowrap font-medium text-gray-700 dark:text-gray-300">
                    Rp {{ number_format($tx->mandatory_amount, 0, ',', '.') }}
                  </td>
                  <td class="py-3 px-3 text-right whitespace-nowrap font-medium text-gray-700 dark:text-gray-300">
                    Rp {{ number_format($tx->secondary_amount, 0, ',', '.') }}
                  </td>
                  <td class="py-3 px-3 text-right whitespace-nowrap font-extrabold {{ $isDep ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                    {{ $isDep ? '+' : '-' }} Rp {{ number_format($totNom, 0, ',', '.') }}
                  </td>
                  <td class="py-3 px-3 text-center whitespace-nowrap">
                    @if($tx->status === 'approved')
                      <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800">
                        Disetujui
                      </span>
                    @elseif($tx->status === 'pending')
                      <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-300 dark:border-amber-800 animate-pulse">
                        Menunggu
                      </span>
                    @else
                      <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300 border border-rose-300 dark:border-rose-800" title="{{ $tx->rejection_reason }}">
                        Ditolak
                      </span>
                    @endif
                  </td>
                  <td class="py-3 px-3 text-center whitespace-nowrap">
                    <div class="flex items-center justify-center gap-1">
                      @if($tx->status === 'pending')
                        <button type="button" wire:click="approve('{{ $tx->id }}')" class="p-1 rounded text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-950/40" title="Setujui Mutasi">
                          <x-heroicon-o-check class="h-4 w-4" />
                        </button>
                        <button type="button" wire:click="openRejectModal('{{ $tx->id }}')" class="p-1 rounded text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40" title="Tolak Mutasi">
                          <x-heroicon-o-x-mark class="h-4 w-4" />
                        </button>
                      @endif

                      @if(Auth::user()?->isSyirkah || Auth::user()?->isOwner)
                        <button type="button" wire:click="openEditNominalModal('{{ $tx->id }}')" class="p-1 rounded text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-950/40" title="Edit Nominal">
                          <x-heroicon-o-pencil-square class="h-4 w-4" />
                        </button>
                        <button type="button" wire:click="openDeleteModal('{{ $tx->id }}')" class="p-1 rounded text-gray-500 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40" title="Hapus Permanen">
                          <x-heroicon-o-trash class="h-4 w-4" />
                        </button>
                      @endif

                      @if($tx->effective_transfer_proof)
                        <button type="button" wire:click="viewProof('{{ $tx->effective_transfer_proof_url }}')" class="p-1 rounded text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-950/40" title="Lihat Bukti Transfer">
                          <x-heroicon-o-document-magnifying-glass class="h-4 w-4" />
                        </button>
                        <button type="button" wire:click="openUploadProofModal('{{ $tx->id }}', 'transaction')" class="p-1 rounded text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-950/40" title="Ganti / Upload Ulang Bukti Transfer">
                          <x-heroicon-o-arrow-up-tray class="h-4 w-4" />
                        </button>
                      @elseif($tx->transaction_type === 'withdrawal')
                        <button type="button" wire:click="openUploadProofModal('{{ $tx->id }}', 'transaction')" class="p-1 rounded text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-950/40" title="Upload Bukti Transfer">
                          <x-heroicon-o-arrow-up-tray class="h-4 w-4" />
                        </button>
                      @endif
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="9" class="py-8 text-center text-gray-400 dark:text-gray-500">
                    Tidak ada data mutasi syirkah ditemukan.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <!-- Mobile Transactions List -->
        <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-700/60 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
          @forelse ($transactions as $tx)
            @php
              $isDep = $tx->transaction_type === 'deposit';
              $totNom = (float) ($tx->mandatory_amount + $tx->secondary_amount);
            @endphp
            <div class="p-3.5 bg-white dark:bg-gray-800">
              <div class="flex items-start justify-between gap-2">
                <div>
                  <h4 class="text-xs font-bold text-gray-900 dark:text-white">{{ $tx->user->name ?? '-' }}</h4>
                  <p class="text-[11px] text-gray-400">{{ $tx->user->division->name ?? '-' }} • {{ \Carbon\Carbon::parse($tx->created_at)->translatedFormat('d M Y, H:i') }}</p>
                </div>
                <div class="text-right">
                  <span class="text-xs font-extrabold {{ $isDep ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                    {{ $isDep ? '+' : '-' }} Rp {{ number_format($totNom, 0, ',', '.') }}
                  </span>
                  <div class="mt-0.5">
                    @if($tx->status === 'approved')
                      <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-emerald-100 text-emerald-800">Disetujui</span>
                    @elseif($tx->status === 'pending')
                      <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-100 text-amber-800">Pending</span>
                    @else
                      <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-rose-100 text-rose-800">Ditolak</span>
                    @endif
                  </div>
                </div>
              </div>

              <p class="text-[11px] text-gray-600 dark:text-gray-300 mt-1.5">{{ $tx->description }}</p>

              <div class="mt-2.5 flex items-center justify-between pt-2 border-t border-gray-100 dark:border-gray-700 text-xs">
                <span class="text-[10px] text-gray-400">W: Rp {{ number_format($tx->mandatory_amount, 0, ',', '.') }} | S: Rp {{ number_format($tx->secondary_amount, 0, ',', '.') }}</span>
                <div class="flex items-center gap-2">
                  @if($tx->status === 'pending')
                    <button type="button" wire:click="approve('{{ $tx->id }}')" class="text-emerald-600 font-bold">Setujui</button>
                    <button type="button" wire:click="openRejectModal('{{ $tx->id }}')" class="text-rose-600 font-bold">Tolak</button>
                  @endif
                </div>
              </div>
            </div>
          @empty
            <div class="p-6 text-center text-gray-400 text-xs">Tidak ada mutasi syirkah.</div>
          @endforelse
        </div>

        @if($transactions->hasPages())
          <div class="mt-4">
            {{ $transactions->links() }}
          </div>
        @endif

      <!-- =========================================================================
           TAB 2: PENGAJUAN PENARIKAN KARYAWAN (APPROVAL LIFECYCLE)
           ========================================================================= -->
      @else
        <!-- Withdrawal Filters & Search (Bersebelahan) -->
        <div class="mb-4 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
          <!-- Status Filter Tabs -->
          <div class="inline-flex rounded-xl bg-gray-100 dark:bg-gray-900 p-1 text-xs font-medium overflow-x-auto shrink-0">
            <button type="button" 
                    wire:click="$set('withdrawalStatusFilter', '')" 
                    class="rounded-lg px-3 py-1.5 transition-colors whitespace-nowrap {{ $withdrawalStatusFilter === '' ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 font-semibold shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900' }}">
              Semua
            </button>
            <button type="button" 
                    wire:click="$set('withdrawalStatusFilter', 'pending')" 
                    class="rounded-lg px-3 py-1.5 transition-colors whitespace-nowrap {{ $withdrawalStatusFilter === 'pending' ? 'bg-amber-500 text-white font-semibold shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-amber-600' }}">
              Menunggu Admin ({{ $pendingWithdrawalsCount }})
            </button>
            <button type="button" 
                    wire:click="$set('withdrawalStatusFilter', 'accepted')" 
                    class="rounded-lg px-3 py-1.5 transition-colors whitespace-nowrap {{ $withdrawalStatusFilter === 'accepted' ? 'bg-blue-600 text-white font-semibold shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-blue-600' }}">
              Menunggu Owner ({{ $acceptedWithdrawalsCount }})
            </button>
            <button type="button" 
                    wire:click="$set('withdrawalStatusFilter', 'approved')" 
                    class="rounded-lg px-3 py-1.5 transition-colors whitespace-nowrap {{ $withdrawalStatusFilter === 'approved' ? 'bg-indigo-600 text-white font-semibold shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-indigo-600' }}">
              Antrean Bayar / Bot ({{ $approvedWithdrawalsCount }})
            </button>
            <button type="button" 
                    wire:click="$set('withdrawalStatusFilter', 'paid')" 
                    class="rounded-lg px-3 py-1.5 transition-colors whitespace-nowrap {{ $withdrawalStatusFilter === 'paid' ? 'bg-emerald-600 text-white font-semibold shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-emerald-600' }}">
              Selesai Dibayar ({{ $paidWithdrawalsCount }})
            </button>
            <button type="button" 
                    wire:click="$set('withdrawalStatusFilter', 'rejected')" 
                    class="rounded-lg px-3 py-1.5 transition-colors whitespace-nowrap {{ $withdrawalStatusFilter === 'rejected' ? 'bg-rose-600 text-white font-semibold shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-rose-600' }}">
              Ditolak ({{ $rejectedWithdrawalsCount }})
            </button>
          </div>

          <!-- Search Bar (Bersebelahan, flex-1) -->
          <div class="relative flex-1 min-w-[200px]">
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
              <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
              </svg>
            </div>
            <x-input type="text" class="block w-full pl-9 pr-8 text-xs sm:text-sm rounded-xl border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 focus:ring-teal-500 focus:border-teal-500 shadow-2xs" name="withdrawalSearch" id="withdrawalSearch" autocomplete="off" wire:model.live.debounce.300ms="withdrawalSearch" placeholder="Cari Karyawan, Alasan..." />
            @if ($withdrawalSearch)
              <button type="button" wire:click="$set('withdrawalSearch', '')" class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 focus:outline-none">
                <x-heroicon-o-x-mark class="size-4" />
              </button>
            @endif
          </div>
        </div>

        <!-- Quick Action Bar: Bot Transfer Pak Fathi -->
        @if(Auth::user()?->isOwner || Auth::user()?->group === 'owner' || Auth::user()?->group === 'superadmin')
          <div class="mb-4 p-3 rounded-xl border border-indigo-100 dark:border-indigo-900/60 bg-indigo-50/40 dark:bg-indigo-950/20 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2">
              <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-indigo-100 text-indigo-800 dark:bg-indigo-900 dark:text-indigo-200">
                🤖 Integrasi Bot Transfer Pak Fathi
              </span>
              <span class="text-gray-600 dark:text-gray-300">
                Antrean siap transfer (Approved): <b>{{ $approvedWithdrawalsCount }}</b> pengajuan
              </span>
            </div>
            <div class="flex items-center gap-2">
              <button type="button" wire:click="processBotTransferQueue" wire:loading.attr="disabled"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs transition disabled:opacity-50"
                title="Kirim seluruh antrean pengajuan syirkah berstatus APPROVED ke endpoint webhook secara berurutan">
                <span wire:loading.remove wire:target="processBotTransferQueue" class="inline-flex items-center gap-1">
                  <svg class="w-3.5 h-3.5 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                  </svg>
                  Proses Seluruh Antrean ke Bot
                </span>
                <span wire:loading wire:target="processBotTransferQueue" class="inline-flex items-center gap-1">
                  <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                  </svg>
                  Memproses Antrean...
                </span>
              </button>
            </div>
          </div>
        @endif

        <!-- Withdrawals Table (Desktop & Tablet) -->
        <div class="hidden md:block overflow-x-auto rounded-xl border border-gray-100 dark:border-gray-700">
          <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-xs">
            <thead class="bg-gray-50 dark:bg-gray-700/50 uppercase tracking-wider text-[11px] text-gray-500 dark:text-gray-400">
              <tr>
                <th scope="col" class="py-3.5 px-4 font-bold text-left">Tanggal Pengajuan</th>
                <th scope="col" class="py-3.5 px-4 font-bold text-left">Karyawan</th>
                <th scope="col" class="py-3.5 px-4 font-bold text-left">Tipe Penarikan</th>
                <th scope="col" class="py-3.5 px-4 font-bold text-right">Syirkah Wajib</th>
                <th scope="col" class="py-3.5 px-4 font-bold text-right">Sukarela (SSR)</th>
                <th scope="col" class="py-3.5 px-4 font-bold text-right">Total Penarikan</th>
                <th scope="col" class="py-3.5 px-4 font-bold text-center">Status</th>
                <th scope="col" class="py-3.5 px-4 font-bold text-center">Bot Transfer</th>
                <th scope="col" class="py-3.5 px-4 font-bold text-center">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 bg-white dark:bg-gray-800">
              @forelse ($withdrawals as $wd)
                @php
                  $badge = $wd->status_badge;
                @endphp
                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30 transition">
                  <td class="py-3 px-4 whitespace-nowrap">
                    <div class="font-bold text-gray-900 dark:text-white">
                      {{ \Carbon\Carbon::parse($wd->created_at)->translatedFormat('d M Y') }}
                    </div>
                    <div class="text-[11px] text-gray-400">
                      {{ \Carbon\Carbon::parse($wd->created_at)->format('H:i') }} WIB
                    </div>
                  </td>

                  <td class="py-3 px-4 whitespace-nowrap">
                    <div class="font-bold text-gray-900 dark:text-white">{{ $wd->user->name ?? '-' }}</div>
                    <div class="text-[11px] text-gray-400">NIP: {{ $wd->user->nip ?? '-' }} • {{ $wd->user->division->name ?? '-' }}</div>
                  </td>

                  <td class="py-3 px-4">
                    <div class="font-semibold text-gray-800 dark:text-gray-200">{{ $wd->withdrawal_type_label }}</div>
                    @if($wd->reason)
                      <p class="text-[11px] text-gray-500 dark:text-gray-400 line-clamp-1 italic mt-0.5">"{{ $wd->reason }}"</p>
                    @endif
                  </td>

                  <td class="py-3 px-4 text-right whitespace-nowrap font-medium text-gray-700 dark:text-gray-300">
                    @if($wd->is_amount_adjusted && abs($wd->effective_mandatory_amount - $wd->mandatory_amount) > 0.001)
                      <span class="font-bold text-gray-900 dark:text-white">Rp {{ number_format($wd->effective_mandatory_amount, 0, ',', '.') }}</span>
                      <p class="text-[10px] text-gray-400 font-normal line-through">Rp {{ number_format($wd->mandatory_amount, 0, ',', '.') }}</p>
                    @else
                      Rp {{ number_format($wd->effective_mandatory_amount, 0, ',', '.') }}
                    @endif
                  </td>
                  <td class="py-3 px-4 text-right whitespace-nowrap font-medium text-gray-700 dark:text-gray-300">
                    @if($wd->is_amount_adjusted && abs($wd->effective_secondary_amount - $wd->secondary_amount) > 0.001)
                      <span class="font-bold text-gray-900 dark:text-white">Rp {{ number_format($wd->effective_secondary_amount, 0, ',', '.') }}</span>
                      <p class="text-[10px] text-gray-400 font-normal line-through">Rp {{ number_format($wd->secondary_amount, 0, ',', '.') }}</p>
                    @else
                      Rp {{ number_format($wd->effective_secondary_amount, 0, ',', '.') }}
                    @endif
                  </td>

                  <td class="py-3 px-4 font-bold text-gray-900 dark:text-white whitespace-nowrap">
                    @if($wd->is_amount_adjusted)
                      <span class="text-rose-600 dark:text-rose-400 font-black block text-xs sm:text-sm">- Rp {{ number_format($wd->effective_total_amount, 0, ',', '.') }}</span>
                      <p class="text-[10px] text-gray-400 font-normal line-through mt-0.5">Rp {{ number_format($wd->total_amount, 0, ',', '.') }}</p>
                    @else
                      - Rp {{ number_format($wd->effective_total_amount, 0, ',', '.') }}
                    @endif
                  </td>

                  <td class="py-3 px-4 text-center whitespace-nowrap">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $badge['bg'] }} {{ $badge['text'] }} {{ $badge['border'] }}">
                      <span class="h-1.5 w-1.5 rounded-full {{ $wd->status === 'pending' ? 'bg-amber-500 animate-ping' : ($wd->status === 'accepted' ? 'bg-blue-500' : ($wd->status === 'approved' ? 'bg-indigo-500 animate-pulse' : ($wd->status === 'paid' ? 'bg-emerald-500' : 'bg-rose-500'))) }}"></span>
                      {{ $badge['label'] }}
                    </span>
                    <p class="text-[10px] text-gray-400 mt-0.5">{{ $badge['desc'] }}</p>
                  </td>

                  <td class="py-3 px-4 text-center whitespace-nowrap">
                    @php
                      $delivery = $wd->transferDelivery;
                    @endphp
                    @if ($delivery)
                      <div class="space-y-1">
                        @if ($delivery->delivery_status === 'SENT')
                          <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800">
                            ✓ SENT (200)
                          </span>
                          @if ($delivery->id_ledger)
                            <p class="font-mono text-[9px] text-gray-500 dark:text-gray-400">LDG: {{ $delivery->id_ledger }}</p>
                          @endif
                        @elseif ($delivery->delivery_status === 'RETRYING')
                          <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-300 dark:border-amber-800 animate-pulse">
                            ↻ RETRY ({{ $delivery->last_http_status ?: '-' }})
                          </span>
                          <p class="text-[9px] text-amber-600 dark:text-amber-400">Ke-{{ $delivery->retry_count }}</p>
                        @elseif (in_array($delivery->delivery_status, ['FAILED_VALIDATION', 'FAILED_AUTH', 'FAILED_SEND']))
                          <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300 border border-rose-300 dark:border-rose-800">
                            ✕ GAGAL ({{ $delivery->last_http_status ?: '-' }})
                          </span>
                        @else
                          <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">
                            {{ $delivery->delivery_status }}
                          </span>
                        @endif

                        <div>
                          <button type="button" wire:click="openTransferDeliveryModal('{{ $wd->id }}')"
                            class="text-[10px] font-medium text-sky-600 dark:text-sky-400 hover:underline">
                            🔍 Cek Respon
                          </button>
                        </div>
                      </div>
                    @elseif ($wd->status === 'approved')
                      <div class="space-y-1">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                          Belum Dikirim
                        </span>
                        <div>
                          <button type="button" wire:click="sendSingleToBotTransfer('{{ $wd->id }}')" wire:loading.attr="disabled"
                            class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                            Kirim ke Bot
                          </button>
                        </div>
                      </div>
                    @else
                      <span class="text-[10px] text-gray-400">-</span>
                    @endif
                  </td>

                  <td class="py-3 px-4 text-center whitespace-nowrap">
                    <div class="flex items-center justify-center gap-1.5">
                      <!-- Action for PENDING: Accept by Admin / Reject -->
                      @if($wd->status === 'pending')
                        <button 
                          type="button" 
                          wire:click="approveWithdrawal('{{ $wd->id }}')" 
                          wire:confirm="Setujui pengajuan penarikan ini dan teruskan ke Owner untuk persetujuan nominal?"
                          class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] shadow-xs transition"
                          title="Setujui Admin (Accept)"
                        >
                          <x-heroicon-o-check class="h-3.5 w-3.5" />
                          <span>Setujui</span>
                        </button>

                        <button 
                          type="button" 
                          wire:click="openRejectWithdrawalModal('{{ $wd->id }}')" 
                          class="p-1 rounded-lg text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition"
                          title="Tolak Pengajuan"
                        >
                          <x-heroicon-o-x-mark class="h-4 w-4" />
                        </button>
                      @endif

                      <!-- Action for ACCEPTED: Owner Approve & Set Nominal -->
                      @if($wd->status === 'accepted')
                        @if(Auth::user()?->isOwner || Auth::user()?->isSyirkah || Auth::user()?->isPayroll)
                          <button 
                            type="button" 
                            wire:click="openOwnerApproveModal('{{ $wd->id }}')" 
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-[11px] shadow-xs transition"
                            title="Setujui & Atur Nominal (Owner)"
                          >
                            <x-heroicon-o-pencil-square class="h-3.5 w-3.5" />
                            <span>Setujui Owner</span>
                          </button>
                        @endif

                        <button 
                          type="button" 
                          wire:click="openRejectWithdrawalModal('{{ $wd->id }}')" 
                          class="p-1 rounded-lg text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition"
                          title="Tolak Pengajuan"
                        >
                          <x-heroicon-o-x-mark class="h-4 w-4" />
                        </button>
                      @endif

                      <!-- Action for APPROVED: Mark as Paid / Reject -->
                      @if($wd->status === 'approved')
                        @if(Auth::user()?->isOwner || Auth::user()?->isSyirkah || Auth::user()?->isPayroll)
                          <button 
                            type="button" 
                            wire:click="openPayWithdrawalModal('{{ $wd->id }}')" 
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] shadow-xs transition"
                            title="Tandai Telah Dibayarkan (PAID)"
                          >
                            <x-heroicon-o-banknotes class="h-3.5 w-3.5" />
                            <span>Bayar (PAID)</span>
                          </button>
                        @endif

                        <button 
                          type="button" 
                          wire:click="openRejectWithdrawalModal('{{ $wd->id }}')" 
                          class="p-1 rounded-lg text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition"
                          title="Batalkan / Tolak"
                        >
                          <x-heroicon-o-x-mark class="h-4 w-4" />
                        </button>
                      @endif

                      <!-- View Detail -->
                      <button 
                        type="button" 
                        wire:click="openDetailWithdrawalModal('{{ $wd->id }}')" 
                        class="p-1 rounded-lg text-teal-600 hover:bg-teal-50 dark:hover:bg-teal-950/40 transition"
                        title="Rincian Pengajuan"
                      >
                        <x-heroicon-o-eye class="h-4 w-4" />
                      </button>

                      @if($wd->status === 'paid')
                        @if($wd->transfer_proof)
                          <button 
                            type="button" 
                            wire:click="viewProof('{{ $wd->transfer_proof_url }}')" 
                            class="p-1 rounded-lg text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition"
                            title="Lihat Bukti Transfer"
                          >
                            <x-heroicon-o-document-magnifying-glass class="h-4 w-4" />
                          </button>
                          <button 
                            type="button" 
                            wire:click="openUploadProofModal('{{ $wd->id }}', 'withdrawal')" 
                            class="p-1 rounded-lg text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 transition"
                            title="Ganti / Upload Ulang Bukti Transfer"
                          >
                            <x-heroicon-o-arrow-up-tray class="h-4 w-4" />
                          </button>
                        @else
                          <button 
                            type="button" 
                            wire:click="openUploadProofModal('{{ $wd->id }}', 'withdrawal')" 
                            class="p-1 rounded-lg text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-950/40 transition relative"
                            title="Upload Bukti Transfer (Belum Ada)"
                          >
                            <x-heroicon-o-arrow-up-tray class="h-4 w-4" />
                            <span class="absolute -top-0.5 -right-0.5 flex h-2 w-2">
                              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                              <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-amber-500"></span>
                            </span>
                          </button>
                        @endif
                      @endif

                      <!-- Delete for Syirkah / Owner -->
                      @if(Auth::user()?->isSyirkah || Auth::user()?->isOwner)
                        <button 
                          type="button" 
                          wire:click="deleteWithdrawal('{{ $wd->id }}')" 
                          wire:confirm="Hapus pengajuan penarikan ini?"
                          class="p-1 rounded-lg text-gray-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition"
                          title="Hapus Pengajuan"
                        >
                          <x-heroicon-o-trash class="h-4 w-4" />
                        </button>
                      @endif
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="9" class="py-8 text-center text-gray-400 dark:text-gray-500">
                    Tidak ada data pengajuan penarikan syirkah ditemukan.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <!-- Mobile Withdrawals List -->
        <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-700/60 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
          @forelse ($withdrawals as $wd)
            @php
              $badge = $wd->status_badge;
            @endphp
            <div class="p-3.5 bg-white dark:bg-gray-800 space-y-2">
              <div class="flex items-start justify-between gap-2">
                <div>
                  <p class="font-bold text-gray-900 dark:text-white text-xs">{{ $wd->user->name ?? '-' }}</p>
                  <p class="text-[10px] text-gray-400">{{ $wd->user->division->name ?? '-' }} • NIP: {{ $wd->user->nip ?? '-' }}</p>
                </div>
                <div class="text-right">
                  @if($wd->is_amount_adjusted)
                    <span class="font-black text-rose-600 dark:text-rose-400 text-xs block">
                      - Rp {{ number_format($wd->effective_total_amount, 0, ',', '.') }}
                    </span>
                    <span class="text-[9px] text-gray-400 line-through block mt-0.5">
                      Rp {{ number_format($wd->total_amount, 0, ',', '.') }}
                    </span>
                  @else
                    <span class="font-bold text-gray-900 dark:text-white text-xs">
                      - Rp {{ number_format($wd->effective_total_amount, 0, ',', '.') }}
                    </span>
                  @endif
                  <div class="mt-0.5">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold border {{ $badge['bg'] }} {{ $badge['text'] }} {{ $badge['border'] }}">
                      {{ $badge['label'] }}
                    </span>
                  </div>
                </div>
              </div>

              <div class="mt-2 text-[11px] text-gray-600 dark:text-gray-300">
                <span class="font-bold">{{ $wd->withdrawal_type_label }}</span>
                @if($wd->reason)
                  <p class="italic text-gray-500 dark:text-gray-400 mt-0.5">"{{ $wd->reason }}"</p>
                @endif
              </div>

              @if ($wd->transferDelivery || $wd->status === 'approved')
                <div class="mt-2 p-2 rounded-lg bg-gray-50 dark:bg-gray-900/60 border border-gray-100 dark:border-gray-700/80 flex items-center justify-between text-[11px]">
                  <div class="flex items-center gap-1.5">
                    <span class="text-[10px] text-gray-500 font-semibold">Bot:</span>
                    @if ($wd->transferDelivery)
                      @if ($wd->transferDelivery->delivery_status === 'SENT')
                        <span class="font-bold text-emerald-600 dark:text-emerald-400">✓ SENT (200)</span>
                      @elseif ($wd->transferDelivery->delivery_status === 'RETRYING')
                        <span class="font-bold text-amber-600 dark:text-amber-400">↻ RETRY ({{ $wd->transferDelivery->last_http_status ?: '-' }})</span>
                      @elseif (in_array($wd->transferDelivery->delivery_status, ['FAILED_VALIDATION', 'FAILED_AUTH', 'FAILED_SEND']))
                        <span class="font-bold text-rose-600 dark:text-rose-400">✕ GAGAL ({{ $wd->transferDelivery->last_http_status ?: '-' }})</span>
                      @else
                        <span class="font-bold text-gray-600">{{ $wd->transferDelivery->delivery_status }}</span>
                      @endif
                    @else
                      <span class="text-gray-400">Belum Dikirim</span>
                    @endif
                  </div>
                  <div>
                    <button type="button" wire:click="openTransferDeliveryModal('{{ $wd->id }}')"
                      class="text-[10px] font-bold text-sky-600 dark:text-sky-400 hover:underline">
                      🔍 Cek Respon
                    </button>
                  </div>
                </div>
              @endif

              <div class="mt-3 flex items-center justify-between pt-2 border-t border-gray-100 dark:border-gray-700 text-xs">
                <span class="text-[10px] text-gray-400">
                  W: Rp {{ number_format($wd->effective_mandatory_amount, 0, ',', '.') }}
                  @if($wd->is_amount_adjusted && abs($wd->effective_mandatory_amount - $wd->mandatory_amount) > 0.001)
                    <span class="line-through text-[9px]">(Rp {{ number_format($wd->mandatory_amount, 0, ',', '.') }})</span>
                  @endif
                  | S: Rp {{ number_format($wd->effective_secondary_amount, 0, ',', '.') }}
                  @if($wd->is_amount_adjusted && abs($wd->effective_secondary_amount - $wd->secondary_amount) > 0.001)
                    <span class="line-through text-[9px]">(Rp {{ number_format($wd->secondary_amount, 0, ',', '.') }})</span>
                  @endif
                </span>
                <div class="flex items-center gap-1.5">
                  @if($wd->status === 'pending')
                    <button type="button" wire:click="approveWithdrawal('{{ $wd->id }}')" class="px-2 py-1 rounded bg-emerald-600 text-white font-bold text-[10px]">Setujui</button>
                    <button type="button" wire:click="openRejectWithdrawalModal('{{ $wd->id }}')" class="px-2 py-1 rounded bg-rose-50 text-rose-600 font-bold text-[10px]">Tolak</button>
                  @elseif($wd->status === 'accepted')
                    <button type="button" wire:click="openOwnerApproveModal('{{ $wd->id }}')" class="px-2 py-1 rounded bg-indigo-600 text-white font-bold text-[10px]">Setujui Owner</button>
                    <button type="button" wire:click="openRejectWithdrawalModal('{{ $wd->id }}')" class="px-2 py-1 rounded bg-rose-50 text-rose-600 font-bold text-[10px]">Tolak</button>
                  @elseif($wd->status === 'approved')
                    <button type="button" wire:click="markAsPaidWithdrawal('{{ $wd->id }}')" class="px-2 py-1 rounded bg-emerald-600 text-white font-bold text-[10px]">Bayar (PAID)</button>
                    <button type="button" wire:click="openRejectWithdrawalModal('{{ $wd->id }}')" class="px-2 py-1 rounded bg-rose-50 text-rose-600 font-bold text-[10px]">Tolak</button>
                  @elseif($wd->status === 'paid')
                    @if($wd->transfer_proof)
                      <button type="button" wire:click="viewProof('{{ $wd->transfer_proof_url }}')" class="px-2 py-1 rounded bg-emerald-50 text-emerald-700 font-bold text-[10px] border border-emerald-200">Lihat Bukti</button>
                      <button type="button" wire:click="openUploadProofModal('{{ $wd->id }}', 'withdrawal')" class="px-2 py-1 rounded bg-indigo-50 text-indigo-700 font-bold text-[10px] border border-indigo-200">Ganti Bukti</button>
                    @else
                      <button type="button" wire:click="openUploadProofModal('{{ $wd->id }}', 'withdrawal')" class="px-2 py-1 rounded bg-amber-50 text-amber-700 font-bold text-[10px] border border-amber-200">Upload Bukti</button>
                    @endif
                  @endif
                  <button type="button" wire:click="openDetailWithdrawalModal('{{ $wd->id }}')" class="text-teal-600 font-bold text-[11px]">Detail</button>
                </div>
              </div>
            </div>
          @empty
            <div class="p-6 text-center text-gray-400 text-xs">Tidak ada data pengajuan penarikan.</div>
          @endforelse
        </div>

        @if($withdrawals->hasPages())
          <div class="mt-4">
            {{ $withdrawals->links() }}
          </div>
        @endif
      @endif

    </div>
  </div>

  <!-- =========================================================================
       MODALS
       ========================================================================= -->

  <!-- 1. MODAL REJECT MUTASI -->
  <x-dialog-modal wire:model.live="rejectModalOpen" maxWidth="md">
    <x-slot name="title">
      <div class="flex items-center gap-2 text-rose-600 dark:text-rose-400 font-bold">
        <x-heroicon-o-x-circle class="h-5 w-5" />
        {{ $isBulkReject ? 'Tolak Mutasi Massal' : 'Tolak Mutasi Syirkah' }}
      </div>
    </x-slot>

    <x-slot name="content">
      <div class="space-y-3">
        <p class="text-xs text-gray-600 dark:text-gray-300">
          Masukkan alasan penolakan mutasi syirkah ini.
        </p>
        <div>
          <x-label for="rejection_reason" value="Alasan Penolakan" class="text-xs font-semibold" />
          <textarea 
            id="rejection_reason" 
            wire:model.live="rejection_reason" 
            rows="3" 
            class="mt-1 block w-full rounded-xl border-gray-300 shadow-xs focus:border-rose-500 focus:ring-rose-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-xs" 
            placeholder="Contoh: Data tidak sesuai, revisi payroll, dll."
          ></textarea>
        </div>
      </div>
    </x-slot>

    <x-slot name="footer">
      <div class="flex items-center justify-end gap-2">
        <x-secondary-button wire:click="closeRejectModal">Batal</x-secondary-button>
        <x-danger-button wire:click="submitReject">Tolak Mutasi</x-danger-button>
      </div>
    </x-slot>
  </x-dialog-modal>

  <!-- 2. MODAL REJECT PENGAJUAN PENARIKAN -->
  <x-dialog-modal wire:model.live="rejectWithdrawalModalOpen" maxWidth="md">
    <x-slot name="title">
      <div class="flex items-center gap-2 text-rose-600 dark:text-rose-400 font-bold">
        <x-heroicon-o-x-circle class="h-5 w-5" />
        {{ __('Tolak Pengajuan Penarikan Syirkah') }}
      </div>
    </x-slot>

    <x-slot name="content">
      <div class="space-y-3">
        <p class="text-xs text-gray-600 dark:text-gray-300">
          Berikan alasan penolakan pengajuan penarikan agar karyawan mengetahui penyebabnya.
        </p>
        <div>
          <x-label for="withdrawalRejectionReason" value="Alasan Penolakan (Wajib)" class="text-xs font-semibold" />
          <textarea 
            id="withdrawalRejectionReason" 
            wire:model.live="withdrawalRejectionReason" 
            rows="3" 
            class="mt-1 block w-full rounded-xl border-gray-300 shadow-xs focus:border-rose-500 focus:ring-rose-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-xs" 
            placeholder="Contoh: Belum memenuhi masa kerja minimal, saldo tidak mencukupi, dll."
          ></textarea>
        </div>
      </div>
    </x-slot>

    <x-slot name="footer">
      <div class="flex items-center justify-end gap-2">
        <x-secondary-button wire:click="closeRejectWithdrawalModal">Batal</x-secondary-button>
        <x-danger-button wire:click="submitRejectWithdrawal">Tolak Pengajuan</x-danger-button>
      </div>
    </x-slot>
  </x-dialog-modal>

  <!-- 3. MODAL DETAIL PENGAJUAN PENARIKAN -->
  <x-dialog-modal wire:model.live="detailWithdrawalModalOpen" maxWidth="md">
    <x-slot name="title">
      <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold">
        <x-heroicon-o-document-text class="h-5 w-5 text-teal-600 dark:text-teal-400" />
        {{ __('Rincian Pengajuan Penarikan Syirkah') }}
      </div>
    </x-slot>

    <x-slot name="content">
      @if($selectedWithdrawal)
        @php
          $badge = $selectedWithdrawal->status_badge;
        @endphp

        <!-- Top Card -->
        <div class="rounded-2xl p-4 text-center {{ $badge['bg'] }} border {{ $badge['border'] }} mb-4">
          <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider {{ $badge['text'] }}">
            {{ $badge['label'] }}
          </span>
          <h3 class="mt-2 text-2xl font-black text-rose-600 dark:text-rose-400">
            - Rp {{ number_format($selectedWithdrawal->total_amount, 0, ',', '.') }}
          </h3>
          <p class="text-xs text-gray-600 dark:text-gray-300 mt-1 font-semibold">
            {{ $badge['desc'] }}
          </p>
        </div>

        <!-- Detail Information List -->
        <div class="space-y-2.5 text-xs">
          <div class="flex items-center justify-between py-1.5 border-b border-gray-100 dark:border-gray-700">
            <span class="text-gray-500 dark:text-gray-400">Karyawan</span>
            <span class="font-bold text-gray-900 dark:text-white">
              {{ $selectedWithdrawal->user->name ?? '-' }} ({{ $selectedWithdrawal->user->nip ?? '-' }})
            </span>
          </div>

          <div class="flex items-center justify-between py-1.5 border-b border-gray-100 dark:border-gray-700">
            <span class="text-gray-500 dark:text-gray-400">Divisi</span>
            <span class="font-semibold text-gray-800 dark:text-gray-200">
              {{ $selectedWithdrawal->user->division->name ?? '-' }}
            </span>
          </div>

          <div class="flex items-center justify-between py-1.5 border-b border-gray-100 dark:border-gray-700">
            <span class="text-gray-500 dark:text-gray-400">Tanggal Pengajuan</span>
            <span class="font-semibold text-gray-800 dark:text-gray-200">
              {{ \Carbon\Carbon::parse($selectedWithdrawal->created_at)->translatedFormat('d F Y, H:i') }} WIB
            </span>
          </div>

          <div class="flex items-center justify-between py-1.5 border-b border-gray-100 dark:border-gray-700">
            <span class="text-gray-500 dark:text-gray-400">Opsi Penarikan</span>
            <span class="font-bold text-gray-800 dark:text-gray-200">
              {{ $selectedWithdrawal->withdrawal_type_label }}
            </span>
          </div>

          <div class="flex items-center justify-between py-1.5 border-b border-gray-100 dark:border-gray-700">
            <span class="text-gray-500 dark:text-gray-400">Nominal Wajib</span>
            <span class="font-bold text-gray-800 dark:text-gray-200">
              Rp {{ number_format($selectedWithdrawal->mandatory_amount, 0, ',', '.') }}
            </span>
          </div>

          <div class="flex items-center justify-between py-1.5 border-b border-gray-100 dark:border-gray-700">
            <span class="text-gray-500 dark:text-gray-400">Nominal Sukarela (SSR)</span>
            <span class="font-bold text-gray-800 dark:text-gray-200">
              Rp {{ number_format($selectedWithdrawal->secondary_amount, 0, ',', '.') }}
            </span>
          </div>

          @if($selectedWithdrawal->approved_total_amount && $selectedWithdrawal->approved_total_amount != $selectedWithdrawal->total_amount)
            <div class="flex items-center justify-between py-1.5 border-b border-gray-100 dark:border-gray-700 bg-indigo-50/50 dark:bg-indigo-950/20 px-2 rounded-lg">
              <span class="text-indigo-600 dark:text-indigo-400 font-bold">Nominal Disetujui Owner</span>
              <span class="font-extrabold text-indigo-700 dark:text-indigo-300">
                Rp {{ number_format($selectedWithdrawal->approved_total_amount, 0, ',', '.') }}
              </span>
            </div>
          @endif

          @if($selectedWithdrawal->approver)
            <div class="flex items-center justify-between py-1.5 border-b border-gray-100 dark:border-gray-700">
              <span class="text-gray-500 dark:text-gray-400">Diverifikasi Admin</span>
              <span class="font-semibold text-gray-800 dark:text-gray-200">
                {{ $selectedWithdrawal->approver->name }}
              </span>
            </div>
          @endif

          @if($selectedWithdrawal->approved_at)
            <div class="flex items-center justify-between py-1.5 border-b border-gray-100 dark:border-gray-700">
              <span class="text-gray-500 dark:text-gray-400">Waktu Verifikasi Admin</span>
              <span class="font-semibold text-gray-800 dark:text-gray-200">
                {{ \Carbon\Carbon::parse($selectedWithdrawal->approved_at)->translatedFormat('d M Y, H:i') }} WIB
              </span>
            </div>
          @endif

          @if($selectedWithdrawal->ownerApprover)
            <div class="flex items-center justify-between py-1.5 border-b border-gray-100 dark:border-gray-700">
              <span class="text-gray-500 dark:text-gray-400">Disetujui Owner</span>
              <span class="font-semibold text-indigo-600 dark:text-indigo-400">
                {{ $selectedWithdrawal->ownerApprover->name }}
              </span>
            </div>
          @endif

          @if($selectedWithdrawal->owner_approved_at)
            <div class="flex items-center justify-between py-1.5 border-b border-gray-100 dark:border-gray-700">
              <span class="text-gray-500 dark:text-gray-400">Waktu Persetujuan Owner</span>
              <span class="font-semibold text-indigo-600 dark:text-indigo-400">
                {{ \Carbon\Carbon::parse($selectedWithdrawal->owner_approved_at)->translatedFormat('d M Y, H:i') }} WIB
              </span>
            </div>
          @endif

          @if($selectedWithdrawal->payer)
            <div class="flex items-center justify-between py-1.5 border-b border-gray-100 dark:border-gray-700">
              <span class="text-gray-500 dark:text-gray-400">Dibayarkan Oleh</span>
              <span class="font-semibold text-gray-800 dark:text-gray-200">
                {{ $selectedWithdrawal->payer->name }}
              </span>
            </div>
          @endif

          @if($selectedWithdrawal->paid_at)
            <div class="flex items-center justify-between py-1.5 border-b border-gray-100 dark:border-gray-700">
              <span class="text-gray-500 dark:text-gray-400">Waktu Pembayaran</span>
              <span class="font-semibold text-emerald-600 dark:text-emerald-400">
                {{ \Carbon\Carbon::parse($selectedWithdrawal->paid_at)->translatedFormat('d M Y, H:i') }} WIB
              </span>
            </div>
          @endif

          @if($selectedWithdrawal->owner_note)
            <div class="pt-2">
              <span class="text-indigo-600 dark:text-indigo-400 font-bold block mb-1">Catatan / Pesan Owner:</span>
              <div class="rounded-xl bg-indigo-50 dark:bg-indigo-950/40 p-2.5 text-indigo-800 dark:text-indigo-300 font-medium border border-indigo-200 dark:border-indigo-800">
                {{ $selectedWithdrawal->owner_note }}
              </div>
            </div>
          @endif

          @if($selectedWithdrawal->status === 'paid' || $selectedWithdrawal->transfer_proof)
            <div class="pt-2 border-t border-gray-100 dark:border-gray-700">
              <span class="text-gray-500 dark:text-gray-400 font-bold block mb-1.5">Bukti Transfer Pembayaran:</span>
              @if($selectedWithdrawal->transfer_proof)
                <div class="flex items-center gap-2.5 flex-wrap">
                  <button type="button" wire:click="viewProof('{{ $selectedWithdrawal->transfer_proof_url }}')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 font-bold text-xs border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 transition shadow-xs">
                    <x-heroicon-o-document-magnifying-glass class="w-4 h-4" />
                    Lihat Bukti Transfer
                  </button>
                  <button type="button" wire:click="openUploadProofModal('{{ $selectedWithdrawal->id }}', 'withdrawal')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 font-bold text-xs border border-indigo-200 dark:border-indigo-800 hover:bg-indigo-100 transition shadow-xs">
                    <x-heroicon-o-arrow-up-tray class="w-4 h-4" />
                    Ganti Bukti
                  </button>
                  <a href="{{ $selectedWithdrawal->transfer_proof_url }}" target="_blank" class="text-[11px] text-gray-500 hover:text-gray-700 underline">
                    Unduh / Buka File
                  </a>
                </div>
              @else
                <div class="flex items-center gap-3">
                  <span class="text-xs text-amber-600 dark:text-amber-400 italic">Belum ada bukti transfer diunggah.</span>
                  <button type="button" wire:click="openUploadProofModal('{{ $selectedWithdrawal->id }}', 'withdrawal')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs shadow-xs transition">
                    <x-heroicon-o-arrow-up-tray class="w-4 h-4" />
                    Upload Bukti Transfer
                  </button>
                </div>
              @endif
            </div>
          @endif

          @if($selectedWithdrawal->rejection_reason)
            <div class="pt-2">
              <span class="text-rose-500 font-bold block mb-1">Alasan Penolakan:</span>
              <div class="rounded-xl bg-rose-50 dark:bg-rose-950/40 p-2.5 text-rose-700 dark:text-rose-300 font-medium border border-rose-200 dark:border-rose-800">
                {{ $selectedWithdrawal->rejection_reason }}
              </div>
            </div>
          @endif

          @if($selectedWithdrawal->reason)
            <div class="pt-2">
              <span class="text-gray-500 dark:text-gray-400 block mb-1">Alasan Pengajuan Karyawan:</span>
              <div class="rounded-xl bg-gray-50 dark:bg-gray-700/50 p-2.5 text-gray-700 dark:text-gray-300 font-medium">
                {{ $selectedWithdrawal->reason }}
              </div>
            </div>
          @endif
        </div>
      @endif
    </x-slot>

    <x-slot name="footer">
      <x-secondary-button wire:click="closeDetailWithdrawalModal">Tutup</x-secondary-button>
    </x-slot>
  </x-dialog-modal>

  <!-- 3.5. MODAL OWNER APPROVE PENGAJUAN PENARIKAN -->
  <x-dialog-modal wire:model.live="ownerApproveModalOpen" maxWidth="md">
    <x-slot name="title">
      <div class="flex items-center gap-2 text-indigo-600 dark:text-indigo-400 font-bold">
        <x-heroicon-o-check-badge class="h-5 w-5" />
        {{ __('Persetujuan & Atur Nominal Owner') }}
      </div>
    </x-slot>

    <x-slot name="content">
      @if($selectedOwnerWithdrawal)
        <div class="space-y-4 text-xs">
          <!-- Info Pengajuan -->
          <div class="p-3 bg-indigo-50/70 dark:bg-indigo-950/40 rounded-xl border border-indigo-100 dark:border-indigo-800/50 space-y-1.5">
            <div class="flex items-center justify-between">
              <span class="text-gray-500 dark:text-gray-400 font-medium">Karyawan:</span>
              <span class="font-bold text-gray-900 dark:text-white">{{ $selectedOwnerWithdrawal->user->name ?? '-' }}</span>
            </div>
            <div class="flex items-center justify-between">
              <span class="text-gray-500 dark:text-gray-400 font-medium">Divisi:</span>
              <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $selectedOwnerWithdrawal->user->division->name ?? '-' }}</span>
            </div>
            <div class="flex items-center justify-between">
              <span class="text-gray-500 dark:text-gray-400 font-medium">Opsi Pengajuan:</span>
              <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $selectedOwnerWithdrawal->withdrawal_type_label }}</span>
            </div>
            <div class="flex items-center justify-between pt-1 border-t border-indigo-200 dark:border-indigo-800">
              <span class="text-gray-600 dark:text-gray-300 font-bold">Pengajuan Awal:</span>
              <span class="font-black text-rose-600 dark:text-rose-400 text-sm">
                Rp {{ number_format($selectedOwnerWithdrawal->total_amount, 0, ',', '.') }}
              </span>
            </div>
            @if($selectedOwnerWithdrawal->reason)
              <div class="pt-1">
                <span class="text-gray-500 dark:text-gray-400 block text-[11px]">Keperluan/Alasan:</span>
                <p class="text-gray-700 dark:text-gray-300 italic text-[11px]">{{ $selectedOwnerWithdrawal->reason }}</p>
              </div>
            @endif
          </div>

          <!-- Input Nominal Yang Disetujui -->
          <div>
            <x-label for="ownerApprovedAmount" value="Nominal Yang Disetujui Owner (Rp)" class="text-xs font-bold text-gray-900 dark:text-white" />
            <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1">
              Bisa disetujui penuh atau disesuaikan nominalnya (contoh: ajuan 500.000, disetujui 200.000).
            </p>
            <x-input 
              type="number" 
              id="ownerApprovedAmount" 
              wire:model.live="ownerApprovedAmount" 
              min="1" 
              max="{{ $selectedOwnerWithdrawal->total_amount ?? '' }}" 
              class="w-full mt-1 text-sm font-bold text-indigo-600 dark:text-indigo-400" 
              placeholder="0" 
            />
            <x-input-error for="ownerApprovedAmount" class="mt-1" />
          </div>

          <!-- Input Catatan/Pesan Owner -->
          <div>
            <x-label for="ownerApproveNote" value="Pesan / Catatan Owner (Opsional)" class="text-xs font-semibold" />
            <textarea 
              id="ownerApproveNote" 
              wire:model.live="ownerApproveNote" 
              rows="2" 
              class="mt-1 block w-full rounded-xl border-gray-300 shadow-xs focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-xs" 
              placeholder="Contoh: Disetujui Rp 200.000 sesuai ketersediaan kas saat ini."
            ></textarea>
            <x-input-error for="ownerApproveNote" class="mt-1" />
          </div>
        </div>
      @endif
    </x-slot>

    <x-slot name="footer">
      <div class="flex items-center justify-end gap-2">
        <x-secondary-button wire:click="closeOwnerApproveModal">Batal</x-secondary-button>
        <x-button wire:click="submitOwnerApprove" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold">
          <x-heroicon-o-check class="h-4 w-4 mr-1 inline" />
          Setujui Pengajuan
        </x-button>
      </div>
    </x-slot>
  </x-dialog-modal>

  <!-- 4. MODAL EDIT NOMINAL MUTASI -->
  <x-dialog-modal wire:model.live="editNominalModalOpen" maxWidth="md">
    <x-slot name="title">
      <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold">
        <x-heroicon-o-pencil-square class="h-5 w-5 text-blue-600" />
        {{ __('Edit Nominal Mutasi Syirkah') }}
      </div>
    </x-slot>

    <x-slot name="content">
      @if($editingTransaction)
        <div class="space-y-4 text-xs">
          <div class="p-3 bg-gray-50 dark:bg-gray-700/50 rounded-xl">
            <p class="font-bold text-gray-900 dark:text-white">{{ $editingTransaction->user->name ?? '-' }}</p>
            <p class="text-gray-500 dark:text-gray-400 mt-0.5">{{ $editingTransaction->description }}</p>
          </div>

          <div>
            <x-label for="edit_mandatory_amount" value="Nominal Syirkah Wajib (Rp)" class="text-xs font-semibold" />
            <x-input type="number" id="edit_mandatory_amount" wire:model.live="edit_mandatory_amount" min="0" class="w-full mt-1 text-xs sm:text-sm font-semibold" />
            <x-input-error for="edit_mandatory_amount" class="mt-1" />
          </div>

          <div>
            <x-label for="edit_secondary_amount" value="Nominal Syirkah Sukarela / SSR (Rp)" class="text-xs font-semibold" />
            <x-input type="number" id="edit_secondary_amount" wire:model.live="edit_secondary_amount" min="0" class="w-full mt-1 text-xs sm:text-sm font-semibold" />
            <x-input-error for="edit_secondary_amount" class="mt-1" />
          </div>

          <div>
            <x-label for="edit_description" value="Keterangan Mutasi" class="text-xs font-semibold" />
            <x-input type="text" id="edit_description" wire:model.live="edit_description" class="w-full mt-1 text-xs sm:text-sm" placeholder="Keterangan mutasi transaksi" />
            <x-input-error for="edit_description" class="mt-1" />
          </div>
        </div>
      @endif
    </x-slot>

    <x-slot name="footer">
      <div class="flex items-center justify-end gap-2">
        <x-secondary-button wire:click="closeEditNominalModal">Batal</x-secondary-button>
        <x-button wire:click="updateNominal">Simpan Perubahan</x-button>
      </div>
    </x-slot>
  </x-dialog-modal>

  <!-- 5. MODAL DELETE PERMANENT -->
  <x-dialog-modal wire:model.live="isDeleteModalOpen" maxWidth="md">
    <x-slot name="title">
      <div class="flex items-center gap-2 text-rose-600 dark:text-rose-400 font-bold">
        <x-heroicon-o-exclamation-triangle class="h-5 w-5" />
        {{ $isBulkDelete ? 'Hapus Mutasi Massal' : 'Hapus Mutasi Syirkah' }}
      </div>
    </x-slot>

    <x-slot name="content">
      <p class="text-xs text-gray-600 dark:text-gray-300">
        Apakah Anda yakin ingin menghapus data mutasi syirkah ini secara permanen? Saldo berjalan seluruh transaksi karyawan terkait akan dihitung ulang secara otomatis.
      </p>
    </x-slot>

    <x-slot name="footer">
      <div class="flex items-center justify-end gap-2">
        <x-secondary-button wire:click="closeDeleteModal">Batal</x-secondary-button>
        <x-danger-button wire:click="confirmDelete">Hapus Permanen</x-danger-button>
      </div>
    </x-slot>
  </x-dialog-modal>

  <!-- MODAL SETORAN LANGSUNG (MANUAL SYIRKAH DEPOSIT) -->
  <x-dialog-modal wire:model.live="depositModalOpen" maxWidth="md">
    <x-slot name="title">
      <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold">
        <x-heroicon-o-plus-circle class="h-5 w-5 text-indigo-600" />
        {{ __('Setoran Saldo Syirkah Manual') }}
      </div>
    </x-slot>

    <x-slot name="content">
      <div class="space-y-4 text-xs">
        <div>
          <x-label for="deposit_user_id" value="Pilih Karyawan / Anggota" class="text-xs font-semibold" />
          <x-select id="deposit_user_id" wire:model.live="deposit_user_id" class="w-full mt-1 text-xs sm:text-sm">
            <option value="">-- Pilih Karyawan / Anggota --</option>
            @foreach($users as $u)
              <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->nip }}) - {{ $u->division->name ?? '-' }}{{ !$u->is_attendance_required ? ' [Non-Absen]' : '' }}</option>
            @endforeach
          </x-select>
          <x-input-error for="deposit_user_id" class="mt-1" />
        </div>

        <div>
          <x-label for="deposit_savings_id" value="Program Syirkah" class="text-xs font-semibold" />
          <x-select id="deposit_savings_id" wire:model.live="deposit_savings_id" class="w-full mt-1 text-xs sm:text-sm">
            <option value="">-- Pilih Program Syirkah --</option>
            @foreach($savingsList as $s)
              <option value="{{ $s->id }}">{{ $s->savings_name }}</option>
            @endforeach
          </x-select>
          <x-input-error for="deposit_savings_id" class="mt-1" />
        </div>

        <div>
          <x-label for="deposit_date" value="Tanggal Transaksi / Mutasi" class="text-xs font-semibold" />
          <x-input type="date" id="deposit_date" wire:model.live="deposit_date" class="w-full mt-1 text-xs sm:text-sm" />
          <x-input-error for="deposit_date" class="mt-1" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <x-label for="deposit_mandatory_amount" value="Setoran Wajib (Rp)" class="text-xs font-semibold" />
            <x-input type="number" id="deposit_mandatory_amount" wire:model.live="deposit_mandatory_amount" min="0" class="w-full mt-1 text-xs sm:text-sm font-semibold" placeholder="0" />
            <x-input-error for="deposit_mandatory_amount" class="mt-1" />
          </div>

          <div>
            <x-label for="deposit_secondary_amount" value="Setoran Sukarela (Rp)" class="text-xs font-semibold" />
            <x-input type="number" id="deposit_secondary_amount" wire:model.live="deposit_secondary_amount" min="0" class="w-full mt-1 text-xs sm:text-sm font-semibold" placeholder="0" />
            <x-input-error for="deposit_secondary_amount" class="mt-1" />
          </div>
        </div>

        <div>
          <x-label for="deposit_description" value="Keterangan Setoran" class="text-xs font-semibold" />
          <x-input type="text" id="deposit_description" wire:model.live="deposit_description" class="w-full mt-1 text-xs sm:text-sm" placeholder="Contoh: Setoran manual syirkah anggota" />
          <x-input-error for="deposit_description" class="mt-1" />
        </div>

        <div>
          <x-label for="deposit_transfer_proof" value="Upload Bukti Transfer (Opsional)" class="text-xs font-semibold" />
          <input type="file" id="deposit_transfer_proof" wire:model="deposit_transfer_proof" accept="image/*,application/pdf" class="w-full mt-1 text-xs file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 dark:file:bg-indigo-950/40 dark:file:text-indigo-300 cursor-pointer" />
          <div wire:loading wire:target="deposit_transfer_proof" class="text-[11px] text-indigo-600 mt-1">Mengunggah bukti...</div>
          <x-input-error for="deposit_transfer_proof" class="mt-1" />
        </div>
      </div>
    </x-slot>

    <x-slot name="footer">
      <div class="flex items-center justify-end gap-2">
        <x-secondary-button wire:click="closeDepositModal">Batal</x-secondary-button>
        <x-button wire:click="processDeposit" class="bg-indigo-600 hover:bg-indigo-700">Simpan Setoran</x-button>
      </div>
    </x-slot>
  </x-dialog-modal>

  <!-- 6. MODAL PENCAIRAN LANGSUNG (ADMIN MUTASI) -->
  <x-dialog-modal wire:model.live="withdrawalModalOpen" maxWidth="md">
    <x-slot name="title">
      <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold">
        <x-heroicon-o-banknotes class="h-5 w-5 text-emerald-600" />
        {{ __('Pencairan Saldo Syirkah Karyawan') }}
      </div>
    </x-slot>

    <x-slot name="content">
      <div class="space-y-4 text-xs">
        <div>
          <x-label for="withdrawal_user_id" value="Pilih Karyawan" class="text-xs font-semibold" />
          <x-select id="withdrawal_user_id" wire:model.live="withdrawal_user_id" class="w-full mt-1 text-xs sm:text-sm">
            <option value="">-- Pilih Karyawan --</option>
            @foreach($users as $u)
              <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->nip }}) - {{ $u->division->name ?? '-' }}</option>
            @endforeach
          </x-select>
          <x-input-error for="withdrawal_user_id" class="mt-1" />
        </div>

        <div>
          <x-label for="withdrawal_savings_id" value="Program Syirkah" class="text-xs font-semibold" />
          <x-select id="withdrawal_savings_id" wire:model.live="withdrawal_savings_id" class="w-full mt-1 text-xs sm:text-sm">
            <option value="">-- Pilih Program Syirkah --</option>
            @foreach($savingsList as $s)
              <option value="{{ $s->id }}">{{ $s->savings_name }}</option>
            @endforeach
          </x-select>
          <x-input-error for="withdrawal_savings_id" class="mt-1" />
        </div>

        <div>
          <x-label for="withdrawal_type" value="Sumber Saldo Pencairan" class="text-xs font-semibold" />
          <x-select id="withdrawal_type" wire:model.live="withdrawal_type" class="w-full mt-1 text-xs sm:text-sm">
            <option value="secondary">Sukarela (SSR) Saja</option>
            <option value="mandatory">Wajib Saja</option>
            <option value="both">Kombinasi (Wajib + Sukarela)</option>
          </x-select>
          <x-input-error for="withdrawal_type" class="mt-1" />
        </div>

        <div>
          <x-label for="withdrawal_amount" value="Nominal Pencairan (Rp)" class="text-xs font-semibold" />
          <x-input type="number" id="withdrawal_amount" wire:model.live="withdrawal_amount" min="1" class="w-full mt-1 text-xs sm:text-sm font-semibold" placeholder="0" />
          <x-input-error for="withdrawal_amount" class="mt-1" />
        </div>

        <div>
          <x-label for="withdrawal_description" value="Keterangan Pencairan" class="text-xs font-semibold" />
          <x-input type="text" id="withdrawal_description" wire:model.live="withdrawal_description" class="w-full mt-1 text-xs sm:text-sm" placeholder="Contoh: Pencairan dana darurat" />
          <x-input-error for="withdrawal_description" class="mt-1" />
        </div>

        <div>
          <x-label for="withdrawal_transfer_proof" value="Upload Bukti Transfer (Opsional)" class="text-xs font-semibold" />
          <input type="file" id="withdrawal_transfer_proof" wire:model="withdrawal_transfer_proof" accept="image/*,application/pdf" class="w-full mt-1 text-xs file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 dark:file:bg-emerald-950/40 dark:file:text-emerald-300 cursor-pointer" />
          <div wire:loading wire:target="withdrawal_transfer_proof" class="text-[11px] text-emerald-600 mt-1">Mengunggah bukti...</div>
          <x-input-error for="withdrawal_transfer_proof" class="mt-1" />
        </div>
      </div>
    </x-slot>

    <x-slot name="footer">
      <div class="flex items-center justify-end gap-2">
        <x-secondary-button wire:click="closeWithdrawalModal">Batal</x-secondary-button>
        <x-button wire:click="processWithdrawal" class="bg-emerald-600 hover:bg-emerald-700">Proses Pencairan</x-button>
      </div>
    </x-slot>
  </x-dialog-modal>

  <!-- 7. MODAL PEMBAYARAN PENARIKAN (UPLOAD BUKTI TRANSFER & KONFIRMASI PAID) -->
  <x-dialog-modal wire:model.live="payWithdrawalModalOpen" maxWidth="md">
    <x-slot name="title">
      <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold">
        <x-heroicon-o-banknotes class="h-5 w-5 text-emerald-600" />
        {{ __('Pembayaran Penarikan Syirkah (PAID)') }}
      </div>
    </x-slot>

    <x-slot name="content">
      @if($payingWithdrawal)
        @php
          $effNominal = $payingWithdrawal->approved_total_amount !== null ? $payingWithdrawal->approved_total_amount : $payingWithdrawal->total_amount;
        @endphp
        <div class="space-y-4 text-xs">
          <!-- Summary Target Transfer -->
          <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200/60 dark:border-emerald-800/40 p-3.5 space-y-2">
            <div class="flex items-center justify-between">
              <span class="text-gray-500 dark:text-gray-400">Penerima Dana:</span>
              <span class="font-bold text-gray-900 dark:text-white">{{ $payingWithdrawal->user?->name }} ({{ $payingWithdrawal->user?->nip }})</span>
            </div>
            <div class="flex items-center justify-between">
              <span class="text-gray-500 dark:text-gray-400">Divisi:</span>
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $payingWithdrawal->user?->division?->name ?? '-' }}</span>
            </div>
            <div class="flex items-center justify-between">
              <span class="text-gray-500 dark:text-gray-400">Rekening / E-Wallet:</span>
              <span class="font-bold text-emerald-700 dark:text-emerald-300">
                @if($payingWithdrawal->user?->paymentMethod)
                  {{ $payingWithdrawal->user->paymentMethod->name }} - {{ $payingWithdrawal->user->paymentMethod->account_number }}
                @else
                  <span class="text-amber-600 font-medium">Belum diatur di profil</span>
                @endif
              </span>
            </div>
            <div class="pt-2 border-t border-emerald-200/60 dark:border-emerald-800/40 flex items-center justify-between">
              <span class="font-bold text-gray-700 dark:text-gray-300">Nominal Disetujui:</span>
              <span class="text-base font-black text-emerald-700 dark:text-emerald-300">
                Rp {{ number_format($effNominal, 0, ',', '.') }}
              </span>
            </div>
          </div>

          <!-- Upload Bukti Transfer -->
          <div>
            <x-label for="paymentProof" value="Upload Bukti Transfer Pembayaran" class="text-xs font-semibold" />
            <div class="mt-1.5 flex flex-col gap-2">
              <input type="file" id="paymentProof" wire:model="paymentProof" accept="image/*,application/pdf"
                class="block w-full text-xs text-gray-700 dark:text-gray-300 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700 dark:file:bg-emerald-600 cursor-pointer" />
              <p class="text-[11px] text-gray-500 dark:text-gray-400">Format yang didukung: JPG, PNG, WEBP, PDF (Maks. 5MB).</p>
            </div>
            <div wire:loading wire:target="paymentProof" class="text-[11px] text-emerald-600 font-semibold mt-1">
              Mengunggah file... Harap tunggu sebentar.
            </div>
            <x-input-error for="paymentProof" class="mt-1" />

            @if ($paymentProof && str_starts_with($paymentProof->getMimeType() ?? '', 'image/'))
              <div class="mt-2.5 p-2 rounded-xl bg-gray-100 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600">
                <p class="text-[10px] font-bold text-gray-500 mb-1">Pratinjau Bukti Transfer:</p>
                <img src="{{ $paymentProof->temporaryUrl() }}" alt="Preview" class="max-h-48 rounded-lg object-contain mx-auto" />
              </div>
            @endif
          </div>
        </div>
      @endif
    </x-slot>

    <x-slot name="footer">
      <div class="flex items-center justify-end gap-2">
        <x-secondary-button wire:click="closePayWithdrawalModal" wire:loading.attr="disabled">Batal</x-secondary-button>
        <x-button wire:click="submitPayWithdrawal" wire:loading.attr="disabled" class="bg-emerald-600 hover:bg-emerald-700">
          <x-heroicon-o-check-circle class="w-4 h-4 mr-1 text-white" />
          Konfirmasi & Simpan (PAID)
        </x-button>
      </div>
    </x-slot>
  </x-dialog-modal>

  <!-- 8. LIGHTBOX VIEWER BUKTI TRANSFER -->
  <x-dialog-modal wire:model.live="isProofModalOpen" maxWidth="lg">
    <x-slot name="title">
      <div class="flex items-center justify-between text-gray-900 dark:text-white font-bold">
        <div class="flex items-center gap-2">
          <x-heroicon-o-document-magnifying-glass class="h-5 w-5 text-emerald-600" />
          <span>Bukti Transfer Pembayaran Syirkah</span>
        </div>
      </div>
    </x-slot>

    <x-slot name="content">
      @if($selectedProofUrl)
        <div class="flex flex-col items-center justify-center p-2" x-data="{ imgError: false }">
          @if(str_ends_with(strtolower($selectedProofUrl), '.pdf'))
            <div class="w-full text-center py-6">
              <x-heroicon-o-document-text class="h-16 w-16 mx-auto text-emerald-600 mb-2" />
              <p class="text-sm font-semibold text-gray-800 dark:text-gray-200 mb-4">Dokumen Bukti Transfer (PDF)</p>
              <a href="{{ $selectedProofUrl }}" target="_blank" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold text-xs shadow hover:bg-emerald-700">
                <x-heroicon-o-arrow-top-right-on-square class="h-4 w-4" />
                Buka / Unduh Dokumen PDF
              </a>
            </div>
          @else
            <!-- Error State Fallback -->
            <div x-show="imgError" x-cloak class="w-full p-4 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-center text-amber-800 dark:text-amber-300 text-xs mb-3">
              <x-heroicon-o-exclamation-triangle class="h-8 w-8 mx-auto mb-1 text-amber-500" />
              <p class="font-bold">Pratinjau gambar belum dapat ditampilkan langsung.</p>
              <p class="text-[11px] text-gray-500 mt-0.5">Silakan klik tautan di bawah ini untuk membuka atau mengunduh file langsung.</p>
            </div>

            <div x-show="!imgError" class="max-h-[70vh] overflow-auto rounded-xl border border-gray-200 dark:border-gray-700 bg-black/5 dark:bg-black/30 p-1 flex justify-center w-full">
              <img 
                src="{{ $selectedProofUrl }}" 
                alt="Bukti Transfer" 
                x-on:error="imgError = true" 
                class="max-h-[65vh] w-auto rounded-lg object-contain shadow-sm" 
              />
            </div>
            <div class="mt-3 flex gap-2">
              <a href="{{ $selectedProofUrl }}" target="_blank" class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600 hover:text-emerald-700 dark:text-emerald-400">
                <x-heroicon-o-arrow-top-right-on-square class="h-3.5 w-3.5" />
                Buka di Tab Baru / Unduh File
              </a>
            </div>
          @endif
        </div>
      @endif
    </x-slot>

    <x-slot name="footer">
      <x-secondary-button wire:click="closeProofModal">Tutup</x-secondary-button>
    </x-slot>
  </x-dialog-modal>

  <!-- 9. MODAL UPLOAD / EDIT BUKTI TRANSFER (UNTUK STATUS PAID) -->
  <x-dialog-modal wire:model.live="isUploadProofModalOpen" maxWidth="md">
    <x-slot name="title">
      <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold">
        <x-heroicon-o-arrow-up-tray class="h-5 w-5 text-emerald-600" />
        <span>{{ $proofTargetModel?->transfer_proof ? 'Ganti / Edit Bukti Transfer' : 'Upload Bukti Transfer Pembayaran' }}</span>
      </div>
    </x-slot>

    <x-slot name="content">
      @if($proofTargetModel)
        <div class="space-y-4">
          <!-- Info Ringkas -->
          <div class="bg-gray-50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-100 dark:border-gray-700 text-xs space-y-1">
            <div class="flex justify-between">
              <span class="text-gray-500 dark:text-gray-400">Karyawan:</span>
              <span class="font-bold text-gray-900 dark:text-white">{{ $proofTargetModel->user->name ?? '-' }} ({{ $proofTargetModel->user->division->name ?? '-' }})</span>
            </div>
            @if($proofTargetType === 'withdrawal')
              <div class="flex justify-between">
                <span class="text-gray-500 dark:text-gray-400">Nominal Disetujui:</span>
                <span class="font-bold text-emerald-600 dark:text-emerald-400">Rp {{ number_format($proofTargetModel->effective_total_amount, 0, ',', '.') }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-500 dark:text-gray-400">Status:</span>
                <span class="font-bold uppercase text-emerald-600">{{ $proofTargetModel->status }}</span>
              </div>
            @else
              <div class="flex justify-between">
                <span class="text-gray-500 dark:text-gray-400">Tipe / Nominal:</span>
                <span class="font-bold text-emerald-600">Rp {{ number_format($proofTargetModel->mandatory_amount + $proofTargetModel->secondary_amount, 0, ',', '.') }}</span>
              </div>
            @endif
          </div>

          <!-- Bukti Saat Ini (Jika Ada) -->
          @if($proofTargetModel->transfer_proof)
            <div>
              <span class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Bukti Transfer Saat Ini:</span>
              <div class="flex items-center justify-between p-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900">
                <div class="flex items-center gap-2.5 overflow-hidden">
                  @if(str_ends_with(strtolower($proofTargetModel->transfer_proof), '.pdf'))
                    <x-heroicon-o-document-text class="h-8 w-8 text-rose-500 flex-shrink-0" />
                    <div class="text-xs truncate">
                      <p class="font-medium text-gray-800 dark:text-gray-200 truncate">Dokumen Bukti PDF</p>
                      <a href="{{ $proofTargetModel->transfer_proof_url }}" target="_blank" class="text-indigo-600 dark:text-indigo-400 underline text-[11px]">Buka Dokumen</a>
                    </div>
                  @else
                    <img src="{{ $proofTargetModel->transfer_proof_url }}" alt="Bukti" class="h-12 w-12 object-cover rounded-lg border border-gray-200 dark:border-gray-700 flex-shrink-0 shadow-xs" />
                    <div class="text-xs truncate">
                      <p class="font-medium text-gray-800 dark:text-gray-200 truncate">{{ basename($proofTargetModel->transfer_proof) }}</p>
                      <button type="button" wire:click="viewProof('{{ $proofTargetModel->transfer_proof_url }}')" class="text-emerald-600 dark:text-emerald-400 underline text-[11px]">Lihat Gambar</button>
                    </div>
                  @endif
                </div>

                <button 
                  type="button" 
                  wire:click="deleteTransferProof" 
                  wire:confirm="Yakin ingin menghapus bukti transfer ini? File lama akan dihapus permanen dari folder penyimpanan."
                  class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition flex-shrink-0"
                  title="Hapus Bukti Transfer"
                >
                  <x-heroicon-o-trash class="w-4 h-4" />
                </button>
              </div>
            </div>
          @endif

          <!-- Input Upload File Baru -->
          <div>
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
              {{ $proofTargetModel->transfer_proof ? 'Pilih File Baru (Menggantikan Bukti Lama):' : 'Pilih File Bukti Transfer:' }}
            </label>
            <input 
              type="file" 
              wire:model="newTransferProof" 
              accept="image/png,image/jpeg,image/jpg,image/webp,application/pdf"
              class="block w-full text-xs text-gray-900 border border-gray-300 rounded-xl cursor-pointer bg-gray-50 dark:text-gray-400 focus:outline-hidden dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 file:mr-3 file:py-2 file:px-3 file:rounded-l-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100"
            />
            <p class="text-[11px] text-gray-500 mt-1">Format: JPG, PNG, WEBP, atau PDF (Maks. 5MB). File lama akan otomatis dihapus dari directory saat disimpan.</p>
            <x-input-error for="newTransferProof" class="mt-1 text-xs" />
          </div>

          <!-- Preview File Baru yang Dipilih -->
          <div wire:loading wire:target="newTransferProof" class="text-center py-2 text-xs text-emerald-600 font-semibold animate-pulse">
            Mengunggah pratinjau file...
          </div>

          @if($newTransferProof)
            <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50/50 dark:bg-emerald-950/20 p-2.5">
              <span class="text-[11px] font-bold text-emerald-800 dark:text-emerald-300 block mb-1">Pratinjau File Baru:</span>
              @if(in_array($newTransferProof->getClientOriginalExtension(), ['jpg', 'jpeg', 'png', 'webp']))
                <div class="flex justify-center max-h-48 overflow-hidden rounded-lg bg-black/5 p-1">
                  <img src="{{ $newTransferProof->temporaryUrl() }}" alt="Preview" class="max-h-44 object-contain rounded" />
                </div>
              @else
                <div class="flex items-center gap-2 text-xs text-gray-700 dark:text-gray-300">
                  <x-heroicon-o-document-text class="h-6 w-6 text-rose-500" />
                  <span>{{ $newTransferProof->getClientOriginalName() }} (PDF)</span>
                </div>
              @endif
            </div>
          @endif
        </div>
      @endif
    </x-slot>

    <x-slot name="footer">
      <div class="flex items-center justify-end gap-2">
        <x-secondary-button wire:click="closeUploadProofModal">Batal</x-secondary-button>
        <button 
          type="button" 
          wire:click="saveTransferProof" 
          wire:loading.attr="disabled"
          class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition disabled:opacity-50"
        >
          <span wire:loading.remove wire:target="saveTransferProof">Simpan Bukti Transfer</span>
          <span wire:loading wire:target="saveTransferProof">Menyimpan...</span>
        </button>
      </div>
    </x-slot>
  </x-dialog-modal>

  <!-- =========================================================================
       MODAL INSPECTOR DETAIL BOT TRANSFER PAK FATHI
       ========================================================================= -->
  <x-dialog-modal wire:model="transferDeliveryModalOpen" maxWidth="2xl">
    <x-slot name="title">
      <div class="flex items-center justify-between w-full">
        <div class="flex items-center gap-2">
          <span class="text-base font-bold text-gray-900 dark:text-white">
            Detail Integrasi Bot Transfer Pak Fathi
          </span>
          @if ($selectedTransferDeliveryData)
            <span class="px-2 py-0.5 rounded text-xs font-mono font-bold {{ $selectedTransferDeliveryData['status'] === 'SENT' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' }}">
              {{ $selectedTransferDeliveryData['status'] }}
            </span>
          @endif
        </div>
        <button type="button" wire:click="closeTransferDeliveryModal" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
          <x-heroicon-o-x-mark class="h-5 w-5" />
        </button>
      </div>
    </x-slot>

    <x-slot name="content">
      @if ($selectedWithdrawalForDelivery)
        <div class="space-y-4 text-xs">
          <!-- Summary Card -->
          <div class="p-3 bg-gray-50 dark:bg-gray-900/60 rounded-xl border border-gray-200 dark:border-gray-700 space-y-1.5">
            <div class="flex justify-between">
              <span class="text-gray-500 dark:text-gray-400">Karyawan:</span>
              <span class="font-bold text-gray-900 dark:text-white">{{ $selectedWithdrawalForDelivery->user?->name }} (NIP: {{ $selectedWithdrawalForDelivery->user?->nip }})</span>
            </div>
            <div class="flex justify-between">
              <span class="text-gray-500 dark:text-gray-400">Nominal Disetujui:</span>
              <span class="font-bold text-emerald-600 dark:text-emerald-400">Rp {{ number_format($selectedWithdrawalForDelivery->effective_total_amount, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-gray-500 dark:text-gray-400">Rekening Tujuan:</span>
              <span class="font-medium text-gray-800 dark:text-gray-200">
                {{ $selectedWithdrawalForDelivery->user?->paymentMethod?->bank_account ?: '-' }} 
                ({{ $selectedWithdrawalForDelivery->user?->paymentMethod?->payment_name ?: '-' }} a.n {{ $selectedWithdrawalForDelivery->user?->paymentMethod?->account_name ?: $selectedWithdrawalForDelivery->user?->name }})
              </span>
            </div>
            <div class="flex justify-between">
              <span class="text-gray-500 dark:text-gray-400">Disetujui Oleh Owner:</span>
              <span class="font-medium text-indigo-600 dark:text-indigo-400">{{ $selectedWithdrawalForDelivery->ownerApprover?->name ?: '-' }}</span>
            </div>
          </div>

          @if ($selectedTransferDeliveryData)
            <div class="grid grid-cols-2 gap-3 text-xs">
              <div class="p-2.5 bg-gray-50 dark:bg-gray-900/40 rounded-lg border border-gray-100 dark:border-gray-800">
                <p class="text-gray-400 text-[10px]">ID Pengajuan:</p>
                <p class="font-mono font-bold text-gray-800 dark:text-gray-200">{{ $selectedTransferDeliveryData['id_pengajuan'] }}</p>
              </div>
              <div class="p-2.5 bg-gray-50 dark:bg-gray-900/40 rounded-lg border border-gray-100 dark:border-gray-800">
                <p class="text-gray-400 text-[10px]">HTTP Status / Ledger ID:</p>
                <p class="font-mono font-bold text-gray-800 dark:text-gray-200">
                  HTTP {{ $selectedTransferDeliveryData['http_status'] ?: '-' }} 
                  @if($selectedTransferDeliveryData['id_ledger'])
                    • <span class="text-emerald-600 dark:text-emerald-400">{{ $selectedTransferDeliveryData['id_ledger'] }}</span>
                  @endif
                </p>
              </div>
              @if($selectedTransferDeliveryData['next_retry_at'])
                <div class="col-span-2 p-2.5 bg-amber-50 dark:bg-amber-950/30 rounded-lg border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200">
                  <p class="font-bold">Jadwal Retry Berikutnya:</p>
                  <p>{{ $selectedTransferDeliveryData['next_retry_at'] }} (Percobaan ke-{{ $selectedTransferDeliveryData['retry_count'] }})</p>
                </div>
              @endif
            </div>

            @if($selectedTransferDeliveryData['error'])
              <div class="p-2.5 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300">
                <p class="font-bold">Keterangan Error / Balasan Server:</p>
                <p class="font-mono text-[11px] mt-0.5 break-all">{{ $selectedTransferDeliveryData['error'] }}</p>
              </div>
            @endif

            <div x-data="{ tab: 'response' }" class="rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden bg-white dark:bg-gray-900 shadow-xs">
              <div class="flex items-center gap-2 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/60 px-3">
                <button type="button" @click="tab = 'response'"
                  class="py-2 px-3 text-xs font-bold border-b-2"
                  :class="tab === 'response' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400 bg-white dark:bg-gray-900' : 'border-transparent text-gray-500'">
                  Response Balik Endpoint Pak Fathi
                </button>
                <button type="button" @click="tab = 'payload'"
                  class="py-2 px-3 text-xs font-bold border-b-2"
                  :class="tab === 'payload' ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400 bg-white dark:bg-gray-900' : 'border-transparent text-gray-500'">
                  Payload Yang Dikirim
                </button>
              </div>
              <div x-show="tab === 'response'" class="p-3">
                <pre class="p-2.5 rounded-lg bg-gray-950 text-gray-100 font-mono text-[11px] overflow-x-auto max-h-48"><code>{{ json_encode($selectedTransferDeliveryData['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code></pre>
              </div>
              <div x-show="tab === 'payload'" class="p-3" style="display: none;">
                <pre class="p-2.5 rounded-lg bg-gray-950 text-gray-100 font-mono text-[11px] overflow-x-auto max-h-48"><code>{{ json_encode($selectedTransferDeliveryData['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code></pre>
              </div>
            </div>
          @else
            <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800 text-center space-y-2">
              <p class="text-amber-800 dark:text-amber-200 font-medium">Pengajuan ini belum pernah dikirimkan ke Bot Transfer Pak Fathi.</p>
              <p class="text-[11px] text-gray-500 dark:text-gray-400">Anda dapat memicu pengiriman langsung sekarang menggunakan tombol di bawah.</p>
            </div>
          @endif
        </div>
      @endif
    </x-slot>

    <x-slot name="footer">
      <div class="flex items-center justify-between w-full">
        <div class="text-[11px] text-gray-500 dark:text-gray-400">
          Endpoint: <code>SYIRKAH_TRANSFER_URL</code>
        </div>
        <div class="flex items-center gap-2">
          @if ($selectedWithdrawalForDelivery && $selectedWithdrawalForDelivery->status === 'approved')
            <button type="button" wire:click="sendSingleToBotTransfer('{{ $selectedWithdrawalForDelivery->id }}', false)" wire:loading.attr="disabled"
              class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs transition">
              Kirim Riil ke Bot
            </button>
            <button type="button" wire:click="sendSingleToBotTransfer('{{ $selectedWithdrawalForDelivery->id }}', true)" wire:loading.attr="disabled"
              class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition"
              title="Kirim pengujian Rp 10.000 dengan catatan TESTING SAJA">
              Test Kirim (Rp 10.000)
            </button>
          @endif
          <x-secondary-button wire:click="closeTransferDeliveryModal">
            Tutup
          </x-secondary-button>
        </div>
      </div>
    </x-slot>
  </x-dialog-modal>

</div>
