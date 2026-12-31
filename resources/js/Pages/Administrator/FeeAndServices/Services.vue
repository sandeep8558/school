<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    PlusIcon,
    XMarkIcon,
    PencilSquareIcon,
    TrashIcon,
    ArrowDownTrayIcon,
    CheckIcon,
    MagnifyingGlassIcon,
    CalendarDaysIcon,
    Squares2X2Icon,
} from '@heroicons/vue/24/outline';

export default {
    components: {
        Administrator,
        Head,
        PlusIcon,
        XMarkIcon,
        PencilSquareIcon,
        TrashIcon,
        ArrowDownTrayIcon,
        CheckIcon,
        MagnifyingGlassIcon,
        CalendarDaysIcon,
        Squares2X2Icon,
    },

    props: {
        errors: Object,
        academic_years: [Array, Object],
        grades: [Array, Object],
        services: [Array, Object],
    },

    data() {
        return {
            isForm: false,
            isSaving: false,
            filter: {
                academic_year_id: '',
                query: '',
            },
            service: {
                id: null,
                academic_year_id: '',
                name: '',
                is_compulsory: 'No',
                service_items: [],
            },
            service_item: {
                name: '',
                code: '',
                description: '',
                amount: '',
                service_item_installments: [],
                service_item_grades: [],
            },
            service_item_installment: {
                name: '',
                amount: '',
                due_date: '',
            },
        };
    },

    computed: {
        filteredServices() {
            const list = this.services || [];
            const q = (this.filter.query || '').trim().toLowerCase();
            return list.filter((srv) => {
                const ayMatch = !this.filter.academic_year_id || srv.academic_year_id == this.filter.academic_year_id;
                const qMatch =
                    !q ||
                    (srv.name || '').toLowerCase().includes(q) ||
                    (srv.academic_year?.name || '').toLowerCase().includes(q) ||
                    (srv.service_items || []).some(
                        (si) =>
                            (si.name || '').toLowerCase().includes(q) ||
                            (si.code || '').toLowerCase().includes(q)
                    );
                return ayMatch && qMatch;
            });
        },

        isAddInstallment() {
            return (
                (this.service_item_installment.name || '').trim() !== '' &&
                this.service_item_installment.amount !== '' &&
                Number(this.service_item_installment.amount) > 0 &&
                this.service_item_installment.due_date !== ''
            );
        },

        isAddServiceItem() {
            return (
                (this.service_item.name || '').trim() !== '' &&
                (this.service_item.code || '').trim() !== '' &&
                this.service_item.amount !== '' &&
                Number(this.service_item.amount) >= 0 &&
                (this.service_item.description || '').trim() !== '' &&
                this.service_item.service_item_grades.length > 0 &&
                this.service_item.service_item_installments.length > 0
            );
        },

        isSaveService() {
            return (
                this.service.academic_year_id !== '' &&
                this.service.is_compulsory !== '' &&
                (this.service.name || '').trim() !== '' &&
                this.service.service_items.length > 0
            );
        },
    },

    methods: {
        formatCurrency(val) {
            const num = Number(val || 0);
            return '₹' + num.toLocaleString('en-IN');
        },

        openNewForm() {
            this.resetForm();
            this.isForm = true;
            this.$nextTick(() => {
                if (this.$refs.serviceFormSection) {
                    this.$refs.serviceFormSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        },

        deleteClicked(obj) {
            this.$swal.fire({
                title: 'Delete Service?',
                text: `Permanently delete "${obj.name}" and all its items?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                cancelButtonText: 'Cancel',
                confirmButtonText: 'Yes, Delete',
            }).then((e) => {
                if (e.isConfirmed) {
                    const frm = useForm({ id: obj.id });
                    frm.post('/fee_and_services/delete_service', { preserveScroll: true });
                }
            });
        },

        editClicked(obj) {
            this.resetForm();
            this.isForm = true;
            this.service.id = obj.id;
            this.service.academic_year_id = obj.academic_year_id;
            this.service.name = obj.name;
            this.service.is_compulsory = obj.is_compulsory || 'No';

            this.service.service_items = (obj.service_items || []).map((item) => ({
                name: item.name,
                code: item.code,
                description: item.description,
                amount: item.amount,
                service_item_installments: (item.service_item_installments || []).map((emi) => ({
                    name: emi.name,
                    amount: emi.amount,
                    due_date: emi.due_date,
                })),
                service_item_grades: (item.service_item_grades || []).map((g) => ({
                    grade_id: g.grade_id,
                })),
            }));

            this.$nextTick(() => {
                if (this.$refs.serviceFormSection) {
                    this.$refs.serviceFormSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        },

        saveService() {
            if (!this.isSaveService || this.isSaving) return;
            this.isSaving = true;
            const frm = useForm(this.service);
            frm.post('/fee_and_services/save_service', {
                preserveScroll: true,
                onFinish: () => {
                    this.isSaving = false;
                    this.resetForm();
                },
            });
        },

        resetForm() {
            this.service = {
                id: null,
                academic_year_id: '',
                name: '',
                is_compulsory: 'No',
                service_items: [],
            };
            this.resetServiceItemForm();
            this.isForm = false;
        },

        resetServiceItemForm() {
            this.service_item = {
                name: '',
                code: '',
                description: '',
                amount: '',
                service_item_installments: [],
                service_item_grades: [],
            };
            this.service_item_installment = {
                name: '',
                amount: '',
                due_date: '',
            };
        },

        isGradeSelected(gradeId) {
            return this.service_item.service_item_grades.some((g) => g.grade_id == gradeId);
        },

        toggleGrade(gradeId) {
            const idx = this.service_item.service_item_grades.findIndex((g) => g.grade_id == gradeId);
            if (idx >= 0) {
                this.service_item.service_item_grades.splice(idx, 1);
            } else {
                this.service_item.service_item_grades.push({ grade_id: gradeId });
            }
        },

        selectAllGrades() {
            this.service_item.service_item_grades = (this.grades || []).map((g) => ({ grade_id: g.id }));
        },

        clearGrades() {
            this.service_item.service_item_grades = [];
        },

        addInstallment() {
            if (!this.isAddInstallment) return;
            this.service_item.service_item_installments.push({
                name: this.service_item_installment.name.trim(),
                amount: this.service_item_installment.amount,
                due_date: this.service_item_installment.due_date,
            });
            this.service_item_installment = { name: '', amount: '', due_date: '' };
        },

        addServiceItem() {
            if (!this.isAddServiceItem) return;
            this.service.service_items.push({
                name: this.service_item.name.trim(),
                code: this.service_item.code.trim(),
                description: this.service_item.description.trim(),
                amount: this.service_item.amount,
                service_item_installments: [...this.service_item.service_item_installments],
                service_item_grades: [...this.service_item.service_item_grades],
            });
            this.resetServiceItemForm();
        },

        getGradeById(id) {
            return (this.grades || []).find((g) => g.id == id) || null;
        },

        removeServiceItem(ind) {
            this.service.service_items.splice(ind, 1);
        },

        removeInstallment(ind) {
            this.service_item.service_item_installments.splice(ind, 1);
        },
    },
};
</script>

<template>
    <Head title="Services" />
    <Administrator>
        <div class="w-full space-y-5">
            <!-- Header & Filters -->
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">School Services</h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                {{ filteredServices.length }} {{ filteredServices.length === 1 ? 'Service' : 'Services' }}
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                            Manage optional and compulsory school services (transport, meals, uniforms, kits) with grade eligibility and installment plans.
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="isForm ? resetForm() : openNewForm()"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold transition-colors shrink-0"
                        :class="isForm
                            ? 'bg-slate-100 text-slate-700 hover:bg-slate-200'
                            : 'bg-indigo-600 text-white hover:bg-indigo-700 shadow-sm'"
                    >
                        <XMarkIcon v-if="isForm" class="w-4 h-4" />
                        <PlusIcon v-else class="w-4 h-4" />
                        {{ isForm ? 'Close Form' : 'Add Service' }}
                    </button>
                </div>

                <!-- Filters -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Filter by Academic Year</label>
                        <select
                            v-model="filter.academic_year_id"
                            class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">All Academic Years</option>
                            <option v-for="ay in academic_years" :key="ay.id" :value="ay.id">{{ ay.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Search Services</label>
                        <div class="relative">
                            <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                type="text"
                                v-model="filter.query"
                                placeholder="Search by service name, item, or code..."
                                class="w-full pl-10 rounded-xl border-slate-200 text-sm text-slate-800 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>
                    </div>
                </div>
            </section>

            <!-- Create / Edit Service Form -->
            <section
                v-if="isForm"
                ref="serviceFormSection"
                class="bg-white rounded-2xl border border-indigo-200/80 shadow-sm overflow-hidden"
            >
                <div class="px-5 sm:px-6 py-4 bg-slate-50/90 border-b border-slate-200/70 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">
                            {{ service.id ? 'Edit Service' : 'Create New Service' }}
                        </h2>
                        <p class="text-xs text-slate-500">Define service details and add one or more service items with installment schedules.</p>
                    </div>
                    <button
                        type="button"
                        @click="resetForm"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/60"
                    >
                        <XMarkIcon class="w-5 h-5" />
                    </button>
                </div>

                <div class="p-5 sm:p-6 space-y-6">
                    <!-- 1. Service Header Details -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Academic Year *</label>
                            <select
                                v-model="service.academic_year_id"
                                class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="">Select Academic Year...</option>
                                <option v-for="ay in academic_years" :key="ay.id" :value="ay.id">{{ ay.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Service Name *</label>
                            <input
                                type="text"
                                v-model="service.name"
                                placeholder="e.g. School Bus Transport"
                                class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Compulsory Service? *</label>
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    @click="service.is_compulsory = 'Yes'"
                                    class="py-2 rounded-xl border text-xs font-semibold transition-all"
                                    :class="service.is_compulsory === 'Yes'
                                        ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm'
                                        : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                                >
                                    Compulsory
                                </button>
                                <button
                                    type="button"
                                    @click="service.is_compulsory = 'No'"
                                    class="py-2 rounded-xl border text-xs font-semibold transition-all"
                                    :class="service.is_compulsory === 'No'
                                        ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm'
                                        : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                                >
                                    Optional
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Service Item Builder -->
                    <div class="p-4 sm:p-5 rounded-2xl bg-slate-50/80 border border-slate-200/80 space-y-5">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Add Service Item</h3>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Item Name *</label>
                                <input
                                    type="text"
                                    v-model="service_item.name"
                                    placeholder="e.g. Zone A Route"
                                    class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Item Code *</label>
                                <input
                                    type="text"
                                    v-model="service_item.code"
                                    placeholder="e.g. BUS-ZA"
                                    class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Total Amount (₹) *</label>
                                <input
                                    type="number"
                                    min="0"
                                    v-model="service_item.amount"
                                    placeholder="0"
                                    class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Item Description *</label>
                            <input
                                type="text"
                                v-model="service_item.description"
                                placeholder="Short description of what this item covers..."
                                class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>

                        <!-- Grades Multi-Select Pills -->
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <label class="text-xs font-semibold text-slate-700">
                                    Applicable Grades * ({{ service_item.service_item_grades.length }} selected)
                                </label>
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="selectAllGrades"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100"
                                    >
                                        Select All
                                    </button>
                                    <button
                                        type="button"
                                        @click="clearGrades"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold text-slate-600 bg-slate-200/70 hover:bg-slate-200"
                                    >
                                        Clear
                                    </button>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    v-for="g in grades"
                                    :key="g.id"
                                    type="button"
                                    @click="toggleGrade(g.id)"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border text-xs font-semibold transition-all"
                                    :class="isGradeSelected(g.id)
                                        ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm'
                                        : 'bg-white text-slate-600 border-slate-200 hover:border-indigo-300'"
                                >
                                    <CheckIcon v-if="isGradeSelected(g.id)" class="w-3 h-3" />
                                    {{ g.name }}
                                </button>
                            </div>
                        </div>

                        <!-- Item Installments -->
                        <div class="space-y-3 pt-2 border-t border-slate-200/70">
                            <label class="block text-xs font-semibold text-slate-700">Item Installments *</label>

                            <div
                                v-if="service_item.service_item_installments.length > 0"
                                class="rounded-xl border border-slate-200/80 bg-white divide-y divide-slate-100 overflow-hidden"
                            >
                                <div
                                    v-for="(emi, ind) in service_item.service_item_installments"
                                    :key="ind"
                                    class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center p-2.5"
                                >
                                    <input
                                        type="text"
                                        v-model="emi.name"
                                        class="sm:col-span-4 rounded-lg border-slate-200 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                    <input
                                        type="number"
                                        min="0"
                                        v-model="emi.amount"
                                        class="sm:col-span-3 rounded-lg border-slate-200 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                    <input
                                        type="date"
                                        v-model="emi.due_date"
                                        class="sm:col-span-4 rounded-lg border-slate-200 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                    <div class="sm:col-span-1 flex justify-end">
                                        <button
                                            type="button"
                                            @click="removeInstallment(ind)"
                                            class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50"
                                        >
                                            <TrashIcon class="w-4 h-4" />
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                                <div class="sm:col-span-4">
                                    <input
                                        type="text"
                                        v-model="service_item_installment.name"
                                        placeholder="Installment name (e.g. Term 1)"
                                        class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                </div>
                                <div class="sm:col-span-3">
                                    <input
                                        type="number"
                                        min="0"
                                        v-model="service_item_installment.amount"
                                        placeholder="Amount (₹)"
                                        class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                </div>
                                <div class="sm:col-span-3">
                                    <input
                                        type="date"
                                        v-model="service_item_installment.due_date"
                                        class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                </div>
                                <div class="sm:col-span-2">
                                    <button
                                        type="button"
                                        :disabled="!isAddInstallment"
                                        @click="addInstallment"
                                        :class="isAddInstallment ? 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm' : 'bg-slate-200 text-slate-400 cursor-not-allowed'"
                                        class="w-full py-2.5 px-3 rounded-xl text-xs font-semibold transition-colors"
                                    >
                                        + Add EMI
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="pt-2">
                            <button
                                type="button"
                                :disabled="!isAddServiceItem"
                                @click="addServiceItem"
                                :class="isAddServiceItem ? 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm' : 'bg-slate-200 text-slate-400 cursor-not-allowed'"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold transition-colors"
                            >
                                <PlusIcon class="w-4 h-4" />
                                Add Item to Service
                            </button>
                        </div>
                    </div>

                    <!-- 3. Staged Service Items List -->
                    <div v-if="service.service_items.length > 0" class="space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">
                            Added Service Items ({{ service.service_items.length }})
                        </h3>
                        <div
                            v-for="(item, ind) in service.service_items"
                            :key="ind"
                            class="rounded-xl border border-slate-200/90 bg-white p-4 space-y-2.5"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-sm font-bold text-slate-900">{{ item.name }}</span>
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-600">
                                            {{ item.code }}
                                        </span>
                                        <span class="text-sm font-bold text-indigo-700">{{ formatCurrency(item.amount) }}</span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-1">{{ item.description }}</p>
                                </div>
                                <button
                                    type="button"
                                    @click="removeServiceItem(ind)"
                                    class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 shrink-0"
                                >
                                    <TrashIcon class="w-4 h-4" />
                                </button>
                            </div>

                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span
                                    v-for="(grade, gi) in item.service_item_grades"
                                    :key="gi"
                                    class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-violet-50 text-violet-700 border border-violet-200/70"
                                >
                                    {{ getGradeById(grade.grade_id)?.name }}
                                </span>
                            </div>

                            <div class="flex items-center gap-2 flex-wrap pt-1">
                                <span
                                    v-for="(emi, ei) in item.service_item_installments"
                                    :key="ei"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-medium bg-slate-50 text-slate-700 border border-slate-200/70"
                                >
                                    {{ emi.name }}: <strong>{{ formatCurrency(emi.amount) }}</strong> ({{ emi.due_date }})
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Actions -->
                    <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-100">
                        <button
                            type="button"
                            @click="resetForm"
                            class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            :disabled="!isSaveService || isSaving"
                            @click="saveService"
                            :class="isSaveService && !isSaving ? 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm' : 'bg-slate-100 text-slate-400 cursor-not-allowed'"
                            class="px-5 py-2.5 rounded-xl text-sm font-semibold transition-colors"
                        >
                            {{ isSaving ? 'Saving...' : (service.id ? 'Update Service' : 'Save Service') }}
                        </button>
                    </div>
                </div>
            </section>

            <!-- Empty State -->
            <div v-if="filteredServices.length === 0" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-10 text-center">
                <Squares2X2Icon class="w-10 h-10 text-slate-300 mx-auto mb-3" />
                <p class="text-sm font-semibold text-slate-700">No services configured yet</p>
                <p class="text-xs text-slate-500 mt-1">Click "Add Service" above to set up transport, meals, or other school services.</p>
            </div>

            <!-- Full-width Service Cards -->
            <div v-else class="grid grid-cols-1 gap-5">
                <section
                    v-for="srv in filteredServices"
                    :key="srv.id"
                    class="w-full bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden"
                >
                    <!-- Service Header -->
                    <div class="px-5 sm:px-6 py-4 bg-slate-50/90 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h2 class="text-base sm:text-lg font-bold text-slate-900">{{ srv.name }}</h2>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                {{ srv.academic_year?.name }}
                            </span>
                            <span
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border"
                                :class="srv.is_compulsory === 'Yes'
                                    ? 'bg-amber-50 text-amber-700 border-amber-200/80'
                                    : 'bg-emerald-50 text-emerald-700 border-emerald-200/80'"
                            >
                                {{ srv.is_compulsory === 'Yes' ? 'Compulsory' : 'Optional' }}
                            </span>
                        </div>

                        <div class="flex items-center gap-2 shrink-0 self-start md:self-center">
                            <a
                                :href="'/pdf/service/' + srv.id"
                                target="_blank"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 transition-colors"
                            >
                                <ArrowDownTrayIcon class="w-4 h-4" />
                                PDF
                            </a>
                            <button
                                type="button"
                                @click="editClicked(srv)"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:border-indigo-300 hover:text-indigo-600 transition-colors"
                            >
                                <PencilSquareIcon class="w-4 h-4" />
                                Edit
                            </button>
                            <button
                                type="button"
                                @click="deleteClicked(srv)"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 transition-colors"
                            >
                                <TrashIcon class="w-4 h-4" />
                                Delete
                            </button>
                        </div>
                    </div>

                    <!-- Service Items List -->
                    <div class="p-5 sm:p-6 space-y-4">
                        <div
                            v-for="si in srv.service_items"
                            :key="si.id"
                            class="rounded-xl border border-slate-200/80 overflow-hidden"
                        >
                            <div class="px-4 py-3 bg-slate-50/70 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h3 class="text-sm font-bold text-slate-900">{{ si.name }}</h3>
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-white text-slate-600 border border-slate-200">
                                            {{ si.code }}
                                        </span>
                                    </div>
                                    <p v-if="si.description" class="text-xs text-slate-500 mt-0.5">{{ si.description }}</p>
                                </div>
                                <span class="text-base font-bold text-indigo-700 shrink-0">{{ formatCurrency(si.amount) }}</span>
                            </div>

                            <div class="p-4 space-y-3 bg-white">
                                <!-- Grades -->
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-[11px] font-semibold text-slate-400 uppercase mr-1">Grades:</span>
                                    <span
                                        v-for="(grade, gi) in si.service_item_grades"
                                        :key="gi"
                                        class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-violet-50 text-violet-700 border border-violet-200/70"
                                    >
                                        {{ getGradeById(grade.grade_id)?.name }}
                                    </span>
                                </div>

                                <!-- Installments -->
                                <div class="rounded-lg border border-slate-100 divide-y divide-slate-100">
                                    <div
                                        v-for="emi in si.service_item_installments"
                                        :key="emi.id"
                                        class="flex items-center justify-between gap-3 px-3 py-2 text-xs"
                                    >
                                        <div class="flex items-center gap-2 text-slate-700">
                                            <CalendarDaysIcon class="w-3.5 h-3.5 text-slate-400" />
                                            <span class="font-semibold">{{ emi.name }}</span>
                                            <span class="text-slate-400">payable on or before {{ emi.due_date }}</span>
                                        </div>
                                        <span class="font-bold text-slate-900">{{ formatCurrency(emi.amount) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </Administrator>
</template>
