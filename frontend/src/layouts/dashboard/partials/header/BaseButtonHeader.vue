<template>
    <div class="tw-relative">
      <button
          @click="useAlert('Hello Friend')"
          ref="container"
          class="active:tw-translate-y-0.5 tw-bg-cyan-500 tw-border-cyan-600  active:tw-border-b active:tw-shadow-none tw-p-1.5 tw-border tw-border-b-2 tw-border-solid tw-rounded-lg hover:tw-bg-cyan-500/90 hover:tw-shadxow-md hover:tw-shadow-neutral-200 tw-duration-200"
      >
          <icon
          class="tw-text-2xl tw-text-neutral-100 tw-duration-200"
          icon="solar:black-hole-3-broken"
          />
      </button>
  
          <v-scale-transition>
  
              <div 
              v-if="isActive" 
              @click="isActive = false"
              :class="[$root.$i18n.locale == 'ar' ? 'tw-left-0' : 'tw-right-0']"
              class="tw-w-[150px] tw-h-[200px] tw-absolute -tw-bottom-1 tw-translate-y-full tw-bg-white tw-rounded-lg tw-border tw-border-b-2">
                  
              </div>
          </v-scale-transition>
    </div>
  </template>
  
  <script setup>
  import { ref } from "vue";
  import { onClickOutside } from '@vueuse/core';
  import useAlert from '@/composables/useAlert';


  
  const isActive = ref(false);
  const container = ref(null);
  
  onClickOutside(container, () => isActive.value = false);
  </script>
  
  <style>
  
  </style>