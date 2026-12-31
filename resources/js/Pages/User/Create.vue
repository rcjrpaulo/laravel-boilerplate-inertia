<template>
    <breeze-authenticated-layout>
        <template #header>
            <page-header title="Usuários" />
        </template>

        <card title="Criar usuário">
            <form role="form" @submit.prevent="createUser">
                <div class="space-y-5 p-6">
                    <div>
                        <label for="name" class="field-label">Nome</label>
                        <input id="name" name="name" class="field" type="text" v-model="form.name" required />
                    </div>

                    <div>
                        <label for="email" class="field-label">Email</label>
                        <input id="email" name="email" class="field" type="email" v-model="form.email" required />
                    </div>

                    <div>
                        <label for="password" class="field-label">Senha</label>
                        <input
                            id="password"
                            name="password"
                            class="field"
                            type="password"
                            autocomplete="new-password"
                            v-model="form.password"
                            required
                        />
                    </div>

                    <div>
                        <label for="role_id" class="field-label">Papel</label>
                        <select id="role_id" name="role_id" class="field" v-model="form.role_id" required>
                            <option v-for="role in roles" :key="role.id" :value="role.id">{{ role.label }}</option>
                        </select>
                    </div>

                    <div>
                        <label for="photo" class="field-label">Foto</label>
                        <input id="photo" ref="photo" type="file" class="field-file" @change="handleFileUpload()" />
                        <div v-if="form.url" class="mt-4">
                            <p class="field-label">Foto selecionada</p>
                            <img :src="form.url" alt="" class="w-20 rounded-lg" />
                        </div>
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
    props: {
        roles: Array,
    },
    data() {
        return {
            form: {
                name: '',
                role_id: '',
                email: '',
                password: '',
                url: '',
            },
            photo: '',
        };
    },
    components: {
        Card,
        PageHeader,
        BreezeAuthenticatedLayout,
    },
    methods: {
        createUser: function () {
            if (!this.photo) {
                return this.$inertia.post(route('users.store'), this.form);
            }

            let formData = new FormData();
            formData.append('photo', this.photo);
            formData.append('name', this.form.name);
            formData.append('email', this.form.email);
            formData.append('role_id', this.form.role_id);
            formData.append('password', this.form.password);

            this.$inertia.post(route('users.store'), formData);
        },
        handleFileUpload: function () {
            this.photo = this.$refs.photo.files[0];
            this.form.url = URL.createObjectURL(this.photo);
        },
    },
};
</script>
