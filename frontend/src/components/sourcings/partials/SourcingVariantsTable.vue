<template>
  <div class="tw-rounded-lg tw-overflow-hidden">
    <table class="tw-w-full tw-border-collapse tw-table-auto">
      <thead class="tw-bg-gray-50">
        <tr>
          <th class="tw-border tw-border-gray-200 tw-text-left tw-px-4 tw-py-2">
            {{ $t('fields.variant_name') }}
          </th>
          <th class="tw-border tw-border-gray-200 tw-text-left tw-px-4 tw-py-2">
            {{ $t('fields.quantity') }}
          </th>
          <th class="tw-border tw-border-gray-200 tw-text-center tw-px-4 tw-py-2 tw-w-24">
            {{ $t('fields.actions') }}
          </th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(item, index) in variants" :key="item.id" class="tw-hover:bg-gray-50">
          <td class="tw-border tw-border-gray-200 tw-px-4 tw-py-2">{{ item.variant_name }}</td>
          <td class="tw-border tw-border-gray-200 tw-px-4 tw-py-2">{{ item.quantity }}</td>
          <td class="tw-border tw-border-gray-200 tw-px-4 tw-py-2 tw-text-center">
            <a-button
              @click="$emit('delete', index)"
              left-icon="heroicons:trash-16-solid"
              intent="danger"
              class="tw-px-2 tw-text-xs"
            >
              {{ $t('buttons.delete') }}
            </a-button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
import { defineProps, defineEmits } from 'vue';

defineProps({
  variants: {
    type: Array,
    required: true
  }
});

defineEmits(['delete']);
</script>

<style></style> 