<template>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-2xl font-bold text-gray-900">{{ title }}</h1>
        <nav aria-label="Você está em">
            <ol class="flex items-center gap-2 text-sm text-gray-500">
                <li><inertia-link :href="route('dashboard')" class="hover:text-indigo-600">Home</inertia-link></li>
                <li aria-hidden="true">/</li>
                <li class="font-medium text-gray-700" aria-current="page">{{ title }}</li>
            </ol>
        </nav>
    </div>
</template>

<script>
export default {
    props: {
        title: { type: String, required: true },
    },
};
</script>
