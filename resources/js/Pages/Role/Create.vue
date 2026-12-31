<template>
    <breeze-authenticated-layout>
        <template #header>
            <page-header title="Papéis" />
        </template>

        <card title="Criar papel">
            <form role="form" @submit.prevent="createRole">
                <div class="space-y-5 p-6">
                    <div>
                        <label for="name" class="field-label">Nome</label>
                        <input id="name" v-model="form.name" name="name" class="field" type="text" required />
                    </div>

                    <div>
                        <label for="label" class="field-label">Label</label>
                        <input id="label" v-model="form.label" name="label" class="field" type="text" required />
                    </div>
                </div>
                <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                    <inertia-link :href="route('roles.index')" class="btn btn-secondary">Voltar</inertia-link>
                    <button type="submit" class="btn btn-primary">Salvar</button>
                </div>
            </form>
        </card>
    </breeze-authenticated-layout>
</template>

<script>
import Card from '@/Components/Card.vue';
import PageHeader from '@/Components/PageHeader.vue';
import BreezeAuthenticatedLayout from '@/Layouts/Authenticated.vue';

export default {
    components: {
        Card,
        PageHeader,
        BreezeAuthenticatedLayout,
    },
    data() {
        return {
            form: {
                name: '',
                label: '',
            },
        };
    },
    methods: {
        createRole: function () {
            return this.$inertia.post(route('roles.store'), this.form);
        },
    },
};
</script>
