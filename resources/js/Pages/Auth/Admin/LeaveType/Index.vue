<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3'
import { ref, watch } from 'vue'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import Modal from '@/Components/Modal.vue'
import { toast } from '@/lib/toast'
import { confirmDialog } from '@/lib/confirm'
import { CalendarOff, Plus, Pencil, Trash2, RefreshCw, Paperclip, Search } from 'lucide-vue-next'

const props = defineProps({
    leaveTypes: { type: Array, default: () => [] },
    employeeBalances: { type: Array, default: () => [] },
    departments: { type: Array, default: () => [] },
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

const activeTab = ref('types') // 'types' | 'balances'

// Filter saldo
const filterYear = ref(props.filters.year || new Date().getFullYear())
const filterDepartment = ref(props.filters.department || '')
const filterSearch = ref(props.filters.search || '')

const applyFilters = () => {
    router.get(
        route('admin.leave-types.index'),
        {
            year: filterYear.value,
            department: filterDepartment.value || undefined,
            search: filterSearch.value || undefined,
        },
        { preserveState: true, replace: true }
    )
}

// Modal Jenis Cuti
const showTypeModal = ref(false)
const editingType = ref(null)
const typeForm = useForm({
    name: '',
    default_quota: 12,
    requires_attachment: false,
    description: '',
})

const openCreateType = () => {
    editingType.value = null
    typeForm.reset()
    typeForm.clearErrors()
    typeForm.default_quota = 12
    typeForm.requires_attachment = false
    showTypeModal.value = true
}

const openEditType = (item) => {
    editingType.value = item
    typeForm.clearErrors()
    typeForm.name = item.name
    typeForm.default_quota = item.default_quota
    typeForm.requires_attachment = item.requires_attachment
    typeForm.description = item.description || ''
    showTypeModal.value = true
}

const submitType = () => {
    if (editingType.value) {
        typeForm.put(route('admin.leave-types.update', editingType.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                showTypeModal.value = false
                editingType.value = null
            },
        })
    } else {
        typeForm.post(route('admin.leave-types.store'), {
            preserveScroll: true,
            onSuccess: () => {
                showTypeModal.value = false
            },
        })
    }
}

const deleteType = async (item) => {
    if (item.in_use) {
        toast.warning(`Jenis cuti ${item.name} sedang digunakan dan tidak dapat dihapus.`)
        return
    }
    const ok = await confirmDialog({
        title: `Hapus Jenis Cuti ${item.name}?`,
        message: 'Data jenis cuti akan dihapus permanen.',
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
        variant: 'danger',
    })
    if (!ok) return

    router.delete(route('admin.leave-types.destroy', item.id), { preserveScroll: true })
}

// Modal Edit Saldo Pegawai
const showBalanceModal = ref(false)
const editingBalanceTarget = ref(null)
const balanceForm = useForm({
    employee_id: '',
    leave_type_id: '',
    year: new Date().getFullYear(),
    allocated_days: 0,
    remaining_days: 0,
})

const openEditBalance = (emp, bal) => {
    editingBalanceTarget.value = { employeeName: emp.name, leaveTypeName: bal.leave_type_name }
    balanceForm.clearErrors()
    balanceForm.employee_id = emp.employee_id
    balanceForm.leave_type_id = bal.leave_type_id
    balanceForm.year = Number(filterYear.value)
    balanceForm.allocated_days = bal.allocated_days
    balanceForm.remaining_days = bal.remaining_days
    showBalanceModal.value = true
}

const submitBalance = () => {
    balanceForm.post(route('admin.leave-balances.upsert'), {
        preserveScroll: true,
        onSuccess: () => {
            showBalanceModal.value = false
        },
    })
}

const initializeYearBalances = async () => {
    const ok = await confirmDialog({
        title: `Inisialisasi Saldo Cuti Tahun ${filterYear.value}?`,
        message: `Membuat saldo awal sesuai kuota default bagi pegawai aktif yang belum memiliki saldo pada tahun ${filterYear.value}. Saldo yang sudah ada tidak akan tertimpa.`,
        confirmText: 'Ya, Inisialisasi',
        cancelText: 'Batal',
        variant: 'success',
    })
    if (!ok) return

    router.post(
        route('admin.leave-balances.initialize'),
        { year: Number(filterYear.value) },
        { preserveScroll: true }
    )
}
</script>

<template>
    <Head title="Jenis & Saldo Cuti" />

    <AdminLayout>
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-800">Jenis &amp; Saldo Cuti</h1>
                <p class="text-slate-500 mt-1">
                    Kelola master jenis cuti, kuota hari, kewajiban lampiran, serta saldo cuti tiap pegawai per tahun.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <button
                    v-if="activeTab === 'types'"
                    type="button"
                    @click="openCreateType"
                    class="inline-flex items-center gap-2 px-5 py-3 bg-emerald-500 hover:bg-emerald-600 text-white font-semibold rounded-xl shadow-sm transition"
                >
                    <Plus class="w-5 h-5" />
                    Tambah Jenis Cuti
                </button>
                <button
                    v-else
                    type="button"
                    @click="initializeYearBalances"
                    class="inline-flex items-center gap-2 px-5 py-3 bg-emerald-500 hover:bg-emerald-600 text-white font-semibold rounded-xl shadow-sm transition"
                >
                    <RefreshCw class="w-4 h-4" />
                    Inisialisasi Saldo {{ filterYear }}
                </button>
            </div>
        </div>

        <!-- Tabs -->
        <div class="inline-flex bg-white p-1.5 rounded-2xl border border-slate-200 shadow-sm mb-6">
            <button
                type="button"
                @click="activeTab = 'types'"
                class="px-5 py-2.5 rounded-xl text-sm font-semibold transition"
                :class="
                    activeTab === 'types'
                        ? 'bg-emerald-500 text-white shadow-sm'
                        : 'text-slate-600 hover:text-slate-800'
                "
            >
                Master Jenis Cuti ({{ leaveTypes.length }})
            </button>
            <button
                type="button"
                @click="activeTab = 'balances'"
                class="px-5 py-2.5 rounded-xl text-sm font-semibold transition"
                :class="
                    activeTab === 'balances'
                        ? 'bg-emerald-500 text-white shadow-sm'
                        : 'text-slate-600 hover:text-slate-800'
                "
            >
                Saldo Cuti Pegawai ({{ filterYear }})
            </button>
        </div>

        <!-- TAB 1: MASTER JENIS CUTI -->
        <div v-if="activeTab === 'types'" class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-2">
                <CalendarOff class="w-5 h-5 text-emerald-600" />
                <h2 class="text-lg font-semibold text-slate-800">Daftar Master Jenis Cuti</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
                            <th class="px-6 py-3.5 font-semibold">Nama Jenis Cuti</th>
                            <th class="px-6 py-3.5 font-semibold">Kuota Default / Tahun</th>
                            <th class="px-6 py-3.5 font-semibold">Kewajiban Lampiran</th>
                            <th class="px-6 py-3.5 font-semibold">Keterangan</th>
                            <th class="px-6 py-3.5 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-if="leaveTypes.length === 0">
                            <td colspan="5" class="px-6 py-10 text-center text-slate-400">
                                Belum ada master jenis cuti.
                            </td>
                        </tr>
                        <tr v-for="item in leaveTypes" :key="item.id" class="hover:bg-slate-50/70">
                            <td class="px-6 py-4 font-semibold text-slate-800">{{ item.name }}</td>
                            <td class="px-6 py-4 font-semibold text-emerald-700">{{ item.default_quota }} hari</td>
                            <td class="px-6 py-4">
                                <span
                                    v-if="item.requires_attachment"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700"
                                >
                                    <Paperclip class="w-3 h-3" /> Wajib Lampiran
                                </span>
                                <span
                                    v-else
                                    class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600"
                                >
                                    Opsional
                                </span>
                            </td>
                            <td class="px-6 py-4 text-slate-500 max-w-md">{{ item.description || '-' }}</td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <button
                                        type="button"
                                        @click="openEditType(item)"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-medium bg-amber-50 text-amber-700 hover:bg-amber-100 transition"
                                    >
                                        <Pencil class="w-3.5 h-3.5" /> Edit
                                    </button>
                                    <button
                                        type="button"
                                        @click="deleteType(item)"
                                        :disabled="item.in_use"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-medium transition"
                                        :class="
                                            item.in_use
                                                ? 'bg-slate-100 text-slate-400 cursor-not-allowed'
                                                : 'bg-red-50 text-red-700 hover:bg-red-100'
                                        "
                                    >
                                        <Trash2 class="w-3.5 h-3.5" /> Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: SALDO CUTI PEGAWAI -->
        <div v-else class="space-y-5">
            <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Tahun</label>
                        <input
                            v-model.number="filterYear"
                            type="number"
                            min="2020"
                            max="2100"
                            @change="applyFilters"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Unit Kerja</label>
                        <select
                            v-model="filterDepartment"
                            @change="applyFilters"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        >
                            <option value="">Semua Unit Kerja</option>
                            <option v-for="dept in departments" :key="dept" :value="dept">{{ dept }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Cari Pegawai</label>
                        <div class="relative">
                            <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" />
                            <input
                                v-model="filterSearch"
                                type="text"
                                placeholder="Nama atau NIP..."
                                @keyup.enter="applyFilters"
                                class="w-full pl-10 rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-slate-800">
                        Saldo Cuti Pegawai Tahun {{ filterYear }}
                    </h2>
                    <span class="text-xs text-slate-400">Klik angka saldo untuk mengubah kuota/sisa pegawai</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
                                <th class="px-6 py-3.5 font-semibold">Pegawai</th>
                                <th class="px-6 py-3.5 font-semibold">Unit Kerja</th>
                                <th
                                    v-for="type in leaveTypes"
                                    :key="type.id"
                                    class="px-4 py-3.5 font-semibold text-center"
                                >
                                    {{ type.name }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-if="employeeBalances.length === 0">
                                <td :colspan="2 + leaveTypes.length" class="px-6 py-10 text-center text-slate-400">
                                    Tidak ada pegawai aktif yang sesuai filter.
                                </td>
                            </tr>
                            <tr v-for="emp in employeeBalances" :key="emp.employee_id" class="hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-slate-800">{{ emp.name }}</div>
                                    <div class="text-xs text-slate-400">{{ emp.nip }}</div>
                                </td>
                                <td class="px-6 py-4 text-slate-600">{{ emp.department }}</td>
                                <td
                                    v-for="bal in emp.balances"
                                    :key="bal.leave_type_id"
                                    class="px-4 py-4 text-center"
                                >
                                    <button
                                        type="button"
                                        @click="openEditBalance(emp, bal)"
                                        class="inline-flex flex-col items-center px-3 py-1.5 rounded-xl border transition"
                                        :class="
                                            bal.initialized
                                                ? 'border-emerald-200 bg-emerald-50/60 hover:bg-emerald-100 text-emerald-800'
                                                : 'border-dashed border-slate-300 bg-slate-50 hover:bg-slate-100 text-slate-500'
                                        "
                                    >
                                        <span class="font-bold text-sm">
                                            {{ bal.initialized ? `${bal.remaining_days} / ${bal.allocated_days}` : 'Belum diatur' }}
                                        </span>
                                        <span v-if="bal.initialized" class="text-[10px] text-slate-500">
                                            Terpakai {{ bal.used_days }} hr
                                        </span>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal Tambah/Edit Jenis Cuti -->
        <Modal :show="showTypeModal" max-width="md" @close="showTypeModal = false">
            <form @submit.prevent="submitType" class="p-6">
                <h3 class="text-lg font-bold text-slate-800 mb-1">
                    {{ editingType ? 'Edit Jenis Cuti' : 'Tambah Jenis Cuti' }}
                </h3>
                <p class="text-sm text-slate-500 mb-5">
                    Atur nama cuti, kuota hari tahunan, dan ketentuan lampiran bukti.
                </p>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Jenis Cuti</label>
                        <input
                            v-model="typeForm.name"
                            type="text"
                            placeholder="Contoh: Cuti Tahunan, Cuti Sakit"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                            required
                        />
                        <p v-if="typeForm.errors.name" class="text-xs text-red-600 mt-1">{{ typeForm.errors.name }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Kuota Default (Hari / Tahun)</label>
                        <input
                            v-model.number="typeForm.default_quota"
                            type="number"
                            min="1"
                            max="365"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                            required
                        />
                        <p v-if="typeForm.errors.default_quota" class="text-xs text-red-600 mt-1">
                            {{ typeForm.errors.default_quota }}
                        </p>
                    </div>

                    <label class="flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 cursor-pointer">
                        <input
                            v-model="typeForm.requires_attachment"
                            type="checkbox"
                            class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                        />
                        <div>
                            <div class="text-sm font-semibold text-slate-800">Wajib Lampiran Bukti</div>
                            <div class="text-xs text-slate-500">
                                Aktifkan untuk cuti sakit/melahirkan yang mewajibkan surat keterangan dokter.
                            </div>
                        </div>
                    </label>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Keterangan (Opsional)</label>
                        <input
                            v-model="typeForm.description"
                            type="text"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        />
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <button
                        type="button"
                        @click="showTypeModal = false"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-sm font-medium"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="typeForm.processing"
                        class="px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-semibold shadow-sm disabled:opacity-60"
                    >
                        {{ typeForm.processing ? 'Menyimpan...' : 'Simpan' }}
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Modal Edit Saldo Cuti Pegawai -->
        <Modal :show="showBalanceModal" max-width="md" @close="showBalanceModal = false">
            <form @submit.prevent="submitBalance" class="p-6">
                <h3 class="text-lg font-bold text-slate-800 mb-1">Atur Saldo Cuti Pegawai</h3>
                <p v-if="editingBalanceTarget" class="text-sm text-slate-500 mb-5">
                    {{ editingBalanceTarget.employeeName }} — {{ editingBalanceTarget.leaveTypeName }} ({{ balanceForm.year }})
                </p>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Kuota Alokasi (Hari)</label>
                        <input
                            v-model.number="balanceForm.allocated_days"
                            type="number"
                            min="0"
                            max="365"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                            required
                        />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Sisa Hari Tersedia</label>
                        <input
                            v-model.number="balanceForm.remaining_days"
                            type="number"
                            min="0"
                            :max="balanceForm.allocated_days"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                            required
                        />
                    </div>
                </div>
                <p v-if="balanceForm.errors.remaining_days" class="text-xs text-red-600 mt-2">
                    {{ balanceForm.errors.remaining_days }}
                </p>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <button
                        type="button"
                        @click="showBalanceModal = false"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-sm font-medium"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="balanceForm.processing"
                        class="px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-semibold shadow-sm disabled:opacity-60"
                    >
                        {{ balanceForm.processing ? 'Menyimpan...' : 'Simpan Saldo' }}
                    </button>
                </div>
            </form>
        </Modal>
    </AdminLayout>
</template>
