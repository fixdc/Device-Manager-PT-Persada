<div
    x-show="isOpen"
    x-cloak
    class="fixed inset-0 z-[70] flex items-center justify-center p-3 sm:p-6"
    role="dialog"
    aria-modal="true"
    aria-labelledby="account-settings-title"
    @click.self="closeModal()"
>
    <div x-show="isOpen" x-transition.opacity @click="closeModal()" class="absolute inset-0 bg-slate-950/60"></div>

    <section x-show="isOpen" x-transition class="relative flex max-h-[92vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
        <header class="flex shrink-0 items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-7">
            <div>
                <h2 id="account-settings-title" class="text-lg font-bold text-[#10254a] sm:text-xl">Pengaturan Akun</h2>
                <p class="mt-0.5 text-xs text-slate-500">Perbarui nama lengkap atau kata sandi akun Anda.</p>
            </div>
            <button type="button" @click="closeModal()" class="rounded-lg p-2 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup pengaturan">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </header>

        <div class="flex min-h-0 flex-1 flex-col md:flex-row">
            <nav class="flex shrink-0 gap-1 overflow-x-auto border-b border-slate-100 bg-slate-50 p-2 md:w-52 md:flex-col md:gap-1.5 md:border-b-0 md:border-r md:p-4" aria-label="Menu pengaturan akun">
                <button type="button" @click="selectTab('profile')" :aria-current="activeTab === 'profile' ? 'page' : null" class="flex shrink-0 items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-semibold transition-colors md:w-full" :class="activeTab === 'profile' ? 'bg-[#10254a] text-white' : 'text-slate-600 hover:bg-white hover:text-[#10254a]'">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    Ganti Nama
                </button>
                <button type="button" @click="selectTab('security')" :aria-current="activeTab === 'security' ? 'page' : null" class="flex shrink-0 items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-semibold transition-colors md:w-full" :class="activeTab === 'security' ? 'bg-[#10254a] text-white' : 'text-slate-600 hover:bg-white hover:text-[#10254a]'">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    Ganti Password
                </button>
            </nav>

            <div class="min-h-0 flex-1 overflow-y-auto p-5 sm:p-7">
                {{-- TAB GANTI NAMA --}}
                <template x-if="activeTab === 'profile'">
                    <section id="settings-profile-panel" aria-labelledby="settings-profile-title">
                        <div class="mb-5">
                            <h3 id="settings-profile-title" class="text-base font-bold text-slate-900">Ganti Nama</h3>
                            <p class="mt-1 text-sm text-slate-500">Ubah nama lengkap yang ditampilkan pada akun Anda.</p>
                        </div>

                        <form method="POST" action="{{ route('account-settings.profile.update') }}" @submit.prevent="saveProfile($event.target)" class="space-y-4">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="email" :value="profile.email">

                            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600">
                                <span class="font-semibold text-slate-800" x-text="profile.email"></span>
                                &middot;
                                <span x-text="formatRole(profile.role)"></span>
                            </div>

                            <label class="block text-sm font-medium text-slate-700">
                                Nama Lengkap
                                <input type="text" name="nama" x-model="profileForm.nama" required maxlength="255" placeholder="Masukkan nama lengkap" class="mt-1.5 w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#10254a] focus:outline-none focus:ring-2 focus:ring-[#10254a]/15">
                            </label>

                            <div class="flex justify-end border-t border-slate-100 pt-4">
                                <button type="submit" :disabled="saving === 'profile'" class="rounded-lg bg-[#10254a] px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b1b3a] disabled:cursor-wait disabled:opacity-70">
                                    <span x-text="saving === 'profile' ? 'Menyimpan...' : 'Simpan Nama'"></span>
                                </button>
                            </div>
                        </form>
                    </section>
                </template>

                {{-- TAB GANTI PASSWORD --}}
                <template x-if="activeTab === 'security'">
                    <section id="settings-security-panel" aria-labelledby="settings-security-title">
                        <div class="mb-5">
                            <h3 id="settings-security-title" class="text-base font-bold text-slate-900">Ganti Password</h3>
                            <p class="mt-1 text-sm text-slate-500">Gunakan kata sandi yang kuat untuk menjaga keamanan akun.</p>
                        </div>

                        <form method="POST" action="{{ route('account-settings.password.update') }}" @submit.prevent="savePassword($event.target)" class="space-y-4">
                            @csrf
                            @method('PUT')

                            <label class="block text-sm font-medium text-slate-700">
                                Password saat ini
                                <input type="password" name="current_password" x-model="currentPassword" autocomplete="current-password" required class="mt-1.5 w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#10254a] focus:outline-none focus:ring-2 focus:ring-[#10254a]/15">
                            </label>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <label class="block text-sm font-medium text-slate-700">
                                    Password baru
                                    <input type="password" name="password" x-model="newPassword" autocomplete="new-password" required class="mt-1.5 w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#10254a] focus:outline-none focus:ring-2 focus:ring-[#10254a]/15">
                                </label>
                                <label class="block text-sm font-medium text-slate-700">
                                    Konfirmasi password baru
                                    <input type="password" name="password_confirmation" x-model="newPasswordConfirmation" autocomplete="new-password" required class="mt-1.5 w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm focus:border-[#10254a] focus:outline-none focus:ring-2 focus:ring-[#10254a]/15">
                                </label>
                            </div>

                            <p class="text-xs text-slate-500">Minimal 8 karakter dengan kombinasi angka.</p>

                            <div class="flex justify-end border-t border-slate-100 pt-4">
                                <button type="submit" :disabled="saving === 'password'" class="rounded-lg bg-[#10254a] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#0b1b3a] disabled:cursor-wait disabled:opacity-70">
                                    <span x-text="saving === 'password' ? 'Menyimpan...' : 'Simpan Password'"></span>
                                </button>
                            </div>
                        </form>
                    </section>
                </template>
            </div>
        </div>
    </section>

    <div x-show="toastMessage" x-cloak x-transition class="fixed bottom-5 right-5 z-[90] max-w-sm rounded-xl border px-4 py-3 text-sm font-medium text-white shadow-lg" :class="toastType === 'success' ? 'border-slate-700 bg-[#10254a]' : 'border-rose-700 bg-rose-600'" role="status" aria-live="polite">
        <span x-text="toastMessage"></span>
    </div>
</div>