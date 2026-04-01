<template>
    <div class="tw-relative tw-z-10" ref="container">
        <button @click="visible = !visible"
            :class="[visible && '!tw-border-b']"
            class="tw-p-1.5 ltr:tw-pr-3 rtl:tw-pl-3 tw-cursor-pointer hover:tw-bg-gray-50 tw-duration-200 tw-border-b-2 tw-bg-white tw-rounded tw-border tw-border-solid tw-border-gray-300 tw-shadow-smx tw-h-[32px] tw-flex tw-items-center">


            <div class="tw-flex tw-items-center tw-gap-2">
                <icon icon="solar:phone-linear" class="tw-text-lgx tw-text-gray-400" />
                <p class="tw-text-xs tw-text-gray-700">{{ $t('fields.agent_status') }}</p>
            </div>
        </button>


        <transition class="tw-duration-200" enter-from-class="tw-translate-y-[10px]  tw-opacity-0"
            leave-to-class="tw-translate-y-[10px]  tw-opacity-0">
            <div v-if="visible" class="tw-duration-100">
                <div
                    class="tw-absolute tw-z-10 tw-top-[calc(100%+5px)] ltr:tw-left-0 rtl:tw-right-0 tw-flex tw-flex-col tw-w-[400px] tw-h-[100px]x tw-bg-white tw-rounded tw-border tw-border-solid tw-border-gray-300 tw-shadow-md">
                    <div class="tw-flex-1">
                        <div class="tw-flex tw-gap-2 tw-flex-wrap tw-p-2">
                            <div v-for="confirmation in order_confirmations" :key="confirmation.label" role="button" @click="onClick(confirmation)"
                                :class="[selected.includes(confirmation.value) && '!tw-bg-primary-500 !tw-text-white !tw-border-primary-300']"
                                class="tw-h-[25px] tw-text-xs tw-px-2 hover:tw-bg-primary-50 tw-duration-200 hover:tw-border-primary-200 tw-rounded-sm tw-border tw-border-solid tw-border-gray-200 tw-w-fit tw-text-gray-500 tw-font-medium tw-flex tw-items-center">
                                {{ $t(confirmation.name) }}</div>
                        </div>

                    </div>
                    <div
                        class="tw-p-2 tw-border-t tw-border-solid tw-border-gray-200 tw-flex tw-items-center tw-justify-end tw-gap-2">
                        <a-button  @click="visible = false" intent="text" class="!tw-w-[80px] !tw-h-[30px] !tw-min-h-0 tw-text-xs">{{
                            $t('buttons.cancel') }}</a-button>
                        <a-button @click="onFilter" class="!tw-w-[80px] !tw-h-[30px] !tw-min-h-0 tw-text-xs">{{ $t('buttons.filter')
                            }}</a-button>
                    </div>
                </div>
            </div>
        </transition>

    </div>
</template>

<script setup>
import { order_confirmations } from '@/config/status';
import { computed } from 'vue';
import { ref, inject } from 'vue';
import { useI18n } from 'vue-i18n';
import { onClickOutside } from '@vueuse/core';


const container = ref(null);
onClickOutside(container, () => visible.value = false);
const i18n = useI18n();

const filter = inject('filter')
const filters = inject('filters')
i18n


const visible = ref(false);
const selected = computed({
    get: () => filters.value.agent_status,
    set: v => filters.value.agent_status = v
});

const onClick = confirmation => {
    if(selected.value.includes(confirmation.value)) {
        selected.value = selected.value.filter(c => c != confirmation.value)
    } else {
        selected.value.push(confirmation.value)
    }
}

const onFilter = () => {
    filter();
    visible.value = false;
}

</script>

<style></style>