<template>
    <nav class="flex flex-wrap gap-1 border-t border-gray-200 px-6 py-4" aria-label="Paginação">
        <template v-for="(link, key) in links" :key="key">
            <span v-if="link.url === null" class="rounded-md px-3 py-1.5 text-sm text-gray-400">{{
                text(link.label)
            }}</span>
            <inertia-link
                v-else
                :href="link.url"
                class="rounded-md px-3 py-1.5 text-sm font-medium transition"
                :class="link.active ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-gray-100'"
                :aria-current="link.active ? 'page' : null"
                >{{ text(link.label) }}</inertia-link
            >
        </template>
    </nav>
</template>

<script>
export default {
    props: {
        links: { type: Array, required: true },
    },
    methods: {
        // O Laravel manda as setas como entidades HTML (lang/pt_BR/pagination.php). Trocar só elas dispensa v-html.
        text(label) {
            return label.replace('&laquo;', '«').replace('&raquo;', '»');
        },
    },
};
</script>
