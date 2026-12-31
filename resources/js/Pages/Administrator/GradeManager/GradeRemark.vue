<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head } from '@inertiajs/vue3';
import CRUD from '@/Components/CRUD.vue';

export default {
    components: { Administrator, Head, CRUD },

    props: {
        errors: Object,
        sections: [Array, Object],
    },

    data() {
        return {
            crud: {
                title: 'Grade Remarks',
                subtitle: 'Configure reusable remark codes and descriptions for grade-level report cards.',
                addLabel: 'Add Grade Remark',
                layout: 'cards',
                card: {
                    title: 'remark',
                },
                model: 'GradeRemark',
                files: '',
                rows: 20,
                orderBy: 'id',
                order: 'desc',
                with: 'grade,section',
                whereHas: null,
                table: [
                    { field: 'id', text: 'No.', type: 'text', value: '', validation: '', display: true, isForm: false, isSearch: true },
                    { field: 'section_id', text: 'Section', type: 'select', value: null, values: this.sections, validation: 'required', display: true, display_value: 'section,name', isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/2', badgeClass: 'bg-indigo-50 text-indigo-700 border-indigo-200/70' },
                    { field: 'grade_id', text: 'Grade', type: 'select', value: null, values: [], validation: 'required', display: true, display_value: 'grade,name', isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/2', badgeClass: 'bg-violet-50 text-violet-700 border-violet-200/70' },
                    { field: 'code', text: 'Remark Code', type: 'text', value: '', validation: 'required', display: true, isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/3', badgeClass: 'bg-amber-50 text-amber-700 border-amber-200/70' },
                    { field: 'remark', text: 'Remark', type: 'text', value: '', validation: 'required', display: true, isForm: true, isSearch: true, fieldWidth: 'w-full md:w-2/3' },
                ],
            },
        };
    },

    methods: {
        async loadGrades(sectionId) {
            if (!sectionId) {
                this.crud.table[2].values = [];
                return;
            }
            const res = await fetch('/grade_manager/fetch/grade/' + sectionId);
            this.crud.table[2].values = await res.json();
        },

        async change(e) {
            if (e.key === 'section_id') {
                await this.loadGrades(e.val);
                this.crud.table[2].value = null;
            }
        },

        async handleEdit(row) {
            const sectionId = row.section?.id || row.section_id;
            if (sectionId) {
                await this.loadGrades(sectionId);
            }
        },
    },

    created() {
        this.crud.whereHas = this.$page.props.gbranch ? 'section,branch_id,' + this.$page.props.gbranch.id : null;
    },
};
</script>

<template>
    <Head title="Grade Remarks" />
    <Administrator>
        <CRUD :crud="crud" @onChange="change" @onEdit="handleEdit" />
    </Administrator>
</template>
