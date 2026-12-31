<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head } from '@inertiajs/vue3';
import {
    MagnifyingGlassIcon,
    UsersIcon,
    BookOpenIcon,
    ClockIcon,
} from '@heroicons/vue/24/outline';

export default {
    components: {
        Administrator,
        Head,
        MagnifyingGlassIcon,
        UsersIcon,
        BookOpenIcon,
        ClockIcon,
    },

    props: {
        academic_years: [Array, Object],
        grades: [Array, Object],
    },

    data() {
        return {
            search: {
                academic_year_id: '',
                grade_id: '',
                batch_id: '',
                query: '',
            },
            staff: [],
            isLoading: false,
        };
    },

    computed: {
        today() {
            const d = new Date();
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        },

        filteredStaff() {
            const q = (this.search.query || '').trim().toLowerCase();
            if (!q) return this.staff;
            return this.staff.filter((st) => {
                if ((st.full_name || '').toLowerCase().includes(q)) return true;
                return (st.batch_teachers || []).some(
                    (bt) =>
                        (bt.subject || '').toLowerCase().includes(q) ||
                        (bt.grade || '').toLowerCase().includes(q) ||
                        (bt.div || '').toLowerCase().includes(q)
                );
            });
        },

        totalLectures() {
            return this.filteredStaff.reduce((sum, st) => sum + Number(st.total || 0), 0);
        },
    },

    methods: {
        initials(name) {
            if (!name) return '?';
            return name
                .split(' ')
                .filter(Boolean)
                .slice(0, 2)
                .map((p) => p[0].toUpperCase())
                .join('');
        },

        setDefaultAcademicYear() {
            const years = this.academic_years || [];
            if (!years.length) return;
            const current = years.find(
                (ay) => new Date(this.today) >= new Date(ay.from) && new Date(this.today) <= new Date(ay.to)
            );
            this.search.academic_year_id = (current || years[0]).id;
        },

        async getStaff() {
            if (!this.search.academic_year_id) {
                this.staff = [];
                return;
            }
            this.isLoading = true;
            try {
                const res = await fetch('/batch_manager/fetch_teachers', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        _token: this.$page.props.csrf_token,
                        academic_year_id: this.search.academic_year_id,
                        grade_id: this.search.grade_id,
                        batch_id: this.search.batch_id,
                    }),
                });
                this.staff = await res.json();
            } finally {
                this.isLoading = false;
            }
        },
    },

    created() {
        this.setDefaultAcademicYear();
        if (this.search.academic_year_id) {
            this.getStaff();
        }
    },
};
</script>

<template>
    <Head title="Batch Teachers" />
    <Administrator>
        <div class="w-full space-y-5">
            <!-- Header & Filter Card -->
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Batch Teachers</h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                {{ filteredStaff.length }} {{ filteredStaff.length === 1 ? 'Teacher' : 'Teachers' }}
                            </span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/70">
                                {{ totalLectures }} Lectures / Week
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                            Review weekly teaching workload and batch subject assignments across staff members.
                        </p>
                    </div>
                </div>

                <!-- Filters -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-5">
                    <div>
                        <label for="ay_select" class="block text-xs font-semibold text-slate-600 mb-1.5">Academic Year</label>
                        <select
                            id="ay_select"
                            @change="getStaff"
                            v-model="search.academic_year_id"
                            class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Select Academic Year</option>
                            <option v-for="ay in academic_years" :key="ay.id" :value="ay.id">{{ ay.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="teacher_search" class="block text-xs font-semibold text-slate-600 mb-1.5">Search Teacher or Subject</label>
                        <div class="relative">
                            <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                id="teacher_search"
                                type="text"
                                v-model="search.query"
                                placeholder="Filter by teacher, grade, or subject..."
                                class="w-full pl-10 rounded-xl border-slate-200 text-sm text-slate-800 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>
                    </div>
                </div>
            </section>

            <!-- Loading State -->
            <div v-if="isLoading" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-10 text-center">
                <div class="w-7 h-7 border-2 border-indigo-600 border-t-transparent rounded-full animate-spin mx-auto mb-3"></div>
                <p class="text-sm font-medium text-slate-600">Loading teacher workloads...</p>
            </div>

            <!-- Empty State -->
            <div v-else-if="filteredStaff.length === 0" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-10 text-center">
                <UsersIcon class="w-10 h-10 text-slate-300 mx-auto mb-3" />
                <p class="text-sm font-semibold text-slate-700">No teacher assignments found</p>
                <p class="text-xs text-slate-500 mt-1">
                    {{ search.academic_year_id ? 'Assign teachers to batches on the Batches page to see workload summaries here.' : 'Select an academic year above to view teacher assignments.' }}
                </p>
            </div>

            <!-- Full-width Teacher Cards -->
            <div v-else class="grid grid-cols-1 gap-4">
                <section
                    v-for="st in filteredStaff"
                    :key="st.id"
                    class="w-full bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden"
                >
                    <!-- Teacher Header -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-5 py-4 bg-slate-50/80 border-b border-slate-100">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white font-bold text-sm flex items-center justify-center shrink-0">
                                {{ initials(st.full_name) }}
                            </div>
                            <div class="min-w-0">
                                <h2 class="text-sm sm:text-base font-bold text-slate-900 truncate">{{ st.full_name }}</h2>
                                <p class="text-xs text-slate-500">
                                    {{ (st.batch_teachers || []).length }} {{ (st.batch_teachers || []).length === 1 ? 'assignment' : 'assignments' }}
                                </p>
                            </div>
                        </div>

                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/70 self-start sm:self-center shrink-0">
                            <ClockIcon class="w-3.5 h-3.5" />
                            {{ st.total || 0 }} Lectures / Week
                        </span>
                    </div>

                    <!-- Assignments List -->
                    <div class="divide-y divide-slate-100">
                        <div
                            v-for="bt in st.batch_teachers"
                            :key="bt.id"
                            class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-5 py-3 hover:bg-slate-50/70 transition-colors"
                        >
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-violet-50 text-violet-700 border border-violet-200/70">
                                    {{ bt.grade }} — {{ bt.div }}
                                </span>
                                <span class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-800">
                                    <BookOpenIcon class="w-4 h-4 text-slate-400" />
                                    {{ bt.subject }}
                                </span>
                            </div>

                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/70 self-start sm:self-center">
                                {{ bt.lectures_per_week }} / wk
                            </span>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </Administrator>
</template>
