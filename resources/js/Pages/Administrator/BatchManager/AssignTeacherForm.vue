<script>
import { XMarkIcon, UserIcon, UsersIcon, IdentificationIcon } from '@heroicons/vue/24/outline';

export default {
    components: { XMarkIcon, UserIcon, UsersIcon, IdentificationIcon },

    props: {
        title: String,
        subject: Object,
        teacher: Object,
        grade_id: [Number, String],
    },

    data() {
        return {
            role: '',
            staff_id: '',
            assistant_id: '',
        };
    },

    methods: {
        setAssistant() {
            if (!this.assistant_id) {
                this.assistant_id = this.staff_id;
            }
        },
    },

    created() {
        if (this.teacher != null) {
            this.role = this.teacher.role || '';
            this.staff_id = this.teacher.staff_id || '';
            this.assistant_id = this.teacher.assistant_id || '';
        }
    },

    computed: {
        isInvalid() {
            return !this.role || !this.staff_id;
        },

        validTeachers() {
            const teachers = [];
            const subjectTeachers = this.subject?.subject?.subject_teachers || [];
            subjectTeachers.forEach((teacher) => {
                const grades = teacher.staff?.staff_grades || [];
                grades.forEach((grade) => {
                    if (grade.grade_id == this.grade_id) {
                        teachers.push(teacher);
                    }
                });
            });
            return teachers;
        },
    },
};
</script>

<template>
    <div class="bg-white w-[92vw] max-w-md rounded-2xl shadow-xl border border-slate-200/80 overflow-hidden">
        <!-- Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-slate-50/70">
            <div>
                <h2 class="text-base font-bold text-slate-900">{{ title }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Assign teacher for <span class="font-semibold text-indigo-600">{{ subject?.subject?.name }}</span>
                </p>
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
            <div v-if="validTeachers.length === 0" class="rounded-xl bg-amber-50 border border-amber-200/80 px-3.5 py-2.5 text-xs text-amber-800">
                No staff members are currently mapped to teach <strong>{{ subject?.subject?.name }}</strong> for this grade.
            </div>

            <div>
                <label for="staff_id" class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 mb-1.5">
                    <UserIcon class="w-4 h-4 text-indigo-500" />
                    Primary Teacher
                </label>
                <select
                    @change="setAssistant"
                    name="staff_id"
                    id="staff_id"
                    v-model="staff_id"
                    class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">Select Teacher...</option>
                    <option v-for="staff in validTeachers" :key="staff.id || staff.staff.id" :value="staff.staff.id">
                        {{ staff.staff.full_name }}{{ staff.staff.degree ? ' — ' + staff.staff.degree : '' }}
                    </option>
                </select>
            </div>

            <div>
                <label for="assistant_id" class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 mb-1.5">
                    <UsersIcon class="w-4 h-4 text-indigo-500" />
                    Assistant Teacher
                </label>
                <select
                    name="assistant_id"
                    id="assistant_id"
                    v-model="assistant_id"
                    class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">Select Assistant...</option>
                    <option v-for="staff in validTeachers" :key="'asst-' + (staff.id || staff.staff.id)" :value="staff.staff.id">
                        {{ staff.staff.full_name }}{{ staff.staff.degree ? ' — ' + staff.staff.degree : '' }}
                    </option>
                </select>
            </div>

            <div>
                <label for="role" class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 mb-1.5">
                    <IdentificationIcon class="w-4 h-4 text-indigo-500" />
                    Teacher Role
                </label>
                <select
                    name="role"
                    id="role"
                    v-model="role"
                    class="w-full rounded-xl border-slate-200 text-sm text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">Select Role...</option>
                    <option value="Class teacher">Class teacher</option>
                    <option value="Co-class teacher">Co-class teacher</option>
                    <option value="Subject teacher">Subject teacher</option>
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
                @click="$emit('save', { role, staff_id, assistant_id: assistant_id || staff_id })"
                :class="isInvalid ? 'opacity-50 cursor-not-allowed' : 'hover:bg-indigo-700 shadow-sm'"
                class="px-4 py-2 rounded-xl text-sm font-semibold text-white bg-indigo-600 transition-colors"
            >
                Save Assignment
            </button>
        </div>
    </div>
</template>
