<template>
    <div class="tw-h-[110px] tw-bg-gray-200x">
        <div class="tw-flex tw-items-center tw-justify-between tw-gap-2">   
            <div class="tw-flex tw-items-center tw-gap-2">
                <p class="tw-text-base tw-font-bold tw-text-gray-800 tw-border-s-4 tw-border-solid tw-border-primary-500 tw-ps-4">{{  moment(props.day).locale($i18n.locale).format('dddd DD MMM') }}</p>
                <div v-if="false" class="tw-text-[10px] tw-text-white tw-bg-primary-500 tw-px-1 tw-rounded tw-pb-0.5x">{{ $t('common.today') }}</div>
            </div>
            <p class="tw-text-sm tw-bg-primary-500 tw-text-white tw-px-2 tw-rounded-sm tw-font-bold">{{ totalTime }}</p>
        </div>
        <div v-if="!visible">
            <div class="tw-h-[60px] tw-w-full tw-bg-gray-100 tw-mt-2 tw-border tw-border-solid tw-border-gray-200 tw-flex tw-items-center tw-justify-center">
                <button @click="visible = !visible" class="tw-h-[40px]x tw-px-2 tw-py-1.5 tw-gap-2 tw-rounded tw-border tw-border-solid tw-border-gray-200 tw-bg-white tw-flex tw-items-center tw-justify-center">
                    <icon icon="solar:eye-linear" class="tw-text-lg" />
                    <p class="tw-text-sm">Click to show</p>
                </button>
            </div>
        </div>
        <apexchart v-if="visible" class="-tw-translate-y-[20px]" type="rangeBar" height="100" :options="chartOptions" :series="series" />
    </div>
</template>

<script setup>
import moment from "moment";
import { ref, computed, defineProps } from "vue";
import { demo as data } from "./test";
//   import ApexCharts from "vue3-apexcharts";

// Sample data
//   const demo = [
//     { login_time: "2024-09-08 22:14:10", logout_time: "2024-09-08 22:38:16" },
//     { login_time: "2024-09-08 21:31:59", logout_time: "2024-09-08 21:34:44" },
//     { login_time: "2024-09-08 21:26:48", logout_time: "2024-09-08 21:31:28" },
//     // ... (add the rest of your data here)
//   ];


const visible = ref(false);
const props = defineProps(['day'])

// Convert datetime strings to timestamps for ApexCharts
const processData = (data) => {
    return data.map((entry) => ({
        x: moment(entry.login_time).format('YYYY-MM-DD').toString(), // Displayed day on Y-axis
        // x: entry.login_time, // Displayed day on Y-axis
        y: [
            new Date(entry.login_time).getTime(), // Start time (timestamp in ms)
            new Date(entry.logout_time).getTime(), // End time (timestamp in ms)
        ],
    }));
};

const series = ref([
    {
        name: "User Activity",
        data: processData(data),
    },
]);

const chartOptions = ref({
    chart: {    
        type: "rangeBar",
        toolbar: { show: false },
        sparkline: {
            enabled: false
        }
        // grid: {
        //     show: true,
        //     padding: { left: -10, right: -10, top: 0, bottom: 0 },
        // },
    },
    grid: {
        padding: {
            left: -10,
            right: -10,
        },
    },
    plotOptions: {
        bar: {
            horizontal: true,
            barHeight: "100%",
        },
    },
    xaxis: {
        type: "datetime", // X-axis needs to be datetime for correct time display
        labels: {
            format: "HH:mm", // Format X-axis labels to show time
            show: true,
        },
    },
    yaxis: {
        labels: {
            formatter: (val) => new Date(val).toLocaleDateString("en-US", {
                weekday: "short",
                month: "numeric",
                day: "numeric",
            }),
            show: false,
        },
    },
    tooltip: {
        x: {
            format: "yyyy-MM-dd HH:mm:ss", // Tooltip format for the time
        },
        y: {
            formatter: (v) => moment(v).format('HH:mm:ss'), // Custom text in the tooltip
        },
    },
    fill: {
        opacity: 0.6,
    },
    colors: ["#00E396"],
});



const calculateTotalTime = () => {
  let totalMinutes = 0;

  data.forEach(entry => {
    const loginTime = moment(entry.login_time, 'YYYY-MM-DD HH:mm:ss');
    const logoutTime = moment(entry.logout_time, 'YYYY-MM-DD HH:mm:ss');
    const duration = moment.duration(logoutTime.diff(loginTime));
    totalMinutes += duration.asMinutes();
  });

  return totalMinutes;
};

// Reactive reference for total time
const totalTime = computed(() => {
  const minutes = calculateTotalTime();
  const hours = Math.floor(minutes / 60);
  const mins = Math.floor(minutes % 60);
  return `${hours}h ${mins}min`;
});
</script>