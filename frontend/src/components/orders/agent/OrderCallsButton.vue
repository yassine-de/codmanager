<template>
    <div class="tw-flex tw-items-center tw-gap-2 tw-px-2">
        <p class="tw-truncate tw-max-w-[70px] tw-font-bold tw-flex tw-items-center tw-gap-1">
            {{ props.order.calls }}
        </p>
        <a-action-button icon="heroicons-outline:plus-sm" intent="dark"></a-action-button>
    </div>
</template>

<script setup>
import { defineProps } from 'vue';

const props = defineProps({
    order: {
        type: Object,
        required: true
    }
});

</script>

<style></style>