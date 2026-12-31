<script>
import { XMarkIcon, BuildingOffice2Icon, ClockIcon } from '@heroicons/vue/24/outline';

export default {
    components: { XMarkIcon, BuildingOffice2Icon, ClockIcon },

    props: {
        classrooms: [Array, Object],
        student_shifts: [Array, Object],
        title: String,
        ssid: [Number, String],
        cid: [Number, String],
    },

    data() {
        return {
            classroom_id: '',
            student_shift_id: '',
        };
    },

    mounted() {
        this.classroom_id = this.cid ?? '';
        this.student_shift_id = this.ssid ?? '';
    },

    computed: {
        isInvalid() {
            return !this.classroom_id || !this.student_shift_id;
        },
    },
};
</script>

<template>
    <div class="bg-white w-[92vw] max-w-md rounded-2xl shadow-xl border border-slate-200/80 overflow-hidden">
        <!-- Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <div>
                <h2 class="text-base font-bold text-slate-900">Update {{ title }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">Change the assigned classroom or student shift for this batch.</p>
            </div>
            <button
                type="button"
                @click="$emit('close', true)"
                class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 transition-colors"
            >
                <XMarkIcon class="w-5 h-5" />
            </button>
        </div>

        <!-- Body -->
        <div class="p-6 space-y-4">
            <div>
                <label for="classroom_id" class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 mb-1.5">
                    <BuildingOffice2Icon class="w-4 h-4 text-indigo-500" />
                    Classroom
                </label>
                <select
                    name="classroom_id"
                    id="classroom_id"
                    v-model="classroom_id"
                    class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">Select a classroom...</option>
                    <option v-for="classroom in classrooms" :key="classroom.id" :value="classroom.id">
                        {{ classroom.name }} (Capacity: {{ classroom.capacity }})
                    </option>
                </select>
            </div>

            <div>
                <label for="student_shift_id" class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 mb-1.5">
                    <ClockIcon class="w-4 h-4 text-indigo-500" />
                    Student Shift
                </label>
                <select
                    name="student_shift_id"
                    id="student_shift_id"
                    v-model="student_shift_id"
                    class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">Select a shift...</option>
                    <option v-for="shift in student_shifts" :key="shift.id" :value="shift.id">
                        {{ shift.name }} ({{ (shift.from || '').substring(0, 5) }} - {{ (shift.to || '').substring(0, 5) }})
                    </option>
                </select>
            </div>
        </div>

        <!-- Footer -->
        <div class="flex items-center justify-end gap-2.5 px-6 py-4 bg-slate-50/70 border-t border-slate-100">
            <button
                type="button"
                @click="$emit('close', true)"
                class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition-colors"
            >
                Cancel
            </button>
            <button
                type="button"
                :disabled="isInvalid"
                @click="$emit('save', { classroom_id, student_shift_id })"
                :class="isInvalid ? 'opacity-50 cursor-not-allowed' : 'hover:bg-indigo-700 shadow-sm'"
                class="px-4 py-2 rounded-xl text-sm font-semibold text-white bg-indigo-600 transition-colors"
            >
                Update Batch
            </button>
        </div>
    </div>
</template>
