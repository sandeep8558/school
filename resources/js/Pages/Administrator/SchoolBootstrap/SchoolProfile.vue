<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    BuildingLibraryIcon,
    BuildingOffice2Icon,
    MapPinIcon,
    EnvelopeIcon,
    PhoneIcon,
    Cog6ToothIcon,
    PlusIcon,
    XMarkIcon,
    PencilSquareIcon,
    TrashIcon,
    PhotoIcon,
    ArrowUpTrayIcon,
    GlobeAltIcon,
    MagnifyingGlassIcon,
    CheckBadgeIcon,
    EyeIcon
} from '@heroicons/vue/24/outline';

export default {
    components: {
        Administrator,
        Head,
        Link,
        BuildingLibraryIcon,
        BuildingOffice2Icon,
        MapPinIcon,
        EnvelopeIcon,
        PhoneIcon,
        Cog6ToothIcon,
        PlusIcon,
        XMarkIcon,
        PencilSquareIcon,
        TrashIcon,
        PhotoIcon,
        ArrowUpTrayIcon,
        GlobeAltIcon,
        MagnifyingGlassIcon,
        CheckBadgeIcon,
        EyeIcon,
    },

    props: {
        data: Object,
        errors: Object,
        branches: Array,
    },

    data() {
        return {
            isBranchForm: false,
            branchSearch: '',
            form: useForm({
                id: null,
                name: '',
                address: '',
                city: '',
                pincode: '',
                state: '',
                country: '',
                lng: '',
                lat: '',
                email: '',
                phone: '',
                curriculum: '',
            }),
            deleteForm: useForm({
                id: null,
            }),
            // Accreditation upload modal state
            accreditationModalBranch: null,
            accreditationPreview: null,
            accreditationForm: useForm({
                branch_id: null,
                title: '',
                media: null,
            }),
            // Lightbox preview modal state
            previewModal: null,
        };
    },

    computed: {
        filteredBranches() {
            const list = Array.isArray(this.branches) ? this.branches : [];
            const q = this.branchSearch.trim().toLowerCase();
            if (!q) return list;
            return list.filter((b) =>
                [b.name, b.city, b.state, b.curriculum, b.email, b.phone]
                    .filter(Boolean)
                    .some((field) => String(field).toLowerCase().includes(q))
            );
        },

        fullSchoolAddress() {
            if (!this.data) return '';
            return [this.data.address, this.data.city, this.data.state, this.data.pincode, this.data.country]
                .filter(Boolean)
                .join(', ');
        },
    },

    methods: {
        toggleBranchForm() {
            if (this.isBranchForm) {
                this.closeBranchForm();
            } else {
                this.form.reset();
                this.form.clearErrors();
                this.form.id = null;
                this.isBranchForm = true;
            }
        },

        closeBranchForm() {
            this.isBranchForm = false;
            this.form.reset();
            this.form.clearErrors();
            this.form.id = null;
        },

        addBranch() {
            this.form.post('/school_bootstrap/store_branch', {
                preserveScroll: true,
                onSuccess: () => {
                    this.closeBranchForm();
                },
            });
        },

        editBranch(branch) {
            this.form.clearErrors();
            this.form.id = branch.id;
            this.form.name = branch.name;
            this.form.address = branch.address;
            this.form.city = branch.city;
            this.form.state = branch.state;
            this.form.pincode = branch.pincode;
            this.form.country = branch.country;
            this.form.lng = branch.lng;
            this.form.lat = branch.lat;
            this.form.email = branch.email;
            this.form.phone = branch.phone;
            this.form.curriculum = branch.curriculum;

            this.isBranchForm = true;
            this.$nextTick(() => {
                const el = document.getElementById('branchForm');
                if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        },

        deleteBranch(id) {
            this.$swal.fire({
                title: 'Delete Branch?',
                text: 'This action will permanently remove the branch record.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                cancelButtonText: 'Cancel',
                confirmButtonText: 'Yes, Delete',
            }).then((e) => {
                if (e.isConfirmed) {
                    this.deleteForm.id = id;
                    this.deleteForm.post('/school_bootstrap/delete_branch', {
                        preserveScroll: true,
                    });
                }
            });
        },

        openAccreditationModal(branch) {
            this.accreditationModalBranch = branch;
            this.accreditationForm.reset();
            this.accreditationForm.clearErrors();
            this.accreditationForm.branch_id = branch.id;
            this.accreditationPreview = null;
        },

        closeAccreditationModal() {
            this.accreditationModalBranch = null;
            this.accreditationPreview = null;
            this.accreditationForm.reset();
            this.accreditationForm.clearErrors();
        },

        onAccreditationFileChange(event) {
            const file = event.target.files && event.target.files[0] ? event.target.files[0] : null;
            this.accreditationForm.media = file;
            if (file) {
                this.accreditationPreview = URL.createObjectURL(file);
            } else {
                this.accreditationPreview = null;
            }
        },

        saveAccreditation() {
            this.accreditationForm.post('/school_bootstrap/save_accreditation', {
                preserveScroll: true,
                forceFormData: true,
                onSuccess: () => {
                    this.closeAccreditationModal();
                },
            });
        },

        deleteAccreditation(id) {
            this.$swal.fire({
                title: 'Delete Accreditation?',
                text: 'Do you want to remove this accreditation certificate?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                cancelButtonText: 'Cancel',
                confirmButtonText: 'Yes, Delete',
            }).then((e) => {
                if (e.isConfirmed) {
                    this.deleteForm.id = id;
                    this.deleteForm.post('/school_bootstrap/delete_accreditation', {
                        preserveScroll: true,
                    });
                }
            });
        },

        openPreview(img, title) {
            this.previewModal = { img, title };
        },

        closePreview() {
            this.previewModal = null;
        },

        handleKeydown(event) {
            if (event.key === 'Escape') {
                if (this.previewModal) this.closePreview();
                else if (this.accreditationModalBranch) this.closeAccreditationModal();
            }
        },
    },

    mounted() {
        window.addEventListener('keydown', this.handleKeydown);
    },

    beforeUnmount() {
        window.removeEventListener('keydown', this.handleKeydown);
    },
};
</script>

<template>
    <Head title="School Profile" />

    <Administrator>
        <div class="max-w-7xl mx-auto space-y-6">

            <!-- School Profile Hero Card -->
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <!-- Subtle Top Accent Strip -->
                <div class="h-1.5 bg-gradient-to-r from-indigo-600 via-violet-600 to-purple-600"></div>

                <!-- Header Content -->
                <div class="p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                    <div class="flex flex-col sm:flex-row sm:items-center gap-5 min-w-0">
                        <!-- School Logo -->
                        <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl bg-slate-50 border border-slate-200/80 flex items-center justify-center overflow-hidden shrink-0 p-2.5">
                            <img
                                v-if="$page.props.settings && $page.props.settings.logo"
                                :src="$page.props.settings.logo"
                                :alt="$page.props.settings.schoolName || 'School Logo'"
                                class="w-full h-full object-contain"
                            />
                            <BuildingLibraryIcon v-else class="w-10 h-10 text-indigo-500" />
                        </div>

                        <!-- School Title & Tagline -->
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">
                                    {{ $page.props.settings?.schoolName || 'School Name Not Set' }}
                                </h1>
                            </div>
                            <p v-if="$page.props.settings?.tagLine" class="text-sm sm:text-base text-slate-500 font-medium mt-1">
                                {{ $page.props.settings.tagLine }}
                            </p>
                        </div>
                    </div>

                    <!-- Edit Profile CTA -->
                    <div class="shrink-0">
                        <Link
                            href="/settings"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition-colors"
                        >
                            <Cog6ToothIcon class="w-4 h-4" />
                            <span>Edit School Profile</span>
                        </Link>
                    </div>
                </div>

                <!-- School Contact Metadata Bar -->
                <div class="px-6 sm:px-7 py-4 bg-slate-50/80 border-t border-slate-100 grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-white border border-slate-200/80 text-indigo-600 flex items-center justify-center shrink-0 shadow-sm">
                            <MapPinIcon class="w-4 h-4" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Address</p>
                            <p class="text-slate-700 font-medium mt-0.5 leading-snug">{{ fullSchoolAddress || 'Not configured' }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-white border border-slate-200/80 text-indigo-600 flex items-center justify-center shrink-0 shadow-sm">
                            <EnvelopeIcon class="w-4 h-4" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Email</p>
                            <p class="text-slate-700 font-medium mt-0.5 truncate">{{ data?.email || 'Not configured' }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-white border border-slate-200/80 text-indigo-600 flex items-center justify-center shrink-0 shadow-sm">
                            <PhoneIcon class="w-4 h-4" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Phone</p>
                            <p class="text-slate-700 font-medium mt-0.5">{{ data?.phone || 'Not configured' }}</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Branches Management Section -->
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
                <!-- Section Header -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <h2 class="text-xl font-bold text-slate-900">Branches</h2>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                {{ branches?.length || 0 }}
                            </span>
                        </div>
                        <p class="text-sm text-slate-500 mt-0.5">Manage school campuses, contact details, curriculum, and accreditation certificates.</p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                        <search v-if="branches && branches.length > 0" class="relative">
                            <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                v-model="branchSearch"
                                type="search"
                                placeholder="Search branches..."
                                aria-label="Search branches"
                                class="w-full sm:w-56 pl-9 pr-3 py-2 text-sm rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all"
                            />
                        </search>

                        <button
                            type="button"
                            @click="toggleBranchForm"
                            :aria-expanded="isBranchForm"
                            aria-controls="branchForm"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-colors whitespace-nowrap"
                            :class="isBranchForm ? 'bg-slate-100 text-slate-700 hover:bg-slate-200' : 'bg-indigo-600 text-white hover:bg-indigo-700'"
                        >
                            <XMarkIcon v-if="isBranchForm" class="w-4 h-4" />
                            <PlusIcon v-else class="w-4 h-4" />
                            <span>{{ isBranchForm ? 'Close Form' : 'Add New Branch' }}</span>
                        </button>
                    </div>
                </div>

                <!-- Add / Edit Branch Form -->
                <div v-if="isBranchForm" id="branchForm" class="mt-6 bg-slate-50/80 border border-slate-200 rounded-2xl p-5 sm:p-6">
                    <div class="flex items-center justify-between mb-5">
                        <div>
                            <h3 id="branch-form-heading" class="text-lg font-bold text-slate-900">
                                {{ form.id == null ? 'Add New Branch' : 'Edit Branch Details' }}
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">All fields marked with * are required.</p>
                        </div>
                    </div>

                    <form @submit.prevent="addBranch" aria-labelledby="branch-form-heading" class="space-y-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <!-- Branch Name -->
                            <div class="md:col-span-2">
                                <label for="branch-name" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Branch Name <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="branch-name"
                                    name="name"
                                    type="text"
                                    v-model="form.name"
                                    autocomplete="organization"
                                    required
                                    :aria-invalid="Boolean(form.errors.name || errors?.name)"
                                    aria-describedby="branch-name-error"
                                    placeholder="e.g. Main Campus"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.name || errors?.name" id="branch-name-error" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.name || errors.name }}
                                </p>
                            </div>

                            <!-- Curriculum -->
                            <div>
                                <label for="branch-curriculum" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Curriculum <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <select
                                    id="branch-curriculum"
                                    name="curriculum"
                                    v-model="form.curriculum"
                                    required
                                    :aria-invalid="Boolean(form.errors.curriculum || errors?.curriculum)"
                                    aria-describedby="branch-curriculum-error"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                >
                                    <option value="">Select Curriculum</option>
                                    <option value="SSC">SSC</option>
                                    <option value="CBSE">CBSE</option>
                                    <option value="ICSE">ICSE</option>
                                    <option value="IGCSE">IGCSE</option>
                                    <option value="IB">IB</option>
                                    <option value="NIOS">NIOS</option>
                                </select>
                                <p v-if="form.errors.curriculum || errors?.curriculum" id="branch-curriculum-error" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.curriculum || errors.curriculum }}
                                </p>
                            </div>

                            <!-- Address -->
                            <div class="md:col-span-2 lg:col-span-3">
                                <label for="branch-address" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Street Address <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="branch-address"
                                    name="address"
                                    type="text"
                                    v-model="form.address"
                                    autocomplete="street-address"
                                    required
                                    :aria-invalid="Boolean(form.errors.address || errors?.address)"
                                    aria-describedby="branch-address-error"
                                    placeholder="Plot / Building / Street details"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.address || errors?.address" id="branch-address-error" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.address || errors.address }}
                                </p>
                            </div>

                            <!-- City -->
                            <div>
                                <label for="branch-city" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    City <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="branch-city"
                                    name="city"
                                    type="text"
                                    v-model="form.city"
                                    autocomplete="address-level2"
                                    required
                                    :aria-invalid="Boolean(form.errors.city || errors?.city)"
                                    aria-describedby="branch-city-error"
                                    placeholder="e.g. Mumbai"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.city || errors?.city" id="branch-city-error" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.city || errors.city }}
                                </p>
                            </div>

                            <!-- State -->
                            <div>
                                <label for="branch-state" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    State <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="branch-state"
                                    name="state"
                                    type="text"
                                    v-model="form.state"
                                    autocomplete="address-level1"
                                    required
                                    :aria-invalid="Boolean(form.errors.state || errors?.state)"
                                    aria-describedby="branch-state-error"
                                    placeholder="e.g. Maharashtra"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.state || errors?.state" id="branch-state-error" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.state || errors.state }}
                                </p>
                            </div>

                            <!-- Pincode -->
                            <div>
                                <label for="branch-pincode" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Pincode <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="branch-pincode"
                                    name="pincode"
                                    type="text"
                                    inputmode="numeric"
                                    v-model="form.pincode"
                                    autocomplete="postal-code"
                                    required
                                    :aria-invalid="Boolean(form.errors.pincode || errors?.pincode)"
                                    aria-describedby="branch-pincode-error"
                                    placeholder="e.g. 400069"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.pincode || errors?.pincode" id="branch-pincode-error" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.pincode || errors.pincode }}
                                </p>
                            </div>

                            <!-- Country -->
                            <div>
                                <label for="branch-country" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Country <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="branch-country"
                                    name="country"
                                    type="text"
                                    v-model="form.country"
                                    autocomplete="country-name"
                                    required
                                    :aria-invalid="Boolean(form.errors.country || errors?.country)"
                                    aria-describedby="branch-country-error"
                                    placeholder="e.g. India"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.country || errors?.country" id="branch-country-error" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.country || errors.country }}
                                </p>
                            </div>

                            <!-- Latitude -->
                            <div>
                                <label for="branch-lat" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Latitude <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="branch-lat"
                                    name="lat"
                                    type="text"
                                    inputmode="decimal"
                                    v-model="form.lat"
                                    required
                                    :aria-invalid="Boolean(form.errors.lat || errors?.lat)"
                                    aria-describedby="branch-lat-error"
                                    placeholder="e.g. 19.1136"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.lat || errors?.lat" id="branch-lat-error" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.lat || errors.lat }}
                                </p>
                            </div>

                            <!-- Longitude -->
                            <div>
                                <label for="branch-lng" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Longitude <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="branch-lng"
                                    name="lng"
                                    type="text"
                                    inputmode="decimal"
                                    v-model="form.lng"
                                    required
                                    :aria-invalid="Boolean(form.errors.lng || errors?.lng)"
                                    aria-describedby="branch-lng-error"
                                    placeholder="e.g. 72.8697"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.lng || errors?.lng" id="branch-lng-error" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.lng || errors.lng }}
                                </p>
                            </div>

                            <!-- Email -->
                            <div class="md:col-span-1 lg:col-span-2">
                                <label for="branch-email" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Email Address <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="branch-email"
                                    name="email"
                                    type="email"
                                    v-model="form.email"
                                    autocomplete="email"
                                    autocorrect="off"
                                    autocapitalize="none"
                                    spellcheck="false"
                                    required
                                    :aria-invalid="Boolean(form.errors.email || errors?.email)"
                                    aria-describedby="branch-email-error"
                                    placeholder="branch@school.com"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.email || errors?.email" id="branch-email-error" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.email || errors.email }}
                                </p>
                            </div>

                            <!-- Phone -->
                            <div>
                                <label for="branch-phone" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Phone Number <span class="text-rose-500" aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="branch-phone"
                                    name="phone"
                                    type="tel"
                                    inputmode="tel"
                                    v-model="form.phone"
                                    autocomplete="tel"
                                    required
                                    :aria-invalid="Boolean(form.errors.phone || errors?.phone)"
                                    aria-describedby="branch-phone-error"
                                    placeholder="e.g. 9664588677"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.phone || errors?.phone" id="branch-phone-error" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.phone || errors.phone }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                            <button
                                type="button"
                                @click="closeBranchForm"
                                class="px-4 py-2.5 rounded-xl text-sm font-medium text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 transition-colors"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 shadow-sm transition-colors"
                            >
                                {{ form.processing ? 'Saving...' : (form.id == null ? 'Add School Branch' : 'Update School Branch') }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Branches Cards Grid -->
                <div v-if="filteredBranches.length > 0" class="mt-6 grid grid-cols-1 xl:grid-cols-2 gap-5">
                    <article
                        v-for="branch in filteredBranches"
                        :key="branch.id"
                        class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white hover:border-indigo-200 hover:shadow-md transition-all duration-200 overflow-hidden"
                    >
                        <div class="p-5">
                            <!-- Card Header -->
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-start gap-3 min-w-0">
                                    <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0 border border-indigo-100">
                                        <BuildingOffice2Icon class="w-5 h-5" />
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-base font-bold text-slate-900 truncate">{{ branch.name }}</h3>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold uppercase tracking-wide bg-violet-50 text-violet-700 border border-violet-200/70">
                                                {{ branch.curriculum }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-500 mt-1 flex items-start gap-1.5">
                                            <MapPinIcon class="w-3.5 h-3.5 text-slate-400 shrink-0 mt-0.5" />
                                            <span>{{ branch.address }}, {{ branch.city }} {{ branch.pincode }}, {{ branch.state }}, {{ branch.country }}</span>
                                        </p>
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="flex items-center gap-1 shrink-0">
                                    <button
                                        type="button"
                                        @click="openAccreditationModal(branch)"
                                        title="Upload Accreditation"
                                        aria-label="Upload Accreditation"
                                        class="p-2 rounded-lg text-indigo-600 hover:bg-indigo-50 transition-colors"
                                    >
                                        <ArrowUpTrayIcon class="w-4 h-4" />
                                    </button>
                                    <button
                                        type="button"
                                        @click="editBranch(branch)"
                                        title="Edit Branch"
                                        aria-label="Edit Branch"
                                        class="p-2 rounded-lg text-amber-600 hover:bg-amber-50 transition-colors"
                                    >
                                        <PencilSquareIcon class="w-4 h-4" />
                                    </button>
                                    <button
                                        type="button"
                                        @click="deleteBranch(branch.id)"
                                        title="Delete Branch"
                                        aria-label="Delete Branch"
                                        class="p-2 rounded-lg text-rose-600 hover:bg-rose-50 transition-colors"
                                    >
                                        <TrashIcon class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>

                            <!-- Contact Pills -->
                            <div class="mt-4 flex flex-wrap items-center gap-2 text-xs text-slate-600">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/80">
                                    <EnvelopeIcon class="w-3.5 h-3.5 text-slate-400" />
                                    <span>{{ branch.email }}</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/80">
                                    <PhoneIcon class="w-3.5 h-3.5 text-slate-400" />
                                    <span>{{ branch.phone }}</span>
                                </span>
                                <span v-if="branch.lat && branch.lng" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/80 text-slate-500">
                                    <GlobeAltIcon class="w-3.5 h-3.5 text-slate-400" />
                                    <span>{{ branch.lat }}, {{ branch.lng }}</span>
                                </span>
                            </div>
                        </div>

                        <!-- Accreditations Gallery Footer -->
                        <div class="px-5 py-3.5 bg-slate-50/70 border-t border-slate-100">
                            <div class="flex items-center justify-between mb-2.5">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600">
                                    <CheckBadgeIcon class="w-4 h-4 text-indigo-500" />
                                    <span>Accreditations ({{ branch.accreditations?.length || 0 }})</span>
                                </span>
                                <button
                                    type="button"
                                    @click="openAccreditationModal(branch)"
                                    class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 transition-colors"
                                >
                                    + Add Certificate
                                </button>
                            </div>

                            <div v-if="branch.accreditations && branch.accreditations.length > 0" class="flex flex-wrap gap-3">
                                <div
                                    v-for="acc in branch.accreditations"
                                    :key="branch.id + '_' + acc.id"
                                    class="group relative w-28 rounded-xl overflow-hidden border border-slate-200 bg-white shadow-sm"
                                >
                                    <div
                                        @click="openPreview(acc.media, acc.title)"
                                        class="relative h-20 bg-slate-100 cursor-pointer overflow-hidden"
                                    >
                                        <img
                                            :src="acc.media"
                                            :alt="acc.title"
                                            class="w-full h-full object-cover transition-transform duration-200 group-hover:scale-105"
                                        />
                                        <div class="absolute inset-0 bg-slate-900/0 group-hover:bg-slate-900/30 transition-colors flex items-center justify-center">
                                            <EyeIcon class="w-5 h-5 text-white opacity-0 group-hover:opacity-100 transition-opacity" />
                                        </div>
                                    </div>
                                    <div class="px-2 py-1 text-[11px] font-medium text-slate-700 truncate bg-white">
                                        {{ acc.title }}
                                    </div>
                                    <button
                                        type="button"
                                        @click.stop="deleteAccreditation(acc.id)"
                                        aria-label="Delete accreditation"
                                        class="absolute top-1 right-1 p-1 rounded-md bg-slate-900/75 text-white opacity-0 group-hover:opacity-100 hover:bg-rose-600 transition-all"
                                    >
                                        <TrashIcon class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                            </div>
                            <p v-else class="text-xs text-slate-400 italic">
                                No accreditation certificates uploaded yet.
                            </p>
                        </div>
                    </article>
                </div>

                <!-- Empty State -->
                <div v-else class="mt-6 text-center py-12 px-4 rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/50">
                    <BuildingOffice2Icon class="w-10 h-10 text-slate-300 mx-auto mb-3" />
                    <h3 class="text-sm font-semibold text-slate-700">
                        {{ branchSearch ? 'No matching branches found' : 'No branches added yet' }}
                    </h3>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ branchSearch ? 'Try adjusting your search filter.' : 'Click "Add New Branch" above to create your first school campus.' }}
                    </p>
                </div>
            </section>
        </div>

        <!-- Upload Accreditation Modal -->
        <div
            v-if="accreditationModalBranch"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            aria-labelledby="accreditation-modal-title"
            @click.self="closeAccreditationModal"
        >
            <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
                    <div>
                        <h3 id="accreditation-modal-title" class="text-base font-bold text-slate-900">Upload Accreditation</h3>
                        <p class="text-xs text-slate-500 mt-0.5">{{ accreditationModalBranch.name }}</p>
                    </div>
                    <button
                        type="button"
                        @click="closeAccreditationModal"
                        aria-label="Close modal"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100"
                    >
                        <XMarkIcon class="w-5 h-5" />
                    </button>
                </div>

                <form @submit.prevent="saveAccreditation" class="p-5 space-y-4">
                    <div>
                        <label for="acc-title" class="block text-sm font-medium text-slate-700 mb-1.5">
                            Certificate Title <span class="text-rose-500" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="acc-title"
                            name="title"
                            type="text"
                            v-model="accreditationForm.title"
                            required
                            placeholder="e.g. CBSE Affiliation Certificate"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                        />
                        <p v-if="accreditationForm.errors.title" class="mt-1 text-xs text-rose-600" role="alert">
                            {{ accreditationForm.errors.title }}
                        </p>
                    </div>

                    <div>
                        <label for="acc-media" class="block text-sm font-medium text-slate-700 mb-1.5">
                            Certificate Image <span class="text-rose-500" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="acc-media"
                            name="media"
                            type="file"
                            accept="image/*"
                            @change="onAccreditationFileChange"
                            required
                            class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border border-slate-300 rounded-xl p-1.5"
                        />
                        <p v-if="accreditationForm.errors.media" class="mt-1 text-xs text-rose-600" role="alert">
                            {{ accreditationForm.errors.media }}
                        </p>
                    </div>

                    <div v-if="accreditationPreview" class="rounded-xl overflow-hidden border border-slate-200 bg-slate-50 p-2">
                        <img :src="accreditationPreview" alt="Preview" class="max-h-44 mx-auto object-contain rounded-lg" />
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            @click="closeAccreditationModal"
                            class="px-4 py-2 rounded-xl text-sm font-medium text-slate-700 bg-white border border-slate-300 hover:bg-slate-50"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="accreditationForm.processing"
                            class="px-4 py-2 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50"
                        >
                            {{ accreditationForm.processing ? 'Uploading...' : 'Save Accreditation' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Image Lightbox Modal -->
        <div
            v-if="previewModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            :aria-label="previewModal.title"
            @click.self="closePreview"
        >
            <div class="relative max-w-3xl w-full bg-white rounded-2xl shadow-2xl overflow-hidden">
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900 truncate">{{ previewModal.title }}</h3>
                    <button
                        type="button"
                        @click="closePreview"
                        aria-label="Close preview"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100"
                    >
                        <XMarkIcon class="w-5 h-5" />
                    </button>
                </div>
                <div class="p-4 bg-slate-50 flex items-center justify-center">
                    <img :src="previewModal.img" :alt="previewModal.title" class="max-h-[75vh] w-auto object-contain rounded-lg" />
                </div>
            </div>
        </div>
    </Administrator>
</template>
