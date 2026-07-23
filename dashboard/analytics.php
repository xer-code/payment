<?php
require_once '../includes/auth_check.php';

$page_title = "Analytics | ApexBank Dashboard";
$path_prefix = "../";
include '../includes/head.php';
?>

<div class="flex min-h-screen bg-brand-lightbg dark:bg-brand-deep">
    <!-- Sidebar -->
    <?php include '../includes/dashboard-sidebar.php'; ?>
    
    <!-- Content Area -->
    <div class="flex-grow lg:pl-64 flex flex-col min-h-screen">
        <!-- Dashboard Header -->
        <?php include '../includes/dashboard-header.php'; ?>
        
        <!-- Page Body -->
        <main class="flex-grow p-4 lg:p-8 space-y-6 page-fade-in">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-slate-900 dark:text-white">Spending Analytics</h1>
                    <p class="text-xs text-slate-400">Detailed visual metrics analyzing cash flow, shopping statements and save indexes.</p>
                </div>
            </div>

            <!-- Analytics metrics -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-premium">
                    <p class="text-[9px] text-slate-400 uppercase font-semibold tracking-wider">Avg. Daily Outflow</p>
                    <p class="text-xl font-bold font-display text-slate-900 dark:text-white mt-1">$42.80</p>
                    <p class="text-[9px] text-brand-emerald font-semibold mt-1"><i class="fa-solid fa-arrow-trend-down"></i> -12.4% vs last week</p>
                </div>
                <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-premium">
                    <p class="text-[9px] text-slate-400 uppercase font-semibold tracking-wider">Largest Expense (Month)</p>
                    <p class="text-xl font-bold font-display text-slate-900 dark:text-white mt-1">$145.20</p>
                    <p class="text-[9px] text-slate-400 mt-1">Walmart Grocery Store</p>
                </div>
                <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-premium">
                    <p class="text-[9px] text-slate-400 uppercase font-semibold tracking-wider">Savings Efficiency</p>
                    <p class="text-xl font-bold font-display text-brand-emerald mt-1">68.4%</p>
                    <p class="text-[9px] text-slate-400 mt-1">Outflows structured in compound logs</p>
                </div>
            </div>

            <!-- Charts Layout Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Large Cashflow Area Chart -->
                <div class="lg:col-span-2 bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 shadow-premium space-y-4">
                    <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Cash Flow Analytics</h3>
                    <div id="cashflow-large-chart" class="w-full h-80"></div>
                </div>

                <!-- Categorized Pie Chart -->
                <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 shadow-premium space-y-4">
                    <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Outflow Categories</h3>
                    <div id="categories-pie-chart" class="w-full h-80 flex items-center justify-center"></div>
                </div>
            </div>
        </main>
        
        <!-- Mobile Navigation Menu -->
        <?php include '../includes/dashboard-mobile-nav.php'; ?>
    </div>
</div>

<!-- ApexCharts initialization binds -->
<script>
$(document).ready(function() {
    const isDark = $('html').hasClass('dark');
    const labelColor = isDark ? '#94a3b8' : '#64748b';
    const gridColor = isDark ? '#1e293b' : '#f1f5f9';
    
    // 1. Cashflow Area Chart
    const cashflowOptions = {
        series: [{
            name: 'Inflow',
            data: [3500, 3100, 4200, 3800, 4900, 4300]
        }, {
            name: 'Outflow',
            data: [2100, 2400, 1800, 2900, 2200, 2450]
        }],
        chart: {
            type: 'area',
            height: 320,
            toolbar: { show: false }
        },
        stroke: { curve: 'smooth', width: 2 },
        colors: ['#10B981', '#3B82F6'],
        xaxis: {
            categories: ['Dec', 'Jan', 'Feb', 'Mar', 'Apr', 'May'],
            labels: { style: { colors: labelColor, fontSize: '10px' } }
        },
        yaxis: {
            labels: { style: { colors: labelColor, fontSize: '10px' } }
        },
        grid: { borderColor: gridColor },
        fill: {
            type: 'gradient',
            gradient: {
                shadeIntensity: 1,
                opacityFrom: 0.2,
                opacityTo: 0.02,
                stops: [0, 90, 100]
            }
        },
        tooltip: { theme: isDark ? 'dark' : 'light' }
    };

    const cashflowChart = new ApexCharts(document.querySelector("#cashflow-large-chart"), cashflowOptions);
    cashflowChart.render();

    // 2. Categories Pie Chart
    const pieOptions = {
        series: [45, 25, 15, 15],
        labels: ['Shopping', 'Subscriptions', 'Travel', 'P2P Transfer'],
        chart: {
            type: 'donut',
            height: 300
        },
        colors: ['#3B82F6', '#10B981', '#06B6D4', '#8B5CF6'],
        stroke: { show: false },
        legend: {
            position: 'bottom',
            labels: { colors: labelColor }
        },
        dataLabels: { enabled: false },
        plotOptions: {
            pie: {
                donut: {
                    size: '70%',
                    labels: {
                        show: true,
                        name: { show: true, color: labelColor, fontSize: '10px' },
                        value: { show: true, color: isDark ? '#fff' : '#000', fontSize: '16px', fontWeight: 'bold' }
                    }
                }
            }
        },
        tooltip: { theme: isDark ? 'dark' : 'light' }
    };

    const categoriesChart = new ApexCharts(document.querySelector("#categories-pie-chart"), pieOptions);
    categoriesChart.render();
});
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
