<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { openModal, closeModal } from 'jenesius-vue-modal';
import ShiftPlanForm from '@/Pages/Administrator/BranchBootstrap/ShiftPlanForm.vue';
import {
    ClockIcon,
    PlusIcon,
    XMarkIcon,
    PencilSquareIcon,
    TrashIcon
} from '@heroicons/vue/24/outline';

export default {
    components: {
        Administrator,
        Head,
        Link,
        ShiftPlanForm,
        ClockIcon,
        PlusIcon,
        XMarkIcon,
        PencilSquareIcon,
        TrashIcon,
    },

    props: {
        errors: Object,
        student_shifts: Array,
    },

    data() {
        return {
            isForm: false,
            form: useForm({
                branch_id: this.$page.props.gbranch ? this.$page.props.gbranch.id : null,
                id: null,
                name: '',
                from: '',
                to: '',
            }),
        };
    },

    methods: {
        toggleForm() {
            if (this.isForm) {
                this.closeForm();
            } else {
                this.resetForm();
                this.isForm = true;
                this.$nextTick(() => {
                    const el = document.getElementById('student-shift-name');
                    if (el) el.focus();
                });
            }
        },

        closeForm() {
            this.isForm = false;
            this.resetForm();
        },

        resetForm() {
            this.form.reset();
            this.form.clearErrors();
            this.form.id = null;
            this.form.branch_id = this.$page.props.gbranch ? this.$page.props.gbranch.id : null;
        },

        save() {
            const isEditing = this.form.id != null;
            this.form.post('/branch_bootstrap/save_student_shift', {
                preserveScroll: true,
                onSuccess: () => {
                    if (isEditing) {
                        this.isForm = false;
                    }
                    this.resetForm();
                },
            });
        },

        editRow(student_shift) {
            this.form.clearErrors();
            this.form.id = student_shift.id;
            this.form.branch_id = student_shift.branch_id || (this.$page.props.gbranch ? this.$page.props.gbranch.id : null);
            this.form.name = student_shift.name;
            this.form.from = student_shift.from;
            this.form.to = student_shift.to;
            this.isForm = true;
            this.$nextTick(() => {
                const el = document.getElementById('student-shift-name');
                if (el) {
                    el.focus();
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        },

        deleteRow(student_shift) {
            this.$swal.fire({
                title: 'Delete Student Shift?',
                text: `Are you sure you want to delete "${student_shift.name}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                cancelButtonText: 'Cancel',
                confirmButtonText: 'Yes, Delete',
            }).then((e) => {
                if (e.isConfirmed) {
                    this.form.id = student_shift.id;
                    this.form.name = student_shift.name;
                    this.form.from = student_shift.from;
                    this.form.to = student_shift.to;

                    this.form.post('/branch_bootstrap/delete_student_shift', {
                        preserveScroll: true,
                        onSuccess: () => {
                            this.resetForm();
                        },
                    });
                }
            });
        },

        deletePlan(plan) {
            this.$swal.fire({
                title: 'Delete Shift Slot?',
                text: `Delete Period #${plan.period_index} (${plan.slot})?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                cancelButtonText: 'Cancel',
                confirmButtonText: 'Yes, Delete',
            }).then((e) => {
                if (e.isConfirmed) {
                    const frm = useForm({ id: plan.id });
                    frm.post('/branch_bootstrap/delete_student_shift_plan', {
                        preserveScroll: true,
                    });
                }
            });
        },

        async showStudentShiftPlanForm(student_shift) {
            const frm = await openModal(ShiftPlanForm, {
                student_shift: student_shift,
            });

            frm.on('close', () => {
                closeModal();
            });

            frm.on('save', (e) => {
                const payload = useForm(e);
                payload.post('/branch_bootstrap/save_student_shift_plan', {
                    preserveScroll: true,
                    onFinish: () => {
                        closeModal();
                    },
                });
            });
        },

        async editPlan(plan) {
            const frm = await openModal(ShiftPlanForm, {
                plan: plan,
            });

            frm.on('close', () => {
                closeModal();
            });

            frm.on('save', (e) => {
                const payload = useForm(e);
                payload.post('/branch_bootstrap/save_student_shift_plan', {
                    preserveScroll: true,
                    onFinish: () => {
                        closeModal();
                    },
                });
            });
        },

        sortedPlans(plans) {
            if (!Array.isArray(plans)) return [];
            return [...plans].sort((a, b) => Number(a.period_index) - Number(b.period_index));
        },

        slotTheme(slot) {
            switch (slot) {
                case 'Lecture':
                    return {
                        border: 'border-indigo-200 hover:border-indigo-300',
                        badge: 'bg-indigo-600 text-white',
                        pill: 'bg-indigo-50 text-indigo-700',
                    };
                case 'Short Break':
                case 'Long Break':
                    return {
                        border: 'border-amber-200 hover:border-amber-300',
                        badge: 'bg-amber-500 text-white',
                        pill: 'bg-amber-50 text-amber-700',
                    };
                case 'Prayer':
                case 'Assembly':
                    return {
                        border: 'border-emerald-200 hover:border-emerald-300',
                        badge: 'bg-emerald-600 text-white',
                        pill: 'bg-emerald-50 text-emerald-700',
                    };
                default:
                    return {
                        border: 'border-violet-200 hover:border-violet-300',
                        badge: 'bg-violet-600 text-white',
                        pill: 'bg-violet-50 text-violet-700',
                    };
            }
        },

        formatTime(timeStr) {
            if (!timeStr) return '';
            const parts = String(timeStr).split(':');
            let hours = parseInt(parts[0], 10);
            const mins = parts[1] || '00';
            if (isNaN(hours)) return timeStr;
            const ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12 || 12;
            return `${String(hours).padStart(2, '0')}:${mins} ${ampm}`;
        },
    },
};
</script>

<template>
    <Head title="Student Shift Manager" />

    <Administrator>
        <div class="w-full space-y-6">
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
                <!-- Header -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Student Shift Manager</h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                {{ student_shifts?.length || 0 }}
                            </span>
                        </div>
                        <p class="text-sm text-slate-500 mt-0.5">Configure student school shifts and period-by-period bell timings.</p>
                    </div>

                    <button
                        type="button"
                        @click="toggleForm"
                        :aria-expanded="isForm"
                        aria-controls="studentShiftForm"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-colors whitespace-nowrap"
                        :class="isForm ? 'bg-slate-100 text-slate-700 hover:bg-slate-200' : 'bg-indigo-600 text-white hover:bg-indigo-700'"
                    >
                        <XMarkIcon v-if="isForm" class="w-4 h-4" />
                        <PlusIcon v-else class="w-4 h-4" />
                        <span>{{ isForm ? 'Close Form' : 'Add Student Shift' }}</span>
                    </button>
                </div>

                <!-- Add / Edit Shift Form -->
                <div v-if="isForm" id="studentShiftForm" class="mt-6 bg-slate-50/80 border border-slate-200 rounded-2xl p-5">
                    <h2 id="student-shift-form-heading" class="text-base font-bold text-slate-900 mb-4">
                        {{ form.id == null ? 'Add New Student Shift' : 'Update Student Shift' }}
                    </h2>

                    <form @submit.prevent="save" aria-labelledby="student-shift-form-heading" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div>
                                <label for="student-shift-branch" class="block text-sm font-medium text-slate-700 mb-1.5">Branch</label>
                                <select
                                    id="student-shift-branch"
                                    name="branch_id"
                                    v-model="form.branch_id"
                                    class="w-full rounded-xl border border-slate-300 bg-slate-100 px-3.5 py-2.5 text-sm text-slate-700"
                                >
                                    <option v-if="$page.props.gbranch" :value="$page.props.gbranch.id">
                                        {{ $page.props.gbranch.name }}
                                    </option>
                                </select>
                                <p v-if="form.errors.branch_id || errors?.branch_id" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.branch_id || errors.branch_id }}
                                </p>
                            </div>

                            <div>
                                <label for="student-shift-name" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Shift Name <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="student-shift-name"
                                    name="name"
                                    type="text"
                                    v-model="form.name"
                                    required
                                    placeholder="e.g. Morning Shift"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.name || errors?.name" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.name || errors.name }}
                                </p>
                            </div>

                            <div>
                                <label for="student-shift-from" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    From Time <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="student-shift-from"
                                    name="from"
                                    type="time"
                                    v-model="form.from"
                                    required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.from || errors?.from" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.from || errors.from }}
                                </p>
                            </div>

                            <div>
                                <label for="student-shift-to" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    To Time <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="student-shift-to"
                                    name="to"
                                    type="time"
                                    v-model="form.to"
                                    required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.to || errors?.to" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.to || errors.to }}
                                </p>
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
                                {{ form.processing ? 'Saving...' : (form.id == null ? 'Add Student Shift' : 'Update Student Shift') }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Student Shifts List (Full Width Cards) -->
                <div v-if="student_shifts && student_shifts.length > 0" class="mt-6 space-y-5">
                    <article
                        v-for="student_shift in student_shifts"
                        :key="student_shift.id"
                        class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-sm"
                    >
                        <!-- Shift Header -->
                        <div class="px-5 py-4 bg-slate-50/80 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                                    <ClockIcon class="w-5 h-5" />
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-base font-bold text-slate-900">{{ student_shift.name }}</h3>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-white border border-slate-200 text-slate-700">
                                            {{ formatTime(student_shift.from) }} – {{ formatTime(student_shift.to) }}
                                        </span>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-indigo-50 text-indigo-700">
                                            {{ student_shift.student_shift_plans?.length || 0 }} Slots
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <button
                                    type="button"
                                    @click="showStudentShiftPlanForm(student_shift)"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/70 transition-colors mr-1"
                                >
                                    <PlusIcon class="w-3.5 h-3.5" />
                                    <span>Add Slot</span>
                                </button>
                                <button
                                    type="button"
                                    @click="editRow(student_shift)"
                                    title="Edit Shift"
                                    aria-label="Edit Shift"
                                    class="p-2 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-amber-50 transition-colors"
                                >
                                    <PencilSquareIcon class="w-4 h-4" />
                                </button>
                                <button
                                    type="button"
                                    @click="deleteRow(student_shift)"
                                    title="Delete Shift"
                                    aria-label="Delete Shift"
                                    class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                >
                                    <TrashIcon class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <!-- Period Slots Timeline -->
                        <div class="p-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3">
                                <div
                                    v-for="plan in sortedPlans(student_shift.student_shift_plans)"
                                    :key="plan.id"
                                    class="group relative flex items-stretch rounded-xl border bg-white shadow-sm transition-all duration-150 overflow-hidden"
                                    :class="slotTheme(plan.slot).border"
                                >
                                    <!-- Period Index Column -->
                                    <div
                                        class="w-12 flex flex-col items-center justify-center shrink-0 px-1"
                                        :class="slotTheme(plan.slot).badge"
                                    >
                                        <span class="text-lg font-bold leading-none">{{ plan.period_index }}</span>
                                        <span
                                            class="mt-1 text-[9px] font-bold uppercase tracking-wider opacity-90"
                                            :title="plan.is_in_halfday === 'Yes' ? 'Included in Halfday' : 'Full day only'"
                                        >
                                            {{ plan.is_in_halfday === 'Yes' ? 'HD' : 'FD' }}
                                        </span>
                                    </div>

                                    <!-- Slot Details -->
                                    <div class="flex-1 p-2.5 min-w-0">
                                        <span
                                            class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wide"
                                            :class="slotTheme(plan.slot).pill"
                                        >
                                            {{ plan.slot }}
                                        </span>
                                        <p class="mt-1.5 text-xs font-semibold text-slate-800 whitespace-nowrap">
                                            {{ formatTime(plan.from) }}
                                        </p>
                                        <p class="text-[11px] text-slate-500 whitespace-nowrap">
                                            to {{ formatTime(plan.to) }}
                                        </p>
                                    </div>

                                    <!-- Hover Actions -->
                                    <div class="absolute top-1.5 right-1.5 flex items-center gap-0.5 opacity-0 group-hover:opacity-100 transition-opacity bg-white/95 rounded-lg p-0.5 shadow-sm border border-slate-200">
                                        <button
                                            type="button"
                                            @click="editPlan(plan)"
                                            title="Edit Slot"
                                            aria-label="Edit Slot"
                                            class="p-1 rounded-md text-amber-600 hover:bg-amber-50"
                                        >
                                            <PencilSquareIcon class="w-3.5 h-3.5" />
                                        </button>
                                        <button
                                            type="button"
                                            @click="deletePlan(plan)"
                                            title="Delete Slot"
                                            aria-label="Delete Slot"
                                            class="p-1 rounded-md text-rose-600 hover:bg-rose-50"
                                        >
                                            <TrashIcon class="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                </div>

                                <!-- Quick Add Slot Tile -->
                                <button
                                    type="button"
                                    @click="showStudentShiftPlanForm(student_shift)"
                                    class="flex flex-col items-center justify-center gap-1.5 min-h-[84px] rounded-xl border-2 border-dashed border-slate-200 text-slate-500 hover:border-indigo-400 hover:text-indigo-600 hover:bg-indigo-50/40 transition-colors p-3"
                                >
                                    <PlusIcon class="w-5 h-5" />
                                    <span class="text-xs font-semibold">Add Period Slot</span>
                                </button>
                            </div>
                        </div>
                    </article>
                </div>

                <!-- Empty State -->
                <div v-else class="mt-6 text-center py-12 px-4 rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/50">
                    <ClockIcon class="w-10 h-10 text-slate-300 mx-auto mb-3" />
                    <h3 class="text-sm font-semibold text-slate-700">No student shifts added yet</h3>
                    <p class="text-xs text-slate-500 mt-1">Click "Add Student Shift" to configure bell schedules.</p>
                </div>
            </section>
        </div>
    </Administrator>
</template>
