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
    CurrencyRupeeIcon,
    MagnifyingGlassIcon,
    CalendarDaysIcon,
    ExclamationTriangleIcon,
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
        CurrencyRupeeIcon,
        MagnifyingGlassIcon,
        CalendarDaysIcon,
        ExclamationTriangleIcon,
    },

    props: {
        errors: Object,
        academic_years: [Array, Object],
        grades: [Array, Object],
        all_fee_groups: [Array, Object],
    },

    data() {
        return {
            isForm: false,
            isSaving: false,
            step: 1,
            filter: {
                academic_year_id: '',
                query: '',
            },
            steps: [
                { id: 1, label: 'Basic Info' },
                { id: 2, label: 'Grades' },
                { id: 3, label: 'Parameters' },
                { id: 4, label: 'Installments' },
                { id: 5, label: 'Late Fee' },
            ],
            fee_groups: {
                id: null,
                academic_year_id: '',
                name: '',
                application_fee: 0,
                admission_fee: 0,
                deposit: 0,
                fee_group_grades: [],
                fee_group_installments: [],
                fee_group_parameters: [],
                fee_group_late_fee: {
                    amount: 0,
                    per: 'Day',
                },
            },
            fee_group_parameter: {
                param: '',
                per_year_fee: '',
                per_month_fee: '',
            },
            fee_group_installment: {
                ind: 1,
                name: '',
                amount: '',
                due_date: '',
                payable_at_admission: 'No',
            },
        };
    },

    computed: {
        filteredFeeGroups() {
            const list = this.all_fee_groups || [];
            const q = (this.filter.query || '').trim().toLowerCase();
            return list.filter((fg) => {
                const ayMatch = !this.filter.academic_year_id || fg.academic_year_id == this.filter.academic_year_id;
                const qMatch =
                    !q ||
                    (fg.name || '').toLowerCase().includes(q) ||
                    (fg.academic_year?.name || '').toLowerCase().includes(q) ||
                    (fg.fee_group_grades || []).some((g) => (g.grade?.name || '').toLowerCase().includes(q));
                return ayMatch && qMatch;
            });
        },

        isFirst() {
            return (
                this.fee_groups.academic_year_id !== '' &&
                (this.fee_groups.name || '').trim() !== '' &&
                this.fee_groups.application_fee !== '' &&
                this.fee_groups.application_fee !== null &&
                this.fee_groups.admission_fee !== '' &&
                this.fee_groups.admission_fee !== null &&
                this.fee_groups.deposit !== '' &&
                this.fee_groups.deposit !== null
            );
        },

        isSecond() {
            return this.fee_groups.fee_group_grades.length > 0;
        },

        isThird() {
            return this.fee_groups.fee_group_parameters.length > 0;
        },

        isFourth() {
            return this.fee_groups.fee_group_installments.length > 0;
        },

        isFifth() {
            return (
                this.fee_groups.fee_group_late_fee.amount !== '' &&
                this.fee_groups.fee_group_late_fee.amount !== null &&
                this.fee_groups.fee_group_late_fee.per !== ''
            );
        },

        canAddParam() {
            return (
                (this.fee_group_parameter.param || '').trim() !== '' &&
                Number(this.fee_group_parameter.per_month_fee) > 0 &&
                Number(this.fee_group_parameter.per_year_fee) > 0
            );
        },

        canAddInstallment() {
            return (
                this.fee_group_installment.ind !== '' &&
                (this.fee_group_installment.name || '').trim() !== '' &&
                Number(this.fee_group_installment.amount) > 0 &&
                this.fee_group_installment.due_date !== '' &&
                this.fee_group_installment.payable_at_admission !== ''
            );
        },

        totalParameterYearFee() {
            return this.fee_groups.fee_group_parameters.reduce((sum, p) => sum + Number(p.per_year_fee || 0), 0);
        },

        totalInstallmentAmount() {
            return this.fee_groups.fee_group_installments.reduce((sum, i) => sum + Number(i.amount || 0), 0);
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
                if (this.$refs.feeFormSection) {
                    this.$refs.feeFormSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        },

        deleteClicked(obj) {
            this.$swal.fire({
                title: 'Delete Fee Group?',
                text: `Permanently delete "${obj.name}"? This cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                cancelButtonText: 'Cancel',
                confirmButtonText: 'Yes, Delete',
            }).then((e) => {
                if (e.isConfirmed) {
                    const frm = useForm({ id: obj.id });
                    frm.post('/fee_and_services/delete_fee', { preserveScroll: true });
                }
            });
        },

        editClicked(obj) {
            this.resetForm();
            this.isForm = true;
            this.step = 1;

            this.fee_groups.id = obj.id;
            this.fee_groups.academic_year_id = obj.academic_year_id;
            this.fee_groups.name = obj.name;
            this.fee_groups.application_fee = obj.application_fee ?? 0;
            this.fee_groups.admission_fee = obj.admission_fee ?? 0;
            this.fee_groups.deposit = obj.deposit ?? 0;

            this.fee_groups.fee_group_grades = (obj.fee_group_grades || []).map((g) => ({
                grade_id: g.grade_id,
            }));

            this.fee_groups.fee_group_parameters = (obj.fee_group_parameters || []).map((p) => ({
                param: p.param,
                per_month_fee: p.per_month_fee,
                per_year_fee: p.per_year_fee,
            }));

            this.fee_groups.fee_group_installments = (obj.fee_group_installments || []).map((emi) => ({
                ind: emi.ind,
                name: emi.name,
                amount: emi.amount,
                due_date: emi.due_date,
                payable_at_admission: emi.payable_at_admission,
            }));

            this.fee_groups.fee_group_late_fee = {
                amount: obj.fee_group__late_fee?.amount ?? 0,
                per: obj.fee_group__late_fee?.per ?? 'Day',
            };

            this.fee_group_installment.ind = this.fee_groups.fee_group_installments.length + 1;

            this.$nextTick(() => {
                if (this.$refs.feeFormSection) {
                    this.$refs.feeFormSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        },

        resetForm() {
            this.step = 1;
            this.fee_groups = {
                id: null,
                academic_year_id: '',
                name: '',
                application_fee: 0,
                admission_fee: 0,
                deposit: 0,
                fee_group_grades: [],
                fee_group_installments: [],
                fee_group_parameters: [],
                fee_group_late_fee: {
                    amount: 0,
                    per: 'Day',
                },
            };
            this.resetFeeGroupParameterForm();
            this.resetFeeGroupInstallmentForm();
            this.isForm = false;
        },

        isGradeSelected(gradeId) {
            return this.fee_groups.fee_group_grades.some((g) => g.grade_id == gradeId);
        },

        toggleGrade(gradeId) {
            const idx = this.fee_groups.fee_group_grades.findIndex((g) => g.grade_id == gradeId);
            if (idx >= 0) {
                this.fee_groups.fee_group_grades.splice(idx, 1);
            } else {
                this.fee_groups.fee_group_grades.push({ grade_id: gradeId });
            }
        },

        selectAllGrades() {
            this.fee_groups.fee_group_grades = (this.grades || []).map((g) => ({ grade_id: g.id }));
        },

        clearGrades() {
            this.fee_groups.fee_group_grades = [];
        },

        onMonthlyFeeInput() {
            const monthly = Number(this.fee_group_parameter.per_month_fee);
            if (!isNaN(monthly) && monthly > 0) {
                this.fee_group_parameter.per_year_fee = monthly * 12;
            }
        },

        addFeeParam() {
            if (!this.canAddParam) return;
            this.fee_groups.fee_group_parameters.push({
                param: this.fee_group_parameter.param.trim(),
                per_year_fee: this.fee_group_parameter.per_year_fee,
                per_month_fee: this.fee_group_parameter.per_month_fee,
            });
            this.resetFeeGroupParameterForm();
        },

        addInstallment() {
            if (!this.canAddInstallment) return;
            this.fee_groups.fee_group_installments.push({
                ind: this.fee_group_installment.ind,
                name: this.fee_group_installment.name.trim(),
                amount: this.fee_group_installment.amount,
                due_date: this.fee_group_installment.due_date,
                payable_at_admission: this.fee_group_installment.payable_at_admission,
            });
            this.resetFeeGroupInstallmentForm();
        },

        resetFeeGroupInstallmentForm() {
            this.fee_group_installment = {
                ind: this.fee_groups.fee_group_installments.length + 1,
                name: '',
                amount: '',
                due_date: '',
                payable_at_admission: 'No',
            };
        },

        resetFeeGroupParameterForm() {
            this.fee_group_parameter = {
                param: '',
                per_year_fee: '',
                per_month_fee: '',
            };
        },

        removeInstallment(ind) {
            this.fee_groups.fee_group_installments.splice(ind, 1);
        },

        removeFeeParam(ind) {
            this.fee_groups.fee_group_parameters.splice(ind, 1);
        },

        canJumpToStep(target) {
            if (target === 1) return true;
            if (target === 2) return this.isFirst;
            if (target === 3) return this.isFirst && this.isSecond;
            if (target === 4) return this.isFirst && this.isSecond && this.isThird;
            if (target === 5) return this.isFirst && this.isSecond && this.isThird && this.isFourth;
            return false;
        },

        feeGroupAnnualTotal(fg) {
            return (fg.fee_group_parameters || []).reduce((sum, p) => sum + Number(p.per_year_fee || 0), 0);
        },

        saveFee() {
            if (!this.isFifth || this.isSaving) return;
            this.isSaving = true;
            const frm = useForm(this.fee_groups);
            frm.post('/fee_and_services/save_fee', {
                preserveScroll: true,
                onFinish: () => {
                    this.isSaving = false;
                    this.resetForm();
                },
            });
        },
    },
};
</script>

<template>
    <Head title="Fee Bootstrap" />
    <Administrator>
        <div class="w-full space-y-5">
            <!-- Header & Filters -->
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Fee Bootstrap</h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                {{ filteredFeeGroups.length }} {{ filteredFeeGroups.length === 1 ? 'Fee Group' : 'Fee Groups' }}
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                            Configure grade-wise fee structures, annual parameters, installment schedules, and late fee policies.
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
                        {{ isForm ? 'Close Form' : 'Add Fee Group' }}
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
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">Search Fee Groups</label>
                        <div class="relative">
                            <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                type="text"
                                v-model="filter.query"
                                placeholder="Search by fee group name or grade..."
                                class="w-full pl-10 rounded-xl border-slate-200 text-sm text-slate-800 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>
                    </div>
                </div>
            </section>

            <!-- 5-Step Fee Group Wizard -->
            <section
                v-if="isForm"
                ref="feeFormSection"
                class="bg-white rounded-2xl border border-indigo-200/80 shadow-sm overflow-hidden"
            >
                <!-- Wizard Header & Stepper -->
                <div class="px-5 sm:px-6 py-4 bg-slate-50/90 border-b border-slate-200/70">
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">
                                {{ fee_groups.id ? 'Edit Fee Group' : 'Create New Fee Group' }}
                            </h2>
                            <p class="text-xs text-slate-500">Step {{ step }} of 5 — {{ steps[step - 1].label }}</p>
                        </div>
                        <button
                            type="button"
                            @click="resetForm"
                            class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/60"
                        >
                            <XMarkIcon class="w-5 h-5" />
                        </button>
                    </div>

                    <!-- Stepper Pills -->
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                        <button
                            v-for="s in steps"
                            :key="s.id"
                            type="button"
                            :disabled="!canJumpToStep(s.id)"
                            @click="canJumpToStep(s.id) && (step = s.id)"
                            class="flex items-center gap-2 px-3 py-2 rounded-xl border text-xs font-semibold transition-all text-left"
                            :class="step === s.id
                                ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm'
                                : s.id < step
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80 hover:bg-emerald-100/70'
                                    : canJumpToStep(s.id)
                                        ? 'bg-white text-slate-600 border-slate-200 hover:border-indigo-300'
                                        : 'bg-slate-100/70 text-slate-400 border-slate-200/60 cursor-not-allowed'"
                        >
                            <span
                                class="w-5 h-5 rounded-full flex items-center justify-center text-[11px] font-bold shrink-0"
                                :class="step === s.id
                                    ? 'bg-white/20 text-white'
                                    : s.id < step
                                        ? 'bg-emerald-500 text-white'
                                        : 'bg-slate-200/80 text-slate-500'"
                            >
                                <CheckIcon v-if="s.id < step" class="w-3.5 h-3.5" />
                                <span v-else>{{ s.id }}</span>
                            </span>
                            <span class="truncate">{{ s.label }}</span>
                        </button>
                    </div>
                </div>

                <!-- Wizard Body -->
                <div class="p-5 sm:p-6">
                    <!-- Step 1: Basic Info -->
                    <div v-if="step === 1" class="space-y-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Academic Year *</label>
                                <select
                                    v-model="fee_groups.academic_year_id"
                                    class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">Select Academic Year...</option>
                                    <option v-for="ay in academic_years" :key="ay.id" :value="ay.id">{{ ay.name }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Fee Group Name *</label>
                                <input
                                    type="text"
                                    v-model="fee_groups.name"
                                    placeholder="e.g. Primary Wing Fee Structure"
                                    class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Application Fee (₹) *</label>
                                <input
                                    type="number"
                                    min="0"
                                    v-model="fee_groups.application_fee"
                                    class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Admission Fee (₹) *</label>
                                <input
                                    type="number"
                                    min="0"
                                    v-model="fee_groups.admission_fee"
                                    class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Security Deposit (₹) *</label>
                                <input
                                    type="number"
                                    min="0"
                                    v-model="fee_groups.deposit"
                                    class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </div>
                        </div>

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
                                :disabled="!isFirst"
                                @click="step = 2"
                                :class="isFirst ? 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm' : 'bg-slate-100 text-slate-400 cursor-not-allowed'"
                                class="px-5 py-2 rounded-xl text-sm font-semibold transition-colors"
                            >
                                Next: Select Grades
                            </button>
                        </div>
                    </div>

                    <!-- Step 2: Grades -->
                    <div v-if="step === 2" class="space-y-5">
                        <div class="flex items-center justify-between gap-3 flex-wrap">
                            <div>
                                <h3 class="text-sm font-bold text-slate-800">Applicable Grades</h3>
                                <p class="text-xs text-slate-500">
                                    Select all grades covered by this fee group ({{ fee_groups.fee_group_grades.length }} selected).
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="selectAllGrades"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100"
                                >
                                    Select All
                                </button>
                                <button
                                    type="button"
                                    @click="clearGrades"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200"
                                >
                                    Clear
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="g in grades"
                                :key="g.id"
                                type="button"
                                @click="toggleGrade(g.id)"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border text-xs font-semibold transition-all"
                                :class="isGradeSelected(g.id)
                                    ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm'
                                    : 'bg-white text-slate-700 border-slate-200 hover:border-indigo-300 hover:bg-slate-50'"
                            >
                                <CheckIcon v-if="isGradeSelected(g.id)" class="w-3.5 h-3.5" />
                                {{ g.name }}
                            </button>
                        </div>

                        <div class="flex items-center justify-between pt-4 border-t border-slate-100">
                            <button
                                type="button"
                                @click="step = 1"
                                class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50"
                            >
                                Back
                            </button>
                            <button
                                type="button"
                                :disabled="!isSecond"
                                @click="step = 3"
                                :class="isSecond ? 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm' : 'bg-slate-100 text-slate-400 cursor-not-allowed'"
                                class="px-5 py-2 rounded-xl text-sm font-semibold transition-colors"
                            >
                                Next: Fee Parameters
                            </button>
                        </div>
                    </div>

                    <!-- Step 3: Fee Parameters -->
                    <div v-if="step === 3" class="space-y-5">
                        <!-- Add Parameter Row -->
                        <div class="p-4 rounded-xl bg-slate-50/90 border border-slate-200/80 space-y-4">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Add Fee Parameter</h3>
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Parameter Name</label>
                                    <input
                                        type="text"
                                        v-model="fee_group_parameter.param"
                                        placeholder="e.g. Tuition Fee, Computer Lab Fee"
                                        class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Per Month (₹)</label>
                                    <input
                                        type="number"
                                        min="0"
                                        @input="onMonthlyFeeInput"
                                        v-model="fee_group_parameter.per_month_fee"
                                        placeholder="0"
                                        class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Per Year (₹)</label>
                                    <input
                                        type="number"
                                        min="0"
                                        v-model="fee_group_parameter.per_year_fee"
                                        placeholder="0"
                                        class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                </div>
                            </div>
                            <button
                                type="button"
                                :disabled="!canAddParam"
                                @click="addFeeParam"
                                :class="canAddParam ? 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm' : 'bg-slate-200 text-slate-400 cursor-not-allowed'"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold transition-colors"
                            >
                                <PlusIcon class="w-4 h-4" />
                                Add Parameter
                            </button>
                        </div>

                        <!-- Added Parameters List -->
                        <div v-if="fee_groups.fee_group_parameters.length === 0" class="rounded-xl border border-dashed border-slate-200 py-8 text-center text-xs text-slate-500">
                            No fee parameters added yet. Add at least one parameter (e.g. Tuition Fee) above.
                        </div>
                        <div v-else class="rounded-xl border border-slate-200/80 divide-y divide-slate-100 overflow-hidden">
                            <div
                                v-for="(item, ind) in fee_groups.fee_group_parameters"
                                :key="ind"
                                class="flex items-center justify-between gap-3 px-4 py-3 bg-white hover:bg-slate-50/70"
                            >
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-800">{{ item.param }}</p>
                                    <p class="text-xs text-slate-500">{{ formatCurrency(item.per_month_fee) }} / month</p>
                                </div>
                                <div class="flex items-center gap-3 shrink-0">
                                    <span class="text-sm font-bold text-indigo-700">{{ formatCurrency(item.per_year_fee) }} / yr</span>
                                    <button
                                        type="button"
                                        @click="removeFeeParam(ind)"
                                        class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                    >
                                        <TrashIcon class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                            <div class="flex items-center justify-between px-4 py-2.5 bg-slate-50 text-xs font-bold text-slate-700">
                                <span>Annual Parameter Total</span>
                                <span class="text-indigo-700">{{ formatCurrency(totalParameterYearFee) }}</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-4 border-t border-slate-100">
                            <button
                                type="button"
                                @click="step = 2"
                                class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50"
                            >
                                Back
                            </button>
                            <button
                                type="button"
                                :disabled="!isThird"
                                @click="step = 4"
                                :class="isThird ? 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm' : 'bg-slate-100 text-slate-400 cursor-not-allowed'"
                                class="px-5 py-2 rounded-xl text-sm font-semibold transition-colors"
                            >
                                Next: Installments
                            </button>
                        </div>
                    </div>

                    <!-- Step 4: Installments -->
                    <div v-if="step === 4" class="space-y-5">
                        <div class="p-4 rounded-xl bg-slate-50/90 border border-slate-200/80 space-y-4">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Add Installment</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">At Admission?</label>
                                    <select
                                        v-model="fee_group_installment.payable_at_admission"
                                        class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        <option value="Yes">Yes</option>
                                        <option value="No">No</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Index #</label>
                                    <input
                                        type="number"
                                        min="1"
                                        v-model="fee_group_installment.ind"
                                        class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Title</label>
                                    <input
                                        type="text"
                                        v-model="fee_group_installment.name"
                                        placeholder="e.g. Term 1"
                                        class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Due Date</label>
                                    <input
                                        type="date"
                                        v-model="fee_group_installment.due_date"
                                        class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Amount (₹)</label>
                                    <input
                                        type="number"
                                        min="0"
                                        v-model="fee_group_installment.amount"
                                        placeholder="0"
                                        class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                    />
                                </div>
                            </div>
                            <button
                                type="button"
                                :disabled="!canAddInstallment"
                                @click="addInstallment"
                                :class="canAddInstallment ? 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm' : 'bg-slate-200 text-slate-400 cursor-not-allowed'"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold transition-colors"
                            >
                                <PlusIcon class="w-4 h-4" />
                                Add Installment
                            </button>
                        </div>

                        <div v-if="fee_groups.fee_group_installments.length === 0" class="rounded-xl border border-dashed border-slate-200 py-8 text-center text-xs text-slate-500">
                            No installments added yet. Add at least one installment schedule above.
                        </div>
                        <div v-else class="rounded-xl border border-slate-200/80 divide-y divide-slate-100 overflow-hidden">
                            <div
                                v-for="(item, ind) in fee_groups.fee_group_installments"
                                :key="ind"
                                class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-4 py-3 bg-white hover:bg-slate-50/70"
                            >
                                <div class="flex items-center gap-2.5 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-md text-xs font-bold bg-slate-100 text-slate-700">#{{ item.ind }}</span>
                                    <span class="text-sm font-semibold text-slate-800">{{ item.name }}</span>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs bg-slate-100 text-slate-600">
                                        <CalendarDaysIcon class="w-3.5 h-3.5" />
                                        Due {{ item.due_date }}
                                    </span>
                                    <span
                                        v-if="item.payable_at_admission === 'Yes'"
                                        class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/70"
                                    >
                                        Payable at Admission
                                    </span>
                                </div>
                                <div class="flex items-center gap-3 shrink-0">
                                    <span class="text-sm font-bold text-indigo-700">{{ formatCurrency(item.amount) }}</span>
                                    <button
                                        type="button"
                                        @click="removeInstallment(ind)"
                                        class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                    >
                                        <TrashIcon class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                            <div class="flex items-center justify-between px-4 py-2.5 bg-slate-50 text-xs font-bold text-slate-700">
                                <span>Total Installments</span>
                                <span class="text-indigo-700">{{ formatCurrency(totalInstallmentAmount) }}</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-4 border-t border-slate-100">
                            <button
                                type="button"
                                @click="step = 3"
                                class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50"
                            >
                                Back
                            </button>
                            <button
                                type="button"
                                :disabled="!isFourth"
                                @click="step = 5"
                                :class="isFourth ? 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm' : 'bg-slate-100 text-slate-400 cursor-not-allowed'"
                                class="px-5 py-2 rounded-xl text-sm font-semibold transition-colors"
                            >
                                Next: Late Fee Policy
                            </button>
                        </div>
                    </div>

                    <!-- Step 5: Late Fee -->
                    <div v-if="step === 5" class="space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Late Fee Amount (₹) *</label>
                                <input
                                    type="number"
                                    min="0"
                                    v-model="fee_groups.fee_group_late_fee.amount"
                                    class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Charging Frequency *</label>
                                <select
                                    v-model="fee_groups.fee_group_late_fee.per"
                                    class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">Select frequency...</option>
                                    <option value="Day">Per Day</option>
                                    <option value="Week">Per Week</option>
                                    <option value="Month">Per Month</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-4 border-t border-slate-100">
                            <button
                                type="button"
                                @click="step = 4"
                                class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50"
                            >
                                Back
                            </button>
                            <button
                                type="button"
                                :disabled="!isFifth || isSaving"
                                @click="saveFee"
                                :class="isFifth && !isSaving ? 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm' : 'bg-slate-100 text-slate-400 cursor-not-allowed'"
                                class="px-5 py-2.5 rounded-xl text-sm font-semibold transition-colors"
                            >
                                {{ isSaving ? 'Saving...' : (fee_groups.id ? 'Update Fee Group' : 'Save Fee Group') }}
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Empty State -->
            <div v-if="filteredFeeGroups.length === 0" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-10 text-center">
                <CurrencyRupeeIcon class="w-10 h-10 text-slate-300 mx-auto mb-3" />
                <p class="text-sm font-semibold text-slate-700">No fee groups found</p>
                <p class="text-xs text-slate-500 mt-1">Click "Add Fee Group" above to create your first fee structure.</p>
            </div>

            <!-- Full-width Fee Group Cards -->
            <div v-else class="grid grid-cols-1 gap-5">
                <section
                    v-for="fg in filteredFeeGroups"
                    :key="fg.id"
                    class="w-full bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden"
                >
                    <!-- Card Header -->
                    <div class="px-5 sm:px-6 py-4 bg-slate-50/90 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h2 class="text-base sm:text-lg font-bold text-slate-900">{{ fg.name }}</h2>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                    {{ fg.academic_year?.name }}
                                </span>
                            </div>
                            <div class="flex items-center gap-1.5 flex-wrap mt-2">
                                <span
                                    v-for="grade in fg.fee_group_grades"
                                    :key="grade.id"
                                    class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-violet-50 text-violet-700 border border-violet-200/70"
                                >
                                    {{ grade.grade?.name }}
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0 self-start md:self-center">
                            <a
                                :href="'/pdf/fee_group/' + fg.id"
                                target="_blank"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 transition-colors"
                            >
                                <ArrowDownTrayIcon class="w-4 h-4" />
                                PDF
                            </a>
                            <button
                                type="button"
                                @click="editClicked(fg)"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:border-indigo-300 hover:text-indigo-600 transition-colors"
                            >
                                <PencilSquareIcon class="w-4 h-4" />
                                Edit
                            </button>
                            <button
                                type="button"
                                @click="deleteClicked(fg)"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 transition-colors"
                            >
                                <TrashIcon class="w-4 h-4" />
                                Delete
                            </button>
                        </div>
                    </div>

                    <!-- Card Body -->
                    <div class="p-5 sm:p-6 space-y-5">
                        <!-- One-time / Summary Strip -->
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                            <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Application Fee</p>
                                <p class="text-base font-bold text-slate-900 mt-1">{{ formatCurrency(fg.application_fee) }}</p>
                            </div>
                            <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Admission Fee</p>
                                <p class="text-base font-bold text-slate-900 mt-1">{{ formatCurrency(fg.admission_fee) }}</p>
                            </div>
                            <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Security Deposit</p>
                                <p class="text-base font-bold text-slate-900 mt-1">{{ formatCurrency(fg.deposit) }}</p>
                            </div>
                            <div class="p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-200/70">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">Annual Fee Total</p>
                                <p class="text-base font-bold text-indigo-800 mt-1">{{ formatCurrency(feeGroupAnnualTotal(fg)) }}</p>
                            </div>
                        </div>

                        <!-- Parameters & Installments 2-col on desktop -->
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                            <!-- Fee Parameters -->
                            <div class="rounded-xl border border-slate-200/80 overflow-hidden">
                                <div class="px-4 py-2.5 bg-slate-50/90 border-b border-slate-100 text-xs font-bold uppercase tracking-wider text-slate-600">
                                    Fee Parameters
                                </div>
                                <div class="divide-y divide-slate-100">
                                    <div
                                        v-for="param in fg.fee_group_parameters"
                                        :key="param.id"
                                        class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm"
                                    >
                                        <div>
                                            <span class="font-medium text-slate-800">{{ param.param }}</span>
                                            <span class="text-xs text-slate-400 ml-1.5">({{ formatCurrency(param.per_month_fee) }}/mo)</span>
                                        </div>
                                        <span class="font-semibold text-slate-900">{{ formatCurrency(param.per_year_fee) }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Installments -->
                            <div class="rounded-xl border border-slate-200/80 overflow-hidden">
                                <div class="px-4 py-2.5 bg-slate-50/90 border-b border-slate-100 text-xs font-bold uppercase tracking-wider text-slate-600">
                                    Installment Schedule
                                </div>
                                <div class="divide-y divide-slate-100">
                                    <div
                                        v-for="emi in fg.fee_group_installments"
                                        :key="emi.id"
                                        class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm"
                                    >
                                        <div class="min-w-0">
                                            <span class="font-medium text-slate-800">{{ emi.name }}</span>
                                            <span class="text-xs text-slate-400 ml-1.5">Due {{ emi.due_date }}</span>
                                            <span
                                                v-if="emi.payable_at_admission === 'Yes'"
                                                class="ml-1.5 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700"
                                            >
                                                Admission
                                            </span>
                                        </div>
                                        <span class="font-semibold text-slate-900 shrink-0">{{ formatCurrency(emi.amount) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Late Fee Strip -->
                        <div
                            v-if="fg.fee_group__late_fee"
                            class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-50/70 border border-amber-200/70 text-xs text-amber-800"
                        >
                            <ExclamationTriangleIcon class="w-4 h-4 text-amber-600 shrink-0" />
                            <span>
                                <strong>Late Fee Policy:</strong> {{ formatCurrency(fg.fee_group__late_fee.amount) }} per {{ fg.fee_group__late_fee.per }} after due date.
                            </span>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </Administrator>
</template>
