<template>
  <tr :key="item.id"
    class="tw-border-b tw-border-solid tw-border-gray-100 last:tw-border-b-0 tw-group even:tw-bg-gray-50/50 hover:tw-bg-primary-50/60 tw-duration-100">
    <td class="tw-w-[45px]">
      <div class="tw-flex tw-items-center tw-justify-center">
        <label class="tw-flex tw-items-center tw-cursor-pointer">
        <input type="checkbox" class="tw-hidden tw-peer" v-model="is_selected" />
        <div
          class="tw-w-5 tw-h-5 tw-bg-white tw-rounded tw-border tw-border-gray-300 tw-flex tw-items-center tw-justify-center tw-transition tw-duration-200 peer-checked:tw-bg-primary-500 peer-checked:tw-border-primary-500 peer-focus:tw-ring-2 peer-focus:tw-ring-primary-500">
          <icon icon="mdi:check" class="tw-w-4 tw-h-4 tw-text-white "
            :class="[is_selected ? 'tw-block' : 'tw-hidden']" />
        </div>
      </label>
      </div>




    </td>
    <td class="tw-px-5 tw-py-3 tw-text-sm">{{ item.id }}</td>
    <td class="tw-px-5 tw-py-3 tw-text-sm">{{ item.name }}</td>
    <td class="tw-px-5 tw-py-3 tw-text-sm">
      <div class="tw-flex tw-justify-center">
        <span v-if="goalDisplay" :class="goalBadgeColor" class="tw-px-2 tw-py-1 tw-text-white tw-text-xs tw-rounded tw-font-medium">
          {{ goalDisplay }}
        </span>
        <span v-else class="tw-text-gray-400 tw-text-sm">-</span>
      </div>
    </td>
    <td class="tw-px-5 tw-py-3 tw-text-sm">
      <div class="tw-w-full">
        <div v-if="item.goal && item.goal.value" class="tw-flex tw-items-center tw-gap-2">
          <div class="tw-flex-1 tw-bg-gray-200 tw-rounded-full tw-h-2">
            <div 
              :class="progressBarColor" 
              class="tw-h-2 tw-rounded-full tw-transition-all tw-duration-300"
              :style="{ width: progressPercentage + '%' }"
            ></div>
          </div>
          <span class="tw-text-xs tw-font-medium tw-text-gray-600 tw-min-w-[35px]">
            {{ progressPercentage.toFixed(0) }}%
          </span>
        </div>
        <span v-else class="tw-text-gray-400 tw-text-sm">-</span>
      </div>
    </td>
    <td class="tw-px-5 tw-py-3 tw-text-sm">
      <div class="tw-p-1">
        <div>
          <label class="tw-flex tw-justify-between tw-items-center tw-p-0.5 xtw-h-[100px]">
            <input type="checkbox" :disabled="loading" v-model="is_active" class="tw-appearance-none tw-peer" />
            <span class="tw-cursor-pointer tw-w-10 tw-h-[22px] tw-flex tw-items-center tw-flex-shrink-0 tw-ml-4x tw-p-[4px] tw-bg-gray-100 tw-rounded-full after:!tw-w-4 after:!tw-h-4 after:tw-aspect-square after:tw-max-h-4 after:tw-bg-white after:tw-rounded-full after:tw-shadow-md
                peer-checked:tw-bg-primary-400 tw-duration-300 tw-ease-in-out after:tw-duration-300 peer-checked:after:tw-translate-x-4 rtl:peer-checked:after:-tw-translate-x-4 peer-disabled:tw-animate-pulse
              "></span>
          </label>
        </div>
      </div>
    </td>
    <td class="tw-px-5 tw-py-3 tw-text-sm">
      <p class="tw-text-sm tw-whitespace-nowrap tw-text-center" v-if="item.last_login_at">{{ lastLogged }}</p>
      <p class="tw-text-sm tw-whitespace-nowrap tw-text-center" v-else>-</p>
    </td>
    <td class="tw-px-5 tw-py-3 tw-text-xs tw-text-center">
      <p
        class="tw-bg-gray-100 tw-text-gray-600 tw-rounded tw-aspect-square tw-w[20px] tw-h-[20px] tw-block tw-p-0.5 tw-mx-auto">
        {{ item.login_times ?? 0 }}</p>
    </td>
    <td class="tw-px-5 tw-py-3 tw-text-sm">
      <p class="tw-text-sm tw-whitespace-nowrap tw-text-center" v-if="item.last_action_at">{{ lastAction }}</p>
      <p class="tw-text-sm tw-whitespace-nowrap tw-text-center" v-else>-</p>
    </td>
    <td class="tw-px-5 tw-pr-0 tw-py-">
      <UserTableActions :item="item" />
    </td>
  </tr>
</template>

<script setup>
import { defineProps, toRef, computed, ref, watch, inject } from "vue";
import moment from 'moment'
import UserTableActions from "./UserTableActions";
import { useI18n } from "vue-i18n";
import { toggle } from "@/api/users";
import useAlert from "@/composables/useAlert";

const i18n = useI18n();
const selected = inject("selected");
const props = defineProps(["item"]);
const item = toRef(props, "item");
const is_active = ref(item.value.is_active);

const is_selected = computed({
  get: () => selected.value.includes(item.value.id),
  set: (value) => {
    if (value) {
      selected.value = [...selected.value, item.value.id];
    } else {
      selected.value = selected.value.filter((id) => id !== item.value.id);
    }
    console.log(selected.value);
    
  },
});

const loading = ref(false)

watch(is_active, (val) => {
  console.log(val)
  toggleActive(val)
})

const lastLogged = computed(() => {
  return moment(item.value.last_login_at).locale(i18n.locale.value).fromNow()
})

const lastAction = computed(() => {
  return item.value.last_action_at ? moment(item.value.last_action_at).locale(i18n.locale.value).fromNow() : '-'
})

// Goal display computed properties
const goalDisplay = computed(() => {
  if (!item.value.goal || !item.value.goal.type || !item.value.goal.value) {
    return null
  }
  
  const type = item.value.goal.type.charAt(0).toUpperCase() + item.value.goal.type.slice(1)
  return `${type}: ${item.value.goal.value}`
})

const goalBadgeColor = computed(() => {
  if (!item.value.goal || !item.value.goal.type) {
    return 'tw-bg-gray-600'
  }
  
  switch (item.value.goal.type.toLowerCase()) {
    case 'daily':
      return 'tw-bg-emerald-600'
    case 'weekly':
      return 'tw-bg-blue-600'
    case 'monthly':
      return 'tw-bg-purple-600'
    case 'custom':
      return 'tw-bg-gray-600'
    default:
      return 'tw-bg-gray-600'
  }
})

// Progress calculation computed properties
const progressPercentage = computed(() => {
  if (!item.value.goal || !item.value.goal.value || item.value.goal.value === 0) {
    return 0
  }
  
  const leads = item.value.leads || 0
  const percentage = (leads / item.value.goal.value) * 100
  return Math.min(percentage, 100) // Cap at 100%
})

const progressBarColor = computed(() => {
  const percentage = progressPercentage.value
  
  if (percentage < 50) {
    return 'tw-bg-red-500'
  } else if (percentage < 80) {
    return 'tw-bg-yellow-500'
  } else {
    return 'tw-bg-green-500'
  }
})

const toggleActive = async value => {
  loading.value = true;
  await toggle(item.value.id, value)
    .then(
      res => {
        if (res.data.code == 'SUCCESS') {
          useAlert(i18n.t("messages.updated-successfully", { field: i18n.t('common.user') }), "success")
        }
      }
    )
  loading.value = false;
}
</script>

<style></style>
