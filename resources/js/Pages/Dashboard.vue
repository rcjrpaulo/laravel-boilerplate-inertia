<template>
    <breeze-authenticated-layout>
        <template #header>
            <page-header title="Dashboard" />
        </template>

        <card title="Dashboard">
            <p class="p-6 text-sm text-gray-600">dashboard</p>
        </card>
    </breeze-authenticated-layout>
</template>

<script>
import Card from '@/Components/Card.vue';
import PageHeader from '@/Components/PageHeader.vue';
import BreezeAuthenticatedLayout from '@/Layouts/Authenticated.vue';

export default {
    components: {
        BreezeAuthenticatedLayout,
        Card,
        PageHeader,
    },
};
</script>
