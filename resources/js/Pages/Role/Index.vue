<template>
    <breeze-authenticated-layout>
        <template #header>
            <page-header title="Papéis" />
        </template>

        <card title="Filtros">
            <form class="flex flex-wrap items-end gap-3 p-6" @submit.prevent="filterSearch">
                <div class="min-w-60 flex-1">
                    <label for="filter_name" class="field-label">Label</label>
                    <input id="filter_name" name="filter_name" type="text" class="field" v-model="filters.label" />
                </div>
                <button type="submit" class="btn btn-secondary">
                    <icon-search class="size-4" aria-hidden="true" />
                    Filtrar
                </button>
            </form>
        </card>

        <card title="Papéis">
            <template #actions>
                <inertia-link :href="route('roles.create')" class="btn btn-primary">
                    <icon-plus class="size-4" aria-hidden="true" />
                    Adicionar
                </inertia-link>
            </template>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap text-gray-600">
                    <thead class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase">
                        <tr>
                            <th scope="col" class="px-6 py-3">ID</th>
                            <th scope="col" class="px-6 py-3">Nome</th>
                            <th scope="col" class="px-6 py-3">Label</th>
                            <th scope="col" class="px-6 py-3">Data Criação</th>
                            <th scope="col" class="px-6 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="role in roles.data" :key="role.id" class="hover:bg-gray-50">
                            <td class="px-6 py-3">{{ role.id }}</td>
                            <td class="px-6 py-3 font-medium text-gray-900">{{ role.name }}</td>
                            <td class="px-6 py-3">{{ role.label }}</td>
                            <td class="px-6 py-3">{{ role.created_at_label }}</td>
                            <td class="px-6 py-3 text-right">
                                <inertia-link
                                    :href="route('roles.show', role.id)"
                                    class="btn-icon hover:bg-indigo-50 hover:text-indigo-600"
                                    title="Ver"
                                    aria-label="Ver"
                                >
                                    <icon-eye class="size-4" aria-hidden="true" />
                                </inertia-link>
                                <inertia-link
                                    :href="route('roles.edit', role.id)"
                                    class="btn-icon hover:bg-amber-50 hover:text-amber-600"
                                    title="Editar"
                                    aria-label="Editar"
                                >
                                    <icon-pencil class="size-4" aria-hidden="true" />
                                </inertia-link>
                                <button
                                    type="button"
                                    class="btn-icon hover:bg-red-50 hover:text-red-600"
                                    title="Deletar"
                                    aria-label="Deletar"
                                    @click="deleteRole(role.id)"
                                >
                                    <icon-trash class="size-4" aria-hidden="true" />
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <pagination :links="roles.links" />
        </card>
    </breeze-authenticated-layout>
</template>

<script>
import { Eye, Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import Card from '@/Components/Card.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Pagination from '@/Shared/Pagination.vue';
import BreezeAuthenticatedLayout from '@/Layouts/Authenticated.vue';

export default {
    props: {
        roles: Object,
    },
    data() {
        return {
            filters: {
                name: '',
                email: '',
            },
        };
    },
    components: {
        Card,
        PageHeader,
        IconEye: Eye,
        IconPencil: Pencil,
        IconPlus: Plus,
        IconSearch: Search,
        IconTrash: Trash2,
        BreezeAuthenticatedLayout,
        Pagination,
    },
    methods: {
        deleteRole: function (roleId) {
            this.$inertia.delete(route('roles.destroy', roleId));

            // this.$swal({
            //   title: "Você está prestes a deletar um usuário, tem certeza disso?",
            //   showDenyButton: true,
            //   confirmButtonText: `Sim`,
            //   denyButtonText: `Não`,
            // }).then((result) => {
            //   if (result.isConfirmed) {
            //     this.$inertia.post(`/roles/destroy/${roleId}`);
            //   }
            // });
        },
        filterSearch: function () {
            this.$inertia.get(route('roles.index'), this.filters);
        },
    },
};
</script>
