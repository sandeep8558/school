<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { openModal, closeModal } from 'jenesius-vue-modal';
import BatchForm from '@/Pages/Administrator/BatchManager/BatchForm.vue';
import UpdateBatchForm from '@/Pages/Administrator/BatchManager/UpdateBatchForm.vue';
import AssignTeacherForm from '@/Pages/Administrator/BatchManager/AssignTeacherForm.vue';
import {
    PlusIcon,
    PencilSquareIcon,
    UserPlusIcon,
    BuildingOffice2Icon,
    ClockIcon,
    UsersIcon,
    AcademicCapIcon,
    BookOpenIcon,
} from '@heroicons/vue/24/outline';

export default {
    components: {
        Administrator,
        Head,
        PlusIcon,
        PencilSquareIcon,
        UserPlusIcon,
        BuildingOffice2Icon,
        ClockIcon,
        UsersIcon,
        AcademicCapIcon,
        BookOpenIcon,
    },

    props: {
        errors: Object,
        academic_years: [Array, Object],
        grades: [Array, Object],
        divisions: [Array, Object],
        classrooms: [Array, Object],
        student_shifts: [Array, Object],
    },

    data() {
        return {
            navigation: {
                academic_year_id: null,
                grade_id: 0,
            },
        };
    },

    computed: {
        today() {
            const today = new Date();
            const dd = String(today.getDate()).padStart(2, '0');
            const mm = String(today.getMonth() + 1).padStart(2, '0');
            return `${today.getFullYear()}-${mm}-${dd}`;
        },

        selectedAcademicYear() {
            return (this.academic_years || []).find((ay) => ay.id == this.navigation.academic_year_id) || null;
        },

        visibleGrades() {
            const list = this.grades || [];
            if (!this.navigation.grade_id || this.navigation.grade_id == 0) return list;
            return list.filter((g) => g.id == this.navigation.grade_id);
        },

        activeBatchCount() {
            return this.selectedAcademicYear?.batches?.length || 0;
        },
    },

    methods: {
        setAcademicYear(id = null) {
            const years = this.academic_years || [];
            if (!years.length) return;
            let academic_year = null;
            years.forEach((ay) => {
                if (id == null) {
                    if (new Date(this.today) >= new Date(ay.from) && new Date(this.today) <= new Date(ay.to)) {
                        academic_year = ay;
                    }
                } else if (id == ay.id) {
                    academic_year = ay;
                }
            });
            if (!academic_year) academic_year = years[0];
            this.navigation.academic_year_id = academic_year.id;
        },

        getBatch(grade_id, division_id) {
            const ay = this.selectedAcademicYear;
            if (!ay || !ay.batches) return null;
            return ay.batches.find((bat) => bat.grade_id == grade_id && bat.division_id == division_id) || null;
        },

        gradeBatchCount(grade_id) {
            const ay = this.selectedAcademicYear;
            if (!ay || !ay.batches) return 0;
            return ay.batches.filter((b) => b.grade_id == grade_id).length;
        },

        formatTime(timeStr) {
            if (!timeStr) return '';
            const parts = timeStr.split(':');
            return `${parts[0]}:${parts[1]}`;
        },

        roleBadgeClass(role) {
            if (role === 'Class teacher') return 'bg-indigo-50 text-indigo-700 border-indigo-200/80';
            if (role === 'Co-class teacher') return 'bg-violet-50 text-violet-700 border-violet-200/80';
            return 'bg-slate-100 text-slate-700 border-slate-200/80';
        },

        async createBatch(academic_year_id, grade, division) {
            const frm = await openModal(BatchForm, {
                title: `${grade.name} - ${division.name}`,
                classrooms: this.classrooms,
                student_shifts: this.student_shifts,
            });

            frm.on('close', () => closeModal());

            frm.on('save', (e) => {
                const form = useForm({
                    academic_year_id,
                    grade_id: grade.id,
                    division_id: division.id,
                    classroom_id: e.classroom_id,
                    student_shift_id: e.student_shift_id,
                });
                form.post('/batch_manager/create_batch', { preserveScroll: true });
                closeModal();
            });
        },

        async updateBatch(batch, grade, division) {
            const frm = await openModal(UpdateBatchForm, {
                title: `${grade.name} - ${division.name}`,
                classrooms: this.classrooms,
                student_shifts: this.student_shifts,
                ssid: batch.student_shift_id,
                cid: batch.classroom_id,
            });

            frm.on('close', () => closeModal());

            frm.on('save', (e) => {
                const form = useForm({
                    id: batch.id,
                    classroom_id: e.classroom_id,
                    student_shift_id: e.student_shift_id,
                });
                form.post('/batch_manager/update_batch', { preserveScroll: true });
                closeModal();
            });
        },

        async assignTeacher(batch, subject, title, grade_id) {
            const t = this.getSubjectTeacher(batch, subject.id);

            const frm = await openModal(AssignTeacherForm, {
                title,
                subject,
                teacher: t,
                grade_id,
            });

            frm.on('close', () => closeModal());

            frm.on('save', (e) => {
                const form = useForm({
                    batch_id: batch.id,
                    subject_in_group_id: subject.id,
                    role: e.role,
                    staff_id: e.staff_id,
                    assistant_id: e.assistant_id,
                });
                form.post('/batch_manager/assign_teacher', { preserveScroll: true });
                closeModal();
            });
        },

        getSubjectTeacher(batch, subject_in_group_id) {
            if (!batch || !batch.batch_teachers) return null;
            return batch.batch_teachers.find((teacher) => subject_in_group_id == teacher.subject_in_group_id) || null;
        },
    },

    created() {
        this.setAcademicYear();
    },
};
</script>

<template>
    <Head title="Batches" />
    <Administrator>
        <div class="w-full space-y-5">
            <!-- Header & Filter Card -->
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Batch Manager</h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                {{ activeBatchCount }} Active {{ activeBatchCount === 1 ? 'Batch' : 'Batches' }}
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                            Create grade-division batches, assign classrooms and shifts, and map subject teachers.
                        </p>
                    </div>
                </div>

                <!-- Filters -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-5">
                    <div>
                        <label for="academic_year_id" class="block text-xs font-semibold text-slate-600 mb-1.5">Academic Year</label>
                        <select
                            name="academic_year_id"
                            id="academic_year_id"
                            v-model="navigation.academic_year_id"
                            class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option v-for="academic_year in academic_years" :key="academic_year.id" :value="academic_year.id">
                                {{ academic_year.name }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label for="grade_id" class="block text-xs font-semibold text-slate-600 mb-1.5">Filter by Grade</label>
                        <select
                            name="grade_id"
                            id="grade_id"
                            v-model="navigation.grade_id"
                            class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option :value="0">All Grades</option>
                            <option v-for="grade in grades" :key="grade.id" :value="grade.id">{{ grade.name }}</option>
                        </select>
                    </div>
                </div>
            </section>

            <!-- Empty State -->
            <div v-if="visibleGrades.length === 0" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-10 text-center">
                <AcademicCapIcon class="w-10 h-10 text-slate-300 mx-auto mb-3" />
                <p class="text-sm font-semibold text-slate-700">No grades configured yet</p>
                <p class="text-xs text-slate-500 mt-1">Add grades and divisions under Grade Manager to start creating batches.</p>
            </div>

            <!-- Grade Sections -->
            <section
                v-for="grade in visibleGrades"
                :key="grade.id"
                class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 space-y-4"
            >
                <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                            <AcademicCapIcon class="w-5 h-5" />
                        </div>
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-slate-900">{{ grade.name }}</h2>
                            <p class="text-xs text-slate-500">
                                {{ gradeBatchCount(grade.id) }} of {{ (divisions || []).length }} divisions active
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Full-width Division Batch Cards -->
                <div class="grid grid-cols-1 gap-4">
                    <div
                        v-for="division in divisions"
                        :key="grade.id + '_' + division.id"
                        class="w-full rounded-xl border transition-all"
                        :class="getBatch(grade.id, division.id) ? 'border-slate-200/90 bg-white shadow-sm' : 'border-dashed border-slate-300 bg-slate-50/60'"
                    >
                        <!-- Batch NOT created -->
                        <div
                            v-if="!getBatch(grade.id, division.id)"
                            class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 sm:p-5"
                        >
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-slate-200/70 text-slate-500 flex items-center justify-center font-bold text-sm shrink-0">
                                    {{ division.name }}
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-800">{{ grade.name }} — {{ division.name }}</h3>
                                    <p class="text-xs text-slate-500">No batch created for this academic year yet.</p>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="createBatch(navigation.academic_year_id, grade, division)"
                                class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition-colors shrink-0"
                            >
                                <PlusIcon class="w-4 h-4" />
                                Create Batch
                            </button>
                        </div>

                        <!-- Batch EXISTS -->
                        <template v-else>
                            <div
                                v-for="batch in [getBatch(grade.id, division.id)]"
                                :key="batch.id"
                                class="overflow-hidden rounded-xl"
                            >
                                <!-- Batch Header -->
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 sm:px-5 py-3.5 bg-slate-50/90 border-b border-slate-200/70">
                                    <div class="flex items-center gap-3 flex-wrap">
                                        <div class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold text-sm shrink-0">
                                            {{ division.name }}
                                        </div>
                                        <div>
                                            <h3 class="text-sm sm:text-base font-bold text-slate-900">
                                                {{ grade.name }} — {{ division.name }}
                                            </h3>
                                            <div class="flex items-center gap-2 flex-wrap mt-1">
                                                <span
                                                    v-if="batch.student_shift"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-200/70"
                                                >
                                                    <ClockIcon class="w-3.5 h-3.5" />
                                                    {{ batch.student_shift.name }} ({{ formatTime(batch.student_shift.from) }} – {{ formatTime(batch.student_shift.to) }})
                                                </span>
                                                <span
                                                    v-if="batch.classroom"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200/70"
                                                >
                                                    <BuildingOffice2Icon class="w-3.5 h-3.5" />
                                                    {{ batch.classroom.name }}
                                                </span>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200/80">
                                                    <UsersIcon class="w-3.5 h-3.5" />
                                                    {{ batch.batch_students?.length || 0 }} Students
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        @click="updateBatch(batch, grade, division)"
                                        class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:border-indigo-300 hover:text-indigo-600 transition-colors shrink-0 self-start sm:self-center"
                                    >
                                        <PencilSquareIcon class="w-4 h-4" />
                                        Edit Shift / Room
                                    </button>
                                </div>

                                <!-- Subjects & Teachers List -->
                                <div class="divide-y divide-slate-100">
                                    <div
                                        v-if="!batch.grade?.subject_in_groups?.length"
                                        class="px-5 py-4 text-xs text-slate-500 flex items-center gap-2"
                                    >
                                        <BookOpenIcon class="w-4 h-4 text-slate-400" />
                                        No subjects assigned to {{ grade.name }} yet.
                                    </div>

                                    <div
                                        v-for="subject in batch.grade?.subject_in_groups || []"
                                        :key="subject.id"
                                        class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-4 sm:px-5 py-3 hover:bg-slate-50/70 transition-colors"
                                    >
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span
                                                class="inline-flex items-center justify-center px-2 py-0.5 rounded-md text-xs font-bold bg-violet-50 text-violet-700 border border-violet-200/70 shrink-0"
                                                title="Lectures per week"
                                            >
                                                {{ subject.lectures_per_week || 0 }} / wk
                                            </span>
                                            <span class="text-sm font-semibold text-slate-800 truncate">
                                                {{ subject.subject?.name }}
                                            </span>
                                        </div>

                                        <div class="flex items-center justify-between sm:justify-end gap-2.5 shrink-0">
                                            <template v-if="getSubjectTeacher(batch, subject.id)">
                                                <div
                                                    v-for="bt in [getSubjectTeacher(batch, subject.id)]"
                                                    :key="bt.id"
                                                    class="flex items-center gap-2 flex-wrap"
                                                >
                                                    <span
                                                        class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold border"
                                                        :class="roleBadgeClass(bt.role)"
                                                    >
                                                        {{ bt.role }}
                                                    </span>
                                                    <span class="text-xs font-semibold text-slate-700">
                                                        {{ bt.staff?.full_name }}
                                                        <span
                                                            v-if="bt.assistant && bt.assistant_id != bt.staff_id"
                                                            class="text-slate-400 font-normal"
                                                        >
                                                            + {{ bt.assistant.full_name }}
                                                        </span>
                                                    </span>
                                                </div>
                                            </template>
                                            <span v-else class="text-xs text-slate-400 italic">Unassigned</span>

                                            <button
                                                type="button"
                                                @click="assignTeacher(batch, subject, `${grade.name} - ${division.name}`, grade.id)"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold transition-colors"
                                                :class="getSubjectTeacher(batch, subject.id)
                                                    ? 'text-slate-600 bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700'
                                                    : 'text-indigo-700 bg-indigo-50 hover:bg-indigo-100'"
                                            >
                                                <UserPlusIcon class="w-3.5 h-3.5" />
                                                {{ getSubjectTeacher(batch, subject.id) ? 'Change' : 'Assign' }}
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </section>
        </div>
    </Administrator>
</template>
