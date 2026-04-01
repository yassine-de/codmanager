<template>
    <div class="tw-bg-white tw-py-6 tw-pb-8 tw-px-4 tw-rounded-lg tw-shadow-lg tw-text-center">
      <!-- Badge Icons Aligned with Progress Bar -->
      <div class="tw-relative tw-mb-6">
        <div class="tw-flex tw-justify-between tw-w-full tw-px-4">
          <div v-for="(badge, index) in badges" :key="index" class="tw-relative tw-flex tw-flex-col tw-items-center">
            <!-- Badge Icon -->
            <div class="tw-relative tw-w-14 tw-h-14 tw-flex tw-items-center tw-justify-center tw-rounded-full tw-shadow-md"
                 :class="badge.bgColor">
              <icon :icon="badge.icon" class="tw-text-3xl" :class="badge.iconColor" />
              <div v-if="badge.stars" class="tw-absolute tw-top-[-20px] tw-flex tw-gap-0.5">
                <icon icon="mdi:star" v-for="n in badge.stars" :key="n" class="tw-text-yellow-400 tw-text-sm" />
              </div>
            </div>
            <p class="tw-mt-2 tw-text-sm tw-font-semibold tw-text-gray-700">{{ badge.label }}</p>
          </div>
        </div>
      </div>
  
      <!-- Progress Bar -->
      <div class="tw-relative tw-mt-4">
        <div class="tw-flex tw-items-center tw-justify-between tw-text-xs tw-font-medium tw-text-gray-500">
          <span>0$</span>
          <span>100K</span>
          <span>300K</span>
          <span>500K</span>
        </div>
  
        <div class="tw-relative tw-mt-2 tw-h-3 tw-rounded-full tw-bg-gray-200 tw-overflow-hidden">
          <div class="tw-absolute tw-h-full tw-bg-gradient-to-r tw-from-emerald-400 tw-to-emerald-600 tw-transition-all tw-duration-500"
               :style="{ width: currentPercentage + '%' }"></div>
        </div>
  
        <!-- Progress Indicator -->
        <div class="tw-absolute tw-top-[-12px] tw-translate-x-[-50%] tw-bg-emerald-500 tw-text-white tw-rounded-full tw-p-2 tw-shadow-lg tw-border-2 tw-border-white"
             :style="{ left: currentPercentage + '%' }">
          <icon icon="mdi:run" class="tw-text-lg" />
        </div>
  
        <!-- "أنت هنا" Text Positioned Dynamically -->
        <p class="tw-absolute tw-top-10 tw-text-sm tw-font-semibold tw-text-gray-600 tw-whitespace-nowrap"
           :style="{ left: currentPercentage - 1.5 + '%' }">
          أنت هنا
        </p>
      </div>
    </div>
  </template>
  
  <script setup>
  import { computed } from "vue";
  
  const badges = [
    { icon: "mdi:medal-outline", label: "مؤهل أول", bgColor: "tw-bg-gray-300", iconColor: "tw-text-gray-600", stars: 0 },
    { icon: "mdi:medal", label: "رائد 100K", bgColor: "tw-bg-blue-100", iconColor: "tw-text-blue-500", stars: 1 },
    { icon: "mdi:medal", label: "عميد 300K", bgColor: "tw-bg-orange-200", iconColor: "tw-text-orange-600", stars: 2 },
    { icon: "mdi:crown", label: "قائد 500K", bgColor: "tw-bg-amber-300", iconColor: "tw-text-amber-700", stars: 3 },
  ];
  
  const currentAmount = 50000; // Change dynamically
  const maxAmount = 500000;
  
  const currentPercentage = computed(() => (currentAmount / maxAmount) * 100);
  </script>
  
  <style scoped>
  /* Additional styles if needed */
  </style>
  