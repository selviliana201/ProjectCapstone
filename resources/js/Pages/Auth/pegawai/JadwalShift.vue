<script setup>
import { Head, Link, router } from '@inertiajs/vue3'
import { ref, computed, watch } from 'vue'
import PegawaiLayout from './PegawaiLayout.vue'
import {
    CalendarDays,
    ArrowLeftRight,
    CalendarOff,
    Clock,
    Moon,
    ChevronLeft,
    ChevronRight,
    Sun,
    Info,
} from 'lucide-vue-next'

const props = defineProps({
    month: { type: String, required: true },
    monthLabel: { type: String, required: true },
    prevMonth: { type: String, required: true },
    nextMonth: { type: String, required: true },
    defaultShift: { type: String, default: 'Pagi' },
    unitInfo: {
        type: Object,
        default: () => ({
            department: '-',
            position: '-',
            is_24h_unit: false,
            operational_label: 'Rawat Jalan / Jam Kerja Reguler',
        }),
    },
    schedules: { type: Array, default: () => [] },
    leaves: { type: Array, default: () => [] },
    holidays: { type: Array, default: () => [] },
    calendarDays: { type: Array, default: () => [] },
    summary: {
        type: Object,
        default: () => ({
            total_shifts: 0,
            total_holiday_duty: 0,
            total_leave_days: 0,
            total_day_off: 0,
            total_national_holidays: 0,
            by_shift: {},
        }),
    },
})

const selectedMonth = ref(props.month)

watch(
    () => props.month,
    (val) => {
        selectedMonth.value = val
    }
)

const goToMonth = (targetMonth) => {
    router.get(
        route('pegawai.jadwal-shift.index'),
        { month: targetMonth },
        { preserveState: true, replace: true }
    )
}

const changeMonth = () => {
    if (selectedMonth.value) goToMonth(selectedMonth.value)
}

// Padding sel awal kalender (Minggu = 0 ... Sabtu = 6)
const leadingEmptyCells = computed(() => {
    if (!props.calendarDays.length) return 0
    return props.calendarDays[0].day_of_week
})

const hasScheduleOrLeave = computed(() => props.schedules.length > 0 || props.leaves.length > 0)

const shiftBadgeClass = (name) => {
    const lower = (name || '').toLowerCase()
    if (lower.includes('pagi')) return 'bg-emerald-100 text-emerald-700'
    if (lower.includes('siang') || lower.includes('sore')) return 'bg-amber-100 text-amber-700'
    if (lower.includes('malam')) return 'bg-indigo-100 text-indigo-700'
    return 'bg-teal-100 text-teal-700'
}

const cellClass = (day) => {
    const classes = []
    if (day.is_today) classes.push('ring-2 ring-teal-500 border-teal-500')

    if (day.day_status === 'leave') {
        classes.push('bg-sky-50/80 border-sky-200')
    } else if (day.day_status === 'duty_holiday') {
        classes.push('bg-amber-50/70 border-amber-300')
    } else if (day.day_status === 'day_off') {
        classes.push('bg-red-50/70 border-red-200')
    } else if (day.day_status === 'lepas_dinas') {
        classes.push('bg-slate-50/90 border-slate-200')
    } else if (day.is_holiday) {
        classes.push('bg-rose-50/50 border-rose-200')
    } else {
        classes.push('bg-white border-slate-100')
    }

    return classes
}

const dayNumberClass = (day) => {
    if (day.is_holiday || day.is_sunday) return 'text-red-600'
    if (day.is_weekend && !props.unitInfo.is_24h_unit) return 'text-red-500'
    if (day.is_today) return 'text-teal-700'
    return 'text-slate-700'
}
</script>

<template>
    <Head title="Kalender & Jadwal Shift" />

    <PegawaiLayout>
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl sm:text-3xl font-bold text-slate-800">Kalender &amp; Jadwal Shift</h1>
                        <span
                            class="px-2.5 py-1 rounded-full text-xs font-semibold"
                            :class="
                                unitInfo.is_24h_unit
                                    ? 'bg-indigo-100 text-indigo-700'
                                    : 'bg-teal-100 text-teal-700'
                            "
                        >
                            {{ unitInfo.department }} • {{ unitInfo.operational_label }}
                        </span>
                    </div>
                    <p class="text-slate-500 mt-1 text-sm">
                        Periode <span class="font-semibold text-slate-700">{{ monthLabel }}</span> • Shift default: {{ defaultShift }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white p-1 shadow-sm">
                        <button
                            type="button"
                            @click="goToMonth(prevMonth)"
                            class="p-2 rounded-lg text-slate-600 hover:bg-slate-100 transition"
                            title="Bulan sebelumnya"
                        >
                            <ChevronLeft class="w-4 h-4" />
                        </button>
                        <input
                            v-model="selectedMonth"
                            type="month"
                            @change="changeMonth"
                            class="border-0 bg-transparent text-sm font-medium text-slate-700 focus:ring-0 py-1 px-1"
                        />
                        <button
                            type="button"
                            @click="goToMonth(nextMonth)"
                            class="p-2 rounded-lg text-slate-600 hover:bg-slate-100 transition"
                            title="Bulan berikutnya"
                        >
                            <ChevronRight class="w-4 h-4" />
                        </button>
                    </div>

                    <Link
                        :href="route('pegawai.pengajuan-shift.index')"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-[#13b8a6] to-[#18c768] text-white text-sm font-semibold shadow-sm hover:opacity-95 transition"
                    >
                        <ArrowLeftRight class="w-4 h-4" />
                        Tukar Shift
                    </Link>
                    <Link
                        :href="route('pegawai.pengajuan-cuti.index')"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-teal-200 text-teal-700 text-sm font-semibold hover:bg-teal-50 transition"
                    >
                        <CalendarOff class="w-4 h-4" />
                        Ajukan Cuti
                    </Link>
                </div>
            </div>

            <!-- Info Pola Operasional Rumah Sakit -->
            <div
                class="rounded-2xl border px-4 py-3.5 text-xs sm:text-sm flex items-start gap-3"
                :class="
                    unitInfo.is_24h_unit
                        ? 'bg-indigo-50/70 border-indigo-200 text-indigo-900'
                        : 'bg-teal-50/70 border-teal-200 text-teal-900'
                "
            >
                <Info class="w-4 h-4 shrink-0 mt-0.5" />
                <p v-if="unitInfo.is_24h_unit">
                    <strong>Sistem Giliran (Shift &amp; Jaga) {{ unitInfo.department }}:</strong>
                    Layanan kesehatan tetap berjalan pada akhir pekan dan tanggal merah secara bergiliran. Hari jaga &amp; hari lepas dinas Anda mengikuti jadwal resmi yang ditetapkan administrator.
                </p>
                <p v-else>
                    <strong>Pola Operasional {{ unitInfo.department }}:</strong>
                    Sabtu, Minggu, dan tanggal merah nasional ditandai sebagai <strong>Libur</strong>, kecuali apabila administrator menetapkan jadwal praktik atau piket khusus pada tanggal tersebut.
                </p>
            </div>

            <!-- Ringkasan -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
                    <p class="text-xs text-slate-500">Jadwal Shift Bulan Ini</p>
                    <p class="text-2xl font-bold text-slate-800 mt-1">{{ summary.total_shifts }} hari</p>
                    <p v-if="summary.total_holiday_duty > 0" class="text-[11px] text-amber-600 font-medium mt-0.5">
                        Termasuk {{ summary.total_holiday_duty }} jaga akhir pekan/tgl merah
                    </p>
                </div>
                <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
                    <p class="text-xs text-slate-500">
                        {{ unitInfo.is_24h_unit ? 'Hari Lepas Dinas' : 'Hari Libur' }}
                    </p>
                    <p class="text-2xl font-bold text-red-600 mt-1">{{ summary.total_day_off }} hari</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">
                        {{ unitInfo.is_24h_unit ? 'Berdasarkan jadwal bergiliran' : 'Sabtu, Minggu & tgl merah' }}
                    </p>
                </div>
                <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
                    <p class="text-xs text-slate-500">Tanggal Merah Nasional</p>
                    <p class="text-2xl font-bold text-rose-600 mt-1">{{ summary.total_national_holidays }} hari</p>
                </div>
                <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
                    <p class="text-xs text-slate-500">Cuti Disetujui</p>
                    <p class="text-2xl font-bold text-sky-600 mt-1">{{ summary.total_leave_days }} hari</p>
                </div>
            </div>

            <!-- Kalender Bulanan -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2">
                        <CalendarDays class="w-5 h-5 text-teal-600" />
                        <h2 class="text-base sm:text-lg font-bold text-slate-800">Kalender {{ monthLabel }}</h2>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Pagi
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Siang / Jaga Libur
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span> Malam
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span> Cuti
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-red-500"></span>
                            {{ unitInfo.is_24h_unit ? 'Tgl Merah / Lepas Dinas' : 'Libur / Tgl Merah' }}
                        </span>
                    </div>
                </div>

                <!-- Header Hari -->
                <div class="grid grid-cols-7 gap-1.5 sm:gap-2 text-center text-xs font-bold mb-2">
                    <div class="text-red-500 py-1">Min</div>
                    <div class="text-slate-500 py-1">Sen</div>
                    <div class="text-slate-500 py-1">Sel</div>
                    <div class="text-slate-500 py-1">Rab</div>
                    <div class="text-slate-500 py-1">Kam</div>
                    <div class="text-slate-500 py-1">Jum</div>
                    <div :class="unitInfo.is_24h_unit ? 'text-slate-600' : 'text-red-500'" class="py-1">Sab</div>
                </div>

                <!-- Grid Tanggal -->
                <div class="grid grid-cols-7 gap-1.5 sm:gap-2">
                    <div
                        v-for="n in leadingEmptyCells"
                        :key="'empty-' + n"
                        class="min-h-[82px] sm:min-h-[100px] rounded-xl bg-slate-50/50"
                    ></div>

                    <div
                        v-for="day in calendarDays"
                        :key="day.date"
                        class="min-h-[82px] sm:min-h-[100px] rounded-xl border p-1.5 sm:p-2 flex flex-col justify-between transition"
                        :class="cellClass(day)"
                        :title="day.holiday_name || ''"
                    >
                        <div class="flex items-center justify-between gap-1">
                            <span class="text-xs sm:text-sm font-bold" :class="dayNumberClass(day)">
                                {{ day.day }}
                            </span>
                            <span
                                v-if="day.is_today"
                                class="px-1.5 py-0.5 rounded bg-teal-600 text-white text-[9px] font-semibold hidden sm:inline"
                            >
                                Hari ini
                            </span>
                            <span
                                v-else-if="day.day_status === 'duty_holiday'"
                                class="px-1.5 py-0.5 rounded bg-amber-200 text-amber-800 text-[9px] font-bold hidden sm:inline"
                            >
                                Jaga
                            </span>
                        </div>

                        <div class="mt-1 space-y-1">
                            <!-- 1. Cuti Disetujui -->
                            <div
                                v-if="day.day_status === 'leave'"
                                class="px-1.5 py-0.5 rounded-md bg-sky-100 text-sky-700 text-[10px] sm:text-xs font-semibold truncate"
                                :title="day.leave.leave_type"
                            >
                                {{ day.leave.leave_type }}
                            </div>

                            <!-- 2. Jadwal Shift (termasuk Jaga di Akhir Pekan / Tanggal Merah) -->
                            <div
                                v-else-if="day.day_status === 'duty' || day.day_status === 'duty_holiday'"
                                class="px-1.5 py-0.5 rounded-md text-[10px] sm:text-xs font-semibold truncate"
                                :class="shiftBadgeClass(day.schedule.shift_name)"
                                :title="`${day.schedule.shift_name} (${day.schedule.start_time} - ${day.schedule.end_time})`"
                            >
                                {{ day.schedule.shift_name }}
                                <div class="text-[9px] sm:text-[10px] font-normal opacity-80 hidden sm:block">
                                    {{ day.schedule.start_time }}-{{ day.schedule.end_time }}
                                </div>
                            </div>

                            <!-- 3. Libur Akhir Pekan / Libur Nasional (Unit Reguler / Poliklinik) -->
                            <div
                                v-else-if="day.day_status === 'day_off'"
                                class="px-1.5 py-0.5 rounded-md bg-red-100 text-red-700 text-[10px] sm:text-xs font-semibold truncate"
                                :title="day.holiday_name || 'Libur Akhir Pekan'"
                            >
                                {{ day.is_holiday ? 'Libur Nasional' : 'Libur' }}
                            </div>

                            <!-- 4. Lepas Dinas (Unit 24 Jam / Sistem Giliran saat jadwal bulan sudah ada) -->
                            <div
                                v-else-if="day.day_status === 'lepas_dinas'"
                                class="px-1.5 py-0.5 rounded-md bg-slate-200/80 text-slate-600 text-[10px] sm:text-xs font-semibold truncate"
                                title="Lepas Dinas (Libur Bergiliran)"
                            >
                                Lepas Dinas
                            </div>

                            <!-- Nama tanggal merah nasional (tetap tampil walau sedang jaga/cuti) -->
                            <div
                                v-if="day.holiday_name"
                                class="text-[9px] text-red-600 font-medium truncate hidden sm:block"
                                :title="day.holiday_name"
                            >
                                {{ day.holiday_name }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Daftar Tanggal Merah Bulan Ini -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
                <div class="flex items-center gap-2 mb-3">
                    <Sun class="w-4 h-4 text-red-500" />
                    <h2 class="text-sm sm:text-base font-bold text-slate-800">
                        Tanggal Merah &amp; Hari Libur Nasional ({{ monthLabel }})
                    </h2>
                </div>

                <div v-if="holidays.length === 0" class="text-xs sm:text-sm text-slate-500">
                    Tidak ada tanggal merah hari libur nasional pada {{ monthLabel }}.
                    <span v-if="unitInfo.is_24h_unit">
                        Unit <strong>{{ unitInfo.department }}</strong> tetap beroperasi 24 jam sesuai jadwal shift &amp; jaga bergiliran.
                    </span>
                    <span v-else>
                        Hari libur rutin unit reguler: setiap <strong>Sabtu &amp; Minggu</strong> (kecuali bila ada jadwal praktik/piket).
                    </span>
                </div>

                <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div
                        v-for="h in holidays"
                        :key="h.date"
                        class="flex items-start gap-3 rounded-xl border border-red-100 bg-red-50/50 px-3.5 py-2.5"
                    >
                        <span class="mt-1 h-2.5 w-2.5 rounded-full bg-red-500 shrink-0"></span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-red-700">{{ h.date_label }}</p>
                            <p class="text-xs text-slate-700">{{ h.name }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Daftar Rincian Jadwal Shift & Cuti -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h2 class="text-base font-bold text-slate-800">Rincian Jadwal Shift &amp; Cuti</h2>
                </div>

                <div v-if="!hasScheduleOrLeave" class="p-10 text-center">
                    <CalendarDays class="w-10 h-10 text-slate-300 mx-auto mb-2" />
                    <p class="text-sm font-semibold text-slate-700">Jadwal belum tersedia</p>
                    <p class="text-xs text-slate-500 mt-1">
                        Administrator belum menetapkan jadwal shift khusus pada periode {{ monthLabel }}.
                    </p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider">
                                <th class="px-6 py-3 font-semibold">Tanggal</th>
                                <th class="px-6 py-3 font-semibold">Status / Shift</th>
                                <th class="px-6 py-3 font-semibold">Jam Kerja</th>
                                <th class="px-6 py-3 font-semibold">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="item in schedules" :key="'s-' + item.id" class="hover:bg-slate-50/70">
                                <td class="px-6 py-3.5 font-medium text-slate-800 whitespace-nowrap">
                                    {{ item.date_label }}
                                </td>
                                <td class="px-6 py-3.5">
                                    <span
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold"
                                        :class="shiftBadgeClass(item.shift_name)"
                                    >
                                        <Moon v-if="item.overnight" class="w-3 h-3" />
                                        Shift {{ item.shift_name }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 font-mono text-slate-600">
                                    <span class="inline-flex items-center gap-1">
                                        <Clock class="w-3.5 h-3.5 text-slate-400" />
                                        {{ item.start_time }} - {{ item.end_time }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-slate-500">{{ item.notes || '-' }}</td>
                            </tr>
                            <tr v-for="leave in leaves" :key="'l-' + leave.date" class="bg-sky-50/40">
                                <td class="px-6 py-3.5 font-medium text-slate-800 whitespace-nowrap">
                                    {{ leave.date_label }}
                                </td>
                                <td class="px-6 py-3.5">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-sky-100 text-sky-700">
                                        <CalendarOff class="w-3 h-3" />
                                        {{ leave.leave_type }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-sky-700 text-xs font-medium">Cuti Disetujui</td>
                                <td class="px-6 py-3.5 text-slate-500">{{ leave.reason || '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </PegawaiLayout>
</template>
