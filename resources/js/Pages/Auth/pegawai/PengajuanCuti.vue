<script setup>
import { Head, router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import PegawaiLayout from './PegawaiLayout.vue'
import { confirmDialog } from '@/lib/confirm'
import { CalendarOff, Paperclip, Send, XCircle, FileText, AlertTriangle } from 'lucide-vue-next'

const props = defineProps({
    currentYear: { type: Number, required: true },
    balances: { type: Array, default: () => [] },
    requests: { type: Array, default: () => [] },
})

const todayStr = new Date().toISOString().slice(0, 10)
const fileInput = ref(null)

const form = useForm({
    leave_type_id: props.balances[0]?.leave_type_id || '',
    start_date: todayStr,
    end_date: todayStr,
    reason: '',
    attachment: null,
})

const selectedBalance = computed(() =>
    props.balances.find((b) => b.leave_type_id === Number(form.leave_type_id)) || null
)

const calculatedDays = computed(() => {
    if (!form.start_date || !form.end_date) return 0
    const start = new Date(form.start_date)
    const end = new Date(form.end_date)
    if (isNaN(start.getTime()) || isNaN(end.getTime()) || end < start) return 0
    return Math.floor((end - start) / (1000 * 60 * 60 * 24)) + 1
})

const exceedsQuota = computed(() => {
    if (!selectedBalance.value) return false
    return calculatedDays.value > selectedBalance.value.available_days
})

const handleFileChange = (e) => {
    form.attachment = e.target.files?.[0] || null
}

const submit = () => {
    form.post(route('pegawai.pengajuan-cuti.store'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset('reason', 'attachment')
            if (fileInput.value) fileInput.value.value = ''
        },
    })
}

const cancelRequest = async (req) => {
    const ok = await confirmDialog({
        title: 'Batalkan Pengajuan Cuti?',
        message: `Pengajuan ${req.leave_type} (${req.date_range_label}) akan dibatalkan.`,
        confirmText: 'Ya, Batalkan',
        cancelText: 'Kembali',
        variant: 'danger',
    })
    if (!ok) return

    router.put(route('pegawai.pengajuan-cuti.cancel', req.id), {}, { preserveScroll: true })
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
    <Head title="Pengajuan Cuti" />

    <PegawaiLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-800">Pengajuan Cuti</h1>
                <p class="text-slate-500 mt-1">
                    Pantau sisa kuota cuti tahun {{ currentYear }} dan kirim pengajuan cuti secara online.
                </p>
            </div>

            <!-- Kartu Saldo Cuti -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div
                    v-for="bal in balances"
                    :key="bal.leave_type_id"
                    class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-semibold text-slate-700">{{ bal.name }}</span>
                        <span
                            v-if="bal.requires_attachment"
                            class="text-[10px] px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 font-semibold"
                        >
                            Wajib Bukti
                        </span>
                    </div>
                    <div class="mt-2 flex items-baseline gap-1.5">
                        <span class="text-3xl font-bold text-teal-600">{{ bal.remaining_days }}</span>
                        <span class="text-xs text-slate-400">/ {{ bal.allocated_days }} hari</span>
                    </div>
                    <div class="mt-2 text-xs text-slate-500 flex items-center justify-between">
                        <span>Terpakai: {{ bal.used_days }} hr</span>
                        <span v-if="bal.pending_days > 0" class="text-amber-600 font-medium">
                            Pending: {{ bal.pending_days }} hr
                        </span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Formulir Pengajuan Cuti -->
                <div class="lg:col-span-5">
                    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
                        <div class="flex items-center gap-2.5 mb-5">
                            <div class="w-10 h-10 rounded-xl bg-teal-100 text-teal-700 flex items-center justify-center">
                                <CalendarOff class="w-5 h-5" />
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-slate-800">Formulir Pengajuan Cuti</h2>
                                <p class="text-xs text-slate-500">Sistem otomatis menghitung hari &amp; memeriksa sisa kuota</p>
                            </div>
                        </div>

                        <form @submit.prevent="submit" class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Jenis Cuti</label>
                                <select
                                    v-model="form.leave_type_id"
                                    class="w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"
                                    required
                                >
                                    <option v-for="b in balances" :key="b.leave_type_id" :value="b.leave_type_id">
                                        {{ b.name }} (Tersedia {{ b.available_days }} hari)
                                    </option>
                                </select>
                                <p v-if="form.errors.leave_type_id" class="text-xs text-red-600 mt-1">
                                    {{ form.errors.leave_type_id }}
                                </p>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Mulai</label>
                                    <input
                                        v-model="form.start_date"
                                        type="date"
                                        :min="todayStr"
                                        class="w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"
                                        required
                                    />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Selesai</label>
                                    <input
                                        v-model="form.end_date"
                                        type="date"
                                        :min="form.start_date || todayStr"
                                        class="w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"
                                        required
                                    />
                                </div>
                            </div>

                            <p v-if="form.errors.start_date" class="text-xs text-red-600">{{ form.errors.start_date }}</p>
                            <p v-if="form.errors.end_date" class="text-xs text-red-600">{{ form.errors.end_date }}</p>

                            <!-- Info durasi & kuota -->
                            <div
                                class="rounded-xl px-4 py-3 text-xs flex items-center justify-between border"
                                :class="
                                    exceedsQuota
                                        ? 'bg-red-50 border-red-200 text-red-700'
                                        : 'bg-teal-50 border-teal-200 text-teal-800'
                                "
                            >
                                <span>Total Durasi Cuti: <strong>{{ calculatedDays }} hari</strong></span>
                                <span v-if="selectedBalance">
                                    Sisa Tersedia: <strong>{{ selectedBalance.available_days }} hari</strong>
                                </span>
                            </div>

                            <div
                                v-if="exceedsQuota"
                                class="flex items-start gap-2 text-xs text-red-600"
                            >
                                <AlertTriangle class="w-4 h-4 shrink-0 mt-0.5" />
                                <span>Jumlah hari cuti melebihi sisa kuota tersedia Anda.</span>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Alasan Cuti</label>
                                <textarea
                                    v-model="form.reason"
                                    rows="3"
                                    placeholder="Jelaskan keperluan cuti Anda..."
                                    class="w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"
                                    required
                                ></textarea>
                                <p v-if="form.errors.reason" class="text-xs text-red-600 mt-1">{{ form.errors.reason }}</p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">
                                    Lampiran Bukti Pendukung
                                    <span v-if="selectedBalance?.requires_attachment" class="text-red-500 font-semibold">
                                        * (Wajib)
                                    </span>
                                    <span v-else class="text-slate-400 font-normal">(Opsional)</span>
                                </label>
                                <input
                                    ref="fileInput"
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    @change="handleFileChange"
                                    :required="selectedBalance?.requires_attachment"
                                    class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100"
                                />
                                <p class="text-[11px] text-slate-400 mt-1">Format PDF, JPG, PNG • Maksimal 2 MB</p>
                                <p v-if="form.errors.attachment" class="text-xs text-red-600 mt-1">
                                    {{ form.errors.attachment }}
                                </p>
                            </div>

                            <button
                                type="submit"
                                :disabled="form.processing || exceedsQuota || calculatedDays === 0"
                                class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-gradient-to-r from-[#13b8a6] to-[#18c768] text-white font-semibold text-sm shadow-sm hover:opacity-95 transition disabled:opacity-60"
                            >
                                <Send class="w-4 h-4" />
                                {{ form.processing ? 'Mengirim...' : 'Kirim Pengajuan Cuti' }}
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Riwayat Pengajuan Cuti Pegawai -->
                <div class="lg:col-span-7">
                    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100">
                            <h2 class="text-base font-bold text-slate-800">
                                Pengajuan Cuti Saya ({{ requests.length }})
                            </h2>
                        </div>

                        <div v-if="requests.length === 0" class="p-10 text-center text-sm text-slate-400">
                            Belum ada pengajuan cuti yang Anda kirimkan.
                        </div>

                        <div v-else class="divide-y divide-slate-100">
                            <div
                                v-for="req in requests"
                                :key="req.id"
                                class="p-5 hover:bg-slate-50/60 transition"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-2 mb-2">
                                    <div>
                                        <span class="text-sm font-bold text-slate-800">{{ req.leave_type }}</span>
                                        <span class="mx-2 text-slate-300">•</span>
                                        <span class="text-xs font-semibold text-teal-700">{{ req.total_days }} hari</span>
                                    </div>
                                    <span
                                        class="px-2.5 py-1 rounded-full text-xs font-semibold"
                                        :class="statusMeta(req.status).cls"
                                    >
                                        {{ statusMeta(req.status).label }}
                                    </span>
                                </div>

                                <div class="text-xs text-slate-500 mb-1.5">
                                    Tanggal: <strong class="text-slate-700">{{ req.date_range_label }}</strong>
                                    <span class="mx-2">•</span>
                                    Diajukan {{ req.created_at }}
                                </div>

                                <p class="text-xs text-slate-600 mb-2">Alasan: {{ req.reason }}</p>

                                <div class="flex flex-wrap items-center gap-3 mb-2">
                                    <a
                                        v-if="req.has_attachment"
                                        :href="req.attachment_url"
                                        target="_blank"
                                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-teal-700 hover:underline"
                                    >
                                        <Paperclip class="w-3.5 h-3.5" /> Lihat Lampiran Bukti
                                    </a>
                                </div>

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
