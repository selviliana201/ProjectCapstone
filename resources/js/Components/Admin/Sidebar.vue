<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'

import {
    HomeIcon,
    UsersIcon,
    ClipboardDocumentCheckIcon,
    ClockIcon,
    DocumentChartBarIcon,
    Cog6ToothIcon,
    ArrowLeftStartOnRectangleIcon,
    Bars3Icon,
    CalendarDaysIcon,
    ArrowsRightLeftIcon,
    CalendarIcon,
    DocumentCheckIcon,
    QueueListIcon,
    PresentationChartLineIcon,
    AdjustmentsHorizontalIcon,
    ChevronDownIcon,
    Squares2X2Icon,
} from '@heroicons/vue/24/outline'
import { mobileNavOpen } from '@/lib/adminNav'

const page = usePage()

// ==============================
// SIDEBAR OPEN / CLOSE
// ==============================
const isCollapsed = ref(false)

const mainMenus = [
    { name: 'Dashboard', route: '/admin/dashboard', icon: HomeIcon },
    { name: 'Data Pegawai', route: '/admin/pegawai', icon: UsersIcon },
    { name: 'Persetujuan Absensi', route: '/admin/persetujuan-absensi', icon: ClipboardDocumentCheckIcon },
    { name: 'Riwayat Absensi', route: '/admin/absensi', icon: ClockIcon },
    { name: 'Laporan Absensi', route: '/admin/laporan', icon: DocumentChartBarIcon },
]

const shiftLeaveMenus = [
    { name: 'Master Shift', route: '/admin/master-shift', icon: AdjustmentsHorizontalIcon },
    { name: 'Jadwal Shift', route: '/admin/jadwal-shift', icon: CalendarDaysIcon },
    { name: 'Persetujuan Shift', route: '/admin/persetujuan-shift', icon: ArrowsRightLeftIcon },
    { name: 'Jenis & Saldo Cuti', route: '/admin/jenis-cuti', icon: CalendarIcon },
    { name: 'Persetujuan Cuti', route: '/admin/persetujuan-cuti', icon: DocumentCheckIcon },
    { name: 'Riwayat & Audit Log', route: '/admin/riwayat-pengajuan', icon: QueueListIcon },
    { name: 'Laporan Shift & Cuti', route: '/admin/laporan-shift-cuti', icon: PresentationChartLineIcon },
]

const settingsMenu = { name: 'Pengaturan', route: '/admin/pengaturan', icon: Cog6ToothIcon }

const isActive = (menuRoute) => {
    const cleanUrl = page.url.split('?')[0]
    if (menuRoute === '/admin/pengaturan') {
        return cleanUrl === '/admin/pengaturan' || cleanUrl.startsWith('/admin/pengaturan/') || cleanUrl === '/admin/pengaturan-umum'
    }
    return cleanUrl === menuRoute || cleanUrl.startsWith(menuRoute + '/')
}

const isMainGroupActive = computed(() => mainMenus.some((m) => isActive(m.route)))
const isShiftLeaveGroupActive = computed(() => shiftLeaveMenus.some((m) => isActive(m.route)))

// Dropdown grup menu: hanya grup aktif yang terbuka di awal agar sidebar ringkas
const openAbsensiGroup = ref(isMainGroupActive.value || !isShiftLeaveGroupActive.value)
const openShiftLeaveGroup = ref(isShiftLeaveGroupActive.value)

const toggleAbsensiGroup = () => {
    openAbsensiGroup.value = !openAbsensiGroup.value
}

const toggleShiftLeaveGroup = () => {
    openShiftLeaveGroup.value = !openShiftLeaveGroup.value
}

// Pastikan grup yang berisi halaman aktif otomatis terbuka saat pindah halaman
watch(
    () => page.url,
    () => {
        mobileNavOpen.value = false
        if (isMainGroupActive.value) openAbsensiGroup.value = true
        if (isShiftLeaveGroupActive.value) openShiftLeaveGroup.value = true
    }
)

// Di HP sidebar jadi panel geser (drawer), jadi mode "ciut" (ikon saja)
// hanya berlaku di desktop (>= lg).
const desktopQuery = window.matchMedia('(min-width: 1024px)')
const isDesktop = ref(desktopQuery.matches)
const onQueryChange = (e) => {
    isDesktop.value = e.matches
    if (e.matches) mobileNavOpen.value = false
}
onMounted(() => desktopQuery.addEventListener('change', onQueryChange))
onUnmounted(() => desktopQuery.removeEventListener('change', onQueryChange))

const collapsed = computed(() => isCollapsed.value && isDesktop.value)

const toggleSidebar = () => {
    if (isDesktop.value) {
        isCollapsed.value = !isCollapsed.value
    } else {
        mobileNavOpen.value = false
    }
}
</script>

<template>
    <aside
        class="fixed inset-y-0 left-0 z-50 w-[85vw] max-w-xs overflow-y-auto bg-gradient-to-b from-emerald-600 to-emerald-700 text-white flex flex-col shadow-2xl transition-all duration-300 ease-in-out flex-shrink-0 lg:static lg:z-auto lg:max-w-none lg:translate-x-0 lg:h-screen lg:overflow-y-auto"
        :class="[
            collapsed ? 'lg:w-24' : 'lg:w-80',
            mobileNavOpen ? 'translate-x-0' : '-translate-x-full',
        ]"
    >
        <!-- HEADER SIDEBAR -->
        <div
            class="h-28 shrink-0 border-b border-white/20 flex items-center transition-all duration-300"
            :class="collapsed ? 'justify-center px-4' : 'justify-between px-7'"
        >
            <div v-if="!collapsed" class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-2xl">
                    🏥
                </div>
                <div>
                    <h1 class="font-bold text-2xl">SIMABS</h1>
                    <p class="text-sm text-emerald-100">RSUD Cibabat</p>
                </div>
            </div>

            <div
                v-else
                class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-2xl"
            >
                🏥
            </div>

            <button
                type="button"
                @click="toggleSidebar"
                class="w-11 h-11 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center transition duration-200"
                title="Buka/Tutup Sidebar"
            >
                <Bars3Icon class="w-6 h-6" />
            </button>
        </div>

        <!-- STATUS ADMIN -->
        <div
            class="shrink-0 transition-all duration-300"
            :class="collapsed ? 'px-3 py-4' : 'px-7 py-5'"
        >
            <div
                class="bg-white/10 border border-white/10 rounded-full py-2 flex items-center"
                :class="collapsed ? 'justify-center' : 'justify-center gap-2 px-4'"
            >
                <span class="w-2.5 h-2.5 bg-white rounded-full"></span>
                <span v-if="!collapsed" class="font-medium text-sm">Administrator</span>
            </div>
        </div>

        <!-- MENU DROPDOWN -->
        <div
            class="flex-1 transition-all duration-300 pb-6"
            :class="collapsed ? 'px-3' : 'px-4'"
        >
            <!-- MODE TERBUKA: 2 DROPDOWN UTAMA -->
            <div v-if="!collapsed" class="space-y-3">
                <!-- DROPDOWN 1: ABSENSI & UMUM -->
                <div>
                    <button
                        type="button"
                        @click="toggleAbsensiGroup"
                        class="w-full flex items-center justify-between px-4 py-3 rounded-xl transition-all duration-200 font-semibold text-sm"
                        :class="
                            isMainGroupActive && !openAbsensiGroup
                                ? 'bg-white/20 text-white shadow-sm'
                                : 'bg-white/10 text-white hover:bg-white/15'
                        "
                    >
                        <span class="flex items-center gap-3">
                            <Squares2X2Icon class="w-5 h-5 flex-shrink-0" />
                            <span>Absensi &amp; Umum</span>
                        </span>
                        <ChevronDownIcon
                            class="w-4 h-4 transition-transform duration-200"
                            :class="openAbsensiGroup ? 'rotate-180' : ''"
                        />
                    </button>

                    <nav v-show="openAbsensiGroup" class="mt-1.5 space-y-1 pl-2">
                        <Link
                            v-for="menu in mainMenus"
                            :key="menu.name"
                            :href="menu.route"
                            class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm"
                            :class="
                                isActive(menu.route)
                                    ? 'bg-white text-emerald-700 font-semibold shadow-md'
                                    : 'text-emerald-50 hover:bg-white/10 hover:text-white font-medium'
                            "
                        >
                            <component :is="menu.icon" class="w-5 h-5 flex-shrink-0" />
                            <span class="whitespace-nowrap">{{ menu.name }}</span>
                        </Link>
                    </nav>
                </div>

                <!-- DROPDOWN 2: SHIFT & CUTI -->
                <div>
                    <button
                        type="button"
                        @click="toggleShiftLeaveGroup"
                        class="w-full flex items-center justify-between px-4 py-3 rounded-xl transition-all duration-200 font-semibold text-sm"
                        :class="
                            isShiftLeaveGroupActive && !openShiftLeaveGroup
                                ? 'bg-white/20 text-white shadow-sm'
                                : 'bg-white/10 text-white hover:bg-white/15'
                        "
                    >
                        <span class="flex items-center gap-3">
                            <CalendarDaysIcon class="w-5 h-5 flex-shrink-0" />
                            <span>Shift &amp; Cuti</span>
                        </span>
                        <ChevronDownIcon
                            class="w-4 h-4 transition-transform duration-200"
                            :class="openShiftLeaveGroup ? 'rotate-180' : ''"
                        />
                    </button>

                    <nav v-show="openShiftLeaveGroup" class="mt-1.5 space-y-1 pl-2">
                        <Link
                            v-for="menu in shiftLeaveMenus"
                            :key="menu.name"
                            :href="menu.route"
                            class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition-all duration-200 text-sm"
                            :class="
                                isActive(menu.route)
                                    ? 'bg-white text-emerald-700 font-semibold shadow-md'
                                    : 'text-emerald-50 hover:bg-white/10 hover:text-white font-medium'
                            "
                        >
                            <component :is="menu.icon" class="w-5 h-5 flex-shrink-0" />
                            <span class="whitespace-nowrap">{{ menu.name }}</span>
                        </Link>
                    </nav>
                </div>

                <!-- PENGATURAN (DI LUAR DROPDOWN) -->
                <div class="pt-2 border-t border-white/15">
                    <Link
                        :href="settingsMenu.route"
                        class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 text-sm"
                        :class="
                            isActive(settingsMenu.route)
                                ? 'bg-white text-emerald-700 font-semibold shadow-md'
                                : 'text-white hover:bg-white/10 font-semibold'
                        "
                    >
                        <component :is="settingsMenu.icon" class="w-5 h-5 flex-shrink-0" />
                        <span class="whitespace-nowrap">{{ settingsMenu.name }}</span>
                    </Link>
                </div>
            </div>

            <!-- MODE CIUT (IKON SAJA DI DESKTOP) -->
            <div v-else class="space-y-1.5">
                <Link
                    v-for="menu in mainMenus"
                    :key="menu.name"
                    :href="menu.route"
                    :title="menu.name"
                    class="flex items-center justify-center w-full h-11 rounded-xl transition-all duration-200"
                    :class="
                        isActive(menu.route)
                            ? 'bg-white text-emerald-700 shadow-lg'
                            : 'text-white hover:bg-white/10'
                    "
                >
                    <component :is="menu.icon" class="w-5 h-5 flex-shrink-0" />
                </Link>

                <div class="my-2 border-t border-white/20"></div>

                <Link
                    v-for="menu in shiftLeaveMenus"
                    :key="menu.name"
                    :href="menu.route"
                    :title="menu.name"
                    class="flex items-center justify-center w-full h-11 rounded-xl transition-all duration-200"
                    :class="
                        isActive(menu.route)
                            ? 'bg-white text-emerald-700 shadow-lg'
                            : 'text-white hover:bg-white/10'
                    "
                >
                    <component :is="menu.icon" class="w-5 h-5 flex-shrink-0" />
                </Link>

                <div class="my-2 border-t border-white/20"></div>

                <Link
                    :href="settingsMenu.route"
                    :title="settingsMenu.name"
                    class="flex items-center justify-center w-full h-11 rounded-xl transition-all duration-200"
                    :class="
                        isActive(settingsMenu.route)
                            ? 'bg-white text-emerald-700 shadow-lg'
                            : 'text-white hover:bg-white/10'
                    "
                >
                    <component :is="settingsMenu.icon" class="w-5 h-5 flex-shrink-0" />
                </Link>
            </div>
        </div>

        <!-- LOGOUT -->
        <div
            class="shrink-0 pb-6 pt-3 border-t border-white/15 transition-all duration-300"
            :class="collapsed ? 'px-3' : 'px-4'"
        >
            <Link
                href="/logout"
                method="post"
                as="button"
                class="flex items-center rounded-xl bg-red-500 hover:bg-red-600 transition duration-200"
                :class="collapsed ? 'justify-center w-full h-12' : 'w-full gap-3.5 px-4 py-3'"
            >
                <ArrowLeftStartOnRectangleIcon class="w-5 h-5 flex-shrink-0" />
                <span v-if="!collapsed" class="font-medium text-sm">Logout</span>
            </Link>
        </div>
    </aside>
</template>
