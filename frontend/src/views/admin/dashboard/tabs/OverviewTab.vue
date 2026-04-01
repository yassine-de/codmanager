<template>
  <div>

    <data-overview-widget />

    <online-users-widget />

    <div class="tw-grid tw-grid-cols-1 md:tw-grid-cols-12 tw-mt-2 tw-gap-2">
      <div class="tw-col-span-1 md:tw-col-span-6 lg:tw-col-span-4">
        <DailyNewOrdersChart />
      </div>
      <div class="tw-col-span-1 md:tw-col-span-6 lg:tw-col-span-4">
        <DailyConfirmedOrdersChart />
      </div>
      <div class="tw-col-span-1 md:tw-col-span-6 lg:tw-col-span-4">
        <DailyDeliveredOrdersChart />
      </div>
      <div class="tw-col-span-1 md:tw-col-span-6 lg:tw-col-span-5">
        <ConfirmationChart />
      </div>
      <div class="tw-col-span-1 md:tw-col-span-6 lg:tw-col-span-7">
        <DeliveryChart />
      </div>
    </div>
  </div>

</template>

<script setup>

import ConfirmationChart from '@/components/dashboard/admin/orders/ConfirmationChart.vue';
import DeliveryChart from '@/components/dashboard/admin/orders/DeliveryChart.vue';
import OnlineUsersWidget from '@/components/dashboard/admin/users/OnlineUsersWidget.vue';
import DataOverviewWidget from '@/components/dashboard/admin/DataOverviewWidget.vue';
import DailyNewOrdersChart from '@/components/dashboard/admin/charts/DailyNewOrdersChart.vue';
import DailyConfirmedOrdersChart from '@/components/dashboard/admin/charts/DailyConfirmedOrdersChart.vue';
import DailyDeliveredOrdersChart from '@/components/dashboard/admin/charts/DailyDeliveredOrdersChart.vue';




</script>

<style></style>