<template>
    <breeze-authenticated-layout>
        <template #header>
            <page-header title="Usuários" />
        </template>

        <card title="Ver usuário">
            <form role="form">
                <div class="space-y-5 p-6">
                    <img
                        :src="user.photo_url || '/images/profile.png'"
                        alt="Foto do usuário"
                        class="mx-auto size-36 rounded-full object-cover shadow-sm ring-1 ring-gray-200"
                    />

                    <div>
                        <label for="name" class="field-label">Nome</label>
                        <input id="name" name="name" class="field" type="text" :value="user.name" disabled />
                    </div>

                    <div>
                        <label for="email" class="field-label">Email</label>
                        <input id="email" name="email" class="field" type="text" :value="user.email" disabled />
                    </div>

                    <div>
                        <label for="role_id" class="field-label">Papel</label>
                        <input
                            id="role_id"
                            name="role_id"
                            class="field"
                            type="text"
                            :value="user.role?.label"
                            disabled
                        />
                    </div>
                </div>
                <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                    <inertia-link :href="route('users.index')" class="btn btn-secondary">Voltar</inertia-link>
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
        user: { type: Object, required: true },
    },
    data() {
        return {
            form: {
                name: '',
                role_id: '',
                email: '',
                password: '',
            },
        };
    },
};
</script>
