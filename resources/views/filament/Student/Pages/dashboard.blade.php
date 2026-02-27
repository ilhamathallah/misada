<x-filament::page>
    @php

        $user = auth()->user();
        $studentProfile = $user->studentProfile;

    @endphp

    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="md:col-span-1 flex">
                <div
                    class="relative overflow-hidden bg-white dark:bg-gray-900 w-full shadow rounded-xl p-6 flex flex-col items-center justify-center hover:shadow-xl h-full">
                    <img src="{{ $studentProfile?->photo ? asset('storage/' . $studentProfile->photo) : asset('storage/app/public/images/misadaku.png') }}"
                        alt="Foto Profil" class="bg-blue-900 shadow-md mb-4 rounded-full"
                        style="width: 120px; height: 120px; object-fit: cover; object-position: center;">
                </div>
            </div>

            <div class="md:col-span-2 flex">
                <div
                    class="relative overflow-hidden bg-white dark:bg-gray-900 w-full shadow rounded-xl p-6 hover:shadow-xl h-full">
                    <h2 class="text-md font-bold text-gray-800 dark:text-gray-100 mb-4">Informasi Profil</h2>
                    <div
                        class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 text-sm text-gray-700 dark:text-gray-200">
                        <div>
                            <p class="font-semibold">Nama</p>
                            <p class="capitalize">{{ $user->name }}</p>
                        </div>
                        <div>
                            <p class="font-semibold">Email</p>
                            <p>{{ $user->email }}</p>
                        </div>
                        <div>
                            <p class="font-semibold">Role</p>
                            <p>
                                {{ $user->role === 'student' ? 'Murid' : Str::headline($user->role) }}
                            </p>
                        </div>
                        <div>
                            <p class="font-semibold">NIS</p>
                            <p>{{ $studentProfile?->nis ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="font-semibold">Kelas</p>
                            <p>
                                {{ $studentProfile?->classroom?->kelas }} 
                                {{-- {{ $studentProfile?->classroom?->jenjang }} --}}
                                {{ $studentProfile?->classroom?->name }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

</x-filament::page>
