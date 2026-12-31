<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    BriefcaseIcon,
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
        BriefcaseIcon,
        PlusIcon,
        XMarkIcon,
        PencilSquareIcon,
        TrashIcon,
        MagnifyingGlassIcon,
    },

    props: {
        errors: Object,
        designations: Array,
    },

    data() {
        return {
            isForm: false,
            searchQuery: '',
            form: useForm({
                id: null,
                designation: '',
            }),
        };
    },

    computed: {
        filteredDesignations() {
            const list = Array.isArray(this.designations) ? this.designations : [];
            const q = this.searchQuery.trim().toLowerCase();
            if (!q) return list;
            return list.filter((d) =>
                String(d.designation || '').toLowerCase().includes(q)
            );
        },
    },

    methods: {
        toggleForm() {
            if (this.isForm) {
                this.closeForm();
            } else {
                this.form.reset();
                this.form.clearErrors();
                this.form.id = null;
                this.isForm = true;
                this.$nextTick(() => {
                    const input = document.getElementById('designation-name');
                    if (input) input.focus();
                });
            }
        },

        closeForm() {
            this.isForm = false;
            this.form.reset();
            this.form.clearErrors();
            this.form.id = null;
        },

        save() {
            const isEditing = this.form.id != null;
            this.form.post('/school_bootstrap/save_designation', {
                preserveScroll: true,
                onSuccess: () => {
                    if (isEditing) {
                        this.isForm = false;
                    }
                    this.form.reset();
                    this.form.id = null;
                },
            });
        },

        editRow(designation) {
            this.form.clearErrors();
            this.form.id = designation.id;
            this.form.designation = designation.designation;
            this.isForm = true;
            this.$nextTick(() => {
                const input = document.getElementById('designation-name');
                if (input) {
                    input.focus();
                    input.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        },

        deleteRow(designation) {
            this.$swal.fire({
                title: 'Delete Designation?',
                text: `Are you sure you want to delete "${designation.designation}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                cancelButtonText: 'Cancel',
                confirmButtonText: 'Yes, Delete',
            }).then((e) => {
                if (e.isConfirmed) {
                    this.form.id = designation.id;
                    this.form.designation = designation.designation;

                    this.form.post('/school_bootstrap/delete_designation', {
                        preserveScroll: true,
                        onSuccess: () => {
                            this.form.reset();
                            this.form.id = null;
                        },
                    });
                }
            });
        },
    },
};
</script>

<template>
    <Head title="Designation Manager" />

    <Administrator>
        <div class="max-w-7xl mx-auto space-y-6">

            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
                <!-- Header -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Designation Manager</h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                {{ designations?.length || 0 }}
                            </span>
                        </div>
                        <p class="text-sm text-slate-500 mt-0.5">Define staff roles and job titles used across your school.</p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                        <search v-if="designations && designations.length > 0" class="relative">
                            <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                v-model="searchQuery"
                                type="search"
                                placeholder="Search designations..."
                                aria-label="Search designations"
                                class="w-full sm:w-56 pl-9 pr-3 py-2 text-sm rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all"
                            />
                        </search>

                        <button
                            type="button"
                            @click="toggleForm"
                            :aria-expanded="isForm"
                            aria-controls="designationForm"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-colors whitespace-nowrap"
                            :class="isForm ? 'bg-slate-100 text-slate-700 hover:bg-slate-200' : 'bg-indigo-600 text-white hover:bg-indigo-700'"
                        >
                            <XMarkIcon v-if="isForm" class="w-4 h-4" />
                            <PlusIcon v-else class="w-4 h-4" />
                            <span>{{ isForm ? 'Close Form' : 'Add Designation' }}</span>
                        </button>
                    </div>
                </div>

                <!-- Add / Edit Form -->
                <div v-if="isForm" id="designationForm" class="mt-6 bg-slate-50/80 border border-slate-200 rounded-2xl p-5">
                    <h2 id="designation-form-heading" class="text-base font-bold text-slate-900 mb-4">
                        {{ form.id == null ? 'Add New Designation' : 'Update Designation' }}
                    </h2>

                    <form @submit.prevent="save" aria-labelledby="designation-form-heading" class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3">
                        <div class="flex-1">
                            <label for="designation-name" class="block text-sm font-medium text-slate-700 mb-1.5">
                                Designation Name <span class="text-rose-500" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="designation-name"
                                name="designation"
                                type="text"
                                v-model="form.designation"
                                required
                                :aria-invalid="Boolean(form.errors.designation || errors?.designation)"
                                aria-describedby="designation-name-error"
                                placeholder="e.g. Senior Teacher, Vice Principal"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            />
                            <p v-if="form.errors.designation || errors?.designation" id="designation-name-error" class="mt-1 text-xs text-rose-600" role="alert">
                                {{ form.errors.designation || errors.designation }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                type="button"
                                @click="closeForm"
                                class="px-4 py-2.5 rounded-xl text-sm font-medium text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 transition-colors"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 shadow-sm transition-colors whitespace-nowrap"
                            >
                                {{ form.processing ? 'Saving...' : (form.id == null ? 'Add Designation' : 'Update Designation') }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Designations Grid -->
                <div v-if="filteredDesignations.length > 0" class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                    <div
                        v-for="designation in filteredDesignations"
                        :key="designation.id"
                        class="group flex items-center justify-between gap-3 p-4 rounded-xl border border-slate-200 bg-white hover:border-indigo-200 hover:shadow-sm transition-all duration-150"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center shrink-0">
                                <BriefcaseIcon class="w-4 h-4" />
                            </div>
                            <h3 class="text-sm font-semibold text-slate-800 truncate">
                                {{ designation.designation }}
                            </h3>
                        </div>

                        <div class="flex items-center gap-1 shrink-0">
                            <button
                                type="button"
                                @click="editRow(designation)"
                                title="Edit Designation"
                                aria-label="Edit Designation"
                                class="p-2 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-amber-50 transition-colors"
                            >
                                <PencilSquareIcon class="w-4 h-4" />
                            </button>
                            <button
                                type="button"
                                @click="deleteRow(designation)"
                                title="Delete Designation"
                                aria-label="Delete Designation"
                                class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                            >
                                <TrashIcon class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="mt-6 text-center py-12 px-4 rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/50">
                    <BriefcaseIcon class="w-10 h-10 text-slate-300 mx-auto mb-3" />
                    <h3 class="text-sm font-semibold text-slate-700">
                        {{ searchQuery ? 'No matching designations found' : 'No designations added yet' }}
                    </h3>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ searchQuery ? 'Try a different search keyword.' : 'Click "Add Designation" above to create your first staff title.' }}
                    </p>
                </div>
            </section>

        </div>
    </Administrator>
</template>
