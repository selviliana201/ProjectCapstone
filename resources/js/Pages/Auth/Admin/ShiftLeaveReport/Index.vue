<script setup>
import { Head, router } from '@inertiajs/vue3'
import { ref, computed } from 'vue'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { FileSpreadsheet, FileText, Printer, BarChart3, Filter } from 'lucide-vue-next'

const props = defineProps({
    rows: { type: Array, default: () => [] },
    shifts: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
    departments: { type: Array, default: () => [] },
    employees: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
})

const startDate = ref(props.filters.start_date || '')
const endDate = ref(props.filters.end_date || '')
const department = ref(props.filters.department || '')
const employeeId = ref(props.filters.employee_id || '')

const queryParams = computed(() => {
    const params = new URLSearchParams()
    if (startDate.value) params.set('start_date', startDate.value)
    if (endDate.value) params.set('end_date', endDate.value)
    if (department.value) params.set('department', department.value)
    if (employeeId.value) params.set('employee_id', employeeId.value)
    return params.toString()
})

const applyFilters = () => {
    router.get(
        route('admin.shift-leave-reports.index'),
        {
            start_date: startDate.value || undefined,
            end_date: endDate.value || undefined,
            department: department.value || undefined,
            employee_id: employeeId.value || undefined,
        },
        { preserveState: true, replace: true }
    )
}

const exportPdfUrl = computed(
    () => `${route('admin.shift-leave-reports.pdf')}?${queryParams.value}`
)
const exportExcelUrl = computed(
    () => `${route('admin.shift-leave-reports.excel')}?${queryParams.value}`
)

const printPage = () => {
    window.print()
}
</script>

<template>
    <Head title="Laporan Rekap Shift & Cuti" />

    <AdminLayout>
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-800">Laporan Rekap Shift &amp; Cuti</h1>
                <p class="text-slate-500 mt-1">
                    Rekapitulasi jadwal shift, pertukaran shift, dan jumlah cuti pegawai per periode.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 print:hidden">
                <button
                    type="button"
                    @click="printPage"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold transition"
                >
                    <Printer class="w-4 h-4" /> Cetak
                </button>
                <a
                    :href="exportPdfUrl"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-sm font-semibold shadow-sm transition"
                >
                    <FileText class="w-4 h-4" /> Ekspor PDF
                </a>
                <a
                    :href="exportExcelUrl"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm transition"
                >
                    <FileSpreadsheet class="w-4 h-4" /> Ekspor Excel
                </a>
            </div>
        </div>

        <!-- Ringkasan -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
                <p class="text-xs text-slate-500">Total Pegawai</p>
                <p class="text-3xl font-bold text-slate-800 mt-1">{{ summary.total_employees ?? 0 }}</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
                <p class="text-xs text-slate-500">Total Jadwal Shift</p>
                <p class="text-3xl font-bold text-emerald-600 mt-1">{{ summary.total_schedules ?? 0 }}</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
                <p class="text-xs text-slate-500">Pertukaran Shift Disetujui</p>
                <p class="text-3xl font-bold text-indigo-600 mt-1">{{ summary.total_swaps_approved ?? 0 }}</p>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
                <p class="text-xs text-slate-500">Total Hari Cuti Disetujui</p>
                <p class="text-3xl font-bold text-sky-600 mt-1">{{ summary.total_leave_days ?? 0 }}</p>
            </div>
        </div>

        <!-- Filter -->
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm mb-6 print:hidden">
            <div class="flex items-center gap-2 text-sm font-semibold text-slate-700 mb-3">
                <Filter class="w-4 h-4 text-emerald-600" />
                Filter Periode Laporan
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div>
                    <label class="block text-xs text-slate-500 mb-1">Tanggal Mulai</label>
                    <input
                        v-model="startDate"
                        type="date"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    />
                </div>
                <div>
                    <label class="block text-xs text-slate-500 mb-1">Tanggal Selesai</label>
                    <input
                        v-model="endDate"
                        type="date"
                        :min="startDate"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    />
                </div>
                <div>
                    <label class="block text-xs text-slate-500 mb-1">Unit Kerja</label>
                    <select
                        v-model="department"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    >
                        <option value="">Semua Unit Kerja</option>
                        <option v-for="dept in departments" :key="dept" :value="dept">{{ dept }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-slate-500 mb-1">Pegawai</label>
                    <select
                        v-model="employeeId"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    >
                        <option value="">Semua Pegawai</option>
                        <option v-for="emp in employees" :key="emp.id" :value="emp.id">
                            {{ emp.name }} ({{ emp.nip }})
                        </option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button
                        type="button"
                        @click="applyFilters"
                        class="w-full px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-semibold shadow-sm transition"
                    >
                        Tampilkan
                    </button>
                </div>
            </div>
        </div>

        <!-- Tabel Rekap -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-2">
                <BarChart3 class="w-5 h-5 text-emerald-600" />
                <h2 class="text-lg font-semibold text-slate-800">
                    Rekapitulasi Per Pegawai ({{ filters.start_date }} s/d {{ filters.end_date }})
                </h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
                            <th class="px-5 py-3.5 font-semibold">Pegawai</th>
                            <th class="px-5 py-3.5 font-semibold">Unit Kerja</th>
                            <th
                                v-for="s in shifts"
                                :key="s.id"
                                class="px-3 py-3.5 font-semibold text-center"
                            >
                                {{ s.name }}
                            </th>
                            <th class="px-4 py-3.5 font-semibold text-center">Total Jadwal</th>
                            <th class="px-4 py-3.5 font-semibold text-center">Tukar Shift</th>
                            <th class="px-4 py-3.5 font-semibold text-center">Hari Cuti</th>
                            <th class="px-5 py-3.5 font-semibold">Rincian Cuti</th>
                            <th class="px-4 py-3.5 font-semibold text-center">Sisa Saldo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-if="rows.length === 0">
                            <td :colspan="7 + shifts.length" class="px-6 py-10 text-center text-slate-400">
                                Tidak ada data pada periode yang dipilih.
                            </td>
                        </tr>
                        <tr v-for="row in rows" :key="row.employee_id" class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-800">{{ row.name }}</div>
                                <div class="text-xs text-slate-400">{{ row.nip }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ row.department }}</td>
                            <td
                                v-for="s in shifts"
                                :key="s.id"
                                class="px-3 py-3.5 text-center text-slate-700"
                            >
                                {{ row.shift_breakdown[s.name] ?? 0 }}
                            </td>
                            <td class="px-4 py-3.5 text-center font-bold text-slate-800">
                                {{ row.total_schedules }}
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="font-semibold text-indigo-700">{{ row.approved_swaps }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="font-bold text-sky-700">{{ row.leave_days }} hr</span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">
                                <template v-if="Object.keys(row.leave_breakdown || {}).length > 0">
                                    <span
                                        v-for="(days, typeName) in row.leave_breakdown"
                                        :key="typeName"
                                        class="inline-block mr-1.5 mb-1 px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 font-medium"
                                    >
                                        {{ typeName }}: {{ days }} hr
                                    </span>
                                </template>
                                <span v-else class="text-slate-400">-</span>
                            </td>
                            <td class="px-4 py-3.5 text-center text-xs font-semibold text-emerald-700">
                                {{ row.remaining_quota }} / {{ row.allocated_quota }} hr
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>
