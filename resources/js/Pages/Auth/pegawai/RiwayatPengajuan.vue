<script setup>
import { Head, router } from '@inertiajs/vue3'
import { ref } from 'vue'
import PegawaiLayout from './PegawaiLayout.vue'
import { confirmDialog } from '@/lib/confirm'
import { History, ArrowLeftRight, CalendarOff, Paperclip, XCircle, Filter } from 'lucide-vue-next'

const props = defineProps({
    items: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
})

const typeFilter = ref(props.filters.type || '')
const statusFilter = ref(props.filters.status || '')
const startDate = ref(props.filters.start_date || '')
const endDate = ref(props.filters.end_date || '')

const applyFilters = () => {
    router.get(
        route('pegawai.pengajuan.riwayat'),
        {
            type: typeFilter.value || undefined,
            status: statusFilter.value || undefined,
            start_date: startDate.value || undefined,
            end_date: endDate.value || undefined,
        },
        { preserveState: true, replace: true }
    )
}

const resetFilters = () => {
    typeFilter.value = ''
    statusFilter.value = ''
    startDate.value = ''
    endDate.value = ''
    applyFilters()
}

const cancelItem = async (item) => {
    const ok = await confirmDialog({
        title: `Batalkan ${item.type_label}?`,
        message: `${item.title} (${item.date_label}) akan dibatalkan.`,
        confirmText: 'Ya, Batalkan',
        cancelText: 'Kembali',
        variant: 'danger',
    })
    if (!ok) return

    const routeName =
        item.type === 'shift'
            ? 'pegawai.pengajuan-shift.cancel'
            : 'pegawai.pengajuan-cuti.cancel'

    router.put(route(routeName, item.id), {}, { preserveScroll: true })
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
    <Head title="Riwayat & Status Pengajuan" />

    <PegawaiLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-800">Riwayat &amp; Status Pengajuan</h1>
                <p class="text-slate-500 mt-1">
                    Pantau seluruh riwayat pengajuan pertukaran shift dan cuti Anda beserta keputusan administrator.
                </p>
            </div>

            <!-- Filter -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                        <Filter class="w-4 h-4 text-teal-600" />
                        Filter Riwayat
                    </div>
                    <button
                        type="button"
                        @click="resetFilters"
                        class="text-xs font-semibold text-teal-600 hover:text-teal-700"
                    >
                        Reset Filter
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Pengajuan</label>
                        <select
                            v-model="typeFilter"
                            @change="applyFilters"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"
                        >
                            <option value="">Semua Jenis</option>
                            <option value="shift">Pertukaran Shift</option>
                            <option value="cuti">Pengajuan Cuti</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Status</label>
                        <select
                            v-model="statusFilter"
                            @change="applyFilters"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"
                        >
                            <option value="">Semua Status</option>
                            <option value="pending">Menunggu</option>
                            <option value="approved">Disetujui</option>
                            <option value="rejected">Ditolak</option>
                            <option value="cancelled">Dibatalkan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Dari Tanggal</label>
                        <input
                            v-model="startDate"
                            type="date"
                            @change="applyFilters"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500 mb-1">Sampai Tanggal</label>
                        <input
                            v-model="endDate"
                            type="date"
                            @change="applyFilters"
                            class="w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500"
                        />
                    </div>
                </div>
            </div>

            <!-- Daftar Riwayat -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-2">
                    <History class="w-5 h-5 text-teal-600" />
                    <h2 class="text-base font-bold text-slate-800">Daftar Pengajuan ({{ items.length }})</h2>
                </div>

                <div v-if="items.length === 0" class="p-10 text-center text-sm text-slate-400">
                    Data tidak ditemukan sesuai filter yang dipilih.
                </div>

                <div v-else class="divide-y divide-slate-100">
                    <div v-for="item in items" :key="item.uid" class="p-5 hover:bg-slate-50/60 transition">
                        <div class="flex flex-wrap items-start justify-between gap-2 mb-2">
                            <div class="flex items-center gap-2">
                                <span
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold"
                                    :class="
                                        item.type === 'shift'
                                            ? 'bg-indigo-50 text-indigo-700'
                                            : 'bg-sky-50 text-sky-700'
                                    "
                                >
                                    <ArrowLeftRight v-if="item.type === 'shift'" class="w-3.5 h-3.5" />
                                    <CalendarOff v-else class="w-3.5 h-3.5" />
                                    {{ item.type_label }}
                                </span>
                                <span class="text-sm font-bold text-slate-800">{{ item.title }}</span>
                            </div>

                            <span
                                class="px-2.5 py-1 rounded-full text-xs font-semibold"
                                :class="statusMeta(item.status).cls"
                            >
                                {{ statusMeta(item.status).label }}
                            </span>
                        </div>

                        <div class="text-xs text-slate-500 mb-1.5">
                            Tanggal: <strong class="text-slate-700">{{ item.date_label }}</strong>
                            <span v-if="item.detail_meta"> • {{ item.detail_meta }}</span>
                            <span> • Diajukan {{ item.created_at_label }}</span>
                        </div>

                        <p class="text-xs text-slate-600 mb-2">Alasan: {{ item.reason }}</p>

                        <div v-if="item.attachment_url" class="mb-2">
                            <a
                                :href="item.attachment_url"
                                target="_blank"
                                class="inline-flex items-center gap-1 text-xs font-semibold text-teal-700 hover:underline"
                            >
                                <Paperclip class="w-3.5 h-3.5" /> Lihat Lampiran
                            </a>
                        </div>

                        <div
                            v-if="item.admin_note || item.decided_at"
                            class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-600 mb-2"
                        >
                            <span v-if="item.admin_note"><strong>Catatan Admin:</strong> {{ item.admin_note }}</span>
                            <span v-if="item.decided_by" class="text-slate-400">
                                — Diputuskan oleh {{ item.decided_by }} ({{ item.decided_at }})
                            </span>
                        </div>

                        <div v-if="item.status === 'pending'" class="mt-2 flex justify-end">
                            <button
                                type="button"
                                @click="cancelItem(item)"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-50 text-red-700 hover:bg-red-100 transition"
                            >
                                <XCircle class="w-3.5 h-3.5" /> Batalkan Pengajuan
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </PegawaiLayout>
</template>
