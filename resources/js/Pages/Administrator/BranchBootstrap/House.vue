<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    FlagIcon,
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
        FlagIcon,
        PlusIcon,
        XMarkIcon,
        PencilSquareIcon,
        TrashIcon,
        MagnifyingGlassIcon,
    },

    props: {
        errors: Object,
        houses: Array,
    },

    data() {
        return {
            isForm: false,
            searchQuery: '',
            form: useForm({
                branch_id: this.$page.props.gbranch ? this.$page.props.gbranch.id : null,
                id: null,
                name: '',
                bg: '#4f46e5',
                txt: '#ffffff',
            }),
        };
    },

    computed: {
        filteredHouses() {
            const list = Array.isArray(this.houses) ? this.houses : [];
            const q = this.searchQuery.trim().toLowerCase();
            if (!q) return list;
            return list.filter((h) => String(h.name || '').toLowerCase().includes(q));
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
                    const el = document.getElementById('house-name');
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
            this.form.bg = '#4f46e5';
            this.form.txt = '#ffffff';
        },

        save() {
            const isEditing = this.form.id != null;
            this.form.post('/branch_bootstrap/save_house', {
                preserveScroll: true,
                onSuccess: () => {
                    if (isEditing) {
                        this.isForm = false;
                    }
                    this.resetForm();
                },
            });
        },

        editRow(house) {
            this.form.clearErrors();
            this.form.id = house.id;
            this.form.branch_id = house.branch_id || (this.$page.props.gbranch ? this.$page.props.gbranch.id : null);
            this.form.name = house.name;
            this.form.bg = house.bg || '#4f46e5';
            this.form.txt = house.txt || '#ffffff';
            this.isForm = true;
            this.$nextTick(() => {
                const el = document.getElementById('house-name');
                if (el) {
                    el.focus();
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        },

        deleteRow(house) {
            this.$swal.fire({
                title: 'Delete House?',
                text: `Are you sure you want to delete "${house.name}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                cancelButtonText: 'Cancel',
                confirmButtonText: 'Yes, Delete',
            }).then((e) => {
                if (e.isConfirmed) {
                    this.form.id = house.id;
                    this.form.name = house.name;
                    this.form.bg = house.bg;
                    this.form.txt = house.txt;

                    this.form.post('/branch_bootstrap/delete_house', {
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
    <Head title="House Manager" />

    <Administrator>
        <div class="w-full space-y-6">
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
                <!-- Header -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">House Manager</h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                {{ houses?.length || 0 }}
                            </span>
                        </div>
                        <p class="text-sm text-slate-500 mt-0.5">Create student & staff houses with custom badge colors.</p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                        <search v-if="houses && houses.length > 0" class="relative">
                            <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                v-model="searchQuery"
                                type="search"
                                placeholder="Search houses..."
                                aria-label="Search houses"
                                class="w-full sm:w-56 pl-9 pr-3 py-2 text-sm rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all"
                            />
                        </search>

                        <button
                            type="button"
                            @click="toggleForm"
                            :aria-expanded="isForm"
                            aria-controls="houseForm"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-colors whitespace-nowrap"
                            :class="isForm ? 'bg-slate-100 text-slate-700 hover:bg-slate-200' : 'bg-indigo-600 text-white hover:bg-indigo-700'"
                        >
                            <XMarkIcon v-if="isForm" class="w-4 h-4" />
                            <PlusIcon v-else class="w-4 h-4" />
                            <span>{{ isForm ? 'Close Form' : 'Add House' }}</span>
                        </button>
                    </div>
                </div>

                <!-- Add / Edit Form -->
                <div v-if="isForm" id="houseForm" class="mt-6 bg-slate-50/80 border border-slate-200 rounded-2xl p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                        <h2 id="house-form-heading" class="text-base font-bold text-slate-900">
                            {{ form.id == null ? 'Add New House' : 'Update House' }}
                        </h2>

                        <!-- Live Badge Preview -->
                        <div class="flex items-center gap-2 text-xs text-slate-500">
                            <span>Preview:</span>
                            <span
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold shadow-sm"
                                :style="{ backgroundColor: form.bg || '#4f46e5', color: form.txt || '#ffffff' }"
                            >
                                <FlagIcon class="w-3.5 h-3.5" />
                                {{ form.name || 'House Name' }}
                            </span>
                        </div>
                    </div>

                    <form @submit.prevent="save" aria-labelledby="house-form-heading" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div>
                                <label for="house-branch" class="block text-sm font-medium text-slate-700 mb-1.5">Branch</label>
                                <select
                                    id="house-branch"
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
                                <label for="house-name" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    House Name <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="house-name"
                                    name="name"
                                    type="text"
                                    v-model="form.name"
                                    required
                                    placeholder="e.g. Red House"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.name || errors?.name" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.name || errors.name }}
                                </p>
                            </div>

                            <div>
                                <label for="house-bg" class="block text-sm font-medium text-slate-700 mb-1.5">Background Color</label>
                                <div class="flex items-center gap-2">
                                    <input
                                        type="color"
                                        v-model="form.bg"
                                        aria-label="Pick background color"
                                        class="h-10 w-12 rounded-lg border border-slate-300 bg-white p-1 cursor-pointer shrink-0"
                                    />
                                    <input
                                        id="house-bg"
                                        name="bg"
                                        type="text"
                                        v-model="form.bg"
                                        maxlength="10"
                                        placeholder="#dc2626"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-mono text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                    />
                                </div>
                            </div>

                            <div>
                                <label for="house-txt" class="block text-sm font-medium text-slate-700 mb-1.5">Text Color</label>
                                <div class="flex items-center gap-2">
                                    <input
                                        type="color"
                                        v-model="form.txt"
                                        aria-label="Pick text color"
                                        class="h-10 w-12 rounded-lg border border-slate-300 bg-white p-1 cursor-pointer shrink-0"
                                    />
                                    <input
                                        id="house-txt"
                                        name="txt"
                                        type="text"
                                        v-model="form.txt"
                                        maxlength="10"
                                        placeholder="#ffffff"
                                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-mono text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                    />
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
                                {{ form.processing ? 'Saving...' : (form.id == null ? 'Add House' : 'Update House') }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Houses List (Full Width Rows) -->
                <div v-if="filteredHouses.length > 0" class="mt-6 grid grid-cols-1 gap-2.5">
                    <div
                        v-for="house in filteredHouses"
                        :key="house.id"
                        class="flex items-center justify-between gap-4 p-4 rounded-xl border border-slate-200 bg-white hover:border-indigo-200 hover:shadow-sm transition-all duration-150"
                    >
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div
                                class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 shadow-sm border border-black/10"
                                :style="{ backgroundColor: house.bg || '#4f46e5', color: house.txt || '#ffffff' }"
                            >
                                <FlagIcon class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <h3 class="text-sm sm:text-base font-semibold text-slate-900 truncate">{{ house.name }}</h3>
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold shadow-sm"
                                        :style="{ backgroundColor: house.bg || '#4f46e5', color: house.txt || '#ffffff' }"
                                    >
                                        Badge Sample
                                    </span>
                                </div>
                                <div class="flex items-center gap-3 mt-1 text-xs text-slate-500 font-mono">
                                    <span class="inline-flex items-center gap-1">
                                        <span class="w-2.5 h-2.5 rounded-full border border-slate-300" :style="{ backgroundColor: house.bg }"></span>
                                        BG: {{ house.bg || 'N/A' }}
                                    </span>
                                    <span class="inline-flex items-center gap-1">
                                        <span class="w-2.5 h-2.5 rounded-full border border-slate-300" :style="{ backgroundColor: house.txt }"></span>
                                        TXT: {{ house.txt || 'N/A' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1 shrink-0">
                            <button
                                type="button"
                                @click="editRow(house)"
                                title="Edit House"
                                aria-label="Edit House"
                                class="p-2 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-amber-50 transition-colors"
                            >
                                <PencilSquareIcon class="w-4 h-4" />
                            </button>
                            <button
                                type="button"
                                @click="deleteRow(house)"
                                title="Delete House"
                                aria-label="Delete House"
                                class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                            >
                                <TrashIcon class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="mt-6 text-center py-12 px-4 rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/50">
                    <FlagIcon class="w-10 h-10 text-slate-300 mx-auto mb-3" />
                    <h3 class="text-sm font-semibold text-slate-700">
                        {{ searchQuery ? 'No matching houses found' : 'No houses added yet' }}
                    </h3>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ searchQuery ? 'Try a different search term.' : 'Click "Add House" to create houses for this branch.' }}
                    </p>
                </div>
            </section>
        </div>
    </Administrator>
</template>
