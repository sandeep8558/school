<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    BuildingLibraryIcon,
    MapPinIcon,
    ClipboardDocumentCheckIcon,
    KeyIcon,
    PhotoIcon,
    ArrowUpTrayIcon,
    CheckCircleIcon,
    EyeIcon,
    EyeSlashIcon,
    EnvelopeIcon,
    CreditCardIcon,
    CloudIcon,
    ChatBubbleLeftRightIcon,
    SparklesIcon
} from '@heroicons/vue/24/outline';

export default {
    components: {
        Administrator,
        Head,
        BuildingLibraryIcon,
        MapPinIcon,
        ClipboardDocumentCheckIcon,
        KeyIcon,
        PhotoIcon,
        ArrowUpTrayIcon,
        CheckCircleIcon,
        EyeIcon,
        EyeSlashIcon,
        EnvelopeIcon,
        CreditCardIcon,
        CloudIcon,
        ChatBubbleLeftRightIcon,
        SparklesIcon,
    },

    props: ['mysettings'],

    data() {
        return {
            activeTab: 'branding',
            savingKey: null,
            savedKey: null,
            savedTimer: null,
            revealedSecrets: {},

            tabs: [
                { id: 'branding', label: 'Branding & Profile', icon: 'BuildingLibraryIcon' },
                { id: 'contact', label: 'Contact & Location', icon: 'MapPinIcon' },
                { id: 'admissions', label: 'Admissions & Ratings', icon: 'ClipboardDocumentCheckIcon' },
                { id: 'integrations', label: 'Integrations & APIs', icon: 'KeyIcon' },
            ],

            settings: {
                'School Name': '',
                'Tag Line': '',
                'Logo': null,
                'Favicon': null,

                'Address': '',
                'City': '',
                'Pincode': '',
                'State': '',
                'Country': '',
                'Latitude': '',
                'Longitude': '',
                'Email Address': '',
                'Phone Number': '',

                'Mail Domain': '',
                'Mail Secret': '',
                'Mail From Name': '',
                'Mail From Address': '',

                'Firebase Server Key': '',
                'Google Maps API key': '',
                'Google API Key': '',
                'SMS API Key': '',

                'Razorpay Kay Id': '',
                'Razorpay Kay Secret': '',

                'Is Admission Open': 'No',

                'Rating 1': '',
                'Rating 2': '',
                'Rating 3': '',
                'Rating 4': '',
                'Rating 5': '',
                'Rating 6': '',
                'Rating 7': '',
                'Rating 8': '',
                'Rating 9': '',
                'Rating 10': '',
                'Rating 11': '',
                'Rating 12': '',
            },

            form: useForm({
                key: '',
                val: '',
            }),
        };
    },

    computed: {
        isAdmissionOpen() {
            return this.settings['Is Admission Open'] === 'Yes';
        },

        ratingKeys() {
            return Array.from({ length: 12 }, (_, i) => `Rating ${i + 1}`);
        },
    },

    watch: {
        mysettings: {
            immediate: true,
            handler() {
                this.loadSettings();
            },
        },
    },

    methods: {
        loadSettings() {
            if (!Array.isArray(this.mysettings)) return;
            this.mysettings.forEach((setting) => {
                if (Object.prototype.hasOwnProperty.call(this.settings, setting.key)) {
                    this.settings[setting.key] = setting.val;
                }
            });
        },

        updateField(key, val) {
            if (val === null || val === undefined || val === '') return;

            this.savingKey = key;
            this.savedKey = null;
            this.form.key = key;
            this.form.val = val;

            this.form.post('/settings/update', {
                preserveScroll: true,
                forceFormData: val instanceof File,
                onSuccess: () => {
                    this.savingKey = null;
                    this.savedKey = key;
                    clearTimeout(this.savedTimer);
                    this.savedTimer = setTimeout(() => {
                        if (this.savedKey === key) this.savedKey = null;
                    }, 2200);
                },
                onError: () => {
                    this.savingKey = null;
                },
            });
        },

        toggleAdmission() {
            const nextVal = this.isAdmissionOpen ? 'No' : 'Yes';
            this.settings['Is Admission Open'] = nextVal;
            this.updateField('Is Admission Open', nextVal);
        },

        uploadFile(key, event) {
            const file = event.target.files && event.target.files[0] ? event.target.files[0] : null;
            if (!file) return;
            this.settings[key] = URL.createObjectURL(file);
            this.updateField(key, file);
        },

        toggleSecret(key) {
            this.revealedSecrets[key] = !this.revealedSecrets[key];
        },

        fieldStatus(key) {
            if (this.savingKey === key && this.form.processing) return 'saving';
            if (this.savedKey === key) return 'saved';
            return null;
        },
    },
};
</script>

<template>
    <Head title="Settings" />

    <Administrator>
        <div class="w-full space-y-6">

            <!-- Page Header & Tab Navigation -->
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-6 py-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-slate-900">System Settings</h1>
                        <p class="text-sm text-slate-500 mt-0.5">
                            Configure school branding, contact details, admission evaluation criteria, and API integrations.
                        </p>
                    </div>

                    <!-- Live Auto-Save Status Pill -->
                    <div
                        role="status"
                        aria-live="polite"
                        class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold shrink-0 transition-colors border"
                        :class="
                            savingKey
                                ? 'bg-amber-50 text-amber-700 border-amber-200'
                                : savedKey
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                    : 'bg-slate-50 text-slate-600 border-slate-200'
                        "
                    >
                        <span
                            class="w-2 h-2 rounded-full"
                            :class="
                                savingKey
                                    ? 'bg-amber-500 animate-pulse'
                                    : savedKey
                                        ? 'bg-emerald-500'
                                        : 'bg-indigo-500'
                            "
                        ></span>
                        <span v-if="savingKey">Saving {{ savingKey }}...</span>
                        <span v-else-if="savedKey">Saved {{ savedKey }}</span>
                        <span v-else>Changes save automatically</span>
                    </div>
                </div>

                <!-- Horizontal Tab Bar -->
                <div class="px-4 sm:px-6 border-t border-slate-100 bg-slate-50/60 overflow-x-auto">
                    <div class="flex items-center gap-1 min-w-max" role="tablist" aria-label="Settings categories">
                        <button
                            v-for="tab in tabs"
                            :key="tab.id"
                            type="button"
                            role="tab"
                            :aria-selected="activeTab === tab.id"
                            @click="activeTab = tab.id"
                            class="inline-flex items-center gap-2 px-4 py-3.5 text-sm font-semibold border-b-2 transition-colors whitespace-nowrap"
                            :class="
                                activeTab === tab.id
                                    ? 'border-indigo-600 text-indigo-700'
                                    : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'
                            "
                        >
                            <component :is="tab.icon" class="w-4 h-4 shrink-0" />
                            <span>{{ tab.label }}</span>
                        </button>
                    </div>
                </div>
            </section>

            <!-- TAB 1: BRANDING & PROFILE -->
            <div v-if="activeTab === 'branding'" class="space-y-6">
                <!-- Logo & Favicon Cards -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- School Logo -->
                    <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 flex flex-col justify-between gap-5">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h2 class="text-base font-bold text-slate-900">School Logo</h2>
                                <p class="text-xs text-slate-500 mt-0.5">Displayed on header bar, login screen, and PDF documents.</p>
                            </div>
                            <span v-if="fieldStatus('Logo') === 'saved'" class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600">
                                <CheckCircleIcon class="w-4 h-4" /> Saved
                            </span>
                        </div>

                        <div class="flex flex-col sm:flex-row items-center gap-5">
                            <div class="w-28 h-28 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-center overflow-hidden p-2.5 shrink-0">
                                <img
                                    v-if="settings['Logo']"
                                    :src="settings['Logo']"
                                    alt="School Logo"
                                    class="w-full h-full object-contain"
                                />
                                <PhotoIcon v-else class="w-10 h-10 text-slate-300" />
                            </div>

                            <div class="flex-1 w-full">
                                <label
                                    for="setting-logo"
                                    class="flex flex-col items-center justify-center w-full px-4 py-5 border-2 border-dashed border-slate-200 rounded-xl bg-slate-50/50 hover:bg-indigo-50/40 hover:border-indigo-300 cursor-pointer transition-colors text-center"
                                >
                                    <ArrowUpTrayIcon class="w-5 h-5 text-indigo-600 mb-1.5" />
                                    <span class="text-xs font-semibold text-indigo-700">Click to upload new logo</span>
                                    <span class="text-[11px] text-slate-400 mt-0.5">PNG, JPG, or SVG recommended</span>
                                    <input
                                        id="setting-logo"
                                        type="file"
                                        accept="image/*"
                                        class="sr-only"
                                        @change="uploadFile('Logo', $event)"
                                    />
                                </label>
                            </div>
                        </div>
                    </section>

                    <!-- Browser Favicon -->
                    <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 flex flex-col justify-between gap-5">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Favicon</h2>
                                <p class="text-xs text-slate-500 mt-0.5">Small icon shown in browser tabs and bookmarks.</p>
                            </div>
                            <span v-if="fieldStatus('Favicon') === 'saved'" class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600">
                                <CheckCircleIcon class="w-4 h-4" /> Saved
                            </span>
                        </div>

                        <div class="flex flex-col sm:flex-row items-center gap-5">
                            <div class="w-28 h-28 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-center overflow-hidden p-4 shrink-0">
                                <img
                                    v-if="settings['Favicon']"
                                    :src="settings['Favicon']"
                                    alt="Favicon"
                                    class="w-16 h-16 object-contain"
                                />
                                <PhotoIcon v-else class="w-10 h-10 text-slate-300" />
                            </div>

                            <div class="flex-1 w-full">
                                <label
                                    for="setting-favicon"
                                    class="flex flex-col items-center justify-center w-full px-4 py-5 border-2 border-dashed border-slate-200 rounded-xl bg-slate-50/50 hover:bg-indigo-50/40 hover:border-indigo-300 cursor-pointer transition-colors text-center"
                                >
                                    <ArrowUpTrayIcon class="w-5 h-5 text-indigo-600 mb-1.5" />
                                    <span class="text-xs font-semibold text-indigo-700">Click to upload new favicon</span>
                                    <span class="text-[11px] text-slate-400 mt-0.5">Square PNG or ICO (64×64px)</span>
                                    <input
                                        id="setting-favicon"
                                        type="file"
                                        accept="image/*"
                                        class="sr-only"
                                        @change="uploadFile('Favicon', $event)"
                                    />
                                </label>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- School Identity Card -->
                <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
                    <div class="pb-4 border-b border-slate-100 mb-5">
                        <h2 class="text-base font-bold text-slate-900">School Identity</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Update your institution's official name and motto.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="setting-school-name" class="block text-sm font-medium text-slate-700">School Name</label>
                                <span v-if="fieldStatus('School Name') === 'saved'" class="text-xs font-semibold text-emerald-600">Saved</span>
                            </div>
                            <input
                                id="setting-school-name"
                                type="text"
                                v-model="settings['School Name']"
                                @change="updateField('School Name', settings['School Name'])"
                                autocomplete="organization"
                                placeholder="Enter School Name"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            />
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="setting-tag-line" class="block text-sm font-medium text-slate-700">Tag Line</label>
                                <span v-if="fieldStatus('Tag Line') === 'saved'" class="text-xs font-semibold text-emerald-600">Saved</span>
                            </div>
                            <input
                                id="setting-tag-line"
                                type="text"
                                v-model="settings['Tag Line']"
                                @change="updateField('Tag Line', settings['Tag Line'])"
                                placeholder="Enter School Tag Line"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            />
                        </div>
                    </div>
                </section>
            </div>

            <!-- TAB 2: CONTACT & LOCATION -->
            <div v-if="activeTab === 'contact'">
                <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
                    <div class="pb-4 border-b border-slate-100 mb-5">
                        <h2 class="text-base font-bold text-slate-900">Contact & Address Details</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Primary headquarters address, coordinates, and communication channels.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                        <div class="md:col-span-2 lg:col-span-3">
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="setting-address" class="block text-sm font-medium text-slate-700">Street Address</label>
                                <span v-if="fieldStatus('Address') === 'saved'" class="text-xs font-semibold text-emerald-600">Saved</span>
                            </div>
                            <input
                                id="setting-address"
                                type="text"
                                v-model="settings['Address']"
                                @change="updateField('Address', settings['Address'])"
                                autocomplete="street-address"
                                placeholder="Enter Address"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            />
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="setting-city" class="block text-sm font-medium text-slate-700">City</label>
                                <span v-if="fieldStatus('City') === 'saved'" class="text-xs font-semibold text-emerald-600">Saved</span>
                            </div>
                            <input
                                id="setting-city"
                                type="text"
                                v-model="settings['City']"
                                @change="updateField('City', settings['City'])"
                                autocomplete="address-level2"
                                placeholder="Enter City"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            />
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="setting-state" class="block text-sm font-medium text-slate-700">State</label>
                                <span v-if="fieldStatus('State') === 'saved'" class="text-xs font-semibold text-emerald-600">Saved</span>
                            </div>
                            <input
                                id="setting-state"
                                type="text"
                                v-model="settings['State']"
                                @change="updateField('State', settings['State'])"
                                autocomplete="address-level1"
                                placeholder="Enter State"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            />
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="setting-pincode" class="block text-sm font-medium text-slate-700">Pincode</label>
                                <span v-if="fieldStatus('Pincode') === 'saved'" class="text-xs font-semibold text-emerald-600">Saved</span>
                            </div>
                            <input
                                id="setting-pincode"
                                type="text"
                                inputmode="numeric"
                                v-model="settings['Pincode']"
                                @change="updateField('Pincode', settings['Pincode'])"
                                autocomplete="postal-code"
                                placeholder="Enter Pincode"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            />
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="setting-country" class="block text-sm font-medium text-slate-700">Country</label>
                                <span v-if="fieldStatus('Country') === 'saved'" class="text-xs font-semibold text-emerald-600">Saved</span>
                            </div>
                            <input
                                id="setting-country"
                                type="text"
                                v-model="settings['Country']"
                                @change="updateField('Country', settings['Country'])"
                                autocomplete="country-name"
                                placeholder="Enter Country"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            />
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="setting-lat" class="block text-sm font-medium text-slate-700">Latitude</label>
                                <span v-if="fieldStatus('Latitude') === 'saved'" class="text-xs font-semibold text-emerald-600">Saved</span>
                            </div>
                            <input
                                id="setting-lat"
                                type="text"
                                inputmode="decimal"
                                v-model="settings['Latitude']"
                                @change="updateField('Latitude', settings['Latitude'])"
                                placeholder="e.g. 19.1136"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            />
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="setting-lng" class="block text-sm font-medium text-slate-700">Longitude</label>
                                <span v-if="fieldStatus('Longitude') === 'saved'" class="text-xs font-semibold text-emerald-600">Saved</span>
                            </div>
                            <input
                                id="setting-lng"
                                type="text"
                                inputmode="decimal"
                                v-model="settings['Longitude']"
                                @change="updateField('Longitude', settings['Longitude'])"
                                placeholder="e.g. 72.8697"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            />
                        </div>

                        <div class="md:col-span-2">
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="setting-email" class="block text-sm font-medium text-slate-700">Email Address</label>
                                <span v-if="fieldStatus('Email Address') === 'saved'" class="text-xs font-semibold text-emerald-600">Saved</span>
                            </div>
                            <input
                                id="setting-email"
                                type="email"
                                v-model="settings['Email Address']"
                                @change="updateField('Email Address', settings['Email Address'])"
                                autocomplete="email"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                placeholder="Enter Email Address"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            />
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="setting-phone" class="block text-sm font-medium text-slate-700">Phone Number</label>
                                <span v-if="fieldStatus('Phone Number') === 'saved'" class="text-xs font-semibold text-emerald-600">Saved</span>
                            </div>
                            <input
                                id="setting-phone"
                                type="tel"
                                inputmode="tel"
                                v-model="settings['Phone Number']"
                                @change="updateField('Phone Number', settings['Phone Number'])"
                                autocomplete="tel"
                                placeholder="Enter Phone Number"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            />
                        </div>
                    </div>
                </section>
            </div>

            <!-- TAB 3: ADMISSIONS & RATINGS -->
            <div v-if="activeTab === 'admissions'" class="space-y-6">
                <!-- Admission Open Toggle Card -->
                <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <div
                            class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 border"
                            :class="isAdmissionOpen ? 'bg-emerald-50 text-emerald-600 border-emerald-200' : 'bg-rose-50 text-rose-600 border-rose-200'"
                        >
                            <SparklesIcon class="w-5 h-5" />
                        </div>
                        <div>
                            <div class="flex items-center gap-2.5">
                                <h2 class="text-base font-bold text-slate-900">Online Admission Portal</h2>
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                    :class="isAdmissionOpen ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                                >
                                    {{ isAdmissionOpen ? 'Open' : 'Closed' }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">
                                Enable or pause new student admission applications across all open academic years.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <span class="text-sm font-medium text-slate-600">{{ isAdmissionOpen ? 'Yes' : 'No' }}</span>
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="isAdmissionOpen"
                            aria-label="Toggle Is Admission Open"
                            @click="toggleAdmission"
                            class="relative inline-flex h-7 w-12 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
                            :class="isAdmissionOpen ? 'bg-emerald-500' : 'bg-slate-300'"
                        >
                            <span
                                aria-hidden="true"
                                class="pointer-events-none inline-block h-6 w-6 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out"
                                :class="isAdmissionOpen ? 'translate-x-5' : 'translate-x-0'"
                            ></span>
                        </button>
                    </div>
                </section>

                <!-- Admission Rating Parameters -->
                <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
                    <div class="pb-4 border-b border-slate-100 mb-5">
                        <h2 class="text-base font-bold text-slate-900">Admission Rating Criteria</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Customize the 12 evaluation parameter names used when scoring admission applications.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div
                            v-for="(rKey, index) in ratingKeys"
                            :key="rKey"
                            class="p-3.5 rounded-xl border border-slate-200/80 bg-slate-50/50"
                        >
                            <div class="flex items-center justify-between mb-1.5">
                                <label :for="'setting-rating-' + (index + 1)" class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-indigo-100 text-indigo-700 text-[10px] font-bold">
                                        {{ String(index + 1).padStart(2, '0') }}
                                    </span>
                                    <span>{{ rKey }}</span>
                                </label>
                                <span v-if="fieldStatus(rKey) === 'saved'" class="text-[11px] font-semibold text-emerald-600">Saved</span>
                            </div>
                            <input
                                :id="'setting-rating-' + (index + 1)"
                                type="text"
                                v-model="settings[rKey]"
                                @change="updateField(rKey, settings[rKey])"
                                :placeholder="'Enter ' + rKey + ' label'"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            />
                        </div>
                    </div>
                </section>
            </div>

            <!-- TAB 4: INTEGRATIONS & APIS -->
            <div v-if="activeTab === 'integrations'" class="space-y-6">
                <!-- Email (Mailgun) API -->
                <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
                    <div class="flex items-center gap-3 pb-4 border-b border-slate-100 mb-5">
                        <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center">
                            <EnvelopeIcon class="w-5 h-5" />
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Email API (Mailgun)</h2>
                            <p class="text-xs text-slate-500">Transactional email sender identity and Mailgun credentials.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="setting-mail-domain" class="block text-sm font-medium text-slate-700">Mail Domain</label>
                                <span v-if="fieldStatus('Mail Domain') === 'saved'" class="text-xs font-semibold text-emerald-600">Saved</span>
                            </div>
                            <input
                                id="setting-mail-domain"
                                type="text"
                                v-model="settings['Mail Domain']"
                                @change="updateField('Mail Domain', settings['Mail Domain'])"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                placeholder="e.g. mg.yourdomain.com"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            />
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="setting-mail-secret" class="block text-sm font-medium text-slate-700">Mail Secret</label>
                                <span v-if="fieldStatus('Mail Secret') === 'saved'" class="text-xs font-semibold text-emerald-600">Saved</span>
                            </div>
                            <div class="relative">
                                <input
                                    id="setting-mail-secret"
                                    :type="revealedSecrets['Mail Secret'] ? 'text' : 'password'"
                                    v-model="settings['Mail Secret']"
                                    @change="updateField('Mail Secret', settings['Mail Secret'])"
                                    autocorrect="off"
                                    autocapitalize="none"
                                    spellcheck="false"
                                    placeholder="Enter Mail Secret Key"
                                    class="w-full rounded-xl border border-slate-300 bg-white pl-3.5 pr-10 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <button
                                    type="button"
                                    @click="toggleSecret('Mail Secret')"
                                    :aria-pressed="Boolean(revealedSecrets['Mail Secret'])"
                                    aria-label="Toggle Mail Secret visibility"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-700"
                                >
                                    <EyeSlashIcon v-if="revealedSecrets['Mail Secret']" class="w-4 h-4" />
                                    <EyeIcon v-else class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="setting-mail-from-name" class="block text-sm font-medium text-slate-700">Mail From Name</label>
                                <span v-if="fieldStatus('Mail From Name') === 'saved'" class="text-xs font-semibold text-emerald-600">Saved</span>
                            </div>
                            <input
                                id="setting-mail-from-name"
                                type="text"
                                v-model="settings['Mail From Name']"
                                @change="updateField('Mail From Name', settings['Mail From Name'])"
                                placeholder="e.g. School Manager"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            />
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="setting-mail-from-address" class="block text-sm font-medium text-slate-700">Mail From Address</label>
                                <span v-if="fieldStatus('Mail From Address') === 'saved'" class="text-xs font-semibold text-emerald-600">Saved</span>
                            </div>
                            <input
                                id="setting-mail-from-address"
                                type="email"
                                v-model="settings['Mail From Address']"
                                @change="updateField('Mail From Address', settings['Mail From Address'])"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                placeholder="noreply@school.com"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            />
                        </div>
                    </div>
                </section>

                <!-- Razorpay Payment Gateway -->
                <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
                    <div class="flex items-center gap-3 pb-4 border-b border-slate-100 mb-5">
                        <div class="w-9 h-9 rounded-xl bg-violet-50 text-violet-600 border border-violet-100 flex items-center justify-center">
                            <CreditCardIcon class="w-5 h-5" />
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Razorpay Payment Gateway</h2>
                            <p class="text-xs text-slate-500">API credentials for online admission and fee collection.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="setting-razorpay-id" class="block text-sm font-medium text-slate-700">Razorpay Key ID</label>
                                <span v-if="fieldStatus('Razorpay Kay Id') === 'saved'" class="text-xs font-semibold text-emerald-600">Saved</span>
                            </div>
                            <input
                                id="setting-razorpay-id"
                                type="text"
                                v-model="settings['Razorpay Kay Id']"
                                @change="updateField('Razorpay Kay Id', settings['Razorpay Kay Id'])"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                placeholder="rzp_live_..."
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            />
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="setting-razorpay-secret" class="block text-sm font-medium text-slate-700">Razorpay Key Secret</label>
                                <span v-if="fieldStatus('Razorpay Kay Secret') === 'saved'" class="text-xs font-semibold text-emerald-600">Saved</span>
                            </div>
                            <div class="relative">
                                <input
                                    id="setting-razorpay-secret"
                                    :type="revealedSecrets['Razorpay Kay Secret'] ? 'text' : 'password'"
                                    v-model="settings['Razorpay Kay Secret']"
                                    @change="updateField('Razorpay Kay Secret', settings['Razorpay Kay Secret'])"
                                    autocorrect="off"
                                    autocapitalize="none"
                                    spellcheck="false"
                                    placeholder="Enter Razorpay Key Secret"
                                    class="w-full rounded-xl border border-slate-300 bg-white pl-3.5 pr-10 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <button
                                    type="button"
                                    @click="toggleSecret('Razorpay Kay Secret')"
                                    :aria-pressed="Boolean(revealedSecrets['Razorpay Kay Secret'])"
                                    aria-label="Toggle Razorpay Key Secret visibility"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-700"
                                >
                                    <EyeSlashIcon v-if="revealedSecrets['Razorpay Kay Secret']" class="w-4 h-4" />
                                    <EyeIcon v-else class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Google, Firebase & SMS APIs -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Google & Firebase -->
                    <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
                        <div class="flex items-center gap-3 pb-4 border-b border-slate-100 mb-5">
                            <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 border border-sky-100 flex items-center justify-center">
                                <CloudIcon class="w-5 h-5" />
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">Google & Firebase APIs</h2>
                                <p class="text-xs text-slate-500">Push notifications, maps, and Google services.</p>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div v-for="gKey in ['Firebase Server Key', 'Google Maps API key', 'Google API Key']" :key="gKey">
                                <div class="flex items-center justify-between mb-1.5">
                                    <label :for="'setting-' + gKey" class="block text-sm font-medium text-slate-700">{{ gKey }}</label>
                                    <span v-if="fieldStatus(gKey) === 'saved'" class="text-xs font-semibold text-emerald-600">Saved</span>
                                </div>
                                <div class="relative">
                                    <input
                                        :id="'setting-' + gKey"
                                        :type="revealedSecrets[gKey] ? 'text' : 'password'"
                                        v-model="settings[gKey]"
                                        @change="updateField(gKey, settings[gKey])"
                                        autocorrect="off"
                                        autocapitalize="none"
                                        spellcheck="false"
                                        :placeholder="'Enter ' + gKey"
                                        class="w-full rounded-xl border border-slate-300 bg-white pl-3.5 pr-10 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                    />
                                    <button
                                        type="button"
                                        @click="toggleSecret(gKey)"
                                        :aria-pressed="Boolean(revealedSecrets[gKey])"
                                        :aria-label="'Toggle ' + gKey + ' visibility'"
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-700"
                                    >
                                        <EyeSlashIcon v-if="revealedSecrets[gKey]" class="w-4 h-4" />
                                        <EyeIcon v-else class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SMS API -->
                    <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 flex flex-col">
                        <div class="flex items-center gap-3 pb-4 border-b border-slate-100 mb-5">
                            <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center">
                                <ChatBubbleLeftRightIcon class="w-5 h-5" />
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-slate-900">SMS Gateway</h2>
                                <p class="text-xs text-slate-500">SMS provider API key for OTP and parent alerts.</p>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="setting-sms-key" class="block text-sm font-medium text-slate-700">SMS API Key</label>
                                <span v-if="fieldStatus('SMS API Key') === 'saved'" class="text-xs font-semibold text-emerald-600">Saved</span>
                            </div>
                            <div class="relative">
                                <input
                                    id="setting-sms-key"
                                    :type="revealedSecrets['SMS API Key'] ? 'text' : 'password'"
                                    v-model="settings['SMS API Key']"
                                    @change="updateField('SMS API Key', settings['SMS API Key'])"
                                    autocorrect="off"
                                    autocapitalize="none"
                                    spellcheck="false"
                                    placeholder="Enter SMS API Key"
                                    class="w-full rounded-xl border border-slate-300 bg-white pl-3.5 pr-10 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <button
                                    type="button"
                                    @click="toggleSecret('SMS API Key')"
                                    :aria-pressed="Boolean(revealedSecrets['SMS API Key'])"
                                    aria-label="Toggle SMS API Key visibility"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-700"
                                >
                                    <EyeSlashIcon v-if="revealedSecrets['SMS API Key']" class="w-4 h-4" />
                                    <EyeIcon v-else class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                    </section>
                </div>
            </div>

        </div>
    </Administrator>
</template>
