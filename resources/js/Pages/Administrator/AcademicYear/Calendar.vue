<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    CalendarDaysIcon,
    PlusIcon,
    XMarkIcon,
    PencilSquareIcon,
    TrashIcon,
    ArrowRightIcon,
    CheckCircleIcon
} from '@heroicons/vue/24/outline';

export default {
    components: {
        Administrator,
        Head,
        Link,
        CalendarDaysIcon,
        PlusIcon,
        XMarkIcon,
        PencilSquareIcon,
        TrashIcon,
        ArrowRightIcon,
        CheckCircleIcon,
    },

    props: {
        academic_years: Array,
    },

    data() {
        return {
            selectedAcademicYearId: null,
            calendars: [],
            loadingCalendars: false,

            showCalendarForm: false,
            savingCalendar: false,
            statusMessage: '',
            statusError: '',

            calendarForm: {
                id: null,
                name: '',
                description: '',
            },
        };
    },

    methods: {
        csrfHeaders() {
            return {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': this.$page.props.csrf_token,
            };
        },

        flashSuccess(msg) {
            this.statusError = '';
            this.statusMessage = msg;
            setTimeout(() => {
                if (this.statusMessage === msg) this.statusMessage = '';
            }, 3500);
        },

        flashError(msg) {
            this.statusMessage = '';
            this.statusError = msg;
        },

        async fetchCalendars() {
            if (!this.selectedAcademicYearId) {
                this.calendars = [];
                return;
            }
            this.loadingCalendars = true;
            try {
                const res = await fetch(`/academic_year/calendars/fetch/${this.selectedAcademicYearId}`);
                const list = await res.json();
                this.calendars = Array.isArray(list) ? list : [];
            } finally {
                this.loadingCalendars = false;
            }
        },

        openCreateCalendar() {
            this.calendarForm = { id: null, name: '', description: '' };
            this.showCalendarForm = true;
            this.$nextTick(() => {
                const el = document.getElementById('cal-name');
                if (el) el.focus();
            });
        },

        openEditCalendar(cal) {
            this.calendarForm = {
                id: cal.id,
                name: cal.name,
                description: cal.description || '',
            };
            this.showCalendarForm = true;
            this.$nextTick(() => {
                const el = document.getElementById('cal-name');
                if (el) {
                    el.focus();
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        },

        async saveCalendar() {
            if (!this.calendarForm.name.trim() || !this.selectedAcademicYearId) return;
            this.savingCalendar = true;
            try {
                const res = await fetch('/academic_year/calendars/save', {
                    method: 'POST',
                    headers: this.csrfHeaders(),
                    body: JSON.stringify({
                        id: this.calendarForm.id,
                        academic_year_id: this.selectedAcademicYearId,
                        name: this.calendarForm.name.trim(),
                        description: this.calendarForm.description.trim(),
                    }),
                });
                const payload = await res.json();
                if (!res.ok) {
                    this.flashError(payload.message || 'Could not save calendar.');
                    return;
                }
                this.showCalendarForm = false;
                this.flashSuccess(payload.message || 'Calendar saved.');
                await this.fetchCalendars();
            } finally {
                this.savingCalendar = false;
            }
        },

        deleteCalendar(cal) {
            this.$swal.fire({
                title: 'Delete Calendar?',
                text: `Delete "${cal.name}" and all of its weekoffs, holidays, and halfdays?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                cancelButtonText: 'Cancel',
                confirmButtonText: 'Yes, Delete',
            }).then(async (e) => {
                if (e.isConfirmed) {
                    await fetch('/academic_year/calendars/delete', {
                        method: 'POST',
                        headers: this.csrfHeaders(),
                        body: JSON.stringify({ id: cal.id }),
                    });
                    this.flashSuccess('Calendar deleted.');
                    await this.fetchCalendars();
                }
            });
        },
    },

    mounted() {
        if (this.academic_years && this.academic_years.length > 0) {
            this.selectedAcademicYearId = this.academic_years[0].id;
            this.fetchCalendars();
        }
    },
};
</script>

<template>
    <Head title="Calendars" />

    <Administrator>
        <div class="w-full space-y-6">
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
                <!-- Header -->
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Calendars</h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                {{ calendars.length }}
                            </span>
                        </div>
                        <p class="text-sm text-slate-500 mt-0.5">
                            Create separate calendars for Students, Staff, Watchmen, or any custom group. Open a calendar to manage its weekoffs, holidays, and halfdays.
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
                        <select
                            v-model="selectedAcademicYearId"
                            @change="fetchCalendars"
                            aria-label="Select Academic Year"
                            class="rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm font-semibold text-slate-800 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                        >
                            <option v-for="ay in academic_years" :key="ay.id" :value="ay.id">
                                {{ ay.name }} ({{ ay.from }} to {{ ay.to }})
                            </option>
                        </select>

                        <button
                            type="button"
                            @click="showCalendarForm ? (showCalendarForm = false) : openCreateCalendar()"
                            :disabled="!selectedAcademicYearId"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-colors whitespace-nowrap disabled:opacity-50"
                            :class="showCalendarForm ? 'bg-slate-100 text-slate-700 hover:bg-slate-200' : 'bg-indigo-600 text-white hover:bg-indigo-700'"
                        >
                            <XMarkIcon v-if="showCalendarForm" class="w-4 h-4" />
                            <PlusIcon v-else class="w-4 h-4" />
                            <span>{{ showCalendarForm ? 'Close Form' : 'Create Calendar' }}</span>
                        </button>
                    </div>
                </div>

                <!-- Flash Messages -->
                <div v-if="statusMessage" role="status" class="mt-4 flex items-center gap-2 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
                    <CheckCircleIcon class="w-5 h-5 shrink-0" />
                    <span>{{ statusMessage }}</span>
                </div>
                <div v-if="statusError" role="alert" class="mt-4 px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm font-medium">
                    {{ statusError }}
                </div>

                <!-- Create / Edit Calendar Form -->
                <div v-if="showCalendarForm" class="mt-5 bg-slate-50/80 border border-slate-200 rounded-2xl p-5">
                    <h2 class="text-base font-bold text-slate-900 mb-4">
                        {{ calendarForm.id ? 'Edit Calendar' : 'Create New Calendar' }}
                    </h2>

                    <form @submit.prevent="saveCalendar" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="cal-name" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Calendar Name <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="cal-name"
                                    type="text"
                                    v-model="calendarForm.name"
                                    required
                                    placeholder="e.g. Students Calendar, Staff Calendar, Watchmen"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                            </div>
                            <div>
                                <label for="cal-desc" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Short Description
                                </label>
                                <input
                                    id="cal-desc"
                                    type="text"
                                    v-model="calendarForm.description"
                                    placeholder="e.g. Working days and holiday schedule for this group"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200">
                            <button
                                type="button"
                                @click="showCalendarForm = false"
                                class="px-4 py-2 rounded-xl text-sm font-medium text-slate-700 bg-white border border-slate-300 hover:bg-slate-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="savingCalendar"
                                class="px-5 py-2 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 shadow-sm"
                            >
                                {{ savingCalendar ? 'Saving...' : (calendarForm.id ? 'Update Calendar' : 'Save Calendar') }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Full-Width Calendars List -->
                <div v-if="calendars.length > 0" class="mt-6 grid grid-cols-1 gap-3">
                    <article
                        v-for="cal in calendars"
                        :key="cal.id"
                        class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 sm:p-5 rounded-xl border border-slate-200 bg-white hover:border-indigo-200 hover:shadow-sm transition-all duration-150"
                    >
                        <div class="flex items-start sm:items-center gap-3.5 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center shrink-0">
                                <CalendarDaysIcon class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-base font-bold text-slate-900 truncate">{{ cal.name }}</h3>
                                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                                    {{ cal.description || 'No description provided.' }}
                                </p>
                                <div class="mt-2 flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                                    <span class="px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200/70">
                                        {{ cal.weekoffs_count || 0 }} Weekoffs
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/70">
                                        {{ cal.holidays_count || 0 }} Holidays
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200/70">
                                        {{ cal.halfdays_count || 0 }} Halfdays
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <Link
                                :href="`/academic_year/calendar/${cal.id}`"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition-colors mr-1"
                            >
                                <span>Manage Schedule</span>
                                <ArrowRightIcon class="w-3.5 h-3.5" />
                            </Link>
                            <button
                                type="button"
                                @click="openEditCalendar(cal)"
                                title="Edit Calendar"
                                aria-label="Edit Calendar"
                                class="p-2 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-amber-50 transition-colors"
                            >
                                <PencilSquareIcon class="w-4 h-4" />
                            </button>
                            <button
                                type="button"
                                @click="deleteCalendar(cal)"
                                title="Delete Calendar"
                                aria-label="Delete Calendar"
                                class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                            >
                                <TrashIcon class="w-4 h-4" />
                            </button>
                        </div>
                    </article>
                </div>

                <!-- Loading / Empty State -->
                <div v-else-if="loadingCalendars" class="mt-6 py-10 flex items-center justify-center">
                    <div class="inline-flex items-center gap-2 text-xs font-semibold text-indigo-600">
                        <span class="w-4 h-4 rounded-full border-2 border-indigo-600 border-t-transparent animate-spin"></span>
                        <span>Loading calendars...</span>
                    </div>
                </div>
                <div v-else class="mt-6 text-center py-12 px-4 rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/50">
                    <CalendarDaysIcon class="w-10 h-10 text-slate-300 mx-auto mb-3" />
                    <h3 class="text-sm font-semibold text-slate-700">No calendars created for this Academic Year yet</h3>
                    <p class="text-xs text-slate-500 mt-1">Click "Create Calendar" to add calendars for Students, Staff, Watchmen, etc.</p>
                </div>
            </section>
        </div>
    </Administrator>
</template>
