<script setup>
import { Head, router, useForm } from '@inertiajs/vue3'
import { computed, watch } from 'vue'
import PegawaiLayout from './PegawaiLayout.vue'
import { confirmDialog } from '@/lib/confirm'
import { ArrowLeftRight, Calendar, Clock, AlertCircle, XCircle, Send } from 'lucide-vue-next'

const props = defineProps({
    upcomingSchedules: { type: Array, default: () => [] },
    shifts: { type: Array, default: () => [] },
    requests: { type: Array, default: () => [] },
    minDaysBefore: { type: Number, default: 1 },
    earliestDate: { type: String, required: true },
})

const eligibleSchedules = computed(() => props.upcomingSchedules.filter((s) => s.eligible))

const form = useForm({
    request_date: '',
    to_shift_id: '',
    reason: '',
})

const selectedSchedule = computed(() =>
    props.upcomingSchedules.find((s) => s.date === form.request_date) || null
)

const availableTargetShifts = computed(() => {
    if (!selectedSchedule.value) return props.shifts
    return props.shifts.filter((s) => s.id !== selectedSchedule.value.shift_id)
})

watch(
    () => form.request_date,
    () => {
        if (selectedSchedule.value && Number(form.to_shift_id) === selectedSchedule.value.shift_id) {
            form.to_shift_id = ''
        }
    }
)

const submit = () => {
    form.post(route('pegawai.pengajuan-shift.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset()
        },
    })
}

const cancelRequest = async (req) => {
    const ok = await confirmDialog({
        title: 'Batalkan Pengajuan Pertukaran Shift?',
        message: `Pengajuan pertukaran shift tanggal ${req.request_date_label} akan dibatalkan.`,
        confirmText: 'Ya, Batalkan',
        cancelText: 'Kembali',
        variant: 'danger',
    })
    if (!ok) return

    router.put(route('pegawai.pengajuan-shift.cancel', req.id), {}, { preserveScroll: true })
}

const statusMeta = (status) => {
    const map = {
        pending: { label: 'Menunggu', cls: 'bg-amber-100 text-amber-700' },
        approved: { label: 'Disetujui', cls: 'bg-emerald-100 text-emerald-700' },
        rejected: { label: 'Ditolak', cls: 'bg-red-100 text-red-700' },
        cancelled: { label: 'Dibatalkan', cls: 'bg-slate-100 text-slate-600' },
    }
    return map[status] || { label: status, cls: 'bg-slate-100 text-slate-600' }
}
</script>

<template>
    <Head title="Pengajuan Pertukaran Shift" />

    <PegawaiLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-800">Pengajuan Pertukaran Shift</h1>
                <p class="text-slate-500 mt-1">
                    Ajukan perubahan jadwal shift milik Anda sendiri untuk diputuskan oleh administrator.
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Form Pengajuan -->
                <div class="lg:col-span-5">
                    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
                        <div class="flex items-center gap-2.5 mb-4">
                            <div class="w-10 h-10 rounded-xl bg-teal-100 text-teal-700 flex items-center justify-center">
                                <ArrowLeftRight class="w-5 h-5" />
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-slate-800">Formulir Pertukaran Shift</h2>
                                <p class="text-xs text-slate-500">
                                    Minimal diajukan H-{{ minDaysBefore }} (mulai {{ earliestDate }})
                                </p>
                            </div>
                        </div>

                        <div
                            v-if="eligibleSchedules.length === 0"
                            class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-sm text-amber-800 flex items-start gap-2.5"
                        >
                            <AlertCircle class="w-5 h-5 shrink-0 mt-0.5" />
                            <div>
                                <p class="font-semibold">Belum ada jadwal yang bisa ditukar</p>
                                <p class="text-xs mt-1">
                                    Anda belum memiliki jadwal shift pada tanggal {{ earliestDate }} atau setelahnya. Hubungi administrator bila jadwal belum ditetapkan.
                                </p>
                            </div>
                        </div>

                        <form v-else @submit.prevent="submit" class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">
                                    Pilih Tanggal &amp; Shift Asal
                                </label>
                                <select
                                    v-model="form.request_date"
                                    class="w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"
                                    required
                                >
                                    <option value="">-- Pilih jadwal shift Anda --</option>
                                    <option
                                        v-for="item in eligibleSchedules"
                                        :key="item.id"
                                        :value="item.date"
                                    >
                                        {{ item.date_label }} — Shift {{ item.shift_name }} ({{ item.start_time }}-{{ item.end_time }})
                                    </option>
                                </select>
                                <p v-if="form.errors.request_date" class="text-xs text-red-600 mt-1">
                                    {{ form.errors.request_date }}
                                </p>
                            </div>

                            <div
                                v-if="selectedSchedule"
                                class="rounded-xl bg-slate-50 border border-slate-200 px-4 py-3 text-xs text-slate-600 flex items-center justify-between"
                            >
                                <span class="inline-flex items-center gap-1.5 font-medium">
                                    <Calendar class="w-4 h-4 text-teal-600" />
                                    Shift Asal: <strong class="text-slate-800">{{ selectedSchedule.shift_name }}</strong>
                                </span>
                                <span class="inline-flex items-center gap-1 font-mono">
                                    <Clock class="w-3.5 h-3.5 text-slate-400" />
                                    {{ selectedSchedule.start_time }} - {{ selectedSchedule.end_time }}
                                </span>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">
                                    Shift Tujuan yang Diinginkan
                                </label>
                                <select
                                    v-model="form.to_shift_id"
                                    class="w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"
                                    required
                                >
                                    <option value="">-- Pilih shift tujuan --</option>
                                    <option
                                        v-for="s in availableTargetShifts"
                                        :key="s.id"
                                        :value="s.id"
                                    >
                                        Shift {{ s.name }} ({{ s.start_time }} - {{ s.end_time }})
                                    </option>
                                </select>
                                <p v-if="form.errors.to_shift_id" class="text-xs text-red-600 mt-1">
                                    {{ form.errors.to_shift_id }}
                                </p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Alasan Pengajuan</label>
                                <textarea
                                    v-model="form.reason"
                                    rows="3"
                                    placeholder="Jelaskan alasan pertukaran shift secara jelas..."
                                    class="w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"
                                    required
                                ></textarea>
                                <p v-if="form.errors.reason" class="text-xs text-red-600 mt-1">
                                    {{ form.errors.reason }}
                                </p>
                            </div>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-gradient-to-r from-[#13b8a6] to-[#18c768] text-white font-semibold text-sm shadow-sm hover:opacity-95 transition disabled:opacity-60"
                            >
                                <Send class="w-4 h-4" />
                                {{ form.processing ? 'Mengirim...' : 'Kirim Pengajuan Pertukaran Shift' }}
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Daftar Pengajuan Milik Pegawai -->
                <div class="lg:col-span-7">
                    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100">
                            <h2 class="text-base font-bold text-slate-800">
                                Pengajuan Pertukaran Shift Saya ({{ requests.length }})
                            </h2>
                        </div>

                        <div v-if="requests.length === 0" class="p-10 text-center text-sm text-slate-400">
                            Belum ada pengajuan pertukaran shift yang Anda kirimkan.
                        </div>

                        <div v-else class="divide-y divide-slate-100">
                            <div
                                v-for="req in requests"
                                :key="req.id"
                                class="p-5 hover:bg-slate-50/60 transition"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-2 mb-2">
                                    <div>
                                        <span class="text-sm font-bold text-slate-800">
                                            {{ req.request_date_label }}
                                        </span>
                                        <span class="mx-2 text-slate-300">•</span>
                                        <span class="text-xs text-slate-500">Diajukan {{ req.created_at }}</span>
                                    </div>
                                    <span
                                        class="px-2.5 py-1 rounded-full text-xs font-semibold"
                                        :class="statusMeta(req.status).cls"
                                    >
                                        {{ statusMeta(req.status).label }}
                                    </span>
                                </div>

                                <div class="text-sm text-slate-700 font-medium mb-1">
                                    {{ req.from_shift }} → <span class="text-teal-700">{{ req.to_shift }}</span>
                                </div>
                                <p class="text-xs text-slate-600 mb-2">Alasan: {{ req.reason }}</p>

                                <div
                                    v-if="req.admin_note"
                                    class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-600 mb-2"
                                >
                                    <strong>Catatan Admin:</strong> {{ req.admin_note }}
                                    <span v-if="req.decided_at" class="text-slate-400"> ({{ req.decided_at }})</span>
                                </div>

                                <div v-if="req.status === 'pending'" class="mt-3 flex justify-end">
                                    <button
                                        type="button"
                                        @click="cancelRequest(req)"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-50 text-red-700 hover:bg-red-100 transition"
                                    >
                                        <XCircle class="w-3.5 h-3.5" />
                                        Batalkan Pengajuan
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </PegawaiLayout>
</template>
