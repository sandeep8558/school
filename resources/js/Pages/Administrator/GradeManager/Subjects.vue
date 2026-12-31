<script>
import Administrator from '@/Layouts/Administrator.vue';
import { Head } from '@inertiajs/vue3';
import CRUD from '@/Components/CRUD.vue';

export default {
    components: { Administrator, Head, CRUD },

    props: {
        errors: Object,
    },

    data() {
        return {
            crud: {
                title: 'Subject Manager',
                subtitle: 'Manage curriculum subjects, acronyms, and subject notes for this branch.',
                addLabel: 'Add Subject',
                layout: 'cards',
                card: {
                    title: 'name',
                    subtitle: 'note',
                },
                model: 'Subject',
                files: '',
                rows: 20,
                orderBy: 'id',
                order: 'desc',
                with: '',
                where: null,
                table: [
                    { field: 'id', text: 'No.', type: 'text', value: '', validation: '', display: true, isForm: false, isSearch: true },
                    { field: 'branch_id', text: 'Branch', type: 'select', value: '', values: [], validation: 'required', display: false, isForm: true, isSearch: false, fieldWidth: 'w-full md:w-1/3' },
                    { field: 'name', text: 'Subject Name', type: 'text', value: null, validation: 'required', display: true, isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/3' },
                    { field: 'acronym', text: 'Acronym', type: 'text', value: null, validation: 'required', display: true, isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/3', badgeClass: 'bg-indigo-50 text-indigo-700 border-indigo-200/70' },
                    { field: 'note', text: 'Note', type: 'text', value: null, validation: 'required', display: true, isForm: true, isSearch: true, fieldWidth: 'w-full' },
                ],
            },
        };
    },

    created() {
        const gbranch = this.$page.props.gbranch;
        if (gbranch) {
            this.crud.table[1].value = gbranch.id;
            this.crud.table[1].values = [{ id: gbranch.id, text: gbranch.name }];
            this.crud.where = 'branch_id,=,' + gbranch.id;
        }
    },
};
</script>

<template>
    <Head title="Subjects" />
    <Administrator>
        <CRUD :crud="crud" />
    </Administrator>
</template>
