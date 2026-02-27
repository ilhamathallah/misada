<x-filament::page>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

        {{-- TAGIHAN SISWA --}}
        <x-filament::card>
            <h2 class="text-lg font-bold">Tagihan Siswa</h2>
            <p class="text-sm text-gray-500 mb-4">
                Export seluruh data tagihan siswa
            </p>

            <x-filament::button color="primary" icon="heroicon-s-clipboard-document-list"
                wire:click="mountAction('exportTagihan')">
                Detail
            </x-filament::button>

            <x-filament::button color="info" icon="heroicon-s-clipboard-document-list"
                wire:click="mountAction('exportTotalTagihanPerKelas')">
                Export Total
            </x-filament::button>
        </x-filament::card>

        {{-- PEMASUKAN TAGIHAN --}}
        <x-filament::card>
            <h2 class="text-lg font-bold">Pemasukan Tagihan</h2>
            <p class="text-sm text-gray-500 mb-4">
                Export pemasukan dari pembayaran siswa
            </p>

            <x-filament::button color="success" icon="heroicon-s-banknotes"
                wire:click="mountAction('exportPemasukanTagihan')">
                Detail
            </x-filament::button>

            {{-- tombol total  --}}
            <x-filament::button color="info" icon="heroicon-s-banknotes"
                wire:click="mountAction('exportTotalPemasukanSiswa')">
                Total Pemasukan
            </x-filament::button>

        </x-filament::card>

        {{-- PEMASUKAN NON TAGIHAN --}}
        <x-filament::card>
            <h2 class="text-lg font-bold">Pemasukan Non Tagihan</h2>
            <p class="text-sm text-gray-500 mb-4">
                Export pemasukan umum / non siswa
            </p>

            <x-filament::button color="success" icon="heroicon-s-currency-dollar"
                wire:click="mountAction('exportPemasukanNonTagihan')">
                Export
            </x-filament::button>
        </x-filament::card>

        {{-- PENGELUARAN --}}
        <x-filament::card>
            <h2 class="text-lg font-bold">Pengeluaran</h2>
            <p class="text-sm text-gray-500 mb-4">
                Export seluruh data pengeluaran
            </p>

            <x-filament::button color="danger" icon="heroicon-s-arrow-trending-down"
                wire:click="mountAction('exportPengeluaran')">
                Export
            </x-filament::button>
        </x-filament::card>

    </div>
</x-filament::page>
