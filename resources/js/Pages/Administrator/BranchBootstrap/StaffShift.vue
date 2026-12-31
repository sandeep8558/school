<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ClockIcon,
    PlusIcon,
    XMarkIcon,
    PencilSquareIcon,
    TrashIcon,
    MagnifyingGlassIcon
} from '@heroicons/vue/24/outline';

export default {
    components: {
        Administrator,
        Head,
        Link,
        ClockIcon,
        PlusIcon,
        XMarkIcon,
        PencilSquareIcon,
        TrashIcon,
        MagnifyingGlassIcon,
    },

    props: {
        errors: Object,
        staff_shifts: Array,
    },

    data() {
        return {
            isForm: false,
            searchQuery: '',
            form: useForm({
                branch_id: this.$page.props.gbranch ? this.$page.props.gbranch.id : null,
                id: null,
                name: '',
                from: '',
                to: '',
            }),
        };
    },

    computed: {
        filteredShifts() {
            const list = Array.isArray(this.staff_shifts) ? this.staff_shifts : [];
            const q = this.searchQuery.trim().toLowerCase();
            if (!q) return list;
            return list.filter((s) => String(s.name || '').toLowerCase().includes(q));
        },
    },

    methods: {
        toggleForm() {
            if (this.isForm) {
                this.closeForm();
            } else {
                this.resetForm();
                this.isForm = true;
                this.$nextTick(() => {
                    const el = document.getElementById('staff-shift-name');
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
            this.form.post('/branch_bootstrap/save_staff_shift', {
                preserveScroll: true,
                onSuccess: () => {
                    if (isEditing) {
                        this.isForm = false;
                    }
                    this.resetForm();
                },
            });
        },

        editRow(staff_shift) {
            this.form.clearErrors();
            this.form.id = staff_shift.id;
            this.form.branch_id = staff_shift.branch_id || (this.$page.props.gbranch ? this.$page.props.gbranch.id : null);
            this.form.name = staff_shift.name;
            this.form.from = staff_shift.from;
            this.form.to = staff_shift.to;
            this.isForm = true;
            this.$nextTick(() => {
                const el = document.getElementById('staff-shift-name');
                if (el) {
                    el.focus();
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        },

        deleteRow(staff_shift) {
            this.$swal.fire({
                title: 'Delete Staff Shift?',
                text: `Are you sure you want to delete "${staff_shift.name}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                cancelButtonText: 'Cancel',
                confirmButtonText: 'Yes, Delete',
            }).then((e) => {
                if (e.isConfirmed) {
                    this.form.id = staff_shift.id;
                    this.form.name = staff_shift.name;
                    this.form.from = staff_shift.from;
                    this.form.to = staff_shift.to;

                    this.form.post('/branch_bootstrap/delete_staff_shift', {
                        preserveScroll: true,
                        onSuccess: () => {
                            this.resetForm();
                        },
                    });
                }
            });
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

        shiftDuration(from, to) {
            if (!from || !to) return '';
            const [fh, fm] = from.split(':').map(Number);
            const [th, tm] = to.split(':').map(Number);
            let diff = (th * 60 + tm) - (fh * 60 + fm);
            if (diff < 0) diff += 24 * 60;
            const hrs = Math.floor(diff / 60);
            const mins = diff % 60;
            return mins > 0 ? `${hrs}h ${mins}m` : `${hrs}h`;
        },
    },
};
</script>

<template>
    <Head title="Staff Shift Manager" />

    <Administrator>
        <div class="w-full space-y-6">
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
                <!-- Header -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Staff Shift Manager</h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                {{ staff_shifts?.length || 0 }}
                            </span>
                        </div>
                        <p class="text-sm text-slate-500 mt-0.5">Define working shift schedules and duty hours for staff members.</p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                        <search v-if="staff_shifts && staff_shifts.length > 0" class="relative">
                            <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                v-model="searchQuery"
                                type="search"
                                placeholder="Search staff shifts..."
                                aria-label="Search staff shifts"
                                class="w-full sm:w-56 pl-9 pr-3 py-2 text-sm rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all"
                            />
                        </search>

                        <button
                            type="button"
                            @click="toggleForm"
                            :aria-expanded="isForm"
                            aria-controls="staffShiftForm"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-colors whitespace-nowrap"
                            :class="isForm ? 'bg-slate-100 text-slate-700 hover:bg-slate-200' : 'bg-indigo-600 text-white hover:bg-indigo-700'"
                        >
                            <XMarkIcon v-if="isForm" class="w-4 h-4" />
                            <PlusIcon v-else class="w-4 h-4" />
                            <span>{{ isForm ? 'Close Form' : 'Add Staff Shift' }}</span>
                        </button>
                    </div>
                </div>

                <!-- Add / Edit Form -->
                <div v-if="isForm" id="staffShiftForm" class="mt-6 bg-slate-50/80 border border-slate-200 rounded-2xl p-5">
                    <h2 id="staff-shift-form-heading" class="text-base font-bold text-slate-900 mb-4">
                        {{ form.id == null ? 'Add New Staff Shift' : 'Update Staff Shift' }}
                    </h2>

                    <form @submit.prevent="save" aria-labelledby="staff-shift-form-heading" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div>
                                <label for="staff-shift-branch" class="block text-sm font-medium text-slate-700 mb-1.5">Branch</label>
                                <select
                                    id="staff-shift-branch"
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
                                <label for="staff-shift-name" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Shift Name <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="staff-shift-name"
                                    name="name"
                                    type="text"
                                    v-model="form.name"
                                    required
                                    placeholder="e.g. Morning Staff Shift"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.name || errors?.name" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.name || errors.name }}
                                </p>
                            </div>

                            <div>
                                <label for="staff-shift-from" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    From Time <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="staff-shift-from"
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
                                <label for="staff-shift-to" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    To Time <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="staff-shift-to"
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
                                {{ form.processing ? 'Saving...' : (form.id == null ? 'Add Staff Shift' : 'Update Staff Shift') }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Staff Shifts List (Full Width Rows) -->
                <div v-if="filteredShifts.length > 0" class="mt-6 grid grid-cols-1 gap-2.5">
                    <div
                        v-for="staff_shift in filteredShifts"
                        :key="staff_shift.id"
                        class="flex items-center justify-between gap-4 p-4 rounded-xl border border-slate-200 bg-white hover:border-indigo-200 hover:shadow-sm transition-all duration-150"
                    >
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center shrink-0">
                                <ClockIcon class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm sm:text-base font-semibold text-slate-900 truncate">{{ staff_shift.name }}</h3>
                                <div class="flex flex-wrap items-center gap-2 mt-1 text-xs text-slate-600">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-medium">
                                        {{ formatTime(staff_shift.from) }} – {{ formatTime(staff_shift.to) }}
                                    </span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 font-semibold">
                                        {{ shiftDuration(staff_shift.from, staff_shift.to) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1 shrink-0">
                            <button
                                type="button"
                                @click="editRow(staff_shift)"
                                title="Edit Staff Shift"
                                aria-label="Edit Staff Shift"
                                class="p-2 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-amber-50 transition-colors"
                            >
                                <PencilSquareIcon class="w-4 h-4" />
                            </button>
                            <button
                                type="button"
                                @click="deleteRow(staff_shift)"
                                title="Delete Staff Shift"
                                aria-label="Delete Staff Shift"
                                class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                            >
                                <TrashIcon class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="mt-6 text-center py-12 px-4 rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/50">
                    <ClockIcon class="w-10 h-10 text-slate-300 mx-auto mb-3" />
                    <h3 class="text-sm font-semibold text-slate-700">
                        {{ searchQuery ? 'No matching staff shifts found' : 'No staff shifts added yet' }}
                    </h3>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ searchQuery ? 'Try a different search keyword.' : 'Click "Add Staff Shift" to configure staff timings.' }}
                    </p>
                </div>
            </section>
        </div>
    </Administrator>
</template>
