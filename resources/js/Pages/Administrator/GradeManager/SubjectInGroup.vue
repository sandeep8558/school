<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head } from '@inertiajs/vue3';
import CRUD from '@/Components/CRUD.vue';

export default {
    components: { Administrator, Head, CRUD },

    props: {
        errors: Object,
        sections: [Array, Object],
        subjects: [Array, Object],
    },

    data() {
        const lectureOptions = Array.from({ length: 10 }, (_, i) => ({ id: String(i), text: String(i) }));
        return {
            crud: {
                title: 'Subjects in Group',
                subtitle: 'Assign subjects to subject groups and configure weekly lecture counts and daily timetable limits.',
                addLabel: 'Add Subject to Group',
                layout: 'cards',
                card: {
                    title: 'subject,name',
                },
                model: 'SubjectInGroup',
                files: '',
                rows: 20,
                orderBy: 'id',
                order: 'desc',
                with: 'section,grade,subject_group,subject',
                whereHas: '',
                table: [
                    { field: 'id', text: 'No.', type: 'text', value: '', validation: '', display: true, isForm: false, isSearch: true },
                    { field: 'section_id', text: 'Section', type: 'select', value: null, values: this.sections, validation: 'required', display: true, display_value: 'section,name', isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/2', badgeClass: 'bg-indigo-50 text-indigo-700 border-indigo-200/70' },
                    { field: 'grade_id', text: 'Grade', type: 'select', value: null, values: [], validation: 'required', display: true, display_value: 'grade,name', isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/2', badgeClass: 'bg-violet-50 text-violet-700 border-violet-200/70' },
                    { field: 'subject_group_id', text: 'Subject Group', type: 'select', value: null, values: [], validation: 'required', display: true, display_value: 'subject_group,name', isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/2', badgeClass: 'bg-sky-50 text-sky-700 border-sky-200/70' },
                    { field: 'subject_id', text: 'Subject', type: 'select', value: null, values: this.subjects, validation: 'required', display: true, display_value: 'subject,name', isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/2' },
                    { field: 'lectures_per_week', text: 'Lectures / Week', type: 'text', value: '', validation: '', display: true, isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/3', badgeClass: 'bg-emerald-50 text-emerald-700 border-emerald-200/70' },
                    {
                        field: 'is_consecutive',
                        text: 'Consecutive',
                        type: 'select',
                        value: null,
                        values: [
                            { id: 'Yes', text: 'Yes' },
                            { id: 'No', text: 'No' },
                            { id: 'Any', text: 'Any' },
                        ],
                        validation: 'required',
                        display: true,
                        isForm: true,
                        isSearch: true,
                        fieldWidth: 'w-full md:w-1/3',
                        badgeClass: 'bg-amber-50 text-amber-700 border-amber-200/70',
                    },
                    {
                        field: 'is_graded',
                        text: 'Graded',
                        type: 'select',
                        value: null,
                        values: [
                            { id: 'Yes', text: 'Yes' },
                            { id: 'No', text: 'No' },
                        ],
                        validation: 'required',
                        display: true,
                        isForm: true,
                        isSearch: true,
                        fieldWidth: 'w-full md:w-1/3',
                        badgeClass: 'bg-slate-100 text-slate-700 border-slate-200/70',
                    },
                    { field: 'min_lect_per_day', text: 'Min Lectures / Day', type: 'select', value: null, values: lectureOptions, validation: 'required', display: false, isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/2' },
                    { field: 'max_lect_per_day', text: 'Max Lectures / Day', type: 'select', value: null, values: lectureOptions, validation: 'required', display: false, isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/2' },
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

        async loadSubjectGroups(gradeId) {
            if (!gradeId) {
                this.crud.table[3].values = [];
                return;
            }
            const res = await fetch('/grade_manager/fetch/subject_group/' + gradeId);
            this.crud.table[3].values = await res.json();
        },

        async change(e) {
            if (e.key === 'section_id') {
                await this.loadGrades(e.val);
                this.crud.table[2].value = null;
                this.crud.table[3].values = [];
                this.crud.table[3].value = null;
            }
            if (e.key === 'grade_id') {
                await this.loadSubjectGroups(e.val);
                this.crud.table[3].value = null;
            }
        },

        async handleEdit(row) {
            const sectionId = row.section?.id || row.section_id;
            const gradeId = row.grade?.id || row.grade_id;
            await Promise.all([
                sectionId ? this.loadGrades(sectionId) : Promise.resolve(),
                gradeId ? this.loadSubjectGroups(gradeId) : Promise.resolve(),
            ]);
        },
    },

    created() {
        this.crud.whereHas = this.$page.props.gbranch ? 'section,branch_id,' + this.$page.props.gbranch.id : null;
    },
};
</script>

<template>
    <Head title="Subjects in Group" />
    <Administrator>
        <CRUD :crud="crud" @onChange="change" @onEdit="handleEdit" />
    </Administrator>
</template>
