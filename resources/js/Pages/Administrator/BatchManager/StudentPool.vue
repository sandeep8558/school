<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head } from '@inertiajs/vue3';
import {
    MagnifyingGlassIcon,
    UsersIcon,
    ArrowsRightLeftIcon,
    ChartBarIcon,
    ChevronDownIcon,
    ChevronUpIcon,
} from '@heroicons/vue/24/outline';

export default {
    components: {
        Administrator,
        Head,
        MagnifyingGlassIcon,
        UsersIcon,
        ArrowsRightLeftIcon,
        ChartBarIcon,
        ChevronDownIcon,
        ChevronUpIcon,
    },

    props: {
        errors: Object,
        academic_years: [Array, Object],
        grades: [Array, Object],
        houses: [Array, Object],
        first_languages: [Array, Object],
        second_languages: [Array, Object],
        third_languages: [Array, Object],
    },

    data() {
        return {
            search: {
                academic_year_id: '',
                grade_id: '',
                batch_id: '',
                query: '',
            },
            students: [],
            dragged_student: null,
            dragOverTarget: null,
            isLoading: false,
            expandedStats: {},
        };
    },

    computed: {
        today() {
            const d = new Date();
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        },

        batches() {
            const result = [];
            if (this.search.academic_year_id !== '') {
                (this.academic_years || []).forEach((ay) => {
                    if (ay.id == this.search.academic_year_id) {
                        (ay.batches || []).forEach((b) => {
                            if (this.search.grade_id == b.grade_id) {
                                if (this.search.batch_id == b.id || this.search.batch_id === '') {
                                    result.push(b);
                                }
                            }
                        });
                    }
                });
            }
            return result;
        },

        batchSelect() {
            const result = [];
            if (this.search.academic_year_id !== '') {
                (this.academic_years || []).forEach((ay) => {
                    if (ay.id == this.search.academic_year_id) {
                        (ay.batches || []).forEach((b) => {
                            if (this.search.grade_id == b.grade_id) {
                                result.push(b);
                            }
                        });
                    }
                });
            }
            return result;
        },

        filteredStudents() {
            const q = (this.search.query || '').trim().toLowerCase();
            if (!q) return this.students;
            return this.students.filter((stu) => (stu.full_name || '').toLowerCase().includes(q));
        },
    },

    methods: {
        toggleStats(key) {
            this.expandedStats[key] = !this.expandedStats[key];
        },

        onDragStart(student) {
            this.dragged_student = student;
        },

        onDragEnd() {
            this.dragged_student = null;
            this.dragOverTarget = null;
        },

        onDragOver(e, targetKey) {
            e.preventDefault();
            this.dragOverTarget = targetKey;
        },

        onDragLeave(targetKey) {
            if (this.dragOverTarget === targetKey) {
                this.dragOverTarget = null;
            }
        },

        onDrop(batchId) {
            this.dragOverTarget = null;
            if (this.dragged_student != null) {
                const formData = {
                    dropped_batch_id: batchId,
                    dragged_batch_id: this.dragged_student.batch_id,
                    batch_student_id: this.dragged_student.bsid,
                    student_id: this.dragged_student.id,
                };
                if (formData.dragged_batch_id != formData.dropped_batch_id) {
                    this.allocate(formData);
                }
                this.dragged_student = null;
            }
        },

        moveStudent(student, targetBatchId) {
            const target = targetBatchId === '' ? null : Number(targetBatchId);
            if (student.batch_id == target) return;
            this.allocate({
                dropped_batch_id: target,
                dragged_batch_id: student.batch_id,
                batch_student_id: student.bsid,
                student_id: student.id,
            });
        },

        async allocate(formData) {
            const payload = Object.assign({ _token: this.$page.props.csrf_token }, formData);
            await fetch('/batch_manager/allocate_student', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            await this.getStudents();
        },

        getBatchStudents(batch_id) {
            return this.filteredStudents.filter((stu) => stu.batch_id == batch_id);
        },

        getAllBatchStudents(batch_id) {
            return this.students.filter((stu) => stu.batch_id == batch_id);
        },

        async getStudents() {
            if (this.search.academic_year_id !== '' && this.search.grade_id !== '') {
                this.isLoading = true;
                try {
                    const payload = Object.assign({ _token: this.$page.props.csrf_token }, {
                        academic_year_id: this.search.academic_year_id,
                        grade_id: this.search.grade_id,
                        batch_id: this.search.batch_id,
                    });
                    const res = await fetch('/batch_manager/students', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload),
                    });
                    this.students = await res.json();
                } finally {
                    this.isLoading = false;
                }
            } else {
                this.students = [];
            }
        },

        getLength(arr, key, val) {
            return arr.filter((elm) => elm[key] == val).length;
        },

        getLengthMF(arr, key, val) {
            return {
                total: arr.filter((elm) => elm[key] == val).length,
                male: arr.filter((elm) => elm[key] == val && elm.gender === 'Male').length,
                female: arr.filter((elm) => elm[key] == val && elm.gender === 'Female').length,
            };
        },

        onGradeChange() {
            this.search.batch_id = '';
            this.getStudents();
        },

        setDefaults() {
            const years = this.academic_years || [];
            if (years.length) {
                const current = years.find(
                    (ay) => new Date(this.today) >= new Date(ay.from) && new Date(this.today) <= new Date(ay.to)
                );
                this.search.academic_year_id = (current || years[0]).id;
            }
            const gradeList = this.grades || [];
            if (gradeList.length) {
                this.search.grade_id = gradeList[0].id;
            }
        },
    },

    created() {
        this.setDefaults();
        this.getStudents();
    },
};
</script>

<template>
    <Head title="Student Pool" />
    <Administrator>
        <div class="w-full space-y-5">
            <!-- Header & Filters -->
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Student Pool</h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                {{ students.length }} Total Students
                            </span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200/70">
                                {{ getAllBatchStudents(null).length }} Unallocated
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                            Drag and drop students between batches and the unallocated pool, or use the quick-move selector.
                        </p>
                    </div>
                </div>

                <!-- Filter Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Academic Year</label>
                        <select
                            @change="onGradeChange"
                            v-model="search.academic_year_id"
                            class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Select Academic Year</option>
                            <option v-for="ay in academic_years" :key="ay.id" :value="ay.id">{{ ay.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Grade</label>
                        <select
                            @change="onGradeChange"
                            v-model="search.grade_id"
                            class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Select Grade</option>
                            <option v-for="gr in grades" :key="gr.id" :value="gr.id">{{ gr.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Batch</label>
                        <select
                            @change="getStudents"
                            v-model="search.batch_id"
                            class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">All Batches</option>
                            <option v-for="ba in batchSelect" :key="ba.id" :value="ba.id">
                                {{ ba.grade?.name }} - {{ ba.division?.name }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Find Student</label>
                        <div class="relative">
                            <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                type="text"
                                v-model="search.query"
                                placeholder="Search student name..."
                                class="w-full pl-10 rounded-xl border-slate-200 text-sm text-slate-800 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>
                    </div>
                </div>
            </section>

            <!-- Loading State -->
            <div v-if="isLoading" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-10 text-center">
                <div class="w-7 h-7 border-2 border-indigo-600 border-t-transparent rounded-full animate-spin mx-auto mb-3"></div>
                <p class="text-sm font-medium text-slate-600">Loading students...</p>
            </div>

            <!-- Prompt to select -->
            <div
                v-else-if="!search.academic_year_id || !search.grade_id"
                class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-10 text-center"
            >
                <UsersIcon class="w-10 h-10 text-slate-300 mx-auto mb-3" />
                <p class="text-sm font-semibold text-slate-700">Select an Academic Year and Grade</p>
                <p class="text-xs text-slate-500 mt-1">Choose both filters above to manage batch student allocations.</p>
            </div>

            <!-- Workarea -->
            <div v-else class="grid grid-cols-1 xl:grid-cols-2 gap-5 items-start">
                <!-- Left: Allocated Batches -->
                <div class="space-y-5">
                    <div
                        v-if="batches.length === 0"
                        class="bg-white rounded-2xl border border-dashed border-slate-300 p-8 text-center"
                    >
                        <p class="text-sm font-semibold text-slate-700">No active batches for this grade</p>
                        <p class="text-xs text-slate-500 mt-1">Create a batch on the Batches page first to allocate students.</p>
                    </div>

                    <section
                        v-for="batch in batches"
                        :key="batch.id"
                        @drop="onDrop(batch.id)"
                        @dragover="onDragOver($event, batch.id)"
                        @dragleave="onDragLeave(batch.id)"
                        class="bg-white rounded-2xl border shadow-sm transition-all overflow-hidden"
                        :class="dragOverTarget === batch.id ? 'border-indigo-500 ring-2 ring-indigo-500/30 bg-indigo-50/20' : 'border-slate-200/80'"
                    >
                        <!-- Batch Header -->
                        <div class="flex items-center justify-between gap-3 px-5 py-4 bg-slate-50/90 border-b border-slate-100">
                            <div>
                                <h2 class="text-base font-bold text-slate-900">
                                    {{ batch.grade?.name }} — {{ batch.division?.name }}
                                </h2>
                                <div class="flex items-center gap-2 mt-1 flex-wrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                        Total: {{ getAllBatchStudents(batch.id).length }}
                                    </span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200/70">
                                        M: {{ getLength(getAllBatchStudents(batch.id), 'gender', 'Male') }}
                                    </span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200/70">
                                        F: {{ getLength(getAllBatchStudents(batch.id), 'gender', 'Female') }}
                                    </span>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="toggleStats('batch_' + batch.id)"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 bg-white border border-slate-200 hover:border-indigo-300 hover:text-indigo-600 transition-colors"
                            >
                                <ChartBarIcon class="w-4 h-4" />
                                Breakdown
                                <ChevronUpIcon v-if="expandedStats['batch_' + batch.id]" class="w-3.5 h-3.5" />
                                <ChevronDownIcon v-else class="w-3.5 h-3.5" />
                            </button>
                        </div>

                        <!-- Collapsible Breakdown Table -->
                        <div v-if="expandedStats['batch_' + batch.id]" class="px-5 py-3 bg-slate-50/50 border-b border-slate-100">
                            <div class="overflow-x-auto rounded-xl border border-slate-200/80 bg-white">
                                <table class="w-full text-xs">
                                    <thead>
                                        <tr class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
                                            <th class="py-2 px-3 text-left font-semibold">Category</th>
                                            <th class="py-2 px-2 text-center font-semibold w-16">M</th>
                                            <th class="py-2 px-2 text-center font-semibold w-16">F</th>
                                            <th class="py-2 px-2 text-center font-semibold w-16">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <tr
                                            v-for="house in houses"
                                            :key="'bh-' + house.id"
                                            :set="a = getLengthMF(getAllBatchStudents(batch.id), 'house', house.name)"
                                        >
                                            <td class="py-1.5 px-3 font-medium">
                                                <span
                                                    class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold"
                                                    :style="{ backgroundColor: house.bg, color: house.txt }"
                                                >
                                                    {{ house.name }}
                                                </span>
                                            </td>
                                            <td class="py-1.5 px-2 text-center text-slate-600">{{ a.male }}</td>
                                            <td class="py-1.5 px-2 text-center text-slate-600">{{ a.female }}</td>
                                            <td class="py-1.5 px-2 text-center font-semibold text-slate-800">{{ a.total }}</td>
                                        </tr>
                                        <tr
                                            v-for="fl in first_languages"
                                            :key="'bfl-' + fl.id"
                                            :set="a = getLengthMF(getAllBatchStudents(batch.id), 'first_language', fl.language)"
                                        >
                                            <td class="py-1.5 px-3 text-slate-700">FL — {{ fl.language }}</td>
                                            <td class="py-1.5 px-2 text-center text-slate-600">{{ a.male }}</td>
                                            <td class="py-1.5 px-2 text-center text-slate-600">{{ a.female }}</td>
                                            <td class="py-1.5 px-2 text-center font-semibold text-slate-800">{{ a.total }}</td>
                                        </tr>
                                        <tr
                                            v-for="sl in second_languages"
                                            :key="'bsl-' + sl.id"
                                            :set="a = getLengthMF(getAllBatchStudents(batch.id), 'second_language', sl.language)"
                                        >
                                            <td class="py-1.5 px-3 text-slate-700">SL — {{ sl.language }}</td>
                                            <td class="py-1.5 px-2 text-center text-slate-600">{{ a.male }}</td>
                                            <td class="py-1.5 px-2 text-center text-slate-600">{{ a.female }}</td>
                                            <td class="py-1.5 px-2 text-center font-semibold text-slate-800">{{ a.total }}</td>
                                        </tr>
                                        <tr
                                            v-for="tl in third_languages"
                                            :key="'btl-' + tl.id"
                                            :set="a = getLengthMF(getAllBatchStudents(batch.id), 'third_language', tl.language)"
                                        >
                                            <td class="py-1.5 px-3 text-slate-700">TL — {{ tl.language }}</td>
                                            <td class="py-1.5 px-2 text-center text-slate-600">{{ a.male }}</td>
                                            <td class="py-1.5 px-2 text-center text-slate-600">{{ a.female }}</td>
                                            <td class="py-1.5 px-2 text-center font-semibold text-slate-800">{{ a.total }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Student Cards in Batch -->
                        <div class="p-4 space-y-2.5 min-h-[120px]">
                            <div
                                v-if="getBatchStudents(batch.id).length === 0"
                                class="rounded-xl border border-dashed border-slate-200 py-6 text-center text-xs text-slate-400"
                            >
                                Drop students here to assign them to {{ batch.grade?.name }} - {{ batch.division?.name }}
                            </div>

                            <div
                                v-for="stu in getBatchStudents(batch.id)"
                                :key="stu.id"
                                draggable="true"
                                @dragstart="onDragStart(stu)"
                                @dragend="onDragEnd"
                                class="w-full rounded-xl border border-slate-200/90 bg-white hover:border-indigo-300 hover:shadow-sm p-3 cursor-grab active:cursor-grabbing transition-all"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span
                                            class="w-7 h-7 rounded-lg text-xs font-bold flex items-center justify-center shrink-0"
                                            :class="stu.gender === 'Male' ? 'bg-sky-100 text-sky-700' : 'bg-rose-100 text-rose-700'"
                                        >
                                            {{ stu.gender ? stu.gender[0] : '?' }}
                                        </span>
                                        <span class="text-sm font-semibold text-slate-800 truncate">{{ stu.full_name }}</span>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <span
                                            v-if="stu.house"
                                            class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold"
                                            :style="{ backgroundColor: stu.bg, color: stu.txt }"
                                        >
                                            {{ stu.house }}
                                        </span>
                                        <select
                                            :value="batch.id"
                                            @change="moveStudent(stu, $event.target.value)"
                                            aria-label="Move student to batch"
                                            class="rounded-lg border-slate-200 text-xs py-1 pl-2 pr-6 text-slate-600 focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                            <option value="">Unallocated</option>
                                            <option v-for="ba in batchSelect" :key="'mv-' + ba.id" :value="ba.id">
                                                {{ ba.grade?.name }} - {{ ba.division?.name }}
                                            </option>
                                        </select>
                                    </div>
                                </div>

                                <div class="flex items-center gap-1.5 flex-wrap mt-2 pl-9">
                                    <span v-if="stu.first_language" class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-600">
                                        FL: {{ stu.first_language }}
                                    </span>
                                    <span v-if="stu.second_language" class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-600">
                                        SL: {{ stu.second_language }}
                                    </span>
                                    <span v-if="stu.third_language" class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-600">
                                        TL: {{ stu.third_language }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Right: Unallocated Students Pool (Sticky on Desktop) -->
                <section
                    @drop="onDrop(null)"
                    @dragover="onDragOver($event, 'unallocated')"
                    @dragleave="onDragLeave('unallocated')"
                    class="bg-white rounded-2xl border shadow-sm transition-all overflow-hidden xl:sticky xl:top-4 xl:max-h-[calc(100vh-8rem)] flex flex-col"
                    :class="dragOverTarget === 'unallocated' ? 'border-amber-500 ring-2 ring-amber-500/30 bg-amber-50/20' : 'border-slate-200/80'"
                >
                    <!-- Header -->
                    <div class="flex items-center justify-between gap-3 px-5 py-4 bg-amber-50/60 border-b border-amber-200/60 shrink-0">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Unallocated Students</h2>
                            <div class="flex items-center gap-2 mt-1 flex-wrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200/80">
                                    Total: {{ getAllBatchStudents(null).length }}
                                </span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200/70">
                                    M: {{ getLength(getAllBatchStudents(null), 'gender', 'Male') }}
                                </span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200/70">
                                    F: {{ getLength(getAllBatchStudents(null), 'gender', 'Female') }}
                                </span>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="toggleStats('unallocated')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 bg-white border border-slate-200 hover:border-indigo-300 hover:text-indigo-600 transition-colors"
                        >
                            <ChartBarIcon class="w-4 h-4" />
                            Breakdown
                            <ChevronUpIcon v-if="expandedStats.unallocated" class="w-3.5 h-3.5" />
                            <ChevronDownIcon v-else class="w-3.5 h-3.5" />
                        </button>
                    </div>

                    <!-- Collapsible Breakdown -->
                    <div v-if="expandedStats.unallocated" class="px-5 py-3 bg-slate-50/50 border-b border-slate-100 shrink-0">
                        <div class="overflow-x-auto rounded-xl border border-slate-200/80 bg-white">
                            <table class="w-full text-xs">
                                <thead>
                                    <tr class="bg-slate-50 text-slate-500 border-b border-slate-200/80">
                                        <th class="py-2 px-3 text-left font-semibold">Category</th>
                                        <th class="py-2 px-2 text-center font-semibold w-16">M</th>
                                        <th class="py-2 px-2 text-center font-semibold w-16">F</th>
                                        <th class="py-2 px-2 text-center font-semibold w-16">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr
                                        v-for="house in houses"
                                        :key="'uh-' + house.id"
                                        :set="a = getLengthMF(getAllBatchStudents(null), 'house', house.name)"
                                    >
                                        <td class="py-1.5 px-3 font-medium">
                                            <span
                                                class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold"
                                                :style="{ backgroundColor: house.bg, color: house.txt }"
                                            >
                                                {{ house.name }}
                                            </span>
                                        </td>
                                        <td class="py-1.5 px-2 text-center text-slate-600">{{ a.male }}</td>
                                        <td class="py-1.5 px-2 text-center text-slate-600">{{ a.female }}</td>
                                        <td class="py-1.5 px-2 text-center font-semibold text-slate-800">{{ a.total }}</td>
                                    </tr>
                                    <tr
                                        v-for="fl in first_languages"
                                        :key="'ufl-' + fl.id"
                                        :set="a = getLengthMF(getAllBatchStudents(null), 'first_language', fl.language)"
                                    >
                                        <td class="py-1.5 px-3 text-slate-700">FL — {{ fl.language }}</td>
                                        <td class="py-1.5 px-2 text-center text-slate-600">{{ a.male }}</td>
                                        <td class="py-1.5 px-2 text-center text-slate-600">{{ a.female }}</td>
                                        <td class="py-1.5 px-2 text-center font-semibold text-slate-800">{{ a.total }}</td>
                                    </tr>
                                    <tr
                                        v-for="sl in second_languages"
                                        :key="'usl-' + sl.id"
                                        :set="a = getLengthMF(getAllBatchStudents(null), 'second_language', sl.language)"
                                    >
                                        <td class="py-1.5 px-3 text-slate-700">SL — {{ sl.language }}</td>
                                        <td class="py-1.5 px-2 text-center text-slate-600">{{ a.male }}</td>
                                        <td class="py-1.5 px-2 text-center text-slate-600">{{ a.female }}</td>
                                        <td class="py-1.5 px-2 text-center font-semibold text-slate-800">{{ a.total }}</td>
                                    </tr>
                                    <tr
                                        v-for="tl in third_languages"
                                        :key="'utl-' + tl.id"
                                        :set="a = getLengthMF(getAllBatchStudents(null), 'third_language', tl.language)"
                                    >
                                        <td class="py-1.5 px-3 text-slate-700">TL — {{ tl.language }}</td>
                                        <td class="py-1.5 px-2 text-center text-slate-600">{{ a.male }}</td>
                                        <td class="py-1.5 px-2 text-center text-slate-600">{{ a.female }}</td>
                                        <td class="py-1.5 px-2 text-center font-semibold text-slate-800">{{ a.total }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Scrollable Unallocated Student Cards -->
                    <div class="p-4 space-y-2.5 overflow-y-auto flex-1 min-h-[160px]">
                        <div
                            v-if="getBatchStudents(null).length === 0"
                            class="rounded-xl border border-dashed border-slate-200 py-8 text-center text-xs text-slate-400"
                        >
                            All students in this grade have been allocated to a batch.
                        </div>

                        <div
                            v-for="stu in getBatchStudents(null)"
                            :key="stu.id"
                            draggable="true"
                            @dragstart="onDragStart(stu)"
                            @dragend="onDragEnd"
                            class="w-full rounded-xl border border-slate-200/90 bg-white hover:border-indigo-300 hover:shadow-sm p-3 cursor-grab active:cursor-grabbing transition-all"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span
                                        class="w-7 h-7 rounded-lg text-xs font-bold flex items-center justify-center shrink-0"
                                        :class="stu.gender === 'Male' ? 'bg-sky-100 text-sky-700' : 'bg-rose-100 text-rose-700'"
                                    >
                                        {{ stu.gender ? stu.gender[0] : '?' }}
                                    </span>
                                    <span class="text-sm font-semibold text-slate-800 truncate">{{ stu.full_name }}</span>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <span
                                        v-if="stu.house"
                                        class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold"
                                        :style="{ backgroundColor: stu.bg, color: stu.txt }"
                                    >
                                        {{ stu.house }}
                                    </span>
                                    <select
                                        value=""
                                        @change="moveStudent(stu, $event.target.value)"
                                        aria-label="Assign student to batch"
                                        class="rounded-lg border-slate-200 text-xs py-1 pl-2 pr-6 text-slate-600 focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        <option value="">Assign batch...</option>
                                        <option v-for="ba in batchSelect" :key="'umv-' + ba.id" :value="ba.id">
                                            {{ ba.grade?.name }} - {{ ba.division?.name }}
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="flex items-center gap-1.5 flex-wrap mt-2 pl-9">
                                <span v-if="stu.first_language" class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-600">
                                    FL: {{ stu.first_language }}
                                </span>
                                <span v-if="stu.second_language" class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-600">
                                    SL: {{ stu.second_language }}
                                </span>
                                <span v-if="stu.third_language" class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-600">
                                    TL: {{ stu.third_language }}
                                </span>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </Administrator>
</template>
