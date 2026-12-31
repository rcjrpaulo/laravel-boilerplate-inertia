<template>
    <breeze-authenticated-layout>
        <template #header>
            <page-header title="Usuários" />
        </template>

        <card title="Editar usuário">
            <form role="form" @submit.prevent="updateUser">
                <div class="space-y-5 p-6">
                    <div class="flex flex-col items-center gap-4">
                        <img
                            :src="url || user.photo_url || '/images/profile.png'"
                            alt="Foto do usuário"
                            class="size-36 rounded-full object-cover shadow-sm ring-1 ring-gray-200"
                        />
                        <input
                            id="photo"
                            ref="photo"
                            name="photo"
                            type="file"
                            class="field-file max-w-sm"
                            aria-label="Nova foto"
                            @change="handleFileUpload()"
                        />
                    </div>

                    <div>
                        <label for="name" class="field-label">Nome</label>
                        <input id="name" v-model="form.name" name="name" class="field" type="text" required />
                    </div>

                    <div>
                        <label for="email" class="field-label">Email</label>
                        <input id="email" v-model="form.email" name="email" class="field" type="email" required />
                    </div>

                    <div>
                        <label for="password" class="field-label">Senha</label>
                        <input
                            id="password"
                            v-model="form.password"
                            name="password"
                            class="field"
                            type="password"
                            autocomplete="new-password"
                            placeholder="Insira uma nova senha caso queira alterar"
                        />
                    </div>

                    <div>
                        <label for="role_id" class="field-label">Papel</label>
                        <select id="role_id" v-model="form.role_id" name="role_id" class="field" required>
                            <option v-for="role in roles" :key="role.id" :value="role.id">{{ role.label }}</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                    <inertia-link :href="route('users.index')" class="btn btn-secondary">Voltar</inertia-link>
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
        user: { type: Object, required: true },
        roles: { type: Array, required: true },
    },
    data() {
        return {
            form: {
                name: '',
                role_id: '',
                email: '',
                password: '',
            },
            photo: '',
            url: '',
        };
    },
    mounted() {
        this.form.name = this.user.name;
        this.form.role_id = this.user.role_id;
        this.form.email = this.user.email;
    },
    methods: {
        updateUser: function () {
            const formData = new FormData();
            formData.append('photo', this.photo);
            formData.append('name', this.form.name);
            formData.append('email', this.form.email);
            formData.append('role_id', this.form.role_id);
            formData.append('password', this.form.password);
            formData.append('_method', 'PUT');

            this.$inertia.post(route('users.update', this.user.id), formData);
        },
        handleFileUpload: function () {
            this.photo = this.$refs.photo.files[0];
            this.url = URL.createObjectURL(this.photo);
        },
        selectNewPhoto() {
            this.$refs.photo.click();
        },
    },
};
</script>
