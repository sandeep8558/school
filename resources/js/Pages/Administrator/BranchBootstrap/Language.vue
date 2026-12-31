<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    LanguageIcon,
    PlusIcon,
    XMarkIcon,
    PencilSquareIcon,
    TrashIcon,
    MagnifyingGlassIcon,
    CheckCircleIcon,
    NoSymbolIcon
} from '@heroicons/vue/24/outline';

export default {
    components: {
        Administrator,
        Head,
        LanguageIcon,
        PlusIcon,
        XMarkIcon,
        PencilSquareIcon,
        TrashIcon,
        MagnifyingGlassIcon,
        CheckCircleIcon,
        NoSymbolIcon,
    },

    props: {
        errors: Object,
    },

    data() {
        return {
            isForm: false,
            searchQuery: '',
            selectedCategory: 'All',
            languages: [],
            currentPage: 1,
            nextPageUrl: null,
            isLoading: false,
            observer: null,

            categories: ['All', 'First Language', 'Second Language', 'Third Language'],

            tableSchema: [
                { field: 'branch_id', validation: 'required' },
                { field: 'language', validation: 'required' },
                { field: 'acronym', validation: 'required' },
                { field: 'which', validation: 'required' },
                { field: 'is_available', validation: 'required' },
            ],

            form: useForm({
                id: 0,
                model: 'Language',
                files: '',
                table: [],
                branch_id: this.$page.props.gbranch ? this.$page.props.gbranch.id : null,
                language: '',
                acronym: '',
                which: 'First Language',
                is_available: 'Yes',
            }),

            deleteForm: useForm({
                id: null,
                model: 'Language',
                files: '',
            }),
        };
    },

    computed: {
        filteredLanguages() {
            const q = this.searchQuery.trim().toLowerCase();
            return this.languages.filter((lang) => {
                const matchesCategory =
                    this.selectedCategory === 'All' || lang.which === this.selectedCategory;
                const matchesSearch =
                    !q ||
                    String(lang.language || '').toLowerCase().includes(q) ||
                    String(lang.acronym || '').toLowerCase().includes(q) ||
                    String(lang.which || '').toLowerCase().includes(q);
                return matchesCategory && matchesSearch;
            });
        },
    },

    methods: {
        async fetchLanguages(page = 1, append = false) {
            if (this.isLoading) return;
            this.isLoading = true;

            const gbranch = this.$page.props.gbranch;
            const where = gbranch ? `branch_id,=,${gbranch.id}` : '';
            const url = `/crud/index?model=Language&page=${page}&rows=20&order_by=id&order=desc&with=&where=${where}&whereHas=`;

            try {
                const res = await fetch(url);
                const payload = await res.json();
                this.nextPageUrl = payload.next_page_url;
                this.currentPage = payload.current_page;

                if (append) {
                    const seen = new Set(this.languages.map((item) => item.id));
                    const fresh = (payload.data || []).filter((item) => !seen.has(item.id));
                    this.languages = [...this.languages, ...fresh];
                } else {
                    this.languages = payload.data || [];
                }
            } finally {
                this.isLoading = false;
            }
        },

        loadMore() {
            if (!this.isLoading && this.nextPageUrl) {
                this.fetchLanguages(this.currentPage + 1, true);
            }
        },

        setupObserver() {
            if (this.observer) this.observer.disconnect();
            const sentinel = this.$refs.scrollSentinel;
            if (!sentinel || typeof IntersectionObserver === 'undefined') return;

            this.observer = new IntersectionObserver(
                (entries) => {
                    if (entries[0] && entries[0].isIntersecting) {
                        this.loadMore();
                    }
                },
                { rootMargin: '200px 0px' }
            );
            this.observer.observe(sentinel);
        },

        toggleForm() {
            if (this.isForm) {
                this.closeForm();
            } else {
                this.resetForm();
                this.isForm = true;
                this.$nextTick(() => {
                    const el = document.getElementById('lang-name');
                    if (el) el.focus();
                });
            }
        },

        closeForm() {
            this.isForm = false;
            this.resetForm();
        },

        resetForm() {
            this.form.clearErrors();
            this.form.id = 0;
            this.form.model = 'Language';
            this.form.files = '';
            this.form.table = this.tableSchema;
            this.form.branch_id = this.$page.props.gbranch ? this.$page.props.gbranch.id : null;
            this.form.language = '';
            this.form.acronym = '';
            this.form.which = 'First Language';
            this.form.is_available = 'Yes';
        },

        save() {
            const isEditing = this.form.id && this.form.id !== 0;
            this.form.table = this.tableSchema;
            this.form.post('/crud/save', {
                preserveScroll: true,
                onSuccess: () => {
                    if (isEditing) {
                        this.isForm = false;
                    }
                    this.resetForm();
                    this.fetchLanguages(1, false);
                },
            });
        },

        editRow(lang) {
            this.form.clearErrors();
            this.form.id = lang.id;
            this.form.model = 'Language';
            this.form.files = '';
            this.form.table = this.tableSchema;
            this.form.branch_id = lang.branch_id || (this.$page.props.gbranch ? this.$page.props.gbranch.id : null);
            this.form.language = lang.language;
            this.form.acronym = lang.acronym;
            this.form.which = lang.which;
            this.form.is_available = lang.is_available;
            this.isForm = true;
            this.$nextTick(() => {
                const el = document.getElementById('lang-name');
                if (el) {
                    el.focus();
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        },

        deleteRow(lang) {
            this.$swal.fire({
                title: 'Delete Language?',
                text: `Are you sure you want to delete "${lang.language} (${lang.which})"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                cancelButtonText: 'Cancel',
                confirmButtonText: 'Yes, Delete',
            }).then((e) => {
                if (e.isConfirmed) {
                    this.deleteForm.id = lang.id;
                    this.deleteForm.model = 'Language';
                    this.deleteForm.files = '';
                    this.deleteForm.post('/crud/delete', {
                        preserveScroll: true,
                        onFinish: () => {
                            this.fetchLanguages(1, false);
                        },
                    });
                }
            });
        },

        categoryBadgeClass(which) {
            switch (which) {
                case 'First Language':
                    return 'bg-indigo-50 text-indigo-700 border-indigo-200/70';
                case 'Second Language':
                    return 'bg-violet-50 text-violet-700 border-violet-200/70';
                case 'Third Language':
                    return 'bg-sky-50 text-sky-700 border-sky-200/70';
                default:
                    return 'bg-slate-100 text-slate-700 border-slate-200';
            }
        },
    },

    created() {
        this.form.table = this.tableSchema;
        this.fetchLanguages(1, false);
    },

    mounted() {
        this.setupObserver();
    },

    beforeUnmount() {
        if (this.observer) this.observer.disconnect();
    },
};
</script>

<template>
    <Head title="Language Manager" />

    <Administrator>
        <div class="w-full space-y-6">
            <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
                <!-- Header -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Language Manager</h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                                {{ languages.length }}
                            </span>
                        </div>
                        <p class="text-sm text-slate-500 mt-0.5">Configure First, Second, and Third language options for this branch.</p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                        <search class="relative">
                            <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                v-model="searchQuery"
                                type="search"
                                placeholder="Search languages..."
                                aria-label="Search languages"
                                class="w-full sm:w-56 pl-9 pr-3 py-2 text-sm rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all"
                            />
                        </search>

                        <button
                            type="button"
                            @click="toggleForm"
                            :aria-expanded="isForm"
                            aria-controls="languageForm"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-colors whitespace-nowrap"
                            :class="isForm ? 'bg-slate-100 text-slate-700 hover:bg-slate-200' : 'bg-indigo-600 text-white hover:bg-indigo-700'"
                        >
                            <XMarkIcon v-if="isForm" class="w-4 h-4" />
                            <PlusIcon v-else class="w-4 h-4" />
                            <span>{{ isForm ? 'Close Form' : 'Add Language' }}</span>
                        </button>
                    </div>
                </div>

                <!-- Category Filter Pills -->
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <button
                        v-for="cat in categories"
                        :key="cat"
                        type="button"
                        @click="selectedCategory = cat"
                        class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors"
                        :class="
                            selectedCategory === cat
                                ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm'
                                : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'
                        "
                    >
                        {{ cat }}
                    </button>
                </div>

                <!-- Add / Edit Form -->
                <div v-if="isForm" id="languageForm" class="mt-5 bg-slate-50/80 border border-slate-200 rounded-2xl p-5">
                    <h2 id="language-form-heading" class="text-base font-bold text-slate-900 mb-4">
                        {{ form.id === 0 ? 'Add New Language' : 'Update Language' }}
                    </h2>

                    <form @submit.prevent="save" aria-labelledby="language-form-heading" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                            <div>
                                <label for="lang-branch" class="block text-sm font-medium text-slate-700 mb-1.5">Branch</label>
                                <select
                                    id="lang-branch"
                                    v-model="form.branch_id"
                                    class="w-full rounded-xl border border-slate-300 bg-slate-100 px-3.5 py-2.5 text-sm text-slate-700"
                                >
                                    <option v-if="$page.props.gbranch" :value="$page.props.gbranch.id">
                                        {{ $page.props.gbranch.name }}
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label for="lang-name" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Language <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="lang-name"
                                    type="text"
                                    v-model="form.language"
                                    required
                                    placeholder="e.g. English"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.language || errors?.language" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.language || errors.language }}
                                </p>
                            </div>

                            <div>
                                <label for="lang-acronym" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Acronym <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    id="lang-acronym"
                                    type="text"
                                    v-model="form.acronym"
                                    required
                                    placeholder="e.g. ENG"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm uppercase text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="form.errors.acronym || errors?.acronym" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ form.errors.acronym || errors.acronym }}
                                </p>
                            </div>

                            <div>
                                <label for="lang-which" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Category <span class="text-rose-500">*</span>
                                </label>
                                <select
                                    id="lang-which"
                                    v-model="form.which"
                                    required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                >
                                    <option value="First Language">First Language</option>
                                    <option value="Second Language">Second Language</option>
                                    <option value="Third Language">Third Language</option>
                                </select>
                            </div>

                            <div>
                                <label for="lang-available" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    Availability <span class="text-rose-500">*</span>
                                </label>
                                <select
                                    id="lang-available"
                                    v-model="form.is_available"
                                    required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                >
                                    <option value="Yes">Yes</option>
                                    <option value="No">No</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200">
                            <button
                                type="button"
                                @click="closeForm"
                                class="px-4 py-2 rounded-xl text-sm font-medium text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 transition-colors"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="px-5 py-2 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 shadow-sm transition-colors"
                            >
                                {{ form.processing ? 'Saving...' : (form.id === 0 ? 'Add Language' : 'Update Language') }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Full-Width Language Cards List -->
                <div v-if="filteredLanguages.length > 0" class="mt-6 grid grid-cols-1 gap-2.5">
                    <article
                        v-for="lang in filteredLanguages"
                        :key="lang.id"
                        class="flex items-center justify-between gap-4 p-4 rounded-xl border border-slate-200 bg-white hover:border-indigo-200 hover:shadow-sm transition-all duration-150"
                    >
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center shrink-0">
                                <LanguageIcon class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm sm:text-base font-semibold text-slate-900 truncate">{{ lang.language }}</h3>
                                    <span v-if="lang.acronym" class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold uppercase tracking-wide bg-slate-100 text-slate-700 border border-slate-200/80">
                                        {{ lang.acronym }}
                                    </span>
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
                                        :class="categoryBadgeClass(lang.which)"
                                    >
                                        {{ lang.which }}
                                    </span>
                                </div>
                                <div class="mt-1 flex items-center gap-2 text-xs">
                                    <span
                                        v-if="lang.is_available === 'Yes'"
                                        class="inline-flex items-center gap-1 font-medium text-emerald-700"
                                    >
                                        <CheckCircleIcon class="w-3.5 h-3.5" />
                                        Available for enrollment
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1 font-medium text-rose-600"
                                    >
                                        <NoSymbolIcon class="w-3.5 h-3.5" />
                                        Currently unavailable
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1 shrink-0">
                            <button
                                type="button"
                                @click="editRow(lang)"
                                title="Edit Language"
                                aria-label="Edit Language"
                                class="p-2 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-amber-50 transition-colors"
                            >
                                <PencilSquareIcon class="w-4 h-4" />
                            </button>
                            <button
                                type="button"
                                @click="deleteRow(lang)"
                                title="Delete Language"
                                aria-label="Delete Language"
                                class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                            >
                                <TrashIcon class="w-4 h-4" />
                            </button>
                        </div>
                    </article>
                </div>

                <!-- Empty State -->
                <div v-else-if="!isLoading" class="mt-6 text-center py-12 px-4 rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/50">
                    <LanguageIcon class="w-10 h-10 text-slate-300 mx-auto mb-3" />
                    <h3 class="text-sm font-semibold text-slate-700">
                        {{ searchQuery || selectedCategory !== 'All' ? 'No matching languages found' : 'No languages added yet' }}
                    </h3>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ searchQuery || selectedCategory !== 'All' ? 'Try adjusting your search or filter.' : 'Click "Add Language" to configure languages for this branch.' }}
                    </p>
                </div>

                <!-- Infinite Scroll Sentinel -->
                <div ref="scrollSentinel" class="mt-4 py-3 flex items-center justify-center">
                    <div v-if="isLoading" class="inline-flex items-center gap-2 text-xs font-semibold text-indigo-600">
                        <span class="w-4 h-4 rounded-full border-2 border-indigo-600 border-t-transparent animate-spin"></span>
                        <span>Loading languages...</span>
                    </div>
                    <span v-else-if="nextPageUrl" class="text-xs text-slate-400">
                        Scroll down to load more
                    </span>
                    <span v-else-if="languages.length > 0" class="text-xs text-slate-400">
                        Showing all {{ filteredLanguages.length }} languages
                    </span>
                </div>
            </section>
        </div>
    </Administrator>
</template>
