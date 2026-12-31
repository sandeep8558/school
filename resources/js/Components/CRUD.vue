<script>
import { useForm, Link } from '@inertiajs/vue3';
import {
    PlusIcon,
    XMarkIcon,
    MagnifyingGlassIcon,
    PencilSquareIcon,
    TrashIcon,
    ChevronUpIcon,
    ChevronDownIcon,
    ArrowsUpDownIcon,
    RectangleStackIcon
} from '@heroicons/vue/24/outline';

export default {
    components: {
        Link,
        PlusIcon,
        XMarkIcon,
        MagnifyingGlassIcon,
        PencilSquareIcon,
        TrashIcon,
        ChevronUpIcon,
        ChevronDownIcon,
        ArrowsUpDownIcon,
        RectangleStackIcon,
    },

    props: {
        crud: Object,
        errors: Object,
    },

    data() {
        return {
            isForm: false,
            title: 'CRUD',
            form: useForm({}),
            data: [],
            search: {
                rows: this.crud.rows || 20,
                kuthe: 'Anywhere',
                kay: 'id',
                shodha: '',
                order: this.crud.order || 'desc',
                order_by: this.crud.orderBy || 'id',
            },
            next_page_url: null,
            current_page: 1,
            isLoading: false,
            observer: null,
            buttons: [],
            where: '',
            whereHas: '',
        };
    },

    computed: {
        myData() {
            return this.data;
        },

        isCardLayout() {
            return this.crud.layout !== 'table';
        },

        displayCols() {
            return (this.crud.table || []).filter((c) => c.display);
        },

        sortableCols() {
            return (this.crud.table || []).filter((c) => c.display);
        },

        fileCol() {
            return (this.crud.table || []).find((c) => c.display && c.type === 'file') || null;
        },
    },

    methods: {
        async getData(page = 1, append = false) {
            if (this.isLoading) return;
            this.isLoading = true;

            const url =
                '/crud/index?model=' +
                this.crud.model +
                '&kuthe=' +
                this.search.kuthe +
                '&kay=' +
                this.search.kay +
                '&shodha=' +
                encodeURIComponent(this.search.shodha || '') +
                '&page=' +
                page +
                '&rows=' +
                this.search.rows +
                '&order_by=' +
                this.search.order_by +
                '&order=' +
                this.search.order +
                '&with=' +
                (this.crud.with || '') +
                '&where=' +
                (this.where || '') +
                '&whereHas=' +
                (this.whereHas || '');

            try {
                const res = await fetch(url);
                const ddd = await res.json();
                this.next_page_url = ddd.next_page_url;
                this.current_page = ddd.current_page;
                if (append) {
                    const existingIds = new Set(this.data.map((r) => r.id));
                    const newRows = (ddd.data || []).filter((r) => !existingIds.has(r.id));
                    this.data = [...this.data, ...newRows];
                } else {
                    this.data = ddd.data || [];
                }
            } finally {
                this.isLoading = false;
            }
        },

        loadMore() {
            if (!this.isLoading && this.next_page_url) {
                this.getData(this.current_page + 1, true);
            }
        },

        setupObserver() {
            if (this.observer) {
                this.observer.disconnect();
            }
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

        changeOrder(order, elm) {
            if (elm.display_value === undefined) {
                this.search.order_by = elm.field;
            } else {
                this.search.order_by = elm.display_value;
            }
            this.search.order = order;
            this.getData(1, false);
        },

        toggleOrderDirection() {
            this.search.order = this.search.order === 'asc' ? 'desc' : 'asc';
            this.getData(1, false);
        },

        setValue(row, val) {
            if (!val) return null;
            const a = val.split(',');
            let b = row;
            a.forEach((d) => {
                b = b != null ? b[d] : null;
            });
            return b;
        },

        colValue(row, col) {
            return col.display_value !== undefined ? this.setValue(row, col.display_value) : row[col.field];
        },

        cardTitle(row) {
            if (this.crud.card && this.crud.card.title) {
                return this.setValue(row, this.crud.card.title);
            }
            const primary = this.displayCols.find((c) => c.field !== 'id' && c.type !== 'file');
            return primary ? this.colValue(row, primary) : `#${row.id}`;
        },

        cardSubtitle(row) {
            if (this.crud.card && this.crud.card.subtitle) {
                return this.setValue(row, this.crud.card.subtitle);
            }
            return null;
        },

        cardMetaCols(row) {
            const titleKey = this.crud.card?.title || (this.displayCols.find((c) => c.field !== 'id' && c.type !== 'file')?.field);
            const subtitleKey = this.crud.card?.subtitle || null;

            return this.displayCols
                .filter((c) => {
                    if (c.field === 'id' || c.type === 'file') return false;
                    const key = c.display_value || c.field;
                    if (key === titleKey || c.field === titleKey) return false;
                    if (subtitleKey && (key === subtitleKey || c.field === subtitleKey)) return false;
                    return true;
                })
                .map((c) => ({
                    label: c.text,
                    value: this.colValue(row, c),
                    badgeClass: c.badgeClass || 'bg-slate-100 text-slate-700 border-slate-200/80',
                }))
                .filter((m) => m.value !== null && m.value !== undefined && m.value !== '');
        },

        save() {
            this.form.post('/crud/save', {
                preserveScroll: true,
                onSuccess: () => {
                    this.isForm = this.form.id == null ? true : false;
                    this.reset();
                    this.getData(1, false);
                },
            });
        },

        editRow(item) {
            this.isForm = true;
            this.setItem(item);
            this.$emit('onEdit', item);
            this.$nextTick(() => {
                const formEl = this.$refs.crudForm;
                if (formEl) formEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        },

        deleteRow(item) {
            this.$swal.fire({
                title: 'Delete Record?',
                text: 'Do you want to permanently delete this record?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                cancelButtonText: 'Cancel',
                confirmButtonText: 'Yes, Delete',
            }).then((e) => {
                if (e.isConfirmed) {
                    this.setItem(item);
                    this.form.post('/crud/delete', {
                        preserveScroll: true,
                        onFinish: () => {
                            this.reset();
                            this.getData(1, false);
                        },
                    });
                }
            });
        },

        reset() {
            this.crud.table.forEach((data) => {
                if (data.isForm) {
                    this.form[data.field] = data.value;
                }
            });
            this.form.id = null;
        },

        setItem(item) {
            this.form.id = item.id;
            this.crud.table.forEach((data) => {
                if (data.isForm) {
                    let val = item[data.field];
                    if ((val === undefined || val === null) && data.field.endsWith('_id')) {
                        const relName = data.field.slice(0, -3);
                        if (item[relName] && item[relName].id !== undefined) {
                            val = item[relName].id;
                        } else if (data.field === 'section_id' && item.grade && item.grade.section_id !== undefined) {
                            val = item.grade.section_id;
                        }
                    }
                    this.form[data.field] = val;
                }
            });
        },

        setItems() {
            const fdata = {
                id: null,
                model: this.crud.model,
                files: this.crud.files,
                table: this.crud.table,
            };
            this.crud.table.forEach((data) => {
                if (data.isForm) {
                    fdata[data.field] = data.value;
                }
            });
            this.form = useForm(fdata);
        },

        emitE(key, val) {
            this.$emit('onChange', { key: key, val: val });
        },

        setFile(field, e) {
            this.form[field] = e.target.files[0];
        },

        setURL(str, row) {
            const a = str.match(/{([^}]+)}/);
            if (a != null) {
                str = str.replaceAll(a[0], row[a[1]]);
            }
            return str;
        },
    },

    created() {
        this.title = this.crud.title != null && this.crud.title;
        this.where = this.crud.where || '';
        this.whereHas = this.crud.whereHas || '';
        this.setItems();
        this.getData(1, false);
    },

    mounted() {
        if (this.crud.buttons !== undefined && this.crud.buttons != null && this.crud.buttons !== '') {
            this.buttons = this.crud.buttons;
        }
        this.setupObserver();
    },

    beforeUnmount() {
        if (this.observer) {
            this.observer.disconnect();
        }
    },
};
</script>

<template>
    <div class="w-full space-y-5">
        <section class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-xl sm:text-2xl font-bold text-slate-900">{{ title }}</h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200/70">
                            {{ myData.length }}
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                        {{ crud.subtitle || 'Create, search, update, and manage records.' }}
                    </p>
                </div>

                <button
                    type="button"
                    @click="isForm = !isForm; reset()"
                    :aria-expanded="isForm"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition-colors whitespace-nowrap"
                    :class="isForm ? 'bg-slate-100 text-slate-700 hover:bg-slate-200' : 'bg-indigo-600 text-white hover:bg-indigo-700'"
                >
                    <XMarkIcon v-if="isForm" class="w-4 h-4" />
                    <PlusIcon v-else class="w-4 h-4" />
                    <span>{{ isForm ? 'Close Form' : (crud.addLabel || 'Add New') }}</span>
                </button>
            </div>

            <!-- Collapsible Form -->
            <form ref="crudForm" v-if="isForm" @submit.prevent="save" method="post" class="mt-6 bg-slate-50/80 border border-slate-200 rounded-2xl p-5">
                <h2 class="text-base font-bold text-slate-900 mb-4">
                    {{ form.id == null ? (crud.addLabel || 'Add Record') : 'Update Record' }}
                </h2>

                <div class="flex flex-wrap -mx-2">
                    <template v-for="elm in crud.table" :key="elm.field">
                        <template v-if="elm.isForm">
                            <!-- File -->
                            <div v-if="elm.type === 'file'" class="px-2 mb-4" :class="elm.fieldWidth || 'w-full'">
                                <label :for="'crud-field-' + elm.field" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    {{ elm.text }}
                                </label>
                                <input
                                    @change="setFile(elm.field, $event)"
                                    type="file"
                                    :id="'crud-field-' + elm.field"
                                    class="block w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border border-slate-300 bg-white rounded-xl p-1.5"
                                />
                                <p v-if="$page.props.errors && $page.props.errors[elm.field]" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ $page.props.errors[elm.field] }}
                                </p>
                            </div>

                            <!-- Text -->
                            <div v-if="elm.type === 'text'" class="px-2 mb-4" :class="elm.fieldWidth || 'w-full'">
                                <label :for="'crud-field-' + elm.field" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    {{ elm.text }}
                                </label>
                                <input
                                    @change="emitE(elm.field, form[elm.field])"
                                    type="text"
                                    :id="'crud-field-' + elm.field"
                                    v-model="form[elm.field]"
                                    :placeholder="'Enter ' + elm.text"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="$page.props.errors && $page.props.errors[elm.field]" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ $page.props.errors[elm.field] }}
                                </p>
                            </div>

                            <!-- Date -->
                            <div v-if="elm.type === 'date'" class="px-2 mb-4" :class="elm.fieldWidth || 'w-full'">
                                <label :for="'crud-field-' + elm.field" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    {{ elm.text }}
                                </label>
                                <input
                                    @change="emitE(elm.field, form[elm.field])"
                                    type="date"
                                    :id="'crud-field-' + elm.field"
                                    v-model="form[elm.field]"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                />
                                <p v-if="$page.props.errors && $page.props.errors[elm.field]" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ $page.props.errors[elm.field] }}
                                </p>
                            </div>

                            <!-- Select -->
                            <div v-if="elm.type === 'select'" class="px-2 mb-4" :class="elm.fieldWidth || 'w-full'">
                                <label :for="'crud-field-' + elm.field" class="block text-sm font-medium text-slate-700 mb-1.5">
                                    {{ elm.text }}
                                </label>
                                <select
                                    @change="emitE(elm.field, form[elm.field])"
                                    :id="'crud-field-' + elm.field"
                                    v-model="form[elm.field]"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                                >
                                    <option :value="null">Select {{ elm.text }}</option>
                                    <option v-for="option in elm.values" :key="option.id" :value="option.id">
                                        {{ option.text }}
                                    </option>
                                </select>
                                <p v-if="$page.props.errors && $page.props.errors[elm.field]" class="mt-1 text-xs text-rose-600" role="alert">
                                    {{ $page.props.errors[elm.field] }}
                                </p>
                            </div>
                        </template>
                    </template>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200">
                    <button
                        type="button"
                        @click="isForm = false; reset()"
                        class="px-4 py-2 rounded-xl text-sm font-medium text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 transition-colors"
                    >
                        Cancel
                    </button>
                    <button
                        :disabled="form.processing"
                        type="submit"
                        class="px-5 py-2 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 shadow-sm transition-colors"
                    >
                        {{ form.processing ? 'Saving...' : (form.id == null ? 'Save' : 'Update') }}
                    </button>
                </div>
            </form>

            <!-- Search & Sort Toolbar -->
            <search class="mt-5 flex flex-col lg:flex-row items-stretch lg:items-center gap-2.5">
                <div class="flex flex-wrap items-center gap-2">
                    <select
                        name="kuthe"
                        id="kuthe"
                        v-model="search.kuthe"
                        aria-label="Match mode"
                        class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-700 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                    >
                        <option value="Anywhere">Contains</option>
                        <option value="Exact">Exact Match</option>
                    </select>

                    <select
                        name="kay"
                        id="kay"
                        v-model="search.kay"
                        aria-label="Search column"
                        class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-700 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                    >
                        <template v-for="col in crud.table" :key="col.field">
                            <option v-if="col.isSearch" :value="col.display_value !== undefined ? col.display_value : col.field">
                                {{ col.text }}
                            </option>
                        </template>
                    </select>
                </div>

                <div class="flex-1 flex items-center gap-2">
                    <div class="relative flex-1">
                        <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input
                            name="shodha"
                            id="shodha"
                            type="search"
                            v-model="search.shodha"
                            @keyup.enter="getData(1, false)"
                            placeholder="Search records..."
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 pl-9 pr-3 py-2 text-sm text-slate-900 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                        />
                    </div>
                    <button
                        type="button"
                        @click="getData(1, false)"
                        class="px-4 py-2 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition-colors shrink-0"
                    >
                        Search
                    </button>
                    <button
                        v-if="isCardLayout"
                        type="button"
                        @click="toggleOrderDirection"
                        :title="search.order === 'asc' ? 'Sorted Ascending' : 'Sorted Descending'"
                        aria-label="Toggle sort direction"
                        class="p-2 rounded-xl border border-slate-300 bg-slate-50 hover:bg-white text-slate-600 hover:text-indigo-600 transition-colors shrink-0"
                    >
                        <ArrowsUpDownIcon class="w-4 h-4" />
                    </button>
                </div>
            </search>

            <!-- CARD LAYOUT (Default Modern Full-Width Cards) -->
            <div v-if="isCardLayout" class="mt-5">
                <div v-if="myData && myData.length > 0" class="grid grid-cols-1 gap-2.5">
                    <article
                        v-for="row in myData"
                        :key="row.id"
                        class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-xl border border-slate-200 bg-white hover:border-indigo-200 hover:shadow-sm transition-all duration-150"
                    >
                        <div class="flex items-start sm:items-center gap-3.5 min-w-0">
                            <!-- Thumbnail or Icon -->
                            <div v-if="fileCol" class="w-12 h-12 rounded-xl overflow-hidden border border-slate-200 bg-slate-50 shrink-0">
                                <img
                                    :src="colValue(row, fileCol)"
                                    alt=""
                                    class="w-full h-full object-cover"
                                />
                            </div>
                            <div v-else class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center shrink-0">
                                <RectangleStackIcon class="w-5 h-5" />
                            </div>

                            <!-- Card Details -->
                            <div class="min-w-0">
                                <h3 class="text-sm sm:text-base font-semibold text-slate-900">
                                    {{ cardTitle(row) }}
                                </h3>
                                <p v-if="cardSubtitle(row)" class="text-xs text-slate-500 mt-0.5">
                                    {{ cardSubtitle(row) }}
                                </p>
                                <div v-if="cardMetaCols(row).length > 0" class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    <span
                                        v-for="meta in cardMetaCols(row)"
                                        :key="meta.label"
                                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[11px] font-medium border"
                                        :class="meta.badgeClass"
                                    >
                                        <span class="opacity-70">{{ meta.label }}:</span>
                                        <strong class="font-semibold">{{ meta.value }}</strong>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Row Actions -->
                        <div class="flex items-center justify-end gap-1 shrink-0">
                            <Link
                                v-for="btn in buttons"
                                :key="btn.text"
                                :href="setURL(btn.route, row)"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/70 transition-colors mr-1"
                            >
                                {{ btn.text }}
                            </Link>

                            <button
                                type="button"
                                @click="editRow(row)"
                                title="Edit"
                                aria-label="Edit record"
                                class="p-2 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-amber-50 transition-colors"
                            >
                                <PencilSquareIcon class="w-4 h-4" />
                            </button>

                            <button
                                type="button"
                                @click="deleteRow(row)"
                                title="Delete"
                                aria-label="Delete record"
                                class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                            >
                                <TrashIcon class="w-4 h-4" />
                            </button>
                        </div>
                    </article>
                </div>

                <div v-else-if="!isLoading" class="text-center py-12 px-4 rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/50">
                    <RectangleStackIcon class="w-10 h-10 text-slate-300 mx-auto mb-3" />
                    <h3 class="text-sm font-semibold text-slate-700">No records found</h3>
                    <p class="text-xs text-slate-500 mt-1">Try adjusting your search or click "{{ crud.addLabel || 'Add New' }}" to create one.</p>
                </div>
            </div>

            <!-- TABLE LAYOUT (Optional if crud.layout === 'table') -->
            <div v-else class="mt-5 rounded-xl border border-slate-200 overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <template v-for="col in crud.table" :key="col.field">
                                <th v-if="col.display" class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <span>{{ col.text }}</span>
                                        <span class="inline-flex flex-col -space-y-1">
                                            <button
                                                type="button"
                                                @click="changeOrder('asc', col)"
                                                aria-label="Sort ascending"
                                                class="p-0.5 rounded hover:bg-slate-200"
                                                :class="search.order === 'asc' && (search.order_by === col.field || search.order_by === col.display_value) ? 'text-indigo-600' : 'text-slate-400'"
                                            >
                                                <ChevronUpIcon class="w-3 h-3" />
                                            </button>
                                            <button
                                                type="button"
                                                @click="changeOrder('desc', col)"
                                                aria-label="Sort descending"
                                                class="p-0.5 rounded hover:bg-slate-200"
                                                :class="search.order === 'desc' && (search.order_by === col.field || search.order_by === col.display_value) ? 'text-indigo-600' : 'text-slate-400'"
                                            >
                                                <ChevronDownIcon class="w-3 h-3" />
                                            </button>
                                        </span>
                                    </div>
                                </th>
                            </template>
                            <th class="px-4 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-500">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 bg-white">
                        <tr v-for="row in myData" :key="row.id" class="hover:bg-slate-50/80 transition-colors">
                            <template v-for="col in crud.table" :key="col.field">
                                <td v-if="col.display" class="px-4 py-3 text-sm text-slate-700 whitespace-nowrap" :class="col.colWidth">
                                    <template v-if="col.type === 'file'">
                                        <img
                                            :src="colValue(row, col)"
                                            class="h-12 w-12 rounded-lg object-cover border border-slate-200"
                                            alt=""
                                        />
                                    </template>
                                    <template v-else>
                                        {{ colValue(row, col) }}
                                    </template>
                                </td>
                            </template>

                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1">
                                    <Link
                                        v-for="btn in buttons"
                                        :key="btn.text"
                                        :href="setURL(btn.route, row)"
                                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/70 transition-colors mr-1"
                                    >
                                        {{ btn.text }}
                                    </Link>

                                    <button
                                        type="button"
                                        @click="editRow(row)"
                                        title="Edit"
                                        aria-label="Edit row"
                                        class="p-2 rounded-lg text-slate-400 hover:text-amber-600 hover:bg-amber-50 transition-colors"
                                    >
                                        <PencilSquareIcon class="w-4 h-4" />
                                    </button>

                                    <button
                                        type="button"
                                        @click="deleteRow(row)"
                                        title="Delete"
                                        aria-label="Delete row"
                                        class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                    >
                                        <TrashIcon class="w-4 h-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <tr v-if="!isLoading && (!myData || myData.length === 0)">
                            <td :colspan="crud.table.length + 1" class="px-4 py-10 text-center text-sm text-slate-400">
                                No records found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Infinite Scroll Sentinel & Status -->
            <div ref="scrollSentinel" class="mt-4 py-3 flex items-center justify-center">
                <div v-if="isLoading" class="inline-flex items-center gap-2 text-xs font-semibold text-indigo-600">
                    <span class="w-4 h-4 rounded-full border-2 border-indigo-600 border-t-transparent animate-spin"></span>
                    <span>Loading more records...</span>
                </div>
                <span v-else-if="next_page_url" class="text-xs text-slate-400">
                    Scroll down to load more
                </span>
                <span v-else-if="myData.length > 0" class="text-xs text-slate-400">
                    Showing all {{ myData.length }} records
                </span>
            </div>
        </section>
    </div>
</template>
