<template>
    <div class="chart-container tw-h-full tw-flex tw-items-center">
        <apexchart type="bar" :options="chartOptions" :series="series" class="tw-w-full" />
    </div>
</template>

<script>
//   import VueApexCharts from 'vue-apexcharts';

export default {
    components: {
        //   apexchart: VueApexCharts,
    },
    data() {
        return {
            series: [
                {
                    name: 'Time Spent (Minutes)',
                    data: [],
                },
            ],
            chartOptions: {
                chart: {
                    type: 'bar',
                    height: 400,
                    toolbar: {
                        show: false,
                    },
                    animations: {
                        enabled: true,
                        easing: 'easeinout',
                        speed: 800,
                    },
                },
                plotOptions: {
                    bar: {
                        columnWidth: '60%',
                        endingShape: 'rounded',
                        horizontal: false,
                    },
                },
                dataLabels: {
                    enabled: false,
                },
                stroke: {
                    show: true,
                    width: 2,
                    colors: ['#fff'],
                },
                xaxis: {
                    categories: [],
                    show: false,
                    // title: {
                    //     text: 'Hour of the Day',
                    //     style: {
                    //         fontSize: '14px',
                    //         fontWeight: 'bold',
                    //         fontFamily: 'Cairo, sans-serif',
                    //         color: '#333',
                    //     },
                    // },
                    // labels: {
                    //     style: {
                    //         colors: '#9a9a9a',
                    //         fontSize: '12px',
                    //         fontFamily: 'Cairo, sans-serif',
                    //     },
                    // },
                },
                yaxis: {
                    title: {
                        text: 'Time Spent (Minutes)',
                        style: {
                            fontSize: '14px',
                            fontWeight: 'bold',
                            fontFamily: 'Cairo, sans-serif',

                            color: '#333',
                        },
                    },
                    labels: {
                        style: {
                            colors: '#9a9a9a',
                            fontSize: '12px',
                            fontFamily: 'Cairo, sans-serif',
                        },
                    },
                },
                tooltip: {
                    y: {
                        formatter: (value) => `${value} minutes`,
                    },
                },
                fill: {
                    type: 'gradient',
                    gradient: {
                        shade: 'light',
                        gradientToColors: ['#FF5733'],
                        shadeIntensity: 1,
                        type: 'horizontal',
                        opacityFrom: 0.8,
                        opacityTo: 0.9,
                        stops: [0, 100],
                    },
                },
                grid: {
                    borderColor: '#e0e0e0',
                    strokeDashArray: 5,
                },
                title: {
                    text: 'User Activity During the Day',
                    align: 'center',
                    style: {
                        fontSize: '18px',
                        fontWeight: 'bold',
                        fontFamily: 'Cairo, sans-serif',
                        color: '#333',
                    },
                },
                colors: ['#FF5733'],
            },
        };
    },
    methods: {
        async fetchData() {
            const data = [
                { hour: 0, time_spent: 20 },
                { hour: 1, time_spent: 30 },
                { hour: 2, time_spent: 60 },
                { hour: 3, time_spent: 12 },
                { hour: 4, time_spent: 30 },
                { hour: 5, time_spent: 40 },
            ]
            const hours = [];
            const timeSpent = [];

            for (let i = 0; i < 24; i++) {
                hours.push(`${i}:00`);
                timeSpent.push(0);
            }

            data.forEach((session) => {
                timeSpent[session.hour] = session.time_spent;
            });

            this.series[0].data = timeSpent;
            this.chartOptions.xaxis.categories = hours;
        },
    },
    mounted() {
        this.fetchData();
    },
};
</script>

<style scoped>
.chart-container {
    max-width: 900px;
    margin: auto;
}
</style>