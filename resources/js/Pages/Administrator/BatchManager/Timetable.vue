<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    CalendarDaysIcon,
    ClockIcon,
    SparklesIcon,
    UsersIcon,
} from '@heroicons/vue/24/outline';

export default {
    components: {
        Administrator,
        Head,
        CalendarDaysIcon,
        ClockIcon,
        SparklesIcon,
        UsersIcon,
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
            },
            days: [
                { is: false, short: 'Mon', text: 'Monday' },
                { is: false, short: 'Tue', text: 'Tuesday' },
                { is: false, short: 'Wed', text: 'Wednesday' },
                { is: false, short: 'Thu', text: 'Thursday' },
                { is: false, short: 'Fri', text: 'Friday' },
                { is: false, short: 'Sat', text: 'Saturday' },
                { is: false, short: 'Sun', text: 'Sunday' },
            ],
            firstLectureByClassTeacher: true,
            deleteOldAndCreateNew: true,
            isGenerating: false,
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
                            const gradeMatch = this.search.grade_id === '' || this.search.grade_id == b.grade_id;
                            const batchMatch = this.search.batch_id === '' || this.search.batch_id == b.id;
                            if (gradeMatch && batchMatch) {
                                result.push(b);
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
                            if (this.search.grade_id === '' || this.search.grade_id == b.grade_id) {
                                result.push(b);
                            }
                        });
                    }
                });
            }
            return result;
        },

        activeDays() {
            return this.days.filter((d) => d.is);
        },

        isValid() {
            return this.search.academic_year_id !== '' && this.activeDays.length > 0 && !this.isGenerating;
        },
    },

    methods: {
        setDayVal(day) {
            return this.batchSelect.some((batch) =>
                (batch.timetable_data || batch.batch_timetables || []).some((btt) => btt.day === day)
            );
        },

        syncDaysFromExisting() {
            this.days.forEach((d) => {
                d.is = this.setDayVal(d.short);
            });
        },

        onFilterChange() {
            this.syncDaysFromExisting();
        },

        onGradeChange() {
            this.search.batch_id = '';
            this.syncDaysFromExisting();
        },

        createTimetable() {
            if (!this.isValid) return;
            this.isGenerating = true;
            const frm = useForm({
                first_lecture: this.firstLectureByClassTeacher,
                delete_old: this.deleteOldAndCreateNew,
                days: this.days,
                academic_year_id: this.search.academic_year_id,
                grade_id: this.search.grade_id,
                batch_id: this.search.batch_id,
            });
            frm.post('/batch_manager/create_timetable', {
                preserveScroll: true,
                onFinish: () => {
                    this.isGenerating = false;
                },
            });
        },

        getTimetableSlot(batch_id, student_shift_plan_id, day) {
            const batch = this.batchSelect.find((b) => b.id == batch_id);
            const list = batch?.timetable_data || batch?.batch_timetables || [];
            return list.find((btt) => btt.student_shift_plan_id == student_shift_plan_id && btt.day === day) || null;
        },

        setDefaultAcademicYear() {
            const years = this.academic_years || [];
            if (!years.length) return;
            const current = years.find(
                (ay) => new Date(this.today) >= new Date(ay.from) && new Date(this.today) <= new Date(ay.to)
            );
            this.search.academic_year_id = (current || years[0]).id;
        },
    },

    created() {
        this.setDefaultAcademicYear();
        this.syncDaysFromExisting();
    },
};
</script>

<template>
    <Head title="Batch Timetable" />
    <Administrator>
        <div class="w-full space-y-5">
            <!-- Header & Filters -->
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Batch Timetable</h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                {{ batches.length }} {{ batches.length === 1 ? 'Batch' : 'Batches' }}
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                            Configure active weekdays, auto-generate batch schedules, and review shift slot layouts.
                        </p>
                    </div>
                </div>

                <!-- Filters -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-5">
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
                            <option value="">All Grades</option>
                            <option v-for="gr in grades" :key="gr.id" :value="gr.id">{{ gr.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Batch</label>
                        <select
                            @change="onFilterChange"
                            v-model="search.batch_id"
                            class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">All Batches</option>
                            <option v-for="ba in batchSelect" :key="ba.id" :value="ba.id">
                                {{ ba.grade?.name }} - {{ ba.division?.name }}
                            </option>
                        </select>
                    </div>
                </div>
            </section>

            <!-- Timetable Generator Settings -->
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                            <SparklesIcon class="w-5 h-5" />
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Timetable Generator</h2>
                            <p class="text-xs text-slate-500">Choose active school days and generation preferences.</p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="createTimetable"
                        :disabled="!isValid"
                        :class="isValid ? 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm' : 'bg-slate-100 text-slate-400 cursor-not-allowed'"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold transition-colors shrink-0"
                    >
                        <SparklesIcon class="w-4 h-4" />
                        {{ isGenerating ? 'Generating...' : 'Generate Timetable' }}
                    </button>
                </div>

                <!-- Day Selector Pills -->
                <div>
                    <p class="text-xs font-semibold text-slate-600 mb-2.5">Working Days</p>
                    <div class="flex flex-wrap gap-2">
                        <label
                            v-for="day in days"
                            :key="day.short"
                            :for="'days_' + day.short"
                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border text-xs font-semibold cursor-pointer select-none transition-all"
                            :class="day.is
                                ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm'
                                : 'bg-white text-slate-600 border-slate-200 hover:border-indigo-300 hover:bg-slate-50'"
                        >
                            <input
                                type="checkbox"
                                :id="'days_' + day.short"
                                v-model="day.is"
                                class="sr-only"
                            />
                            <span>{{ day.text }}</span>
                        </label>
                    </div>
                </div>

                <!-- Generation Options -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                    <label
                        for="first_lecture_opt"
                        class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200/80 bg-slate-50/60 hover:bg-slate-50 cursor-pointer"
                    >
                        <input
                            id="first_lecture_opt"
                            type="checkbox"
                            v-model="firstLectureByClassTeacher"
                            class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <div>
                            <p class="text-sm font-semibold text-slate-800">First lecture by class teacher</p>
                            <p class="text-xs text-slate-500">Prioritize assigning the batch class teacher to the opening period.</p>
                        </div>
                    </label>

                    <label
                        for="delete_old_opt"
                        class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200/80 bg-slate-50/60 hover:bg-slate-50 cursor-pointer"
                    >
                        <input
                            id="delete_old_opt"
                            type="checkbox"
                            v-model="deleteOldAndCreateNew"
                            class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        />
                        <div>
                            <p class="text-sm font-semibold text-slate-800">Replace existing timetable</p>
                            <p class="text-xs text-slate-500">Clear previously generated slots before creating a fresh schedule.</p>
                        </div>
                    </label>
                </div>
            </section>

            <!-- Empty State -->
            <div v-if="batches.length === 0" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-10 text-center">
                <CalendarDaysIcon class="w-10 h-10 text-slate-300 mx-auto mb-3" />
                <p class="text-sm font-semibold text-slate-700">No batches match the selected filters</p>
                <p class="text-xs text-slate-500 mt-1">Select an academic year with active batches to view or generate timetables.</p>
            </div>

            <!-- Batch-wise Timetable Cards -->
            <section
                v-for="batch in batches"
                :key="batch.id"
                class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden"
            >
                <!-- Batch Header -->
                <div class="px-5 py-4 bg-slate-50/90 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base sm:text-lg font-bold text-slate-900">
                            {{ batch.grade?.name }} — {{ batch.division?.name }}
                        </h2>
                        <div class="flex items-center gap-2 flex-wrap mt-1">
                            <span
                                v-if="batch.student_shift"
                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70"
                            >
                                <ClockIcon class="w-3.5 h-3.5" />
                                {{ batch.student_shift.name }}
                                ({{ (batch.student_shift.from || '').substring(0, 5) }} – {{ (batch.student_shift.to || '').substring(0, 5) }})
                            </span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200/80">
                                <UsersIcon class="w-3.5 h-3.5" />
                                {{ (batch.batch_teachers || []).length }} Teachers
                            </span>
                        </div>
                    </div>

                    <!-- Assigned Teachers Pills -->
                    <div v-if="batch.batch_teachers && batch.batch_teachers.length" class="flex items-center gap-1.5 flex-wrap">
                        <span
                            v-for="bt in batch.batch_teachers"
                            :key="bt.id"
                            class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-white text-slate-700 border border-slate-200"
                        >
                            {{ bt.staff?.full_name }}
                            <span v-if="bt.subject_in_group?.subject?.name" class="text-slate-400 ml-1">
                                ({{ bt.subject_in_group.subject.name }})
                            </span>
                        </span>
                    </div>
                </div>

                <!-- Schedule Grid -->
                <div class="p-5">
                    <div v-if="activeDays.length === 0" class="rounded-xl border border-dashed border-slate-200 py-8 text-center text-xs text-slate-500">
                        Select at least one working day above to preview the weekly timetable grid.
                    </div>

                    <div v-else-if="!batch.student_shift?.student_shift_plans?.length" class="rounded-xl border border-dashed border-slate-200 py-8 text-center text-xs text-slate-500">
                        No shift plan slots configured for {{ batch.student_shift?.name || 'this shift' }}.
                    </div>

                    <div v-else class="overflow-x-auto rounded-xl border border-slate-200/80">
                        <table class="w-full text-xs border-collapse">
                            <thead>
                                <tr class="bg-slate-50 text-slate-600 border-b border-slate-200/80">
                                    <th class="py-2.5 px-3 text-left font-bold uppercase tracking-wider w-32 border-r border-slate-200/80">
                                        Time Slot
                                    </th>
                                    <th
                                        v-for="day in activeDays"
                                        :key="day.short"
                                        class="py-2.5 px-3 text-center font-bold uppercase tracking-wider border-r last:border-r-0 border-slate-200/80"
                                    >
                                        {{ day.short }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200/70">
                                <tr
                                    v-for="ssp in batch.student_shift.student_shift_plans"
                                    :key="ssp.id"
                                    class="hover:bg-slate-50/60"
                                >
                                    <td class="py-3 px-3 font-semibold text-slate-700 bg-slate-50/40 border-r border-slate-200/80 whitespace-nowrap">
                                        <div>{{ (ssp.from || '').substring(0, 5) }} – {{ (ssp.to || '').substring(0, 5) }}</div>
                                        <div class="text-[11px] font-medium text-slate-400 mt-0.5">{{ ssp.slot }}</div>
                                    </td>
                                    <td
                                        v-for="day in activeDays"
                                        :key="ssp.id + '_' + day.short"
                                        class="py-3 px-3 text-center border-r last:border-r-0 border-slate-200/80"
                                    >
                                        <template v-if="getTimetableSlot(batch.id, ssp.id, day.short)">
                                            <div
                                                v-for="slot in [getTimetableSlot(batch.id, ssp.id, day.short)]"
                                                :key="slot.id"
                                                class="inline-flex flex-col items-center px-2.5 py-1 rounded-lg text-[11px] font-semibold border"
                                                :class="slot.batch_teacher
                                                    ? 'bg-indigo-50 text-indigo-700 border-indigo-200/70'
                                                    : 'bg-slate-50 text-slate-600 border-slate-200/70'"
                                            >
                                                <span>{{ slot.batch_teacher?.subject_in_group?.subject?.name || ssp.slot }}</span>
                                                <span v-if="slot.batch_teacher?.staff?.full_name" class="text-[10px] font-normal text-indigo-600/80">
                                                    {{ slot.batch_teacher.staff.full_name }}
                                                </span>
                                            </div>
                                        </template>
                                        <span v-else class="text-slate-300">—</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </Administrator>
</template>
