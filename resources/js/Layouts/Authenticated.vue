<template>
    <div class="min-h-screen bg-gray-100 text-gray-800">
        <div
            v-if="menuOpen"
            id="menu-overlay"
            class="fixed inset-0 z-30 bg-gray-900/50 lg:hidden"
            @click="menuOpen = false"
        ></div>

        <aside
            id="menu"
            class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-gray-900 text-gray-300 transition-[translate,visibility] duration-200"
            :class="[
                menuOpen ? 'visible translate-x-0' : 'invisible -translate-x-full',
                collapsed ? '' : 'lg:visible lg:translate-x-0',
            ]"
        >
            <inertia-link
                :href="route('dashboard')"
                class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5 text-lg font-bold text-white"
            >
                <breeze-application-logo class="size-8 fill-current text-indigo-400" />
                Painel
            </inertia-link>

            <button
                type="button"
                id="open-photo-modal"
                class="flex cursor-pointer items-center gap-3 border-b border-white/10 px-5 py-4 text-left text-sm font-semibold text-white transition hover:bg-white/5"
                title="Atualizar foto de perfil"
                @click="photoModalOpen = true"
            >
                <img :src="photoUrl" alt="" class="size-9 rounded-full object-cover ring-2 ring-white/20" />
                <span class="min-w-0 truncate">{{ $page.props.auth.user.name }}</span>
            </button>

            <nav class="flex-1 space-y-1 overflow-y-auto p-3" aria-label="Menu principal">
                <inertia-link
                    v-for="item in items"
                    :key="item.route"
                    :href="route(item.route)"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition"
                    :class="
                        route().current(item.active) ? 'bg-indigo-600 text-white' : 'hover:bg-white/10 hover:text-white'
                    "
                >
                    <component :is="item.icon" class="size-5 shrink-0" aria-hidden="true" />
                    {{ item.label }}
                </inertia-link>
            </nav>
        </aside>

        <div class="flex min-h-screen flex-col transition-[padding] duration-200" :class="{ 'lg:pl-64': !collapsed }">
            <header
                class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-gray-200 bg-white px-4 sm:px-6"
            >
                <button
                    type="button"
                    id="toggle-menu"
                    class="btn-icon hover:bg-gray-100"
                    aria-label="Abrir ou fechar o menu"
                    aria-controls="menu"
                    @click="toggleMenu"
                >
                    <icon-menu class="size-5" aria-hidden="true" />
                </button>

                <inertia-link :href="route('logout')" method="post" as="button" class="btn btn-secondary">
                    <icon-log-out class="size-4" aria-hidden="true" />
                    Sair
                </inertia-link>
            </header>

            <main class="mx-auto w-full max-w-7xl flex-1 p-4 sm:p-6">
                <slot name="header" />

                <alert v-for="(error, field) in $page.props.errors" :key="field" type="error">{{ error }}</alert>
                <alert v-if="$page.props.flash.success" type="success">{{ $page.props.flash.success }}</alert>
                <alert v-if="$page.props.flash.warning" type="warning">{{ $page.props.flash.warning }}</alert>
                <alert v-if="$page.props.flash.error" type="error">{{ $page.props.flash.error }}</alert>

                <slot />
            </main>

            <footer class="border-t border-gray-200 bg-white px-6 py-4 text-center text-sm text-gray-500">
                Feito com muito <icon-heart class="inline size-4 fill-red-500 text-red-500" aria-label="amor" /> pela
                <a href="http://www.agily.com.br" target="_blank" rel="noopener" class="text-indigo-600 hover:underline"
                    >Agily Tecnologia</a
                >
            </footer>
        </div>

        <!-- Atualizar a foto de perfil (formulário comum, fora do Inertia) -->
        <div
            v-if="photoModalOpen"
            id="photo-modal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="photo-modal-title"
            @click.self="photoModalOpen = false"
        >
            <div class="w-full max-w-md rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <h2 id="photo-modal-title" class="text-base font-semibold text-gray-900">
                        Atualizar Foto de Perfil
                    </h2>
                    <button
                        type="button"
                        class="btn-icon hover:bg-gray-100"
                        aria-label="Fechar"
                        @click="photoModalOpen = false"
                    >
                        <icon-x class="size-5" aria-hidden="true" />
                    </button>
                </div>

                <form
                    :action="route('users.update', $page.props.auth.user.id)"
                    method="POST"
                    enctype="multipart/form-data"
                >
                    <input type="hidden" name="_token" :value="$page.props.csrf_token" />
                    <input type="hidden" name="_method" value="PUT" />

                    <div class="space-y-4 p-6">
                        <div class="flex items-center gap-4">
                            <img
                                :src="photoUrl"
                                alt="Foto atual"
                                class="size-16 rounded-full object-cover ring-1 ring-gray-200"
                            />
                            <span class="text-sm text-gray-500">Foto atual</span>
                        </div>
                        <input type="file" name="photo" class="field-file" aria-label="Nova foto" required />
                    </div>

                    <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                        <button type="button" class="btn btn-secondary" @click="photoModalOpen = false">Fechar</button>
                        <button type="submit" class="btn btn-primary">Atualizar foto</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script>
import { ref } from 'vue';
import { Heart, LayoutDashboard, LogOut, Menu, ShieldCheck, Users, X } from '@lucide/vue';
import Alert from '@/Components/Alert.vue';
import BreezeApplicationLogo from '@/Components/ApplicationLogo.vue';

// Largura em que o menu passa a ficar fixo ao lado do conteúdo (breakpoint lg do Tailwind).
const DESKTOP_WIDTH = 1024;

// Fora do componente: o layout é remontado a cada página e a escolha precisa continuar valendo.
const collapsed = ref(false);

export default {
    components: {
        Alert,
        BreezeApplicationLogo,
        IconHeart: Heart,
        IconLogOut: LogOut,
        IconMenu: Menu,
        IconX: X,
    },

    setup() {
        return {
            collapsed,
            items: [
                { label: 'Dashboard', route: 'dashboard', active: 'dashboard', icon: LayoutDashboard },
                { label: 'Usuários', route: 'users.index', active: 'users.*', icon: Users },
                { label: 'Papéis', route: 'roles.index', active: 'roles.*', icon: ShieldCheck },
            ],
        };
    },

    data() {
        return {
            menuOpen: false,
            photoModalOpen: false,
        };
    },

    computed: {
        photoUrl() {
            return this.$page.props.auth.user.photo_url || '/images/profile.png';
        },
    },

    mounted() {
        document.addEventListener('keydown', this.closeOnEscape);
    },

    unmounted() {
        document.removeEventListener('keydown', this.closeOnEscape);
    },

    methods: {
        toggleMenu() {
            if (window.innerWidth >= DESKTOP_WIDTH) {
                this.collapsed = !this.collapsed;
            } else {
                this.menuOpen = !this.menuOpen;
            }
        },

        closeOnEscape(event) {
            if (event.key === 'Escape') {
                this.menuOpen = false;
                this.photoModalOpen = false;
            }
        },
    },
};
</script>
