<template>
    <div>
        <div class="tw-mb-2 tw-flex tw-items-center tw-gap-2 tw-flex-wrap">
            
            <CreatedFilter />

            <DroppedFilter />

            <TreatedFilter />

            <ConfirmationFilter />
            
            <DeliveryFilter />

            <AgentFilter />
            

            <div
                class="tw-p-1.5 ltr:tw-pr-3 rtl:tw-pl-3 tw-bg-white tw-rounded tw-border tw-border-solid tw-border-b-2 tw-border-gray-300 tw-shadow-smx tw-h-[32px] tw-flex tw-items-center">
                <div class="tw-flex tw-items-center tw-gap-2">
                    <icon icon="solar:box-linear" class="tw-text-lg tw-text-gray-400" />
                    <p class="tw-text-xs tw-text-gray-700">{{ $t('fields.products') }}</p>
                </div>
            </div>

            

        </div>
    </div>
</template>

<script setup>
import { provide, defineEmits } from 'vue';
import CreatedFilter from './filters/CreatedFilter.vue';
import DroppedFilter from './filters/DroppedFilter.vue';
import TreatedFilter from './filters/TreatedFilter.vue';
import ConfirmationFilter from './filters/ConfirmationFilter.vue';
import DeliveryFilter from './filters/DeliveryFilter.vue';
import AgentFilter from './filters/AgentFilter.vue';

const emit = defineEmits(['filter'])

provide('filter', () => emit('filter'))

</script>

<style></style>