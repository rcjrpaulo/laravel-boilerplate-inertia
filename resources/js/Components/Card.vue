<template>
    <section class="mb-6 overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
        <header class="flex items-center justify-between gap-4 border-b border-gray-200 px-6 py-4">
            <h2 class="text-base font-semibold text-gray-900">{{ title }}</h2>
            <slot name="actions" />
        </header>
        <slot />
    </section>
</template>

<script>
export default {
    props: {
        title: { type: String, required: true },
    },
};
</script>
