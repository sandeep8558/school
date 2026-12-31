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
                title: 'Book Subtopics',
                subtitle: 'Break down textbook topics into granular subtopics for lesson planning and syllabus tracking.',
                addLabel: 'Add Book Subtopic',
                layout: 'cards',
                card: {
                    title: 'subtopic',
                },
                model: 'SubjectBookSubtopic',
                files: '',
                rows: 20,
                orderBy: 'id',
                order: 'desc',
                with: 'grade,subject,subject_group,subject_book,subject_book_topic',
                whereHas: null,
                table: [
                    { field: 'id', text: 'No.', type: 'text', value: '', validation: '', display: true, isForm: false, isSearch: true },
                    { field: 'section_id', text: 'Section', type: 'select', value: null, values: this.sections, validation: 'required', display: false, isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/2' },
                    { field: 'grade_id', text: 'Grade', type: 'select', value: null, values: [], validation: 'required', display: true, display_value: 'grade,name', isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/2', badgeClass: 'bg-violet-50 text-violet-700 border-violet-200/70' },
                    { field: 'subject_group_id', text: 'Subject Group', type: 'select', value: null, values: [], validation: 'required', display: true, display_value: 'subject_group,name', isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/2', badgeClass: 'bg-sky-50 text-sky-700 border-sky-200/70' },
                    { field: 'subject_in_group_id', text: 'Subject', type: 'select', value: null, values: [], validation: 'required', display: true, display_value: 'subject,name', isForm: true, isSearch: false, fieldWidth: 'w-full md:w-1/2', badgeClass: 'bg-indigo-50 text-indigo-700 border-indigo-200/70' },
                    { field: 'subject_book_id', text: 'Book', type: 'select', value: null, values: [], validation: 'required', display: true, display_value: 'subject_book,book_title', isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/2', badgeClass: 'bg-emerald-50 text-emerald-700 border-emerald-200/70' },
                    { field: 'subject_book_topic_id', text: 'Topic', type: 'select', value: null, values: [], validation: 'required', display: true, display_value: 'subject_book_topic,topic', isForm: true, isSearch: false, fieldWidth: 'w-full md:w-1/2', badgeClass: 'bg-teal-50 text-teal-700 border-teal-200/70' },
                    { field: 'subtopic_index', text: 'Index No.', type: 'text', value: '', validation: 'required', display: true, isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/3', badgeClass: 'bg-amber-50 text-amber-700 border-amber-200/70' },
                    { field: 'subtopic', text: 'Subtopic Name', type: 'text', value: '', validation: 'required', display: true, isForm: true, isSearch: true, fieldWidth: 'w-full md:w-2/3' },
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

        async loadSubjectsInGroup(groupId) {
            if (!groupId) {
                this.crud.table[4].values = [];
                return;
            }
            const res = await fetch('/grade_manager/fetch/subject_in_group/' + groupId);
            this.crud.table[4].values = await res.json();
        },

        async loadSubjectBooks(subjectInGroupId) {
            if (!subjectInGroupId) {
                this.crud.table[5].values = [];
                return;
            }
            const res = await fetch('/grade_manager/fetch/subject_book/' + subjectInGroupId);
            this.crud.table[5].values = await res.json();
        },

        async loadBookTopics(bookId) {
            if (!bookId) {
                this.crud.table[6].values = [];
                return;
            }
            const res = await fetch('/grade_manager/fetch/subject_book_topic/' + bookId);
            this.crud.table[6].values = await res.json();
        },

        async change(e) {
            if (e.key === 'section_id') {
                await this.loadGrades(e.val);
                this.crud.table[2].value = null;
                this.crud.table[3].values = [];
                this.crud.table[3].value = null;
                this.crud.table[4].values = [];
                this.crud.table[4].value = null;
                this.crud.table[5].values = [];
                this.crud.table[5].value = null;
                this.crud.table[6].values = [];
                this.crud.table[6].value = null;
            }
            if (e.key === 'grade_id') {
                await this.loadSubjectGroups(e.val);
                this.crud.table[3].value = null;
                this.crud.table[4].values = [];
                this.crud.table[4].value = null;
                this.crud.table[5].values = [];
                this.crud.table[5].value = null;
                this.crud.table[6].values = [];
                this.crud.table[6].value = null;
            }
            if (e.key === 'subject_group_id') {
                await this.loadSubjectsInGroup(e.val);
                this.crud.table[4].value = null;
                this.crud.table[5].values = [];
                this.crud.table[5].value = null;
                this.crud.table[6].values = [];
                this.crud.table[6].value = null;
            }
            if (e.key === 'subject_in_group_id') {
                await this.loadSubjectBooks(e.val);
                this.crud.table[5].value = null;
                this.crud.table[6].values = [];
                this.crud.table[6].value = null;
            }
            if (e.key === 'subject_book_id') {
                await this.loadBookTopics(e.val);
                this.crud.table[6].value = null;
            }
        },

        async handleEdit(row) {
            const sectionId = row.section?.id || row.section_id || row.grade?.section_id;
            const gradeId = row.grade?.id || row.grade_id;
            const groupId = row.subject_group?.id || row.subject_group_id;
            const subjectInGroupId = row.subject_in_group_id;
            const bookId = row.subject_book?.id || row.subject_book_id;
            await Promise.all([
                sectionId ? this.loadGrades(sectionId) : Promise.resolve(),
                gradeId ? this.loadSubjectGroups(gradeId) : Promise.resolve(),
                groupId ? this.loadSubjectsInGroup(groupId) : Promise.resolve(),
                subjectInGroupId ? this.loadSubjectBooks(subjectInGroupId) : Promise.resolve(),
                bookId ? this.loadBookTopics(bookId) : Promise.resolve(),
            ]);
        },
    },

    created() {
        this.crud.whereHas = this.$page.props.gbranch ? 'section,branch_id,' + this.$page.props.gbranch.id : null;
    },
};
</script>

<template>
    <Head title="Book Subtopics" />
    <Administrator>
        <CRUD :crud="crud" @onChange="change" @onEdit="handleEdit" />
    </Administrator>
</template>
