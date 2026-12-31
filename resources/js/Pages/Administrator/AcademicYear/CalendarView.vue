<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowLeftIcon,
    XMarkIcon,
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
        Link,
        ArrowLeftIcon,
        XMarkIcon,
        TrashIcon,
        ChevronLeftIcon,
        ChevronRightIcon,
        SunIcon,
        SparklesIcon,
        ClockIcon,
        CheckCircleIcon,
    },

    props: {
        calendar: Object,
        events: Array,
    },

    data() {
        const now = new Date();
        let startYear = now.getFullYear();
        let startMonth = now.getMonth();

        const ay = this.calendar?.academic_year;
        if (ay && ay.from && ay.to) {
            const today = new Date();
            if (today < new Date(ay.from + 'T00:00:00') || today > new Date(ay.to + 'T00:00:00')) {
                const start = new Date(ay.from + 'T00:00:00');
                startYear = start.getFullYear();
                startMonth = start.getMonth();
            }
        }

        return {
            localEvents: Array.isArray(this.events) ? [...this.events] : [],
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

            viewYear: startYear,
            viewMonth: startMonth,
            monthNames: [
                'January', 'February', 'March', 'April', 'May', 'June',
                'July', 'August', 'September', 'October', 'November', 'December',
            ],
            dayHeaders: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],

            activeDateModal: null,
            dayHolidayNote: '',
            dayHalfdayNote: 'Halfday',
        };
    },

    computed: {
        eventsByDate() {
            const map = {};
            this.localEvents.forEach((ev) => {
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
                    const dateEvents = this.eventsByDate[dateStr] || [];
                    const primaryEvent = this.resolvePrimaryEvent(dateEvents);
                    const overriddenEvents = primaryEvent
                        ? dateEvents.filter((e) => e.id !== primaryEvent.id)
                        : [];

                    cells.push({
                        key: dateStr,
                        empty: false,
                        dayNum,
                        dateStr,
                        isToday: dateStr === this.todayStr,
                        events: dateEvents,
                        primaryEvent,
                        overriddenEvents,
                    });
                }
            }
            return cells;
        },

        activeDateEvents() {
            if (!this.activeDateModal) return [];
            return this.eventsByDate[this.activeDateModal] || [];
        },

        activeDatePrimaryEvent() {
            return this.resolvePrimaryEvent(this.activeDateEvents);
        },

        activeDateOverriddenEvents() {
            if (!this.activeDatePrimaryEvent) return [];
            return this.activeDateEvents.filter((e) => e.id !== this.activeDatePrimaryEvent.id);
        },

        eventCounts() {
            let weekoffs = 0;
            let holidays = 0;
            let halfdays = 0;

            Object.values(this.eventsByDate).forEach((dateEvents) => {
                const primary = this.resolvePrimaryEvent(dateEvents);
                if (!primary) return;
                if (primary.type === 'Holiday') holidays++;
                else if (primary.type === 'Weekoff') weekoffs++;
                else if (primary.type === 'Halfday') halfdays++;
            });

            let totalDays = 0;
            const ay = this.calendar?.academic_year;
            if (ay && ay.from && ay.to) {
                const from = new Date(ay.from + 'T00:00:00');
                const to = new Date(ay.to + 'T00:00:00');
                if (to >= from) {
                    totalDays = Math.round((to - from) / (1000 * 60 * 60 * 24)) + 1;
                }
            }

            const workingDays = totalDays > 0 ? Math.max(0, totalDays - holidays - weekoffs) : null;

            return { weekoffs, holidays, halfdays, workingDays };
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
                const defaultDate = this.calendar?.academic_year?.from || this.todayStr;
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
            this.submittingTool = true;
            try {
                const payload = {
                    type,
                    note: this.recurringForm.note,
                    ...this.recurringForm.days,
                };
                const res = await fetch(`/academic_year/calendars/${this.calendar.id}/bulk_recurring`, {
                    method: 'POST',
                    headers: this.csrfHeaders(),
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.flashError(data.error || data.message || 'Failed to apply schedule.');
                    return;
                }
                this.localEvents = data.events || [];
                this.flashSuccess(data.message);
                this.activeTool = null;
            } finally {
                this.submittingTool = false;
            }
        },

        async submitHoliday() {
            if (!this.holidayForm.from || !this.holidayForm.note.trim()) {
                this.flashError('Please provide a start date and holiday name.');
                return;
            }
            this.submittingTool = true;
            try {
                const res = await fetch(`/academic_year/calendars/${this.calendar.id}/bulk_holiday`, {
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
                this.localEvents = data.events || [];
                this.flashSuccess(data.message);
                this.holidayForm.note = '';
                this.activeTool = null;
            } finally {
                this.submittingTool = false;
            }
        },

        clearEventsPrompt(type) {
            this.$swal.fire({
                title: `Clear ${type === 'All' ? 'All Events' : type + 's'}?`,
                text: `Remove all ${type === 'All' ? 'weekoffs, holidays, and halfdays' : type.toLowerCase() + 's'} from "${this.calendar.name}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                cancelButtonText: 'Cancel',
                confirmButtonText: 'Yes, Clear',
            }).then(async (e) => {
                if (e.isConfirmed) {
                    const res = await fetch(`/academic_year/calendars/${this.calendar.id}/clear_events`, {
                        method: 'POST',
                        headers: this.csrfHeaders(),
                        body: JSON.stringify({ type }),
                    });
                    const data = await res.json();
                    this.localEvents = data.events || [];
                    this.flashSuccess(data.message);
                }
            });
        },

        openDateModal(cell) {
            if (cell.empty) return;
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
            if (!this.activeDateModal) return;
            const res = await fetch(`/academic_year/calendars/${this.calendar.id}/toggle_event`, {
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
                this.localEvents = data.events || [];
            }
        },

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

        resolvePrimaryEvent(dateEvents) {
            if (!dateEvents || dateEvents.length === 0) return null;
            const priority = { Holiday: 3, Weekoff: 2, Halfday: 1 };
            return dateEvents.reduce((best, ev) => {
                if (!best) return ev;
                return (priority[ev.type] || 0) > (priority[best.type] || 0) ? ev : best;
            }, null);
        },

        eventPillClass(type) {
            if (type === 'Weekoff') return 'bg-rose-100 text-rose-700 border-rose-200';
            if (type === 'Holiday') return 'bg-emerald-100 text-emerald-800 border-emerald-200';
            if (type === 'Halfday') return 'bg-amber-100 text-amber-800 border-amber-200';
            return 'bg-slate-100 text-slate-700 border-slate-200';
        },
    },
};
</script>

<template>
    <Head :title="calendar.name" />

    <Administrator>
        <div class="w-full space-y-5">
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6 space-y-5">
                <!-- Header with Back Link & Action Toolbar -->
                <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div class="flex items-start gap-3">
                        <Link
                            href="/academic_year/calendar"
                            aria-label="Back to Calendars"
                            class="mt-0.5 p-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-600 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200 transition-colors shrink-0"
                        >
                            <ArrowLeftIcon class="w-4 h-4" />
                        </Link>
                        <div>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">{{ calendar.name }}</h1>
                                <span v-if="calendar.academic_year" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                    {{ calendar.academic_year.name }}
                                </span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                                {{ calendar.description || 'Click any date on the calendar to add or remove weekoffs, holidays, and halfdays.' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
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

                <!-- Status Banners -->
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
                            <h2 class="text-base font-bold text-slate-900">
                                {{ activeTool === 'weekoff' ? 'Generate Recurring Weekoffs' : 'Generate Recurring Halfdays' }}
                            </h2>
                            <p class="text-xs text-slate-500">Select weekdays and which weeks of each month apply across {{ calendar.academic_year?.name }}.</p>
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

                <!-- TOOL PANEL: Add Holiday -->
                <div v-if="activeTool === 'holiday'" class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-5">
                    <h2 class="text-base font-bold text-slate-900 mb-3">Add Holiday / Vacation</h2>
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

                    <div class="flex flex-wrap items-center gap-3 text-xs font-semibold">
                        <span v-if="eventCounts.workingDays !== null" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                            Working Days: {{ eventCounts.workingDays }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-slate-600">
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Weekoff ({{ eventCounts.weekoffs }})
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-slate-600">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Holiday ({{ eventCounts.holidays }})
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-slate-600">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Halfday ({{ eventCounts.halfdays }})
                        </span>
                    </div>
                </div>

                <!-- 7-Column Interactive Calendar Grid -->
                <div class="rounded-2xl border border-slate-200 overflow-hidden">
                    <div class="grid grid-cols-7 bg-slate-50 border-b border-slate-200">
                        <div
                            v-for="day in dayHeaders"
                            :key="day"
                            class="py-2.5 text-center text-xs font-bold uppercase tracking-wider text-slate-500"
                        >
                            {{ day }}
                        </div>
                    </div>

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
                                <div class="flex items-center justify-between gap-1">
                                    <span
                                        class="inline-flex items-center justify-center w-7 h-7 rounded-full text-xs font-bold"
                                        :class="cell.isToday ? 'bg-indigo-600 text-white' : 'text-slate-700'"
                                    >
                                        {{ cell.dayNum }}
                                    </span>

                                    <!-- Subtle indicator if a lower-priority event is preserved underneath -->
                                    <span
                                        v-if="cell.overriddenEvents.length > 0"
                                        :title="'Underlying schedule preserved: ' + cell.overriddenEvents.map(e => e.type).join(', ')"
                                        class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider bg-slate-100 text-slate-500 border border-slate-200"
                                    >
                                        {{ cell.overriddenEvents[0].type === 'Weekoff' ? 'WO' : 'HD' }}
                                    </span>
                                </div>

                                <div v-if="cell.primaryEvent" class="mt-1.5">
                                    <div
                                        class="px-2 py-1 rounded-md text-[10px] sm:text-[11px] font-semibold border truncate"
                                        :class="eventPillClass(cell.primaryEvent.type)"
                                        :title="cell.primaryEvent.type + ': ' + cell.primaryEvent.note"
                                    >
                                        {{ cell.primaryEvent.note || cell.primaryEvent.type }}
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
                        <p class="text-xs text-slate-500 mt-0.5">{{ calendar.name }}</p>
                    </div>
                    <button type="button" @click="closeDateModal" aria-label="Close" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100">
                        <XMarkIcon class="w-5 h-5" />
                    </button>
                </div>

                <div class="p-5 space-y-4">
                    <!-- Effective Priority Status Banner -->
                    <div class="px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs flex flex-wrap items-center justify-between gap-2">
                        <span class="text-slate-500 font-medium">Effective Day Status:</span>
                        <span
                            v-if="activeDatePrimaryEvent"
                            class="px-2.5 py-0.5 rounded-full font-bold border"
                            :class="eventPillClass(activeDatePrimaryEvent.type)"
                        >
                            {{ activeDatePrimaryEvent.type }} — {{ activeDatePrimaryEvent.note }}
                        </span>
                        <span v-else class="px-2.5 py-0.5 rounded-full font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                            Working Day
                        </span>
                        <p v-if="activeDateOverriddenEvents.length > 0" class="w-full text-[11px] text-slate-400">
                            Underlying {{ activeDateOverriddenEvents.map(e => e.type).join(' & ') }} is preserved and will automatically restore if the higher-priority event is removed.
                        </p>
                    </div>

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
