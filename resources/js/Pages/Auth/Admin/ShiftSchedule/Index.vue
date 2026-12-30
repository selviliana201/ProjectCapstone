<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3'
import { ref, computed, watch } from 'vue'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import Modal from '@/Components/Modal.vue'
import { toast } from '@/lib/toast'
import { confirmDialog } from '@/lib/confirm'
import { CalendarDays, Plus, Pencil, Trash2, Filter, CalendarOff } from 'lucide-vue-next'

const props = defineProps({
    schedules: { type: Array, default: () => [] },
    employees: { type: Array, default: () => [] },
    departments: { type: Array, default: () => [] },
    shifts: { type: Array, default: () => [] },
    approvedLeaves: { type: Array, default: () => [] },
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

// Filter state
const filterMonth = ref(props.filters.month || new Date().toISOString().slice(0, 7))
const filterDepartment = ref(props.filters.department || '')
const filterEmployee = ref(props.filters.employee_id || '')
const filterShift = ref(props.filters.shift_id || '')

const applyFilters = () => {
    router.get(
        route('admin.shift-schedules.index'),
        {
            month: filterMonth.value,
            department: filterDepartment.value || undefined,
            employee_id: filterEmployee.value || undefined,
            shift_id: filterShift.value || undefined,
        },
        { preserveState: true, replace: true }
    )
}

// Modal Penetapan Jadwal Baru
const showAssignModal = ref(false)
const employeeSearch = ref('')
const assignDepartmentFilter = ref('')

const assignForm = useForm({
    employee_ids: [],
    shift_id: props.shifts[0]?.id || '',
    start_date: new Date().toISOString().slice(0, 10),
    end_date: new Date().toISOString().slice(0, 10),
    notes: '',
})

const filteredModalEmployees = computed(() => {
    const kw = employeeSearch.value.trim().toLowerCase()
    return props.employees.filter((emp) => {
        const matchDept = !assignDepartmentFilter.value || emp.department === assignDepartmentFilter.value
        const matchSearch =
            !kw ||
            emp.name.toLowerCase().includes(kw) ||
            emp.nip.toLowerCase().includes(kw)
        return matchDept && matchSearch
    })
})

const toggleSelectAllVisible = () => {
    const visibleIds = filteredModalEmployees.value.map((e) => e.id)
    const allSelected = visibleIds.length > 0 && visibleIds.every((id) => assignForm.employee_ids.includes(id))
    if (allSelected) {
        assignForm.employee_ids = assignForm.employee_ids.filter((id) => !visibleIds.includes(id))
    } else {
        assignForm.employee_ids = [...new Set([...assignForm.employee_ids, ...visibleIds])]
    }
}

const openAssignModal = () => {
    assignForm.clearErrors()
    if (!assignForm.shift_id && props.shifts.length > 0) {
        assignForm.shift_id = props.shifts[0].id
    }
    showAssignModal.value = true
}

const submitAssign = () => {
    assignForm.post(route('admin.shift-schedules.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showAssignModal.value = false
            assignForm.employee_ids = []
            assignForm.notes = ''
        },
    })
}

// Modal Edit Jadwal
const showEditModal = ref(false)
const editingSchedule = ref(null)
const editForm = useForm({
    shift_id: '',
    notes: '',
})

const openEditModal = (schedule) => {
    editingSchedule.value = schedule
    editForm.clearErrors()
    editForm.shift_id = schedule.shift_id
    editForm.notes = schedule.notes || ''
    showEditModal.value = true
}

const submitEdit = () => {
    if (!editingSchedule.value) return
    editForm.put(route('admin.shift-schedules.update', editingSchedule.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showEditModal.value = false
            editingSchedule.value = null
        },
    })
}

const handleDelete = async (schedule) => {
    const ok = await confirmDialog({
        title: 'Hapus Jadwal Shift?',
        message: `Hapus jadwal Shift ${schedule.shift_name} untuk ${schedule.employee_name} pada tanggal ${schedule.schedule_date_label}?`,
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
        variant: 'danger',
    })
    if (!ok) return

    router.delete(route('admin.shift-schedules.destroy', schedule.id), {
        preserveScroll: true,
    })
}

const shiftBadgeClass = (name) => {
    const lower = (name || '').toLowerCase()
    if (lower.includes('pagi')) return 'bg-emerald-100 text-emerald-700'
    if (lower.includes('siang') || lower.includes('sore')) return 'bg-amber-100 text-amber-700'
    if (lower.includes('malam')) return 'bg-indigo-100 text-indigo-700'
    return 'bg-sky-100 text-sky-700'
}
</script>

<template>
    <Head title="Jadwal Shift Pegawai" />

    <AdminLayout>
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-800">Jadwal Shift Pegawai</h1>
                <p class="text-slate-500 mt-1">
                    Tetapkan jadwal shift per tanggal atau per periode dengan pemeriksaan bentrok jadwal &amp; cuti otomatis.
                </p>
            </div>

            <button
                type="button"
                @click="openAssignModal"
                class="inline-flex items-center justify-center gap-2 px-5 py-3 bg-emerald-500 hover:bg-emerald-600 text-white font-semibold rounded-xl shadow-sm transition"
            >
                <Plus class="w-5 h-5" />
                Tetapkan Jadwal Shift
            </button>
        </div>

        <!-- Filter -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 mb-6">
            <div class="flex items-center gap-2 text-sm font-semibold text-slate-700 mb-3">
                <Filter class="w-4 h-4 text-emerald-600" />
                Filter Jadwal
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Bulan</label>
                    <input
                        v-model="filterMonth"
                        type="month"
                        @change="applyFilters"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    />
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Unit Kerja / Departemen</label>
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
                    <label class="block text-xs font-medium text-slate-500 mb-1">Pegawai</label>
                    <select
                        v-model="filterEmployee"
                        @change="applyFilters"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    >
                        <option value="">Semua Pegawai</option>
                        <option v-for="emp in employees" :key="emp.id" :value="emp.id">
                            {{ emp.name }} ({{ emp.nip }})
                        </option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-500 mb-1">Shift</label>
                    <select
                        v-model="filterShift"
                        @change="applyFilters"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    >
                        <option value="">Semua Shift</option>
                        <option v-for="s in shifts" :key="s.id" :value="s.id">
                            {{ s.name }} ({{ s.start_time }} - {{ s.end_time }})
                        </option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Info Cuti Disetujui Bulan Ini -->
        <div
            v-if="approvedLeaves.length > 0"
            class="bg-sky-50 border border-sky-200 rounded-2xl p-4 mb-6"
        >
            <div class="flex items-center gap-2 text-sky-800 font-semibold text-sm mb-2">
                <CalendarOff class="w-4 h-4" />
                Pegawai Cuti Disetujui pada Bulan Ini ({{ approvedLeaves.length }})
            </div>
            <div class="flex flex-wrap gap-2">
                <span
                    v-for="leave in approvedLeaves"
                    :key="leave.id"
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white border border-sky-200 text-xs text-sky-800"
                >
                    <strong>{{ leave.employee_name }}</strong>
                    <span>({{ leave.leave_type }}: {{ leave.start_date }} s/d {{ leave.end_date }})</span>
                </span>
            </div>
        </div>

        <!-- Tabel Jadwal -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <CalendarDays class="w-5 h-5 text-emerald-600" />
                    <h2 class="text-lg font-semibold text-slate-800">
                        Daftar Jadwal Shift ({{ schedules.length }})
                    </h2>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
                            <th class="px-6 py-3.5 font-semibold">Tanggal</th>
                            <th class="px-6 py-3.5 font-semibold">Pegawai</th>
                            <th class="px-6 py-3.5 font-semibold">Unit Kerja</th>
                            <th class="px-6 py-3.5 font-semibold">Shift &amp; Jam Kerja</th>
                            <th class="px-6 py-3.5 font-semibold">Catatan</th>
                            <th class="px-6 py-3.5 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        <tr v-if="schedules.length === 0">
                            <td colspan="6" class="px-6 py-10 text-center text-slate-400">
                                Belum ada jadwal shift yang ditetapkan pada filter periode ini.
                            </td>
                        </tr>
                        <tr
                            v-for="item in schedules"
                            :key="item.id"
                            class="hover:bg-slate-50/70 transition"
                        >
                            <td class="px-6 py-4 font-medium text-slate-800 whitespace-nowrap">
                                {{ item.schedule_date_label }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-slate-800">{{ item.employee_name }}</div>
                                <div class="text-xs text-slate-400">{{ item.employee_nip }}</div>
                            </td>
                            <td class="px-6 py-4 text-slate-600">{{ item.department }}</td>
                            <td class="px-6 py-4">
                                <span
                                    class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold mr-2"
                                    :class="shiftBadgeClass(item.shift_name)"
                                >
                                    {{ item.shift_name }}
                                </span>
                                <span class="text-xs font-mono text-slate-500">
                                    {{ item.start_time }} - {{ item.end_time }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-slate-500 max-w-xs truncate">
                                {{ item.notes || '-' }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <button
                                        type="button"
                                        @click="openEditModal(item)"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-medium bg-amber-50 text-amber-700 hover:bg-amber-100 transition"
                                    >
                                        <Pencil class="w-3.5 h-3.5" /> Ubah
                                    </button>
                                    <button
                                        type="button"
                                        @click="handleDelete(item)"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-medium bg-red-50 text-red-700 hover:bg-red-100 transition"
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

        <!-- Modal Tetapkan Jadwal Shift -->
        <Modal :show="showAssignModal" max-width="2xl" @close="showAssignModal = false">
            <form @submit.prevent="submitAssign" class="p-6">
                <h3 class="text-lg font-bold text-slate-800 mb-1">Tetapkan Jadwal Shift</h3>
                <p class="text-sm text-slate-500 mb-5">
                    Pilih satu atau beberapa pegawai, shift, serta tanggal/rentang periode. Sistem otomatis menolak bila terjadi bentrok jadwal atau cuti.
                </p>

                <div class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Shift</label>
                            <select
                                v-model="assignForm.shift_id"
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                                required
                            >
                                <option v-for="s in shifts" :key="s.id" :value="s.id">
                                    {{ s.name }} ({{ s.start_time }} - {{ s.end_time }})
                                </option>
                            </select>
                            <p v-if="assignForm.errors.shift_id" class="text-xs text-red-600 mt-1">
                                {{ assignForm.errors.shift_id }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Mulai</label>
                            <input
                                v-model="assignForm.start_date"
                                type="date"
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                                required
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Selesai</label>
                            <input
                                v-model="assignForm.end_date"
                                type="date"
                                :min="assignForm.start_date"
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                                required
                            />
                        </div>
                    </div>

                    <p v-if="assignForm.errors.start_date" class="text-xs text-red-600 bg-red-50 border border-red-200 rounded-xl px-3 py-2">
                        {{ assignForm.errors.start_date }}
                    </p>
                    <p v-if="assignForm.errors.end_date" class="text-xs text-red-600">
                        {{ assignForm.errors.end_date }}
                    </p>

                    <!-- Pilih Pegawai -->
                    <div>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-2">
                            <label class="text-sm font-medium text-slate-700">
                                Pilih Pegawai ({{ assignForm.employee_ids.length }} dipilih)
                            </label>
                            <button
                                type="button"
                                @click="toggleSelectAllVisible"
                                class="text-xs font-semibold text-emerald-600 hover:text-emerald-700"
                            >
                                Pilih / Batal Semua yang Tampil
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mb-2">
                            <input
                                v-model="employeeSearch"
                                type="text"
                                placeholder="Cari nama atau NIP pegawai..."
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                            />
                            <select
                                v-model="assignDepartmentFilter"
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                            >
                                <option value="">Semua Unit Kerja</option>
                                <option v-for="dept in departments" :key="dept" :value="dept">{{ dept }}</option>
                            </select>
                        </div>

                        <div class="max-h-48 overflow-y-auto border border-slate-200 rounded-xl divide-y divide-slate-100">
                            <label
                                v-for="emp in filteredModalEmployees"
                                :key="emp.id"
                                class="flex items-center gap-3 px-3.5 py-2.5 hover:bg-slate-50 cursor-pointer text-sm"
                            >
                                <input
                                    v-model="assignForm.employee_ids"
                                    :value="emp.id"
                                    type="checkbox"
                                    class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                />
                                <div class="min-w-0 flex-1">
                                    <div class="font-medium text-slate-800 truncate">{{ emp.name }}</div>
                                    <div class="text-xs text-slate-400">{{ emp.nip }} • {{ emp.department }}</div>
                                </div>
                            </label>
                            <div
                                v-if="filteredModalEmployees.length === 0"
                                class="px-4 py-6 text-center text-xs text-slate-400"
                            >
                                Tidak ada pegawai sesuai pencarian.
                            </div>
                        </div>
                        <p v-if="assignForm.errors.employee_ids" class="text-xs text-red-600 mt-1">
                            {{ assignForm.errors.employee_ids }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Catatan (Opsional)</label>
                        <input
                            v-model="assignForm.notes"
                            type="text"
                            placeholder="Contoh: Jadwal jaga minggu pertama"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        />
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <button
                        type="button"
                        @click="showAssignModal = false"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-sm font-medium transition"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="assignForm.processing"
                        class="px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-semibold shadow-sm transition disabled:opacity-60"
                    >
                        {{ assignForm.processing ? 'Menyimpan...' : 'Simpan Jadwal' }}
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Modal Edit Jadwal -->
        <Modal :show="showEditModal" max-width="md" @close="showEditModal = false">
            <form @submit.prevent="submitEdit" class="p-6">
                <h3 class="text-lg font-bold text-slate-800 mb-1">Ubah Jadwal Shift</h3>
                <p v-if="editingSchedule" class="text-sm text-slate-500 mb-5">
                    {{ editingSchedule.employee_name }} — {{ editingSchedule.schedule_date_label }}
                </p>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Pilih Shift Baru</label>
                        <select
                            v-model="editForm.shift_id"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                            required
                        >
                            <option v-for="s in shifts" :key="s.id" :value="s.id">
                                {{ s.name }} ({{ s.start_time }} - {{ s.end_time }})
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Catatan</label>
                        <input
                            v-model="editForm.notes"
                            type="text"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        />
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <button
                        type="button"
                        @click="showEditModal = false"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-sm font-medium transition"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="editForm.processing"
                        class="px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-semibold shadow-sm transition disabled:opacity-60"
                    >
                        {{ editForm.processing ? 'Menyimpan...' : 'Perbarui' }}
                    </button>
                </div>
            </form>
        </Modal>
    </AdminLayout>
</template>
