<script setup>
import { Head, router } from '@inertiajs/vue3'
import { ref } from 'vue'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { History, ShieldCheck, ArrowLeftRight, CalendarOff, Paperclip, Search } from 'lucide-vue-next'

const props = defineProps({
    items: { type: Array, default: () => [] },
    auditLogs: { type: Array, default: () => [] },
    departments: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
})

const activeTab = ref('history') // 'history' | 'audit'

const typeFilter = ref(props.filters.type || '')
const statusFilter = ref(props.filters.status || '')
const departmentFilter = ref(props.filters.department || '')
const searchFilter = ref(props.filters.search || '')
const startDate = ref(props.filters.start_date || '')
const endDate = ref(props.filters.end_date || '')

const applyFilters = () => {
    router.get(
        route('admin.request-history.index'),
        {
            type: typeFilter.value || undefined,
            status: statusFilter.value || undefined,
            department: departmentFilter.value || undefined,
            search: searchFilter.value || undefined,
            start_date: startDate.value || undefined,
            end_date: endDate.value || undefined,
        },
        { preserveState: true, replace: true }
    )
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
    <Head title="Riwayat Pengajuan & Audit Log" />

    <AdminLayout>
        <div class="mb-6">
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-800">Riwayat Pengajuan &amp; Audit Log</h1>
            <p class="text-slate-500 mt-1">
                Pantau seluruh riwayat pengajuan shift &amp; cuti pegawai serta jejak audit keputusan sistem.
            </p>
        </div>

        <!-- Tabs -->
        <div class="inline-flex bg-white p-1.5 rounded-2xl border border-slate-200 shadow-sm mb-6">
            <button
                type="button"
                @click="activeTab = 'history'"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold transition"
                :class="activeTab === 'history' ? 'bg-emerald-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-800'"
            >
                <History class="w-4 h-4" />
                Riwayat Pengajuan ({{ items.length }})
            </button>
            <button
                type="button"
                @click="activeTab = 'audit'"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold transition"
                :class="activeTab === 'audit' ? 'bg-emerald-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-800'"
            >
                <ShieldCheck class="w-4 h-4" />
                Audit Log ({{ auditLogs.length }})
            </button>
        </div>

        <!-- TAB 1: RIWAYAT PENGAJUAN -->
        <div v-if="activeTab === 'history'" class="space-y-5">
            <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                    <div class="relative lg:col-span-2">
                        <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" />
                        <input
                            v-model="searchFilter"
                            type="text"
                            placeholder="Cari nama / NIP pegawai..."
                            @keyup.enter="applyFilters"
                            class="w-full pl-10 rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        />
                    </div>
                    <select
                        v-model="departmentFilter"
                        @change="applyFilters"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    >
                        <option value="">Semua Unit</option>
                        <option v-for="dept in departments" :key="dept" :value="dept">{{ dept }}</option>
                    </select>
                    <select
                        v-model="typeFilter"
                        @change="applyFilters"
                        class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                    >
                        <option value="">Semua Jenis</option>
                        <option value="shift">Pertukaran Shift</option>
                        <option value="cuti">Pengajuan Cuti</option>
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
                    <button
                        type="button"
                        @click="applyFilters"
                        class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-semibold"
                    >
                        Terapkan
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                    <div>
                        <label class="block text-xs text-slate-500 mb-1">Dari Tanggal</label>
                        <input
                            v-model="startDate"
                            type="date"
                            @change="applyFilters"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        />
                    </div>
                    <div>
                        <label class="block text-xs text-slate-500 mb-1">Sampai Tanggal</label>
                        <input
                            v-model="endDate"
                            type="date"
                            @change="applyFilters"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                        />
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
                                <th class="px-6 py-3.5 font-semibold">Pegawai</th>
                                <th class="px-6 py-3.5 font-semibold">Jenis &amp; Detail</th>
                                <th class="px-6 py-3.5 font-semibold">Tanggal</th>
                                <th class="px-6 py-3.5 font-semibold">Alasan &amp; Catatan</th>
                                <th class="px-6 py-3.5 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-if="items.length === 0">
                                <td colspan="5" class="px-6 py-10 text-center text-slate-400">
                                    Tidak ada data pengajuan yang sesuai filter.
                                </td>
                            </tr>
                            <tr v-for="item in items" :key="item.uid" class="hover:bg-slate-50/70">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-slate-800">{{ item.employee_name }}</div>
                                    <div class="text-xs text-slate-400">{{ item.employee_nip }} • {{ item.department }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-semibold mb-1"
                                        :class="item.type === 'shift' ? 'bg-indigo-50 text-indigo-700' : 'bg-sky-50 text-sky-700'"
                                    >
                                        <ArrowLeftRight v-if="item.type === 'shift'" class="w-3 h-3" />
                                        <CalendarOff v-else class="w-3 h-3" />
                                        {{ item.type_label }}
                                    </span>
                                    <div class="font-medium text-slate-800">{{ item.title }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="font-medium text-slate-700">{{ item.date_label }}</div>
                                    <div class="text-xs text-slate-400">{{ item.created_at_label }}</div>
                                </td>
                                <td class="px-6 py-4 max-w-xs">
                                    <p class="text-slate-600 text-xs">{{ item.reason }}</p>
                                    <a
                                        v-if="item.attachment_url"
                                        :href="item.attachment_url"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline mt-1"
                                    >
                                        <Paperclip class="w-3 h-3" /> Lampiran
                                    </a>
                                    <p v-if="item.admin_note" class="text-xs text-slate-400 mt-1">
                                        Admin: {{ item.admin_note }}
                                    </p>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold"
                                        :class="statusMeta(item.status).cls"
                                    >
                                        {{ statusMeta(item.status).label }}
                                    </span>
                                    <div v-if="item.decided_by" class="text-[11px] text-slate-400 mt-1">
                                        {{ item.decided_by }}
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 2: AUDIT LOG -->
        <div v-else class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-lg font-semibold text-slate-800">Audit Log Modul Shift &amp; Cuti (100 Terbaru)</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
                            <th class="px-6 py-3.5 font-semibold">Waktu</th>
                            <th class="px-6 py-3.5 font-semibold">Pelaku</th>
                            <th class="px-6 py-3.5 font-semibold">Aksi &amp; Objek</th>
                            <th class="px-6 py-3.5 font-semibold">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-if="auditLogs.length === 0">
                            <td colspan="4" class="px-6 py-10 text-center text-slate-400">
                                Belum ada catatan audit log.
                            </td>
                        </tr>
                        <tr v-for="log in auditLogs" :key="log.id" class="hover:bg-slate-50/70">
                            <td class="px-6 py-3.5 font-mono text-xs text-slate-500 whitespace-nowrap">
                                {{ log.created_at }}
                            </td>
                            <td class="px-6 py-3.5">
                                <div class="font-semibold text-slate-800">{{ log.actor_name }}</div>
                                <div class="text-xs text-slate-400 capitalize">{{ log.actor_role }}</div>
                            </td>
                            <td class="px-6 py-3.5">
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono text-xs">
                                    {{ log.action }}
                                </span>
                                <div class="text-[11px] text-slate-400 mt-0.5">{{ log.target_type }}</div>
                            </td>
                            <td class="px-6 py-3.5 text-slate-600 text-xs">{{ log.description }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>
