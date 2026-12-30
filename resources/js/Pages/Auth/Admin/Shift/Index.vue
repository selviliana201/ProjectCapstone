<script setup>
import { Head, useForm, usePage, router } from '@inertiajs/vue3'
import { ref, computed, watch } from 'vue'
import AdminLayout from '@/Layouts/AdminLayout.vue'
import Modal from '@/Components/Modal.vue'
import { toast } from '@/lib/toast'
import { confirmDialog } from '@/lib/confirm'
import { Clock, Plus, Pencil, Trash2, Moon, Sun, ShieldAlert } from 'lucide-vue-next'

const props = defineProps({
    shifts: {
        type: Array,
        default: () => [],
    },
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

const showModal = ref(false)
const editingShift = ref(null)

const form = useForm({
    name: '',
    start_time: '07:00',
    end_time: '15:00',
    description: '',
})

const openCreate = () => {
    editingShift.value = null
    form.reset()
    form.clearErrors()
    form.start_time = '07:00'
    form.end_time = '15:00'
    showModal.value = true
}

const openEdit = (shift) => {
    editingShift.value = shift
    form.clearErrors()
    form.name = shift.name
    form.start_time = shift.start_time
    form.end_time = shift.end_time
    form.description = shift.description || ''
    showModal.value = true
}

const closeModal = () => {
    showModal.value = false
    editingShift.value = null
}

const submit = () => {
    if (editingShift.value) {
        form.put(route('admin.shifts.update', editingShift.value.id), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        })
    } else {
        form.post(route('admin.shifts.store'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        })
    }
}

const handleDelete = async (shift) => {
    if (shift.in_use) {
        toast.warning(`Shift ${shift.name} sedang dipakai pada jadwal/pengajuan dan tidak dapat dihapus.`)
        return
    }

    const ok = await confirmDialog({
        title: `Hapus Master Shift ${shift.name}?`,
        message: 'Data master shift akan dihapus secara permanen.',
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
        variant: 'danger',
    })

    if (!ok) return

    router.delete(route('admin.shifts.destroy', shift.id), {
        preserveScroll: true,
    })
}

const totalShifts = computed(() => props.shifts.length)
const overnightCount = computed(() => props.shifts.filter((s) => s.overnight).length)
const totalAssignedSchedules = computed(() =>
    props.shifts.reduce((acc, s) => acc + (s.schedules_count || 0), 0)
)
</script>

<template>
    <Head title="Master Shift" />

    <AdminLayout>
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-800">Master Shift</h1>
                <p class="text-slate-500 mt-1">
                    Kelola daftar nama shift, jam masuk, dan jam pulang pegawai RSUD Cibabat.
                </p>
            </div>

            <button
                type="button"
                @click="openCreate"
                class="inline-flex items-center justify-center gap-2 px-5 py-3 bg-emerald-500 hover:bg-emerald-600 text-white font-semibold rounded-xl shadow-sm transition"
            >
                <Plus class="w-5 h-5" />
                Tambah Master Shift
            </button>
        </div>

        <!-- Ringkasan -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-8">
            <div class="bg-white rounded-2xl shadow-sm p-6 border border-slate-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-slate-500">Total Master Shift</p>
                        <h2 class="text-3xl font-bold text-slate-800 mt-2">{{ totalShifts }}</h2>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center">
                        <Clock class="w-6 h-6" />
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm p-6 border border-slate-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-slate-500">Shift Lintas Hari</p>
                        <h2 class="text-3xl font-bold text-indigo-600 mt-2">{{ overnightCount }}</h2>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center">
                        <Moon class="w-6 h-6" />
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm p-6 border border-slate-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-slate-500">Total Jadwal Terpasang</p>
                        <h2 class="text-3xl font-bold text-teal-600 mt-2">{{ totalAssignedSchedules }}</h2>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-teal-100 text-teal-600 flex items-center justify-center">
                        <Sun class="w-6 h-6" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Master Shift -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-lg font-semibold text-slate-800">Daftar Master Shift</h2>
                <span class="text-xs text-slate-400">
                    Shift yang sedang dipakai pada jadwal tidak dapat dihapus
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
                            <th class="px-6 py-3.5 font-semibold">Nama Shift</th>
                            <th class="px-6 py-3.5 font-semibold">Jam Masuk</th>
                            <th class="px-6 py-3.5 font-semibold">Jam Pulang</th>
                            <th class="px-6 py-3.5 font-semibold">Tipe</th>
                            <th class="px-6 py-3.5 font-semibold">Dipakai di Jadwal</th>
                            <th class="px-6 py-3.5 font-semibold">Keterangan</th>
                            <th class="px-6 py-3.5 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        <tr v-if="shifts.length === 0">
                            <td colspan="7" class="px-6 py-10 text-center text-slate-400">
                                Belum ada data master shift. Klik "Tambah Master Shift" untuk memulai.
                            </td>
                        </tr>
                        <tr
                            v-for="shift in shifts"
                            :key="shift.id"
                            class="hover:bg-slate-50/70 transition"
                        >
                            <td class="px-6 py-4 font-semibold text-slate-800">
                                {{ shift.name }}
                            </td>
                            <td class="px-6 py-4 font-mono text-slate-700">{{ shift.start_time }}</td>
                            <td class="px-6 py-4 font-mono text-slate-700">{{ shift.end_time }}</td>
                            <td class="px-6 py-4">
                                <span
                                    v-if="shift.overnight"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-100 text-indigo-700"
                                >
                                    <Moon class="w-3.5 h-3.5" /> Lintas Hari
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700"
                                >
                                    <Sun class="w-3.5 h-3.5" /> Reguler
                                </span>
                            </td>
                            <td class="px-6 py-4 text-slate-600">
                                <span class="font-semibold text-slate-800">{{ shift.schedules_count }}</span> jadwal
                            </td>
                            <td class="px-6 py-4 text-slate-500 max-w-xs truncate">
                                {{ shift.description || '-' }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <button
                                        type="button"
                                        @click="openEdit(shift)"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-medium bg-amber-50 text-amber-700 hover:bg-amber-100 transition"
                                    >
                                        <Pencil class="w-3.5 h-3.5" /> Edit
                                    </button>
                                    <button
                                        type="button"
                                        @click="handleDelete(shift)"
                                        :disabled="shift.in_use"
                                        :title="shift.in_use ? 'Shift sedang digunakan pada jadwal/pengajuan' : 'Hapus shift'"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-medium transition"
                                        :class="
                                            shift.in_use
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

        <!-- Modal Tambah / Edit Shift -->
        <Modal :show="showModal" max-width="md" @close="closeModal">
            <form @submit.prevent="submit" class="p-6">
                <h3 class="text-lg font-bold text-slate-800 mb-1">
                    {{ editingShift ? 'Edit Master Shift' : 'Tambah Master Shift' }}
                </h3>
                <p class="text-sm text-slate-500 mb-5">
                    Tentukan nama shift beserta jam masuk dan jam pulang kerja.
                </p>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Shift</label>
                        <input
                            v-model="form.name"
                            type="text"
                            placeholder="Contoh: Pagi, Siang, Malam, Middle"
                            class="w-full rounded-xl border-slate-300 focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                            required
                        />
                        <p v-if="form.errors.name" class="text-xs text-red-600 mt-1">{{ form.errors.name }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Jam Masuk</label>
                            <input
                                v-model="form.start_time"
                                type="time"
                                class="w-full rounded-xl border-slate-300 focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                                required
                            />
                            <p v-if="form.errors.start_time" class="text-xs text-red-600 mt-1">
                                {{ form.errors.start_time }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Jam Pulang</label>
                            <input
                                v-model="form.end_time"
                                type="time"
                                class="w-full rounded-xl border-slate-300 focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                                required
                            />
                            <p v-if="form.errors.end_time" class="text-xs text-red-600 mt-1">
                                {{ form.errors.end_time }}
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="form.start_time && form.end_time && form.end_time < form.start_time"
                        class="flex items-start gap-2 rounded-xl bg-indigo-50 px-3.5 py-2.5 text-xs text-indigo-700"
                    >
                        <ShieldAlert class="w-4 h-4 shrink-0 mt-0.5" />
                        <span>Jam pulang lebih awal dari jam masuk — shift ini akan dianggap sebagai shift lintas hari (overnight).</span>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Keterangan (Opsional)</label>
                        <input
                            v-model="form.description"
                            type="text"
                            placeholder="Catatan singkat mengenai shift ini"
                            class="w-full rounded-xl border-slate-300 focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                        />
                        <p v-if="form.errors.description" class="text-xs text-red-600 mt-1">
                            {{ form.errors.description }}
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <button
                        type="button"
                        @click="closeModal"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-sm font-medium transition"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-semibold shadow-sm transition disabled:opacity-60"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                    </button>
                </div>
            </form>
        </Modal>
    </AdminLayout>
</template>
