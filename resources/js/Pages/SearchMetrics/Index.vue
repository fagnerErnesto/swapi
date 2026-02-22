<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import App from '@/Pages/App.vue';
import MetricsCard from '@/Components/SearchMetrics/MetricsCard.vue';
import SearchVolumeChart from '@/Components/SearchMetrics/SearchVolumeChart.vue';
import PopularQueriesTable from '@/Components/SearchMetrics/PopularQueriesTable.vue';
import { formatDuration } from '@/utils/formatDuration';

// T081: Props from Inertia (from SearchMetricsDashboardController)
interface Props {
  averageExecutionTimeByType: Array<{
    search_type: string;
    avg_time: number;
  }>;
  zeroResultRate: number;
  popularQueries: Array<{
    query_string: string;
    search_count: number;
    avg_execution_time?: number;
  }>;
  slowQueries: Array<{
    id: number;
    query_string: string;
    execution_time: number;
  }>;
  totalSearches: number;
  searchVolumeData: Array<{
    date: string;
    count: number;
  }>;
}

const props = defineProps<Props>();

// T086: Format average execution time for display
const avgTimeDisplay = computed(() => {
  return props.averageExecutionTimeByType.map(item => ({
    type: item.search_type,
    time: formatDuration(item.avg_time),
  }));
});

// T089: Format zero result rate for display
const zeroResultRateDisplay = computed(() => {
  return `${props.zeroResultRate.toFixed(1)}%`;
});
</script>

<template>
  <App>
    <Head title="Search Metrics Dashboard" />
    
    <!-- T097: Breadcrumb navigation -->
    <div class="container mx-auto px-4 py-4">
      <nav class="text-sm text-gray-600">
        <Link href="/" class="hover:text-gray-900">Home</Link>
        <span class="mx-2">/</span>
        <span class="text-gray-900">Search Metrics Dashboard</span>
      </nav>
    </div>

    <!-- Dashboard Content -->
    <div class="container mx-auto px-4 py-6">
      <!-- Page Header -->
      <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Search Metrics Dashboard</h1>
        <p class="mt-2 text-gray-600">Overview of search performance and usage patterns</p>
      </div>

      <!-- T092: Responsive grid for metric cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- T086: Total Searches Card -->
        <MetricsCard
          title="Total Searches"
          :value="totalSearches"
          subtitle="All time"
          color="blue"
        />

        <!-- T089: Zero Result Rate Card -->
        <MetricsCard
          title="Zero Result Rate"
          :value="zeroResultRateDisplay"
          subtitle="Searches with no results"
          color="orange"
        />

        <!-- T086: Average execution time cards (one per type) -->
        <MetricsCard
          v-for="item in avgTimeDisplay"
          :key="item.type"
          :title="`Avg Time (${item.type})`"
          :value="item.time"
          subtitle="Average execution time"
          color="green"
        />
      </div>

      <!-- T087: Search Volume Chart -->
      <div class="mb-8">
        <SearchVolumeChart :data="searchVolumeData" />
      </div>

      <!-- T088: Popular Queries Table -->
      <div class="mb-8">
        <PopularQueriesTable :queries="popularQueries" />
      </div>

      <!-- Slow Queries Section (if any) -->
      <div v-if="slowQueries.length > 0" class="mb-8">
        <div class="bg-white rounded-lg shadow p-6">
          <h2 class="text-xl font-bold text-gray-900 mb-4">Slow Queries</h2>
          <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
              <thead>
                <tr>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Query
                  </th>
                  <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Execution Time
                  </th>
                </tr>
              </thead>
              <tbody class="bg-white divide-y divide-gray-200">
                <tr v-for="query in slowQueries" :key="query.id">
                  <td class="px-6 py-4 text-sm text-gray-900">
                    {{ query.query_string }}
                  </td>
                  <td class="px-6 py-4 text-sm text-gray-900">
                    {{ formatDuration(query.execution_time) }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </App>
</template>
