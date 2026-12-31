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
                title: 'Section Manager',
                subtitle: 'Organize school grades into sections such as Pre-Primary, Primary, and Secondary.',
                addLabel: 'Add Section',
                layout: 'cards',
                card: {
                    title: 'name',
                },
                model: 'Section',
                files: '',
                rows: 20,
                orderBy: 'id',
                order: 'asc',
                with: '',
                where: null,
                table: [
                    { field: 'id', text: 'No.', type: 'text', value: '', validation: '', display: true, isForm: false, isSearch: true },
                    { field: 'branch_id', text: 'Branch', type: 'select', value: '', values: [], validation: 'required', display: false, isForm: true, isSearch: false, fieldWidth: 'w-full md:w-1/2' },
                    { field: 'name', text: 'Section Name', type: 'text', value: null, validation: 'required', display: true, isForm: true, isSearch: true, fieldWidth: 'w-full md:w-1/2' },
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
    <Head title="Sections" />
    <Administrator>
        <CRUD :crud="crud" />
    </Administrator>
</template>
