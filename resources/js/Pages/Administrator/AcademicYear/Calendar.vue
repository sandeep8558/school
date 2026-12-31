<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head } from '@inertiajs/vue3';
import {
    CalendarDaysIcon,
    PlusIcon,
    XMarkIcon,
    PencilSquareIcon,
    TrashIcon,
    ChevronLeftIcon,
    ChevronRightIcon,
    SunIcon,
    SparklesIcon,
    ClockIcon,
    CheckCircleIcon
} from '@heroicons/vue/24/outline';

const defaultWeekdays = () => ({
    monday:    { label: 'Mon', is: false, first: true, second: true, third: true, fourth: true, fifth: true },
    tuesday:   { label: 'Tue', is: false, first: true, second: true, third: true, fourth: true, fifth: true },
    wednesday: { label: 'Wed', is: false, first: true, second: true, third: true, fourth: true, fifth: true },
    thursday:  { label: 'Thu', is: false, first: true, second: true, third: true, fourth: true, fifth: true },
    friday:    { label: 'Fri', is: false, first: true, second: true, third: true, fourth: true, fifth: true },
    saturday:  { label: 'Sat', is: false, first: true, second: true, third: true, fourth: true, fifth: true },
    sunday:    { label: 'Sun', is: false, first: true, second: true, third: true, fourth: true, fifth: true },
});

export default {
    components: {
        Administrator,
        Head,
        CalendarDaysIcon,
        PlusIcon,
        XMarkIcon,
        PencilSquareIcon,
        TrashIcon,
        ChevronLeftIcon,
        ChevronRightIcon,
        SunIcon,
        SparklesIcon,
        ClockIcon,
        CheckCircleIcon,
    },

    props: {
        academic_years: Array,
    },

    data() {
        const now = new Date();
        return {
            selectedAcademicYearId: null,
            calendars: [],
            selectedCalendar: null,
            events: [],
            loadingCalendars: false,
            loadingEvents: false,

            // Create / Edit Calendar Form
            showCalendarForm: false,
            savingCalendar: false,
            calendarForm: {
                id: null,
                name: '',
                description: '',
            },

            // Quick Action Panels ('weekoff' | 'holiday' | 'halfday' | null)
            activeTool: null,
            submittingTool: false,
            statusMessage: '',
            statusError: '',

            recurringForm: {
                note: '',
                days: defaultWeekdays(),
            },

            holidayForm: {
                from: '',
                to: '',
                note: '',
            },

            // Interactive Month View State
            viewYear: now.getFullYear(),
            viewMonth: now.getMonth(),
            monthNames: [
                'January', 'February', 'March', 'April', 'May', 'June',
                'July', 'August', 'September', 'October', 'November', 'December',
            ],
            dayHeaders: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],

            // Single-Date Quick Editor Modal
            activeDateModal: null,
            dayHolidayNote: '',
            dayHalfdayNote: 'Halfday',
        };
    },

    computed: {
        selectedAcademicYear() {
            return (this.academic_years || []).find((ay) => ay.id === this.selectedAcademicYearId) || null;
        },

        eventsByDate() {
            const map = {};
            this.events.forEach((ev) => {
                if (!map[ev.on_date]) map[ev.on_date] = [];
                map[ev.on_date].push(ev);
            });
            return map;
        },

        todayStr() {
            const d = new Date();
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        },

        calendarCells() {
            const firstDay = new Date(this.viewYear, this.viewMonth, 1).getDay();
            const daysInMonth = new Date(this.viewYear, this.viewMonth + 1, 0).getDate();
            const totalSlots = firstDay + daysInMonth <= 35 ? 35 : 42;
            const cells = [];

            for (let i = 0; i < totalSlots; i++) {
                const dayNum = i - firstDay + 1;
                if (dayNum < 1 || dayNum > daysInMonth) {
                    cells.push({ key: `empty-${i}`, empty: true });
                } else {
                    const dateStr = `${this.viewYear}-${String(this.viewMonth + 1).padStart(2, '0')}-${String(dayNum).padStart(2, '0')}`;
                    cells.push({
                        key: dateStr,
                        empty: false,
                        dayNum,
                        dateStr,
                        isToday: dateStr === this.todayStr,
                        events: this.eventsByDate[dateStr] || [],
                    });
                }
            }
            return cells;
        },

        activeDateEvents() {
            if (!this.activeDateModal) return [];
            return this.eventsByDate[this.activeDateModal] || [];
        },

        countsForSelectedCalendar() {
            let weekoffs = 0;
            let holidays = 0;
            let halfdays = 0;
            this.events.forEach((e) => {
                if (e.type === 'Weekoff') weekoffs++;
                else if (e.type === 'Holiday') holidays++;
                else if (e.type === 'Halfday') halfdays++;
            });
            return { weekoffs, holidays, halfdays };
        },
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

        async onAcademicYearChange() {
            this.selectedCalendar = null;
            this.events = [];
            this.activeTool = null;
            if (!this.selectedAcademicYearId) {
                this.calendars = [];
                return;
            }

            // Jump calendar view to academic year start if today is outside range
            const ay = this.selectedAcademicYear;
            if (ay && ay.from && ay.to) {
                const today = new Date(this.todayStr);
                if (today < new Date(ay.from) || today > new Date(ay.to)) {
                    const start = new Date(ay.from + 'T00:00:00');
                    this.viewYear = start.getFullYear();
                    this.viewMonth = start.getMonth();
                } else {
                    const now = new Date();
                    this.viewYear = now.getFullYear();
                    this.viewMonth = now.getMonth();
                }
            }

            await this.fetchCalendars();
        },

        async fetchCalendars(keepSelectedId = null) {
            if (!this.selectedAcademicYearId) return;
            this.loadingCalendars = true;
            try {
                const res = await fetch(`/academic_year/calendars/fetch/${this.selectedAcademicYearId}`);
                const list = await res.json();
                this.calendars = Array.isArray(list) ? list : [];

                if (this.calendars.length > 0) {
                    const targetId = keepSelectedId || (this.selectedCalendar ? this.selectedCalendar.id : null);
                    const match = this.calendars.find((c) => c.id === targetId) || this.calendars[0];
                    await this.selectCalendar(match);
                } else {
                    this.selectedCalendar = null;
                    this.events = [];
                }
            } finally {
                this.loadingCalendars = false;
            }
        },

        async selectCalendar(cal) {
            this.selectedCalendar = cal;
            this.loadingEvents = true;
            try {
                const res = await fetch(`/academic_year/calendars/${cal.id}/events`);
                this.events = await res.json();
            } finally {
                this.loadingEvents = false;
            }
        },

        syncCalendarCardCounts() {
            if (!this.selectedCalendar) return;
            const c = this.countsForSelectedCalendar;
            const target = this.calendars.find((cal) => cal.id === this.selectedCalendar.id);
            if (target) {
                target.weekoffs_count = c.weekoffs;
                target.holidays_count = c.holidays;
                target.halfdays_count = c.halfdays;
            }
        },

        // Calendar CRUD
        openCreateCalendar() {
            this.calendarForm = { id: null, name: '', description: '' };
            this.showCalendarForm = true;
        },

        openEditCalendar(cal) {
            this.calendarForm = {
                id: cal.id,
                name: cal.name,
                description: cal.description || '',
            };
            this.showCalendarForm = true;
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
                await this.fetchCalendars(payload.calendar?.id);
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

        // Bulk Tools
        openTool(tool) {
            if (this.activeTool === tool) {
                this.activeTool = null;
                return;
            }
            this.activeTool = tool;
            this.statusError = '';
            if (tool === 'weekoff') {
                this.recurringForm = { note: 'Week Off', days: defaultWeekdays() };
                this.recurringForm.days.sunday.is = true;
            } else if (tool === 'halfday') {
                this.recurringForm = { note: 'Halfday', days: defaultWeekdays() };
                this.recurringForm.days.saturday.is = true;
            } else if (tool === 'holiday') {
                const defaultDate = this.selectedAcademicYear?.from || this.todayStr;
                this.holidayForm = { from: defaultDate, to: defaultDate, note: '' };
            }
        },

        applyPreset(preset) {
            const d = defaultWeekdays();
            if (preset === 'sundays') {
                d.sunday.is = true;
            } else if (preset === 'sat_sun') {
                d.saturday.is = true;
                d.sunday.is = true;
            } else if (preset === '2nd_4th_sat') {
                d.saturday.is = true;
                d.saturday.first = false;
                d.saturday.second = true;
                d.saturday.third = false;
                d.saturday.fourth = true;
                d.saturday.fifth = false;
            } else if (preset === '1st_3rd_sat') {
                d.saturday.is = true;
                d.saturday.first = true;
                d.saturday.second = false;
                d.saturday.third = true;
                d.saturday.fourth = false;
                d.saturday.fifth = false;
            }
            this.recurringForm.days = d;
        },

        async submitRecurring(type) {
            if (!this.selectedCalendar) return;
            this.submittingTool = true;
            try {
                const payload = {
                    type,
                    note: this.recurringForm.note,
                    ...this.recurringForm.days,
                };
                const res = await fetch(`/academic_year/calendars/${this.selectedCalendar.id}/bulk_recurring`, {
                    method: 'POST',
                    headers: this.csrfHeaders(),
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.flashError(data.error || data.message || 'Failed to apply schedule.');
                    return;
                }
                this.events = data.events || [];
                this.syncCalendarCardCounts();
                this.flashSuccess(data.message);
                this.activeTool = null;
            } finally {
                this.submittingTool = false;
            }
        },

        async submitHoliday() {
            if (!this.selectedCalendar) return;
            if (!this.holidayForm.from || !this.holidayForm.note.trim()) {
                this.flashError('Please provide a start date and holiday name.');
                return;
            }
            this.submittingTool = true;
            try {
                const res = await fetch(`/academic_year/calendars/${this.selectedCalendar.id}/bulk_holiday`, {
                    method: 'POST',
                    headers: this.csrfHeaders(),
                    body: JSON.stringify({
                        from: this.holidayForm.from,
                        to: this.holidayForm.to || this.holidayForm.from,
                        note: this.holidayForm.note.trim(),
                    }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.flashError(data.error || data.message || 'Failed to add holiday.');
                    return;
                }
                this.events = data.events || [];
                this.syncCalendarCardCounts();
                this.flashSuccess(data.message);
                this.holidayForm.note = '';
                this.activeTool = null;
            } finally {
                this.submittingTool = false;
            }
        },

        clearEventsPrompt(type) {
            if (!this.selectedCalendar) return;
            this.$swal.fire({
                title: `Clear ${type === 'All' ? 'All Events' : type + 's'}?`,
                text: `Remove all ${type === 'All' ? 'weekoffs, holidays, and halfdays' : type.toLowerCase() + 's'} from "${this.selectedCalendar.name}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                cancelButtonText: 'Cancel',
                confirmButtonText: 'Yes, Clear',
            }).then(async (e) => {
                if (e.isConfirmed) {
                    const res = await fetch(`/academic_year/calendars/${this.selectedCalendar.id}/clear_events`, {
                        method: 'POST',
                        headers: this.csrfHeaders(),
                        body: JSON.stringify({ type }),
                    });
                    const data = await res.json();
                    this.events = data.events || [];
                    this.syncCalendarCardCounts();
                    this.flashSuccess(data.message);
                }
            });
        },

        // Single Date Modal
        openDateModal(cell) {
            if (cell.empty || !this.selectedCalendar) return;
            this.activeDateModal = cell.dateStr;
            const existingHoliday = cell.events.find((e) => e.type === 'Holiday');
            const existingHalfday = cell.events.find((e) => e.type === 'Halfday');
            this.dayHolidayNote = existingHoliday ? existingHoliday.note : '';
            this.dayHalfdayNote = existingHalfday ? existingHalfday.note : 'Halfday';
        },

        closeDateModal() {
            this.activeDateModal = null;
        },

        hasEventType(type) {
            return this.activeDateEvents.some((e) => e.type === type);
        },

        async toggleSingleEvent(type, note = null, action = 'toggle') {
            if (!this.selectedCalendar || !this.activeDateModal) return;
            const res = await fetch(`/academic_year/calendars/${this.selectedCalendar.id}/toggle_event`, {
                method: 'POST',
                headers: this.csrfHeaders(),
                body: JSON.stringify({
                    on_date: this.activeDateModal,
                    type,
                    note: note || type,
                    action,
                }),
            });
            const data = await res.json();
            if (res.ok) {
                this.events = data.events || [];
                this.syncCalendarCardCounts();
            }
        },

        // Month Navigation
        prevMonth() {
            if (this.viewMonth === 0) {
                this.viewMonth = 11;
                this.viewYear--;
            } else {
                this.viewMonth--;
            }
        },

        nextMonth() {
            if (this.viewMonth === 11) {
                this.viewMonth = 0;
                this.viewYear++;
            } else {
                this.viewMonth++;
            }
        },

        goToday() {
            const now = new Date();
            this.viewYear = now.getFullYear();
            this.viewMonth = now.getMonth();
        },

        formatReadableDate(dateStr) {
            if (!dateStr) return '';
            const d = new Date(dateStr + 'T00:00:00');
            return d.toLocaleDateString('en-IN', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' });
        },

        eventPillClass(type) {
            if (type === 'Weekoff') return 'bg-rose-100 text-rose-700 border-rose-200';
            if (type === 'Holiday') return 'bg-emerald-100 text-emerald-800 border-emerald-200';
            if (type === 'Halfday') return 'bg-amber-100 text-amber-800 border-amber-200';
            return 'bg-slate-100 text-slate-700 border-slate-200';
        },
    },

    mounted() {
        if (this.academic_years && this.academic_years.length > 0) {
            this.selectedAcademicYearId = this.academic_years[0].id;
            this.onAcademicYearChange();
        }
    },
};
</script>

<template>
    <Head title="Calendars & Schedules" />

    <Administrator>
        <div class="w-full space-y-6">

            <!-- SECTION 1: Academic Year Selector & Role Calendars -->
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Role-Based Calendars</h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                {{ calendars.length }} Calendars
                            </span>
                        </div>
                        <p class="text-sm text-slate-500 mt-0.5">
                            Create separate working calendars for Students, Teaching Staff, Watchmen, or any custom group — and manage weekoffs, holidays, and halfdays in one place.
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
                        <select
                            v-model="selectedAcademicYearId"
                            @change="onAcademicYearChange"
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
                                    placeholder="e.g. Students Calendar, Teaching Staff, Watchmen"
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
                                    placeholder="e.g. Working days and holiday schedule for security staff"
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

                <!-- Calendars Selector Grid -->
                <div v-if="calendars.length > 0" class="mt-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    <div
                        v-for="cal in calendars"
                        :key="cal.id"
                        @click="selectCalendar(cal)"
                        class="group cursor-pointer rounded-2xl border p-4 transition-all duration-150 flex flex-col justify-between gap-3"
                        :class="
                            selectedCalendar && selectedCalendar.id === cal.id
                                ? 'border-indigo-500 bg-indigo-50/40 ring-2 ring-indigo-500/20 shadow-sm'
                                : 'border-slate-200 bg-white hover:border-indigo-300 hover:shadow-sm'
                        "
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <div
                                    class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 border"
                                    :class="
                                        selectedCalendar && selectedCalendar.id === cal.id
                                            ? 'bg-indigo-600 text-white border-indigo-600'
                                            : 'bg-slate-50 text-indigo-600 border-slate-200'
                                    "
                                >
                                    <CalendarDaysIcon class="w-5 h-5" />
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-sm font-bold text-slate-900 truncate">{{ cal.name }}</h3>
                                    <p class="text-xs text-slate-500 mt-0.5 line-clamp-2">
                                        {{ cal.description || 'No description provided.' }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-0.5 shrink-0" @click.stop>
                                <button
                                    type="button"
                                    @click="openEditCalendar(cal)"
                                    title="Edit Calendar"
                                    aria-label="Edit Calendar"
                                    class="p-1.5 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-amber-50"
                                >
                                    <PencilSquareIcon class="w-4 h-4" />
                                </button>
                                <button
                                    type="button"
                                    @click="deleteCalendar(cal)"
                                    title="Delete Calendar"
                                    aria-label="Delete Calendar"
                                    class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50"
                                >
                                    <TrashIcon class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100 text-[11px] font-semibold">
                            <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200/70">
                                {{ cal.weekoffs_count || 0 }} Weekoffs
                            </span>
                            <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/70">
                                {{ cal.holidays_count || 0 }} Holidays
                            </span>
                            <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200/70">
                                {{ cal.halfdays_count || 0 }} Halfdays
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Empty Calendars State -->
                <div v-else-if="!loadingCalendars" class="mt-5 text-center py-10 px-4 rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/50">
                    <CalendarDaysIcon class="w-10 h-10 text-slate-300 mx-auto mb-2.5" />
                    <h3 class="text-sm font-semibold text-slate-700">No calendars created for this Academic Year yet</h3>
                    <p class="text-xs text-slate-500 mt-1">Click "Create Calendar" to add calendars for Students, Staff, Watchmen, etc.</p>
                </div>
            </section>

            <!-- SECTION 2: Interactive Calendar Workspace -->
            <section v-if="selectedCalendar" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 space-y-5">
                <!-- Workspace Header & Bulk Action Buttons -->
                <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="text-lg sm:text-xl font-bold text-slate-900">{{ selectedCalendar.name }}</h2>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
                                Click any date to edit
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">{{ selectedCalendar.description }}</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="openTool('weekoff')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold border transition-colors"
                            :class="activeTool === 'weekoff' ? 'bg-rose-600 text-white border-rose-600 shadow-sm' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100'"
                        >
                            <SunIcon class="w-4 h-4" />
                            <span>+ Bulk Weekoffs</span>
                        </button>

                        <button
                            type="button"
                            @click="openTool('holiday')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold border transition-colors"
                            :class="activeTool === 'holiday' ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100'"
                        >
                            <SparklesIcon class="w-4 h-4" />
                            <span>+ Add Holiday</span>
                        </button>

                        <button
                            type="button"
                            @click="openTool('halfday')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold border transition-colors"
                            :class="activeTool === 'halfday' ? 'bg-amber-500 text-white border-amber-500 shadow-sm' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100'"
                        >
                            <ClockIcon class="w-4 h-4" />
                            <span>+ Bulk Halfdays</span>
                        </button>

                        <button
                            type="button"
                            @click="clearEventsPrompt('All')"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-rose-50 hover:text-rose-700 transition-colors"
                        >
                            <TrashIcon class="w-3.5 h-3.5" />
                            <span>Reset</span>
                        </button>
                    </div>
                </div>

                <!-- Status Flash Banners -->
                <div v-if="statusMessage" role="status" class="flex items-center gap-2 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
                    <CheckCircleIcon class="w-5 h-5 shrink-0" />
                    <span>{{ statusMessage }}</span>
                </div>
                <div v-if="statusError" role="alert" class="px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm font-medium">
                    {{ statusError }}
                </div>

                <!-- TOOL PANEL: Bulk Weekoffs or Bulk Halfdays -->
                <div v-if="activeTool === 'weekoff' || activeTool === 'halfday'" class="rounded-2xl border border-slate-200 bg-slate-50/80 p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">
                                {{ activeTool === 'weekoff' ? 'Generate Recurring Weekoffs' : 'Generate Recurring Halfdays' }}
                            </h3>
                            <p class="text-xs text-slate-500">Select weekdays and which weeks of each month apply across {{ selectedAcademicYear?.name }}.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-xs text-slate-500 mr-1">Presets:</span>
                            <button type="button" @click="applyPreset('sundays')" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-white border border-slate-300 hover:border-indigo-400 text-slate-700">All Sundays</button>
                            <button type="button" @click="applyPreset('sat_sun')" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-white border border-slate-300 hover:border-indigo-400 text-slate-700">Sat & Sun</button>
                            <button type="button" @click="applyPreset('2nd_4th_sat')" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-white border border-slate-300 hover:border-indigo-400 text-slate-700">2nd & 4th Sat</button>
                            <button type="button" @click="applyPreset('1st_3rd_sat')" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-white border border-slate-300 hover:border-indigo-400 text-slate-700">1st & 3rd Sat</button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7 gap-3">
                        <div
                            v-for="(dayObj, dayKey) in recurringForm.days"
                            :key="dayKey"
                            class="rounded-xl border p-3 transition-colors"
                            :class="dayObj.is ? 'bg-white border-indigo-400 shadow-sm' : 'bg-white/60 border-slate-200'"
                        >
                            <label class="flex items-center gap-2 cursor-pointer font-bold text-sm text-slate-800 pb-2 border-b border-slate-100">
                                <input type="checkbox" v-model="dayObj.is" class="rounded text-indigo-600 focus:ring-indigo-500" />
                                <span>{{ dayObj.label }}</span>
                            </label>

                            <div class="mt-2.5 space-y-1.5 text-xs text-slate-600" :class="{ 'opacity-40 pointer-events-none': !dayObj.is }">
                                <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" v-model="dayObj.first" class="rounded text-indigo-600" /> 1st Week</label>
                                <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" v-model="dayObj.second" class="rounded text-indigo-600" /> 2nd Week</label>
                                <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" v-model="dayObj.third" class="rounded text-indigo-600" /> 3rd Week</label>
                                <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" v-model="dayObj.fourth" class="rounded text-indigo-600" /> 4th Week</label>
                                <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" v-model="dayObj.fifth" class="rounded text-indigo-600" /> 5th Week</label>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pt-3 border-t border-slate-200">
                        <div class="w-full sm:max-w-xs">
                            <label for="recurring-note" class="block text-xs font-semibold text-slate-600 mb-1">Label / Note</label>
                            <input
                                id="recurring-note"
                                type="text"
                                v-model="recurringForm.note"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"
                            />
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="activeTool = null" class="px-4 py-2 rounded-xl text-sm font-medium text-slate-700 bg-white border border-slate-300 hover:bg-slate-50">Cancel</button>
                            <button
                                type="button"
                                :disabled="submittingTool"
                                @click="submitRecurring(activeTool === 'weekoff' ? 'Weekoff' : 'Halfday')"
                                class="px-5 py-2 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 shadow-sm"
                            >
                                {{ submittingTool ? 'Applying...' : (activeTool === 'weekoff' ? 'Apply Weekoffs' : 'Apply Halfdays') }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- TOOL PANEL: Add Holiday (Single Day or Date Range) -->
                <div v-if="activeTool === 'holiday'" class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-5">
                    <h3 class="text-base font-bold text-slate-900 mb-3">Add Holiday / Vacation</h3>
                    <form @submit.prevent="submitHoliday" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                        <div>
                            <label for="hol-from" class="block text-xs font-semibold text-slate-700 mb-1">From Date *</label>
                            <input
                                id="hol-from"
                                type="date"
                                v-model="holidayForm.from"
                                @change="holidayForm.to = (!holidayForm.to || holidayForm.to < holidayForm.from) ? holidayForm.from : holidayForm.to"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"
                            />
                        </div>
                        <div>
                            <label for="hol-to" class="block text-xs font-semibold text-slate-700 mb-1">To Date *</label>
                            <input
                                id="hol-to"
                                type="date"
                                v-model="holidayForm.to"
                                :min="holidayForm.from"
                                required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"
                            />
                        </div>
                        <div>
                            <label for="hol-note" class="block text-xs font-semibold text-slate-700 mb-1">Holiday Name *</label>
                            <input
                                id="hol-note"
                                type="text"
                                v-model="holidayForm.note"
                                required
                                placeholder="e.g. Diwali Break, Independence Day"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"
                            />
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="activeTool = null" class="px-3.5 py-2 rounded-xl text-sm font-medium text-slate-700 bg-white border border-slate-300 hover:bg-slate-50">Cancel</button>
                            <button
                                type="submit"
                                :disabled="submittingTool"
                                class="flex-1 px-4 py-2 rounded-xl text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 shadow-sm"
                            >
                                {{ submittingTool ? 'Saving...' : 'Save Holiday' }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Month Bar & Legend -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                    <div class="flex items-center gap-2">
                        <button type="button" @click="prevMonth" aria-label="Previous month" class="p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700">
                            <ChevronLeftIcon class="w-4 h-4" />
                        </button>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 min-w-[160px] text-center">
                            {{ monthNames[viewMonth] }} {{ viewYear }}
                        </h3>
                        <button type="button" @click="nextMonth" aria-label="Next month" class="p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700">
                            <ChevronRightIcon class="w-4 h-4" />
                        </button>
                        <button type="button" @click="goToday" class="ml-1 px-3 py-1.5 rounded-xl text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/70">
                            Today
                        </button>
                    </div>

                    <!-- Legend -->
                    <div class="flex flex-wrap items-center gap-3 text-xs font-semibold">
                        <span class="inline-flex items-center gap-1.5 text-slate-600">
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Weekoff ({{ countsForSelectedCalendar.weekoffs }})
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-slate-600">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Holiday ({{ countsForSelectedCalendar.holidays }})
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-slate-600">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Halfday ({{ countsForSelectedCalendar.halfdays }})
                        </span>
                    </div>
                </div>

                <!-- 7-Column Interactive Calendar Grid -->
                <div class="rounded-2xl border border-slate-200 overflow-hidden">
                    <!-- Day Headers -->
                    <div class="grid grid-cols-7 bg-slate-50 border-b border-slate-200">
                        <div
                            v-for="day in dayHeaders"
                            :key="day"
                            class="py-2.5 text-center text-xs font-bold uppercase tracking-wider text-slate-500"
                        >
                            {{ day }}
                        </div>
                    </div>

                    <!-- Date Cells -->
                    <div class="grid grid-cols-7 divide-x divide-y divide-slate-200 bg-white">
                        <div
                            v-for="cell in calendarCells"
                            :key="cell.key"
                            @click="openDateModal(cell)"
                            class="min-h-[96px] sm:min-h-[112px] p-2 transition-colors flex flex-col justify-between"
                            :class="[
                                cell.empty ? 'bg-slate-50/60' : 'cursor-pointer hover:bg-indigo-50/30',
                                cell.isToday ? 'ring-2 ring-inset ring-indigo-500 bg-indigo-50/20' : ''
                            ]"
                        >
                            <template v-if="!cell.empty">
                                <div class="flex items-center justify-between">
                                    <span
                                        class="inline-flex items-center justify-center w-7 h-7 rounded-full text-xs font-bold"
                                        :class="cell.isToday ? 'bg-indigo-600 text-white' : 'text-slate-700'"
                                    >
                                        {{ cell.dayNum }}
                                    </span>
                                </div>

                                <div class="mt-1.5 space-y-1">
                                    <div
                                        v-for="ev in cell.events"
                                        :key="ev.id"
                                        class="px-2 py-0.5 rounded-md text-[10px] sm:text-[11px] font-semibold border truncate"
                                        :class="eventPillClass(ev.type)"
                                        :title="ev.type + ': ' + ev.note"
                                    >
                                        {{ ev.note || ev.type }}
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Single-Date Quick Schedule Modal -->
        <div
            v-if="activeDateModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            @click.self="closeDateModal"
        >
            <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">{{ formatReadableDate(activeDateModal) }}</h3>
                        <p class="text-xs text-slate-500 mt-0.5">{{ selectedCalendar?.name }}</p>
                    </div>
                    <button type="button" @click="closeDateModal" aria-label="Close" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100">
                        <XMarkIcon class="w-5 h-5" />
                    </button>
                </div>

                <div class="p-5 space-y-4">
                    <!-- Quick Toggles for Weekoff & Halfday -->
                    <div class="grid grid-cols-2 gap-3">
                        <button
                            type="button"
                            @click="toggleSingleEvent('Weekoff', 'Week Off', 'toggle')"
                            class="flex items-center justify-center gap-2 px-4 py-3 rounded-xl text-sm font-semibold border transition-colors"
                            :class="hasEventType('Weekoff') ? 'bg-rose-600 text-white border-rose-600 shadow-sm' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100'"
                        >
                            <SunIcon class="w-4 h-4" />
                            <span>{{ hasEventType('Weekoff') ? 'Remove Weekoff' : 'Mark Weekoff' }}</span>
                        </button>

                        <button
                            type="button"
                            @click="toggleSingleEvent('Halfday', dayHalfdayNote || 'Halfday', 'toggle')"
                            class="flex items-center justify-center gap-2 px-4 py-3 rounded-xl text-sm font-semibold border transition-colors"
                            :class="hasEventType('Halfday') ? 'bg-amber-500 text-white border-amber-500 shadow-sm' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100'"
                        >
                            <ClockIcon class="w-4 h-4" />
                            <span>{{ hasEventType('Halfday') ? 'Remove Halfday' : 'Mark Halfday' }}</span>
                        </button>
                    </div>

                    <!-- Holiday Form -->
                    <div class="p-4 rounded-xl bg-emerald-50/60 border border-emerald-200/80 space-y-3">
                        <label for="single-day-holiday" class="block text-xs font-bold uppercase tracking-wider text-emerald-800">
                            Holiday / Special Occasion
                        </label>
                        <input
                            id="single-day-holiday"
                            type="text"
                            v-model="dayHolidayNote"
                            placeholder="e.g. Republic Day, Annual Day"
                            class="w-full rounded-xl border border-emerald-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                        />
                        <div class="flex items-center justify-end gap-2">
                            <button
                                v-if="hasEventType('Holiday')"
                                type="button"
                                @click="toggleSingleEvent('Holiday', '', 'delete'); dayHolidayNote = ''"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold text-rose-700 bg-white border border-rose-200 hover:bg-rose-50"
                            >
                                Remove Holiday
                            </button>
                            <button
                                type="button"
                                :disabled="!dayHolidayNote.trim()"
                                @click="toggleSingleEvent('Holiday', dayHolidayNote.trim(), 'save')"
                                class="px-4 py-1.5 rounded-lg text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50"
                            >
                                {{ hasEventType('Holiday') ? 'Update Holiday' : 'Save Holiday' }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </Administrator>
</template>
