<template>
    <div
        class="tw-p-2 tw-h-[41.33px] tw-bg-white tw-w-full tw-border tw-border-solid tw-flex tw-items-center tw-gap-2 tw-border-s-0">
        <router-link :to="{ name: 'pages.dashboard.admin' }"
            class="tw-text-gray-400 tw-duration-200 hover:tw-text-gray-700 tw-text-xl tw-flex tw-items-center tw-gap-2">
            <icon icon="solar:home-smile-bold-duotone" /> <span class="tw-text-sm">{{ $t("dashboard.sidebar.dashboard")
                }}</span>
        </router-link>

    </div>
    <div class="tw-h-full">
        <div class="tw-p-2 tw-w-full tw-h-full">
            <TabsContainer />
        </div>
    </div>
</template>

<script setup>
import TabsContainer from "./TabsContainer";
</script>

<style></style>