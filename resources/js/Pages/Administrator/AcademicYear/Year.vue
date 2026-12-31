<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    CalendarDaysIcon,
    PlusIcon,
    XMarkIcon,
    PencilSquareIcon,
    TrashIcon,
    MagnifyingGlassIcon,
    CheckCircleIcon,
    LockClosedIcon,
    ArrowTopRightOnSquareIcon
} from '@heroicons/vue/24/outline';

export default {
    components: {
        Administrator,
        Head,
        Link,
        CalendarDaysIcon,
        PlusIcon,
        XMarkIcon,
        PencilSquareIcon,
        TrashIcon,
        MagnifyingGlassIcon,
        CheckCircleIcon,
        LockClosedIcon,
        ArrowTopRightOnSquareIcon,
    },

    props: {
        errors: Object,
    },

    data() {
        return {
            isForm: false,
            searchQuery: '',
            years: [],
            currentPage: 1,
            nextPageUrl: null,
            isLoading: false,
            observer: null,

            tableSchema: [
                { field: 'branch_id', validation: 'required' },
                { field: 'name', validation: 'required' },
                { field: 'from', validation: 'required' },
                { field: 'to', validation: 'required' },
                { field: 'is_admission_closed', validation: 'required' },
                { field: 'is_academic_year_closed', validation: 'required' },
            ],

            form: useForm({
                id: 0,
                model: 'AcademicYear',
                files: '',
                table: [],
                branch_id: this.$page.props.gbranch ? this.$page.props.gbranch.id : null,
                name: '',
                from: '',
                to: '',
                is_admission_closed: 'No',
                is_academic_year_closed: 'No',
            }),

            deleteForm: useForm({
                id: null,
                model: 'AcademicYear',
                files: '',
            }),
        };
    },

    computed: {
        filteredYears() {
            const q = this.searchQuery.trim().toLowerCase();
            if (!q) return this.years;
            return this.years.filter((y) =>
                String(y.name || '').toLowerCase().includes(q) ||
                String(y.from || '').includes(q) ||
                String(y.to || '').includes(q)
            );
        },
    },

    methods: {
        async fetchYears(page = 1, append = false) {
            if (this.isLoading) return;
            this.isLoading = true;

            const gbranch = this.$page.props.gbranch;
            const where = gbranch ? `branch_id,=,${gbranch.id}` : '';
            const url = `/crud/index?model=AcademicYear&page=${page}&rows=20&order_by=id&order=desc&with=branch&where=${where}&whereHas=`;

            try {
                const res = await fetch(url);
                const payload = await res.json();
                this.nextPageUrl = payload.next_page_url;
                this.currentPage = payload.current_page;

                if (append) {
                    const seen = new Set(this.years.map((item) => item.id));
                    const fresh = (payload.data || []).filter((item) => !seen.has(item.id));
                    this.years = [...this.years, ...fresh];
                } else {
                    this.years = payload.data || [];
                }
            } finally {
                this.isLoading = false;
            }
        },

        loadMore() {
            if (!this.isLoading && this.nextPageUrl) {
                this.fetchYears(this.currentPage + 1, true);
            }
        },

        setupObserver() {
            if (this.observer) this.observer.disconnect();
            const sentinel = this.$refs.scrollSentinel;
            if (!sentinel || typeof IntersectionObserver === 'undefined') return;

            this.observer = new IntersectionObserver(
                (entries) => {
                    if (entries[0] && entries[0].isIntersecting) {
                        this.loadMore();
                    }
                },
                { rootMargin: '200px 0px' }
            );
            this.observer.observe(sentinel);
        },

        toggleForm() {
            if (this.isForm) {
                this.closeForm();
            } else {
                this.resetForm();
                this.isForm = true;
                this.$nextTick(() => {
                    const el = document.getElementById('ay-name');
                    if (el) el.focus();
                });
            }
        },

        closeForm() {
            this.isForm = false;
            this.resetForm();
        },

        resetForm() {
            this.form.clearErrors();
            this.form.id = 0;
            this.form.model = 'AcademicYear';
            this.form.files = '';
            this.form.table = this.tableSchema;
            this.form.branch_id = this.$page.props.gbranch ? this.$page.props.gbranch.id : null;
            this.form.name = '';
            this.form.from = '';
            this.form.to = '';
            this.form.is_admission_closed = 'No';
            this.form.is_academic_year_closed = 'No';
        },

        save() {
            const isEditing = this.form.id && this.form.id !== 0;
            this.form.table = this.tableSchema;
            this.form.post('/crud/save', {
                preserveScroll: true,
                onSuccess: () => {
                    if (isEditing) this.isForm = false;
                    this.resetForm();
                    this.fetchYears(1, false);
                },
            });
        },

        editRow(ay) {
            this.form.clearErrors();
            this.form.id = ay.id;
            this.form.model = 'AcademicYear';
            this.form.files = '';
            this.form.table = this.tableSchema;
            this.form.branch_id = ay.branch_id || (this.$page.props.gbranch ? this.$page.props.gbranch.id : null);
            this.form.name = ay.name;
            this.form.from = ay.from;
            this.form.to = ay.to;
            this.form.is_admission_closed = ay.is_admission_closed || 'No';
            this.form.is_academic_year_closed = ay.is_academic_year_closed || 'No';
            this.isForm = true;
            this.$nextTick(() => {
                const el = document.getElementById('ay-name');
                if (el) {
                    el.focus();
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        },

        deleteRow(ay) {
            this.$swal.fire({
                title: 'Delete Academic Year?',
                text: `Are you sure you want to delete "${ay.name}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                cancelButtonText: 'Cancel',
                confirmButtonText: 'Yes, Delete',
            }).then((e) => {
                if (e.isConfirmed) {
                    this.deleteForm.id = ay.id;
                    this.deleteForm.model = 'AcademicYear';
                    this.deleteForm.files = '';
                    this.deleteForm.post('/crud/delete', {
                        preserveScroll: true,
                        onFinish: () => {
                            this.fetchYears(1, false);
                        },
                    });
                }
            });
        },

        formatDate(dateStr) {
            if (!dateStr) return 'Not set';
            const d = new Date(dateStr + 'T00:00:00');
            if (isNaN(d.getTime())) return dateStr;
            return d.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
        },
    },

    created() {
        this.form.table = this.tableSchema;
        this.fetchYears(1, false);
    },

    mounted() {
        this.setupObserver();
    },

    beforeUnmount() {
        if (this.observer) this.observer.disconnect();
    },
};
</script>

<template>
    <Head title="Academic Year" />

    <Administrator>
        <div class="w-full space-y-6">
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
                <!-- Header -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Academic Year Manager</h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                {{ years.length }}
                            </span>
                        </div>
                        <p class="text-sm text-slate-500 mt-0.5">Define academic terms, date ranges, and admission/session status.</p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                        <search class="relative">
                            <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                v-model="searchQuery"
                                type="search"
                                placeholder="Search academic years..."
                                aria-label="Search academic years"
                                class="w-full sm:w-56 pl-9 pr-3 py-2 text-sm rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all"
                            />
                        </search>

                        <button
                            type="button"
                            @click="toggleForm"
                            :aria-expanded="isForm"
                            aria-controls="academicYearForm"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-colors whitespace-nowrap"
                            :class="isForm ? 'bg-slate-100 text-slate-700 hover:bg-slate-200' : 'bg-indigo-600 text-white hover:bg-indigo-700'"
                        >
                            <XMarkIcon v-if="isForm" class="w-4 h-4" />
                            <PlusIcon v-else class="w-4 h-4" />
                            <span>{{ isForm ? 'Close Form' : 'Add Academic Year' }}</span>
                        </button>
                    </div>
                </div>

                <!-- Add / Edit Form -->
                <div v-if="isForm" id="academicYearForm" class="mt-6 bg-slate-50/80 border border-slate-200 rounded-2xl p-5">
                    <h2 id="ay-form-heading" class="text-base font-bold text-slate-900 mb-4">
                        {{ form.id === 0 ? 'Add New Academic Year' : 'Update Academic Year' }}
                    </h2>

                    <form @submit.prevent="save" aria-labelledby="ay-form-heading" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div>
                                <label for="ay-branch" class="block text-sm font-medium text-slate-700 mb-1.5">Branch</label>
                                <select
                                    id="ay-branch"
                                    v-model="form.branch_id"
                                    class="w-full rounded-xl border border-slate-300 bg-slate-100 px-3.5 py-2.5 text-sm text-slate-700"
                                >
                                    <option v-if="$page.props.gbranch" :value="$page.props.gbranch.id">
                                        {{ $page.props.gbranch.name }}
                                    </option>
                                </select>
                            </div>

                            <div class="lg:col-span-2">
                                <label for="ay-name" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Academic Year Name <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="ay-name"
                                    type="text"
                                    v-model="form.name"
                                    required
                                    placeholder="e.g. 2026-2027"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.name || errors?.name" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.name || errors.name }}
                                </p>
                            </div>

                            <div>
                                <label for="ay-from" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    From Date <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="ay-from"
                                    type="date"
                                    v-model="form.from"
                                    required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                            </div>

                            <div>
                                <label for="ay-to" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    To Date <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="ay-to"
                                    type="date"
                                    v-model="form.to"
                                    required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="ay-adm-closed" class="block text-sm font-medium text-slate-700 mb-1.5">Admission Closed</label>
                                    <select
                                        id="ay-adm-closed"
                                        v-model="form.is_admission_closed"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                    >
                                        <option value="No">No (Open)</option>
                                        <option value="Yes">Yes (Closed)</option>
                                    </select>
                                </div>

                                <div>
                                    <label for="ay-year-closed" class="block text-sm font-medium text-slate-700 mb-1.5">Year Closed</label>
                                    <select
                                        id="ay-year-closed"
                                        v-model="form.is_academic_year_closed"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                    >
                                        <option value="No">No (Active)</option>
                                        <option value="Yes">Yes (Closed)</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200">
                            <button
                                type="button"
                                @click="closeForm"
                                class="px-4 py-2 rounded-xl text-sm font-medium text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 transition-colors"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="px-5 py-2 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 shadow-sm transition-colors"
                            >
                                {{ form.processing ? 'Saving...' : (form.id === 0 ? 'Add Academic Year' : 'Update Academic Year') }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Full-Width Academic Years Cards -->
                <div v-if="filteredYears.length > 0" class="mt-6 grid grid-cols-1 gap-3">
                    <article
                        v-for="ay in filteredYears"
                        :key="ay.id"
                        class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 sm:p-5 rounded-xl border border-slate-200 bg-white hover:border-indigo-200 hover:shadow-sm transition-all duration-150"
                    >
                        <div class="flex items-start sm:items-center gap-3.5 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center shrink-0">
                                <CalendarDaysIcon class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-bold text-slate-900">{{ ay.name }}</h3>
                                    <span
                                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
                                        :class="ay.is_academic_year_closed === 'No' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'"
                                    >
                                        <CheckCircleIcon v-if="ay.is_academic_year_closed === 'No'" class="w-3.5 h-3.5" />
                                        <LockClosedIcon v-else class="w-3.5 h-3.5" />
                                        {{ ay.is_academic_year_closed === 'No' ? 'Active Session' : 'Session Closed' }}
                                    </span>
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
                                        :class="ay.is_admission_closed === 'No' ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-rose-50 text-rose-700 border-rose-200'"
                                    >
                                        {{ ay.is_admission_closed === 'No' ? 'Admissions Open' : 'Admissions Closed' }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1">
                                    {{ formatDate(ay.from) }} – {{ formatDate(ay.to) }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <Link
                                href="/academic_year/calendar"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/70 transition-colors mr-1"
                            >
                                <span>Manage Calendars</span>
                                <ArrowTopRightOnSquareIcon class="w-3.5 h-3.5" />
                            </Link>
                            <button
                                type="button"
                                @click="editRow(ay)"
                                title="Edit Academic Year"
                                aria-label="Edit Academic Year"
                                class="p-2 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-amber-50 transition-colors"
                            >
                                <PencilSquareIcon class="w-4 h-4" />
                            </button>
                            <button
                                type="button"
                                @click="deleteRow(ay)"
                                title="Delete Academic Year"
                                aria-label="Delete Academic Year"
                                class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                            >
                                <TrashIcon class="w-4 h-4" />
                            </button>
                        </div>
                    </article>
                </div>

                <!-- Empty State -->
                <div v-else-if="!isLoading" class="mt-6 text-center py-12 px-4 rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/50">
                    <CalendarDaysIcon class="w-10 h-10 text-slate-300 mx-auto mb-3" />
                    <h3 class="text-sm font-semibold text-slate-700">No academic years found</h3>
                    <p class="text-xs text-slate-500 mt-1">Click "Add Academic Year" to create your first academic term.</p>
                </div>

                <!-- Infinite Scroll Sentinel -->
                <div ref="scrollSentinel" class="mt-4 py-3 flex items-center justify-center">
                    <div v-if="isLoading" class="inline-flex items-center gap-2 text-xs font-semibold text-indigo-600">
                        <span class="w-4 h-4 rounded-full border-2 border-indigo-600 border-t-transparent animate-spin"></span>
                        <span>Loading academic years...</span>
                    </div>
                    <span v-else-if="years.length > 0" class="text-xs text-slate-400">
                        Showing all {{ filteredYears.length }} academic year(s)
                    </span>
                </div>
            </section>
        </div>
    </Administrator>
</template>
