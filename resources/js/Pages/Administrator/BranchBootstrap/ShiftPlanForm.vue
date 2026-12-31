<script>
import { XMarkIcon } from '@heroicons/vue/24/outline';

export default {
    components: {
        XMarkIcon,
    },

    props: {
        student_shift: Object,
        plan: Object,
    },

    computed: {
        isInvalid() {
            return (
                this.planForm.student_shift_id === '' ||
                this.planForm.period_index === '' ||
                this.planForm.from === '' ||
                this.planForm.to === '' ||
                this.planForm.slot === '' ||
                this.planForm.is_in_halfday === ''
            );
        },
    },

    data() {
        return {
            planForm: {
                id: '',
                student_shift_id: '',
                period_index: '',
                from: '',
                to: '',
                slot: 'Lecture',
                is_in_halfday: 'Yes',
            },

            slots: [
                { key: 'Lecture', val: 'Lecture' },
                { key: 'Short Break', val: 'Short Break' },
                { key: 'Long Break', val: 'Long Break' },
                { key: 'Interaction', val: 'Interaction' },
                { key: 'Prayer', val: 'Prayer' },
                { key: 'Assembly', val: 'Assembly' },
            ],

            yesNo: [
                { key: 'Yes', val: 'Yes (Included in Halfday)' },
                { key: 'No', val: 'No (Full Day Only)' },
            ],
        };
    },

    created() {
        if (this.student_shift) {
            this.planForm.student_shift_id = this.student_shift.id;
            const existing = this.student_shift.student_shift_plans || [];
            this.planForm.period_index = existing.length + 1;
        }

        if (this.plan) {
            this.planForm.id = this.plan.id;
            this.planForm.student_shift_id = this.plan.student_shift_id;
            this.planForm.period_index = this.plan.period_index;
            this.planForm.from = this.plan.from;
            this.planForm.to = this.plan.to;
            this.planForm.slot = this.plan.slot;
            this.planForm.is_in_halfday = this.plan.is_in_halfday;
        }
    },
};
</script>

<template>
    <div class="bg-white w-[92vw] max-w-md rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
        <!-- Modal Header -->
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-900">
                    {{ planForm.id ? 'Edit Shift Slot' : 'Add Shift Slot' }}
                </h2>
                <p v-if="student_shift" class="text-xs text-slate-500 mt-0.5">{{ student_shift.name }}</p>
            </div>
            <button
                type="button"
                @click="$emit('close', true)"
                aria-label="Close modal"
                class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors"
            >
                <XMarkIcon class="w-5 h-5" />
            </button>
        </div>

        <!-- Form Body -->
        <form @submit.prevent="$emit('save', planForm)" class="p-5 space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="slot-period-index" class="block text-sm font-medium text-slate-700 mb-1.5">
                        Period # <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="slot-period-index"
                        type="number"
                        min="1"
                        v-model="planForm.period_index"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                    />
                </div>

                <div>
                    <label for="slot-type" class="block text-sm font-medium text-slate-700 mb-1.5">
                        Slot Type <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="slot-type"
                        v-model="planForm.slot"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                    >
                        <option v-for="s in slots" :key="s.key" :value="s.key">{{ s.val }}</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="slot-from" class="block text-sm font-medium text-slate-700 mb-1.5">
                        From Time <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="slot-from"
                        type="time"
                        v-model="planForm.from"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                    />
                </div>

                <div>
                    <label for="slot-to" class="block text-sm font-medium text-slate-700 mb-1.5">
                        To Time <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="slot-to"
                        type="time"
                        v-model="planForm.to"
                        required
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                    />
                </div>
            </div>

            <div>
                <label for="slot-halfday" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Include in Halfday? <span class="text-rose-500">*</span>
                </label>
                <select
                    id="slot-halfday"
                    v-model="planForm.is_in_halfday"
                    required
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                >
                    <option v-for="yn in yesNo" :key="yn.key" :value="yn.key">{{ yn.val }}</option>
                </select>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                <button
                    type="button"
                    @click="$emit('close', true)"
                    class="px-4 py-2 rounded-xl text-sm font-medium text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 transition-colors"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    :disabled="isInvalid"
                    class="px-5 py-2 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed shadow-sm transition-colors"
                >
                    {{ planForm.id ? 'Update Slot' : 'Save Slot' }}
                </button>
            </div>
        </form>
    </div>
</template>
