<template>
  <div class="tw-h-[170px] tw-w-[300px] tw-overflow-hidden">
    <div
      class="tw-w-[300px] tw-h-[300px] tw-bg-gray-100x tw-relative tw-flex tw-items-center"
    >
      <div
        v-for="i in 51"
        :key="i"
        :style="{ transform: `rotate(${(i - 1) * 3.6}deg)` }"
        class="tw-w-full tw-p-2 after:tw-w-[30px] after:tw-h-1 tw-rounded-b-full after:tw-rounded-sm after:tw-absolute tw-absolute tw-flex tw-items-center tw-bg-gxreen-200"
        :class="{
          'after:tw-bg-rose-500': i <= 16,
          'after:tw-bg-amber-400': i > 16 && i <= 33,
          'after:tw-bg-emerald-400': i > 33,
        }"
      ></div>

      <div
        class="tw-absolute tw-right-1/2 tw-bottom-1/2 tw-translate-x-1/2 tw-flex tw-justify-center tw-items-center tw-translate-y-1/2 tw-h-[60%] tw-w-[60%] tw-border tw-border-solid tw-border-gray-200 tw-rounded-full"
      ></div>
      <div class="tw-w-full tw-h-5 tw-flex tw-justify-center">
        <div
          :class="{
            'after:tw-bg-rose-500 before:tw-border-rose-500': percentage / 2 <= 16,
            'after:tw-bg-amber-400 before:tw-border-amber-400':
              percentage / 2 > 16 && percentage / 2 <= 33,
            'after:tw-bg-emerald-400 before:tw-border-emerald-500': percentage / 2 > 33,
          }"
          :style="{ transform: `rotate(${(percentage / 2) * 3.6}deg)` }"
          class="tw-absolute tw-right-1/2x tw-translate-x-1/2x tw-h-5 tw-w-[67%] after:tw-w-5 after:tw-h-5 after:tw-absolute after:tw-border-4 after:tw-border-white tw-drop-shadow after:tw-rounded-full before:tw-border-8x before:tw-w-3 before:tw-h-3 before:tw-scale-[95%] before:tw-bg-white before:tw-border-4 before:tw-border-emerald-500  tw-z-10 before:tw-absolute before:tw-rotate-[45deg] before:-tw-translate-x-0.5 before:tw-top-1/2 before:-tw-translate-y-1/2"
        ></div>
      </div>
      <div
        class="tw-absolute tw-right-1/2 tw-bottom-1/2 tw-translate-x-1/2 tw-translate-y-1/2"
      >
        <div class="-tw-translate-y-1/2 tw-text-center">
          <p class=" tw-text-3xl tw-font-semibold">{{ percentage }}<span class="tw-text-lg">%</span></p>
          <p class="tw-capitalize">{{  label  }}</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { defineProps, toRefs } from 'vue';

const props = defineProps({
    label: {
        type: String,
        required: true
    },
    percentage: {
        type: Number,
        required: true
    },
})

const { label, percentage } = toRefs(props);

</script>

<style></style>
