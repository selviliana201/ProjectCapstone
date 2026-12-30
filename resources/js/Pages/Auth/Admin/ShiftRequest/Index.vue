<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3'
import { ref, watch } from 'vue'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import Modal from '@/Components/Modal.vue'
import { toast } from '@/lib/toast'
import { ArrowLeftRight, CheckCircle2, XCircle, Clock, Search } from 'lucide-vue-next'

const props = defineProps({
    requests: { type: Array, default: () => [] },
    departments: { type: Array, default: () => [] },
    counts: { type: Object, default: () => ({ pending: 0, approved: 0, rejected: 0, cancelled: 0 }) },
    filters: { type: Object, default: () => ({}) },
})

const page = usePage()

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) toast.success(flash.success)
        if (flash?.error) toast.error(flash.error)
    },
    { deep: true }
)

const statusFilter = ref(props.filters.status || '')
const departmentFilter = ref(props.filters.department || '')
const searchFilter = ref(props.filters.search || '')

const applyFilters = () => {
    router.get(
        route('admin.shift-requests.index'),
        {
            status: statusFilter.value || undefined,
            department: departmentFilter.value || undefined,
            search: searchFilter.value || undefined,
        },
        { preserveState: true, replace: true }
    )
}

// Modal Approve / Reject
const decisionModal = ref(false)
const decisionAction = ref('approve') // 'approve' | 'reject'
const selectedRequest = ref(null)

const decisionForm = useForm({
    admin_note: '',
})

const openDecision = (req, action) => {
    selectedRequest.value = req
    decisionAction.value = action
    decisionForm.reset()
    decisionForm.clearErrors()
    decisionModal.value = true
}

const submitDecision = () => {
    if (!selectedRequest.value) return
    const routeName =
        decisionAction.value === 'approve'
            ? 'admin.shift-requests.approve'
            : 'admin.shift-requests.reject'

    decisionForm.put(route(routeName, selectedRequest.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            decisionModal.value = false
            selectedRequest.value = null
        },
    })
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
    <Head title="Persetujuan Pertukaran Shift" />

    <AdminLayout>
        <div class="mb-8">
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-800">Persetujuan Pertukaran Shift</h1>
            <p class="text-slate-500 mt-1">
                Periksa dan putuskan pengajuan perubahan shift pegawai. Persetujuan otomatis memperbarui jadwal shift terkait.
            </p>
        </div>

        <!-- Ringkasan -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
                <p class="text-xs text-slate-500">Menunggu Keputusan</p>
                <p class="text-3xl font-bold text-amber-600 mt-1">{{ counts.pending }}</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
                <p class="text-xs text-slate-500">Disetujui</p>
                <p class="text-3xl font-bold text-emerald-600 mt-1">{{ counts.approved }}</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
                <p class="text-xs text-slate-500">Ditolak</p>
                <p class="text-3xl font-bold text-red-600 mt-1">{{ counts.rejected }}</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
                <p class="text-xs text-slate-500">Dibatalkan Pegawai</p>
                <p class="text-3xl font-bold text-slate-500 mt-1">{{ counts.cancelled }}</p>
            </div>
        </div>

        <!-- Filter -->
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm mb-6">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="relative">
                    <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" />
                    <input
                        v-model="searchFilter"
                        type="text"
                        placeholder="Cari nama atau NIP pegawai..."
                        @keyup.enter="applyFilters"
                        class="w-full pl-10 rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    />
                </div>
                <select
                    v-model="departmentFilter"
                    @change="applyFilters"
                    class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                >
                    <option value="">Semua Unit Kerja</option>
                    <option v-for="dept in departments" :key="dept" :value="dept">{{ dept }}</option>
                </select>
                <select
                    v-model="statusFilter"
                    @change="applyFilters"
                    class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                >
                    <option value="">Semua Status</option>
                    <option value="pending">Menunggu</option>
                    <option value="approved">Disetujui</option>
                    <option value="rejected">Ditolak</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>
            </div>
        </div>

        <!-- Tabel Pengajuan -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-2">
                <ArrowLeftRight class="w-5 h-5 text-emerald-600" />
                <h2 class="text-lg font-semibold text-slate-800">Daftar Pengajuan ({{ requests.length }})</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
                            <th class="px-6 py-3.5 font-semibold">Pegawai</th>
                            <th class="px-6 py-3.5 font-semibold">Tanggal Shift</th>
                            <th class="px-6 py-3.5 font-semibold">Perubahan Shift</th>
                            <th class="px-6 py-3.5 font-semibold">Alasan</th>
                            <th class="px-6 py-3.5 font-semibold">Status</th>
                            <th class="px-6 py-3.5 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-if="requests.length === 0">
                            <td colspan="6" class="px-6 py-10 text-center text-slate-400">
                                Tidak ada data pengajuan pertukaran shift.
                            </td>
                        </tr>
                        <tr v-for="req in requests" :key="req.id" class="hover:bg-slate-50/70 transition">
                            <td class="px-6 py-4">
                                <div class="font-semibold text-slate-800">{{ req.employee_name }}</div>
                                <div class="text-xs text-slate-400">{{ req.employee_nip }} • {{ req.department }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="font-medium text-slate-800">{{ req.request_date_label }}</div>
                                <div class="text-xs text-slate-400 flex items-center gap-1 mt-0.5">
                                    <Clock class="w-3 h-3" /> {{ req.created_at }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-medium text-slate-700">
                                    {{ req.from_shift_name }}
                                    <span class="text-emerald-600 font-bold mx-1">→</span>
                                    {{ req.to_shift_name }}
                                </div>
                                <div class="text-xs text-slate-400 font-mono">
                                    {{ req.from_shift_time }} → {{ req.to_shift_time }}
                                </div>
                            </td>
                            <td class="px-6 py-4 max-w-xs">
                                <p class="text-slate-600 line-clamp-2">{{ req.reason }}</p>
                                <p v-if="req.admin_note" class="text-xs text-slate-400 mt-1">
                                    Catatan: {{ req.admin_note }}
                                </p>
                            </td>
                            <td class="px-6 py-4">
                                <span
                                    class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold"
                                    :class="statusMeta(req.status).cls"
                                >
                                    {{ statusMeta(req.status).label }}
                                </span>
                                <div v-if="req.decided_at" class="text-[11px] text-slate-400 mt-1">
                                    {{ req.decided_at }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div v-if="req.status === 'pending'" class="flex items-center justify-end gap-2">
                                    <button
                                        type="button"
                                        @click="openDecision(req, 'approve')"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-500 hover:bg-emerald-600 text-white transition"
                                    >
                                        <CheckCircle2 class="w-3.5 h-3.5" /> Setujui
                                    </button>
                                    <button
                                        type="button"
                                        @click="openDecision(req, 'reject')"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-50 text-red-700 hover:bg-red-100 transition"
                                    >
                                        <XCircle class="w-3.5 h-3.5" /> Tolak
                                    </button>
                                </div>
                                <div v-else class="text-right text-xs text-slate-400">
                                    {{ req.decided_by || '-' }}
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Keputusan -->
        <Modal :show="decisionModal" max-width="md" @close="decisionModal = false">
            <form @submit.prevent="submitDecision" class="p-6">
                <h3 class="text-lg font-bold text-slate-800 mb-1">
                    {{ decisionAction === 'approve' ? 'Setujui Pertukaran Shift?' : 'Tolak Pertukaran Shift?' }}
                </h3>
                <p v-if="selectedRequest" class="text-sm text-slate-500 mb-4">
                    {{ selectedRequest.employee_name }} — {{ selectedRequest.request_date_label }}
                    ({{ selectedRequest.from_shift_name }} → {{ selectedRequest.to_shift_name }})
                </p>

                <div
                    v-if="decisionAction === 'approve'"
                    class="rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-2.5 text-xs text-emerald-800 mb-4"
                >
                    Jadwal shift pegawai pada tanggal tersebut akan otomatis diganti menjadi
                    <strong>Shift {{ selectedRequest?.to_shift_name }}</strong>.
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">
                        Catatan Administrator
                        <span v-if="decisionAction === 'reject'" class="text-red-500">*</span>
                        <span v-else class="text-slate-400 font-normal">(opsional)</span>
                    </label>
                    <textarea
                        v-model="decisionForm.admin_note"
                        rows="3"
                        :required="decisionAction === 'reject'"
                        :placeholder="
                            decisionAction === 'reject'
                                ? 'Tuliskan alasan penolakan...'
                                : 'Tambahkan catatan bila diperlukan...'
                        "
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    ></textarea>
                    <p v-if="decisionForm.errors.admin_note" class="text-xs text-red-600 mt-1">
                        {{ decisionForm.errors.admin_note }}
                    </p>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <button
                        type="button"
                        @click="decisionModal = false"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-sm font-medium transition"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="decisionForm.processing"
                        class="px-5 py-2.5 rounded-xl text-white text-sm font-semibold shadow-sm transition disabled:opacity-60"
                        :class="
                            decisionAction === 'approve'
                                ? 'bg-emerald-500 hover:bg-emerald-600'
                                : 'bg-red-600 hover:bg-red-700'
                        "
                    >
                        {{
                            decisionForm.processing
                                ? 'Memproses...'
                                : decisionAction === 'approve'
                                  ? 'Ya, Setujui'
                                  : 'Ya, Tolak'
                        }}
                    </button>
                </div>
            </form>
        </Modal>
    </AdminLayout>
</template>
