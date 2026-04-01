<template>
  <div>
    <div class="tw-bg-white tw-rounded tw-border tw-border-b-2 tw-p-4">
      <h1 class="tw-mb-5">Agents</h1>
      <AgentTableWidget />
    </div>

    <div class="tw-bg-white tw-rounded tw-border tw-border-b-2 tw-p-4 tw-mt-5">
      <h1 class="tw-mb-5">Followup</h1>
      <FollowupTableWidget />
    </div>
  </div>
</template>

<script setup>
import AgentTableWidget from '@/components/dashboard/admin/users/AgentTableWidget'
import FollowupTableWidget from '@/components/dashboard/admin/users/FollowupTableWidget'


</script>

<style></style>