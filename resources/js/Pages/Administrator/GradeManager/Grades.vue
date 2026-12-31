<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head } from '@inertiajs/vue3';
import CRUD from '@/Components/CRUD.vue';

export default {
    components: { Administrator, Head, CRUD },

    props: {
        errors: Object,
        sections: Array,
    },

    data() {
        return {
            crud: {
                title: 'Grade Manager',
                subtitle: 'Configure grades, ordering index, and daily lecture counts per section.',
                addLabel: 'Add Grade',
                layout: 'cards',
                card: {
                    title: 'name',
                },
                model: 'Grade',
                files: '',
                rows: 20,
                orderBy: 'grade_index',
                order: 'asc',
                with: 'section',
                whereHas: null,
                table: [
                    { field: 'id', text: 'No.', type: 'text', value: '', validation: '', display: true, isForm: false, isSearch: true },
                    { field: 'section_id', text: 'Section', type: 'select', value: null, values: this.sections, validation: 'required', display: true, display_value: 'section,name', isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/2', badgeClass: 'bg-indigo-50 text-indigo-700 border-indigo-200/70' },
                    { field: 'name', text: 'Grade Name', type: 'text', value: null, validation: 'required', display: true, isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/2' },
                    { field: 'grade_index', text: 'Grade Index', type: 'text', value: null, validation: 'required', display: true, isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/2', badgeClass: 'bg-slate-100 text-slate-700 border-slate-200' },
                    { field: 'lectures_per_day', text: 'Lectures / Day', type: 'text', value: null, validation: 'required', display: true, isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/2', badgeClass: 'bg-violet-50 text-violet-700 border-violet-200/70' },
                ],
            },
        };
    },

    created() {
        this.crud.whereHas = this.$page.props.gbranch ? 'section,branch_id,' + this.$page.props.gbranch.id : null;
    },
};
</script>

<template>
    <Head title="Grades" />
    <Administrator>
        <CRUD :crud="crud" />
    </Administrator>
</template>
