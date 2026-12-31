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
                        <input id="name" name="name" class="field" type="text" v-model="form.name" required>
                    </div>

                    <div>
                        <label for="label" class="field-label">Label</label>
                        <input id="label" name="label" class="field" type="text" v-model="form.label" required>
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
import Card from '@/Components/Card.vue'
import PageHeader from '@/Components/PageHeader.vue'
import BreezeAuthenticatedLayout from '@/Layouts/Authenticated.vue'

    export default {
        props: {
            roles: Array,
        },
        data() {
            return {
                form: {
                    name: '',
                    label:''
                },
                photo: '',
            }
        },
        components: {
          Card,
          PageHeader,
          BreezeAuthenticatedLayout,
        },
        methods: {
            createRole: function() {
              return this.$inertia.post(route('roles.store'), this.form)
            }
        }
    }
</script>
