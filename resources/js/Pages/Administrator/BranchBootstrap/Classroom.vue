<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    BuildingOfficeIcon,
    UsersIcon,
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
        BuildingOfficeIcon,
        UsersIcon,
        PlusIcon,
        XMarkIcon,
        PencilSquareIcon,
        TrashIcon,
        MagnifyingGlassIcon,
    },

    props: {
        errors: Object,
        classrooms: Array,
    },

    data() {
        return {
            isForm: false,
            searchQuery: '',
            form: useForm({
                id: null,
                branch_id: this.$page.props.gbranch ? this.$page.props.gbranch.id : null,
                name: '',
                capacity: '',
            }),
        };
    },

    computed: {
        filteredClassrooms() {
            const list = Array.isArray(this.classrooms) ? this.classrooms : [];
            const q = this.searchQuery.trim().toLowerCase();
            if (!q) return list;
            return list.filter((c) =>
                String(c.name || '').toLowerCase().includes(q) ||
                String(c.capacity || '').includes(q)
            );
        },

        totalCapacity() {
            const list = Array.isArray(this.classrooms) ? this.classrooms : [];
            return list.reduce((sum, c) => sum + (Number(c.capacity) || 0), 0);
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
                    const el = document.getElementById('classroom-name');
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
            this.form.post('/branch_bootstrap/save_classroom', {
                preserveScroll: true,
                onSuccess: () => {
                    if (isEditing) {
                        this.isForm = false;
                    }
                    this.resetForm();
                },
            });
        },

        editRow(classroom) {
            this.form.clearErrors();
            this.form.id = classroom.id;
            this.form.branch_id = classroom.branch_id || (this.$page.props.gbranch ? this.$page.props.gbranch.id : null);
            this.form.name = classroom.name;
            this.form.capacity = classroom.capacity;
            this.isForm = true;
            this.$nextTick(() => {
                const el = document.getElementById('classroom-name');
                if (el) {
                    el.focus();
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        },

        deleteRow(classroom) {
            this.$swal.fire({
                title: 'Delete Classroom?',
                text: `Are you sure you want to delete "${classroom.name}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                cancelButtonText: 'Cancel',
                confirmButtonText: 'Yes, Delete',
            }).then((e) => {
                if (e.isConfirmed) {
                    this.form.id = classroom.id;
                    this.form.name = classroom.name;
                    this.form.capacity = classroom.capacity;

                    this.form.post('/branch_bootstrap/delete_classroom', {
                        preserveScroll: true,
                        onSuccess: () => {
                            this.resetForm();
                        },
                    });
                }
            });
        },
    },
};
</script>

<template>
    <Head title="Classroom Manager" />

    <Administrator>
        <div class="w-full space-y-6">
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
                <!-- Header -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Classroom Manager</h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                {{ classrooms?.length || 0 }} Rooms
                            </span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/70">
                                <UsersIcon class="w-3.5 h-3.5" />
                                {{ totalCapacity }} Total Seats
                            </span>
                        </div>
                        <p class="text-sm text-slate-500 mt-0.5">Manage physical classrooms and seating capacities for the active branch.</p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                        <search v-if="classrooms && classrooms.length > 0" class="relative">
                            <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                v-model="searchQuery"
                                type="search"
                                placeholder="Search classrooms..."
                                aria-label="Search classrooms"
                                class="w-full sm:w-56 pl-9 pr-3 py-2 text-sm rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all"
                            />
                        </search>

                        <button
                            type="button"
                            @click="toggleForm"
                            :aria-expanded="isForm"
                            aria-controls="classroomForm"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-colors whitespace-nowrap"
                            :class="isForm ? 'bg-slate-100 text-slate-700 hover:bg-slate-200' : 'bg-indigo-600 text-white hover:bg-indigo-700'"
                        >
                            <XMarkIcon v-if="isForm" class="w-4 h-4" />
                            <PlusIcon v-else class="w-4 h-4" />
                            <span>{{ isForm ? 'Close Form' : 'Add Classroom' }}</span>
                        </button>
                    </div>
                </div>

                <!-- Add / Edit Form -->
                <div v-if="isForm" id="classroomForm" class="mt-6 bg-slate-50/80 border border-slate-200 rounded-2xl p-5">
                    <h2 id="classroom-form-heading" class="text-base font-bold text-slate-900 mb-4">
                        {{ form.id == null ? 'Add New Classroom' : 'Update Classroom' }}
                    </h2>

                    <form @submit.prevent="save" aria-labelledby="classroom-form-heading" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label for="classroom-branch" class="block text-sm font-medium text-slate-700 mb-1.5">Branch</label>
                                <select
                                    id="classroom-branch"
                                    name="branch_id"
                                    v-model="form.branch_id"
                                    class="w-full rounded-xl border border-slate-300 bg-slate-100 px-3.5 py-2.5 text-sm text-slate-700 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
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
                                <label for="classroom-name" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Classroom Name <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="classroom-name"
                                    name="name"
                                    type="text"
                                    v-model="form.name"
                                    required
                                    placeholder="e.g. Room 101"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.name || errors?.name" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.name || errors.name }}
                                </p>
                            </div>

                            <div>
                                <label for="classroom-capacity" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Seating Capacity <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="classroom-capacity"
                                    name="capacity"
                                    type="text"
                                    inputmode="numeric"
                                    v-model="form.capacity"
                                    required
                                    placeholder="e.g. 40"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.capacity || errors?.capacity" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.capacity || errors.capacity }}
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
                                {{ form.processing ? 'Saving...' : (form.id == null ? 'Add Classroom' : 'Update Classroom') }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Classrooms List (Full Width Rows) -->
                <div v-if="filteredClassrooms.length > 0" class="mt-6 grid grid-cols-1 gap-2.5">
                    <div
                        v-for="classroom in filteredClassrooms"
                        :key="classroom.id"
                        class="flex items-center justify-between gap-4 p-4 rounded-xl border border-slate-200 bg-white hover:border-indigo-200 hover:shadow-sm transition-all duration-150"
                    >
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center shrink-0">
                                <BuildingOfficeIcon class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm sm:text-base font-semibold text-slate-900 truncate">{{ classroom.name }}</h3>
                                <p class="text-xs text-slate-500 mt-0.5 flex items-center gap-1">
                                    <UsersIcon class="w-3.5 h-3.5 text-slate-400" />
                                    <span>Capacity: <strong class="text-slate-700">{{ classroom.capacity }}</strong> students</span>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <span class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 mr-2">
                                {{ classroom.capacity }} Seats
                            </span>
                            <button
                                type="button"
                                @click="editRow(classroom)"
                                title="Edit Classroom"
                                aria-label="Edit Classroom"
                                class="p-2 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-amber-50 transition-colors"
                            >
                                <PencilSquareIcon class="w-4 h-4" />
                            </button>
                            <button
                                type="button"
                                @click="deleteRow(classroom)"
                                title="Delete Classroom"
                                aria-label="Delete Classroom"
                                class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                            >
                                <TrashIcon class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="mt-6 text-center py-12 px-4 rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/50">
                    <BuildingOfficeIcon class="w-10 h-10 text-slate-300 mx-auto mb-3" />
                    <h3 class="text-sm font-semibold text-slate-700">
                        {{ searchQuery ? 'No matching classrooms found' : 'No classrooms added yet' }}
                    </h3>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ searchQuery ? 'Try a different search term.' : 'Click "Add Classroom" to add rooms for this branch.' }}
                    </p>
                </div>
            </section>
        </div>
    </Administrator>
</template>
