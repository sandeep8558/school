<script>
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    Squares2X2Icon,
    BuildingLibraryIcon,
    BuildingOffice2Icon,
    AcademicCapIcon,
    IdentificationIcon,
    UsersIcon,
    Cog6ToothIcon,
    ArrowLeftOnRectangleIcon,
    ChevronDownIcon,
    Bars3Icon,
    XMarkIcon,
    ChevronUpDownIcon
} from '@heroicons/vue/24/outline';

export default {
    components: {
        Head,
        Link,
        Squares2X2Icon,
        BuildingLibraryIcon,
        BuildingOffice2Icon,
        AcademicCapIcon,
        IdentificationIcon,
        UsersIcon,
        Cog6ToothIcon,
        ArrowLeftOnRectangleIcon,
        ChevronDownIcon,
        Bars3Icon,
        XMarkIcon,
        ChevronUpDownIcon
    },

    data() {
        return {
            desktopSidebarOpen: true,
            mobileSidebarOpen: false,
            openGroupKey: null,
            isBranchSelect: false,
            form: useForm({
                branch_id: null,
            }),
            navSections: [
                {
                    label: 'Overview',
                    items: [
                        {
                            key: 'dashboard',
                            label: 'Dashboard',
                            icon: 'Squares2X2Icon',
                            href: '/dashboard_administrator',
                            exact: true,
                        },
                    ],
                },
                {
                    label: 'Management',
                    items: [
                        {
                            key: 'schoolBootstrap',
                            label: 'School Bootstrap',
                            icon: 'BuildingLibraryIcon',
                            prefix: '/school_bootstrap',
                            children: [
                                { label: 'School Profile', href: '/school_bootstrap/school_profile', exact: true },
                                { label: 'Designation', href: '/school_bootstrap/designation', exact: true },
                            ],
                        },
                        {
                            key: 'branchBootstrap',
                            label: 'Branch Bootstrap',
                            icon: 'BuildingOffice2Icon',
                            prefix: '/branch_bootstrap',
                            children: [
                                { label: 'Classroom Manager', href: '/branch_bootstrap/classroom', exact: true },
                                { label: 'House', href: '/branch_bootstrap/house', exact: true },
                                { label: 'Staff Shift', href: '/branch_bootstrap/staff_shift', exact: true },
                                { label: 'Student Shift', href: '/branch_bootstrap/student_shift', exact: true },
                            ],
                        },
                        {
                            key: 'gradeManager',
                            label: 'Grade Manager',
                            icon: 'AcademicCapIcon',
                            prefix: '/grade_manager',
                            children: [
                                { label: 'Subjects', href: '/grade_manager/subjects' },
                                { label: 'Sections', href: '/grade_manager/sections' },
                                { label: 'Grades', href: '/grade_manager/grades' },
                                { label: 'Subject Group', href: '/grade_manager/subject_group' },
                                { label: 'Grade Subjects', href: '/grade_manager/grade_subjects' },
                                { label: 'Grade Subject Books', href: '/grade_manager/grade_subject_books' },
                                { label: 'Book Topics', href: '/grade_manager/grade_subject_book_topics' },
                                { label: 'Book Subtopics', href: '/grade_manager/grade_subject_book_topic_subtopics' },
                                { label: 'Grade Remarks', href: '/grade_manager/grade_remark' },
                                { label: 'Grade Subject Remarks', href: '/grade_manager/grade_subjects_remark' },
                                { label: 'Division', href: '/grade_manager/division' },
                            ],
                        },
                        {
                            key: 'staffManager',
                            label: 'Staff Manager',
                            icon: 'IdentificationIcon',
                            prefix: '/staff_manager',
                            children: [
                                { label: 'Staff', href: '/staff_manager/staffs' },
                                { label: 'Staff Photo', href: '/staff_manager/staff_photo' },
                                { label: 'Staff Address', href: '/staff_manager/staff_address' },
                                { label: 'Staff Documents', href: '/staff_manager/staff_documents' },
                                { label: 'Staff Branch', href: '/staff_manager/staff_branch' },
                                { label: 'Staff Designation', href: '/staff_manager/staff_designation' },
                                { label: 'Staff Shift Duty', href: '/staff_manager/staff_shift_duty' },
                                { label: 'Staff Section', href: '/staff_manager/staff_section' },
                                { label: 'Staff Grade', href: '/staff_manager/staff_grade' },
                                { label: 'Staff Subject', href: '/staff_manager/staff_subject' },
                            ],
                        },
                    ],
                },
                {
                    label: 'System',
                    items: [
                        {
                            key: 'settings',
                            label: 'Settings',
                            icon: 'Cog6ToothIcon',
                            href: '/settings',
                            exact: true,
                        },
                        {
                            key: 'userManager',
                            label: 'User Manager',
                            icon: 'UsersIcon',
                            href: '/user_manager',
                        },
                    ],
                },
            ],
        };
    },

    methods: {
        toggleSidebar() {
            if (window.innerWidth < 1024) {
                this.mobileSidebarOpen = !this.mobileSidebarOpen;
            } else {
                this.desktopSidebarOpen = !this.desktopSidebarOpen;
            }
        },

        closeMobileSidebar() {
            this.mobileSidebarOpen = false;
        },

        isItemActive(item) {
            const url = this.$page.url;
            if (item.prefix) return url.startsWith(item.prefix);
            return item.exact ? url === item.href : url.startsWith(item.href);
        },

        isChildActive(child) {
            const url = this.$page.url;
            return child.exact ? url === child.href : url.startsWith(child.href);
        },

        isGroupOpen(item) {
            if (this.openGroupKey === item.key) return true;
            if (this.openGroupKey === null && this.isItemActive(item)) return true;
            return false;
        },

        toggleGroup(key) {
            if (this.openGroupKey === key) {
                this.openGroupKey = '__none__';
            } else {
                this.openGroupKey = key;
            }
        },

        branchChange() {
            this.form.post('/user_manager/branch/update', {
                onSuccess: () => {
                    this.isBranchSelect = false;
                },
            });
        },

        handleKeydown(event) {
            if (event.key === 'Escape' && this.mobileSidebarOpen) {
                this.closeMobileSidebar();
            }
        },
    },

    mounted() {
        this.form.branch_id = this.$page.props.gbranch ? this.$page.props.gbranch.id : null;
        window.addEventListener('keydown', this.handleKeydown);
    },

    beforeUnmount() {
        window.removeEventListener('keydown', this.handleKeydown);
    },
};
</script>

<template>
    <div class="flex h-[100dvh] bg-slate-100 text-slate-800 overflow-hidden select-none">

        <!-- Mobile Backdrop -->
        <transition
            enter-active-class="transition-opacity duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="mobileSidebarOpen"
                @click="closeMobileSidebar"
                class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-sm lg:hidden"
                aria-hidden="true"
            ></div>
        </transition>

        <!-- Left Navigation Sidebar -->
        <aside
            aria-label="Branch Administrator Navigation"
            :class="[
                'fixed inset-y-0 left-0 z-50 flex flex-col w-[276px] shrink-0 bg-gradient-to-b from-slate-950 via-[#15122b] to-slate-950 text-slate-200 border-r border-white/10 shadow-2xl transition-all duration-300 ease-in-out lg:static lg:shadow-none',
                mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                desktopSidebarOpen ? 'lg:w-[276px]' : 'lg:w-0 lg:overflow-hidden lg:border-r-0'
            ]"
        >
            <!-- User Header -->
            <div class="flex items-center justify-between gap-3 px-4 pt-5 pb-4 border-b border-white/10 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="relative shrink-0">
                        <img
                            src="/user.jpg"
                            :alt="$page.props.auth.user.name"
                            class="w-11 h-11 rounded-full object-cover ring-2 ring-indigo-500/70 shadow-md"
                        />
                        <span class="absolute bottom-0 right-0 block w-3 h-3 rounded-full bg-emerald-400 ring-2 ring-slate-950"></span>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-white truncate">
                            {{ $page.props.auth.user.name }}
                        </p>
                        <span class="inline-flex items-center mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-semibold tracking-wide uppercase bg-indigo-500/20 text-indigo-300 border border-indigo-400/20">
                            Branch Admin
                        </span>
                    </div>
                </div>

                <button
                    type="button"
                    @click="closeMobileSidebar"
                    aria-label="Close navigation menu"
                    class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition-colors"
                >
                    <XMarkIcon class="w-5 h-5" />
                </button>
            </div>

            <!-- Scrollable Navigation Menu -->
            <nav class="flex-1 overflow-y-auto sidebar-scroll px-3 py-4 space-y-5">
                <div v-for="section in navSections" :key="section.label">
                    <p class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-500">
                        {{ section.label }}
                    </p>

                    <ul class="nav-ul">
                        <li v-for="item in section.items" :key="item.key" class="nav-li">
                            <Link
                                v-if="!item.children"
                                :href="item.href"
                                @click="closeMobileSidebar"
                                class="nav-link group"
                                :class="{ active: isItemActive(item) }"
                            >
                                <component
                                    :is="item.icon"
                                    class="w-5 h-5 shrink-0 transition-colors"
                                    :class="isItemActive(item) ? 'text-white' : 'text-slate-400 group-hover:text-indigo-300'"
                                />
                                <span class="truncate">{{ item.label }}</span>
                            </Link>

                            <details
                                v-else
                                class="sidebar-details group"
                                :open="isGroupOpen(item)"
                            >
                                <summary
                                    @click.prevent="toggleGroup(item.key)"
                                    class="nav-link justify-between"
                                    :class="{ active: isItemActive(item) }"
                                >
                                    <span class="flex items-center gap-3 min-w-0">
                                        <component
                                            :is="item.icon"
                                            class="w-5 h-5 shrink-0 transition-colors"
                                            :class="isItemActive(item) ? 'text-white' : 'text-slate-400 group-hover:text-indigo-300'"
                                        />
                                        <span class="truncate">{{ item.label }}</span>
                                    </span>
                                    <ChevronDownIcon
                                        class="w-4 h-4 shrink-0 transition-transform duration-200"
                                        :class="isGroupOpen(item) ? 'rotate-180 text-white' : 'text-slate-500 group-hover:text-slate-300'"
                                    />
                                </summary>

                                <ul class="nav-sec-ul">
                                    <li v-for="child in item.children" :key="child.href">
                                        <Link
                                            :href="child.href"
                                            @click="closeMobileSidebar"
                                            class="nav-sec-link"
                                            :class="{ active: isChildActive(child) }"
                                        >
                                            <span
                                                class="w-1.5 h-1.5 rounded-full shrink-0 transition-colors"
                                                :class="isChildActive(child) ? 'bg-indigo-400' : 'bg-slate-600'"
                                            ></span>
                                            <span class="truncate">{{ child.label }}</span>
                                        </Link>
                                    </li>
                                </ul>
                            </details>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Pinned Footer -->
            <div class="p-3 border-t border-white/10 shrink-0 bg-slate-950/50">
                <Link
                    href="/logout"
                    method="post"
                    as="button"
                    class="flex items-center gap-3 w-full px-3 py-2.5 rounded-xl text-sm font-medium text-rose-300 hover:text-white hover:bg-rose-500/20 transition-all duration-150"
                >
                    <ArrowLeftOnRectangleIcon class="w-5 h-5 shrink-0" />
                    <span>Logout</span>
                </Link>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 h-full overflow-hidden">
            <header class="sticky top-0 z-30 flex items-center justify-between gap-4 px-4 sm:px-6 h-16 bg-white/90 backdrop-blur-md border-b border-slate-200/80 shadow-sm shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        @click="toggleSidebar"
                        aria-label="Toggle navigation sidebar"
                        class="p-2 rounded-xl text-slate-600 hover:text-indigo-700 hover:bg-indigo-50 transition-colors"
                    >
                        <Bars3Icon class="w-5 h-5" />
                    </button>

                    <h1 class="font-bold text-base sm:text-lg tracking-tight text-slate-900 uppercase truncate">
                        {{ $page.props.settings ? $page.props.settings.schoolName : 'School Manager' }}
                    </h1>
                </div>

                <div class="shrink-0">
                    <button
                        v-if="!isBranchSelect"
                        type="button"
                        @click="isBranchSelect = true"
                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/70 transition-colors"
                    >
                        <BuildingOffice2Icon class="w-4 h-4 shrink-0" />
                        <span class="max-w-[140px] sm:max-w-[200px] truncate">
                            {{ $page.props.gbranch ? $page.props.gbranch.name : 'No Branch' }}
                        </span>
                        <ChevronUpDownIcon class="w-3.5 h-3.5 text-indigo-400 shrink-0" />
                    </button>

                    <select
                        v-else
                        @change="branchChange"
                        @blur="isBranchSelect = false"
                        v-model="form.branch_id"
                        class="py-1.5 pl-3 pr-8 text-xs font-medium rounded-xl border-indigo-300 bg-white text-slate-800 focus:ring-2 focus:ring-indigo-500/40 focus:border-indigo-500"
                    >
                        <option v-for="bra in $page.props.gbranches" :key="bra.id" :value="bra.id">
                            {{ bra.name }}
                        </option>
                    </select>
                </div>
            </header>

            <main class="flex-1 overflow-y-auto p-4 sm:p-6">
                <slot></slot>
            </main>
        </div>
    </div>
</template>
