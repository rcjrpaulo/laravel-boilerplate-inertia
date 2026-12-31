<template>
    <breeze-authenticated-layout>
        <template #header>
            <page-header title="Papéis" />
        </template>

        <card title="Editar papel">
            <form role="form" @submit.prevent="updateRole">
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

        <card title="Permissões">
            <form role="form" @submit.prevent="updatePermissions">
                <div class="grid gap-6 p-6 sm:grid-cols-2 lg:grid-cols-3">
                    <fieldset
                        v-for="(items, group) in groupPermissions"
                        :key="group"
                        class="rounded-lg p-4 ring-1 ring-gray-200"
                    >
                        <legend class="px-1 text-sm font-semibold text-gray-900">{{ group }}</legend>
                        <label
                            v-for="permission in items"
                            :key="permission.id"
                            class="flex cursor-pointer items-center gap-2 py-1 text-sm text-gray-700"
                        >
                            <input
                                v-model="permissions"
                                type="checkbox"
                                :name="permission.label"
                                :value="permission.id"
                                class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                            />
                            {{ permission.label }}
                        </label>
                    </fieldset>
                </div>
                <div class="flex justify-end border-t border-gray-200 bg-gray-50 px-6 py-4">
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
    props: {
        groupPermissions: { type: Object, required: true },
        role: { type: Object, required: true },
    },
    data() {
        return {
            form: {
                name: '',
                password: '',
                _method: 'PUT',
            },
            permissions: [],
        };
    },
    mounted() {
        this.form.name = this.role.name;
        this.form.label = this.role.label;
        this.permissions = this.role.array_permissions;
    },
    methods: {
        updateRole: function () {
            this.$inertia.post(route('roles.update', this.role.id), this.form);
        },
        updatePermissions: function () {
            const data = {
                permissions: this.permissions,
            };

            this.$inertia.post(route('roles.update.permissions', this.role.id), data);
        },
    },
};
</script>
