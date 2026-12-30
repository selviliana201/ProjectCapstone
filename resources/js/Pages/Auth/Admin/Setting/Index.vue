<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { computed } from 'vue'

const props = defineProps({
    jamKerja: { type: Object, required: true },
    notifikasi: { type: Object, required: true },
})

const page = usePage()
const flashSuccess = computed(() => page.props.flash?.success)

// ================= TOLERANSI & KEBIJAKAN SHIFT =================
const jamKerjaForm = useForm({
    late_tolerance: props.jamKerja.lateTolerance,
    check_in_window_minutes: props.jamKerja.checkInWindowMinutes,
    check_out_window_minutes: props.jamKerja.checkOutWindowMinutes,
    shift_request_min_days_before: props.jamKerja.shiftRequestMinDaysBefore ?? 1,
})

const saveJamKerja = () => {
    jamKerjaForm.put(route('admin.settings.jam-kerja'), { preserveScroll: true })
}

// ================= NOTIFIKASI =================
const notifikasiForm = useForm({
    notify_admin_new_request: props.notifikasi.notifyAdminNewRequest,
    notify_employee_decision: props.notifikasi.notifyEmployeeDecision,
})

const saveNotifikasi = () => {
    notifikasiForm.put(route('admin.settings.notifikasi'), { preserveScroll: true })
}

// ================= PASSWORD ADMIN =================
const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
})

const savePassword = () => {
    passwordForm.put(route('admin.settings.password'), {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    })
}
</script>

<template>
    <Head title="Pengaturan" />

    <AdminLayout>

        <div class="max-w-4xl mx-auto space-y-6">

            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">
                        Pengaturan Umum
                    </h1>
                    <p class="text-sm text-slate-500 mt-1">
                        Kelola toleransi absensi, kebijakan pertukaran shift, notifikasi, dan keamanan akun admin.
                    </p>
                </div>

                <a
                    :href="route('admin.settings.index')"
                    class="text-sm text-emerald-600 hover:text-emerald-800 font-medium whitespace-nowrap">
                    Atur Lokasi & Radius Absensi &rarr;
                </a>
            </div>

            <!-- FLASH SUCCESS -->
            <div
                v-if="flashSuccess"
                class="bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl px-5 py-3 text-sm">
                {{ flashSuccess }}
            </div>

            <!-- ===================== TOLERANSI & KEBIJAKAN SHIFT ===================== -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-5">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-800">
                            Toleransi Absensi &amp; Kebijakan Shift
                        </h2>
                        <p class="text-sm text-slate-500 mt-0.5">
                            Mengatur batas keterlambatan, jendela absen, dan batas waktu pengajuan tukar shift.
                        </p>
                    </div>
                    <Link
                        :href="route('admin.shifts.index')"
                        class="text-xs font-semibold text-emerald-600 hover:text-emerald-800 whitespace-nowrap"
                    >
                        Atur Jam Masuk/Pulang di Master Shift &rarr;
                    </Link>
                </div>

                <div class="mb-5 rounded-xl bg-emerald-50/70 border border-emerald-200 px-4 py-3 text-xs text-emerald-800">
                    Jam masuk dan jam pulang masing-masing shift (Pagi, Siang, Malam, atau shift tambahan) dikelola terpusat pada menu <strong>Shift &amp; Cuti &rarr; Master Shift</strong> agar tidak terjadi duplikasi pengaturan.
                </div>

                <form @submit.prevent="saveJamKerja" class="space-y-4">

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                        <div>
                            <label class="text-sm font-medium text-slate-600">Toleransi Terlambat (menit)</label>
                            <input
                                v-model="jamKerjaForm.late_tolerance"
                                type="number"
                                min="0"
                                max="120"
                                class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                            />
                            <p class="mt-1 text-xs text-slate-400">Absen masuk lewat sekian menit dari jam mulai tetap diterima, tapi berstatus "Terlambat".</p>
                            <p v-if="jamKerjaForm.errors.late_tolerance" class="mt-1 text-sm text-red-600">
                                {{ jamKerjaForm.errors.late_tolerance }}
                            </p>
                        </div>

                        <div>
                            <label class="text-sm font-medium text-slate-600">Toleransi Absen Masuk (menit)</label>
                            <input
                                v-model="jamKerjaForm.check_in_window_minutes"
                                type="number"
                                min="1"
                                max="180"
                                class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                            />
                            <p class="mt-1 text-xs text-slate-400">Lama jendela absen masuk, dihitung sejak jam mulai shift. Mis. 30 menit &amp; jam mulai 07:00 &rarr; absen masuk bisa 07:00-07:30.</p>
                            <p v-if="jamKerjaForm.errors.check_in_window_minutes" class="mt-1 text-sm text-red-600">
                                {{ jamKerjaForm.errors.check_in_window_minutes }}
                            </p>
                        </div>

                        <div>
                            <label class="text-sm font-medium text-slate-600">Toleransi Absen Pulang (menit)</label>
                            <input
                                v-model="jamKerjaForm.check_out_window_minutes"
                                type="number"
                                min="1"
                                max="180"
                                class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                            />
                            <p class="mt-1 text-xs text-slate-400">Lama jendela absen pulang, dihitung sejak jam selesai shift. Mis. 30 menit &amp; jam selesai 15:00 &rarr; absen pulang bisa 15:00-15:30.</p>
                            <p v-if="jamKerjaForm.errors.check_out_window_minutes" class="mt-1 text-sm text-red-600">
                                {{ jamKerjaForm.errors.check_out_window_minutes }}
                            </p>
                        </div>

                    </div>

                    <div class="pt-2">
                        <label class="text-sm font-medium text-slate-600">Batas Waktu Pengajuan Pertukaran Shift (H-N hari)</label>
                        <input
                            v-model="jamKerjaForm.shift_request_min_days_before"
                            type="number"
                            min="0"
                            max="30"
                            class="mt-1.5 w-full md:w-1/3 rounded-xl border border-slate-300 px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                        />
                        <p class="mt-1 text-xs text-slate-400">Minimal hari sebelum tanggal shift untuk mengajukan pertukaran shift (contoh: 1 = minimal H-1, 0 = boleh hari H).</p>
                        <p v-if="jamKerjaForm.errors.shift_request_min_days_before" class="mt-1 text-sm text-red-600">
                            {{ jamKerjaForm.errors.shift_request_min_days_before }}
                        </p>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button
                            type="submit"
                            :disabled="jamKerjaForm.processing"
                            class="px-6 py-2.5 bg-emerald-600 text-white rounded-xl font-medium hover:bg-emerald-700 transition disabled:opacity-50">
                            {{ jamKerjaForm.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}
                        </button>
                    </div>

                </form>

            </div>

            <!-- ===================== NOTIFIKASI ===================== -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">

                <h2 class="text-lg font-semibold text-slate-800 mb-1">
                    Notifikasi Sistem
                </h2>

                <p class="text-sm text-slate-500 mb-5">
                    Atur notifikasi untuk pengajuan absensi alternatif, pertukaran shift, dan cuti pegawai.
                </p>

                <form @submit.prevent="saveNotifikasi" class="space-y-4">

                    <label class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3.5 cursor-pointer">
                        <span class="text-sm text-slate-700">
                            Beri tahu admin saat ada pengajuan baru (absensi alternatif, tukar shift, atau cuti)
                        </span>
                        <input
                            v-model="notifikasiForm.notify_admin_new_request"
                            type="checkbox"
                            class="w-5 h-5 accent-emerald-600"
                        />
                    </label>

                    <label class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3.5 cursor-pointer">
                        <span class="text-sm text-slate-700">
                            Beri tahu pegawai saat pengajuannya disetujui/ditolak
                        </span>
                        <input
                            v-model="notifikasiForm.notify_employee_decision"
                            type="checkbox"
                            class="w-5 h-5 accent-emerald-600"
                        />
                    </label>

                    <div class="flex justify-end pt-2">
                        <button
                            type="submit"
                            :disabled="notifikasiForm.processing"
                            class="px-6 py-2.5 bg-emerald-600 text-white rounded-xl font-medium hover:bg-emerald-700 transition disabled:opacity-50">
                            {{ notifikasiForm.processing ? 'Menyimpan...' : 'Simpan Notifikasi' }}
                        </button>
                    </div>

                </form>

            </div>

            <!-- ===================== PASSWORD ADMIN ===================== -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">

                <h2 class="text-lg font-semibold text-slate-800 mb-1">
                    Ubah Password Admin
                </h2>

                <p class="text-sm text-slate-500 mb-5">

                </p>

                <form @submit.prevent="savePassword" class="space-y-4">

                    <div>
                        <label class="text-sm font-medium text-slate-600">Password Saat Ini</label>
                        <input
                            v-model="passwordForm.current_password"
                            type="password"
                            class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                        />
                        <p v-if="passwordForm.errors.current_password" class="mt-1 text-sm text-red-600">
                            {{ passwordForm.errors.current_password }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                        <div>
                            <label class="text-sm font-medium text-slate-600">Password Baru</label>
                            <input
                                v-model="passwordForm.password"
                                type="password"
                                class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                            />
                            <p v-if="passwordForm.errors.password" class="mt-1 text-sm text-red-600">
                                {{ passwordForm.errors.password }}
                            </p>
                        </div>

                        <div>
                            <label class="text-sm font-medium text-slate-600">Konfirmasi Password Baru</label>
                            <input
                                v-model="passwordForm.password_confirmation"
                                type="password"
                                class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-2.5 focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                            />
                        </div>

                    </div>

                    <div class="flex justify-end pt-2">
                        <button
                            type="submit"
                            :disabled="passwordForm.processing"
                            class="px-6 py-2.5 bg-slate-800 text-white rounded-xl font-medium hover:bg-slate-900 transition disabled:opacity-50">
                            {{ passwordForm.processing ? 'Menyimpan...' : 'Ubah Password' }}
                        </button>
                    </div>

                </form>

            </div>

        </div>

    </AdminLayout>
</template>