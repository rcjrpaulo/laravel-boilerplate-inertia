<template>
    <div
        role="alert"
        class="mb-4 flex items-center gap-3 rounded-lg px-4 py-3 text-sm font-medium ring-1 ring-inset"
        :class="style.classes"
        :data-type="type"
    >
        <component :is="style.icon" class="size-5 shrink-0" aria-hidden="true" />
        <span><slot /></span>
    </div>
</template>

<script>
import { CircleAlert, CircleCheck, TriangleAlert } from '@lucide/vue';

const styles = {
    success: { classes: 'bg-green-50 text-green-800 ring-green-200', icon: CircleCheck },
    warning: { classes: 'bg-amber-50 text-amber-800 ring-amber-200', icon: TriangleAlert },
    error: { classes: 'bg-red-50 text-red-800 ring-red-200', icon: CircleAlert },
};

export default {
    props: {
        type: {
            type: String,
            required: true,
            validator: type => type in styles,
        },
    },

    computed: {
        style() {
            return styles[this.type];
        },
    },
};
</script>
