<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import App from '@/Pages/App.vue';
import MetricsCard from '@/components/SearchMetrics/MetricsCard.vue';
import SearchVolumeChart from '@/components/SearchMetrics/SearchVolumeChart.vue';
import PopularQueriesTable from '@/components/SearchMetrics/PopularQueriesTable.vue';
import HourlyActivityChart from '@/components/SearchMetrics/HourlyActivityChart.vue';
import { formatDuration } from '@/utils/formatDuration';

// Props from Inertia (from SearchMetricsDashboardController)
interface Props {
  averageExecutionTimeByType: Array<{
    search_type: string;
    avg_time: number;
  }>;
  zeroResultRate: number;
  popularQueries: Array<{
    query_string: string;
    search_type: string;
    search_count: number;
    avg_execution_time?: number;
  }>;
  slowQueries: Array<{
    id: number;
    query_string: string;
    search_type: string;
    execution_time: number;
  }>;
  totalSearches: number;
  searchVolumeData: Array<{
    date: string;
    count: number;
  }>;
  searchVolumeByType: Record<string, Array<{ date: string; count: number }>>;
  hourlyVolumeData: Array<{
    hour: number;
    count: number;
  }>;
  hourlyTopQueries: Array<{
    hour: number;
    top_queries: Array<{ query_string: string; count: number }>;
  }>;
}

const props = defineProps<Props>();

// Format average execution time for display
const avgTimeDisplay = computed(() => {
  return props.averageExecutionTimeByType.map(item => ({
    type: item.search_type,
    time: formatDuration(item.avg_time),
  }));
});

// Format zero result rate for display
const zeroResultRateDisplay = computed(() => {
  return `${props.zeroResultRate.toFixed(1)}%`;
});
</script>

<template>
  <App>
    <Head title="Search Metrics Dashboard" />
    
    <!-- Breadcrumb navigation -->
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

      <!-- Responsive grid for metric cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Total Searches Card -->
        <MetricsCard
          title="Total Searches"
          :value="totalSearches"
          subtitle="All time"
          color="blue"
        />

        <!-- Zero Result Rate Card -->
        <MetricsCard
          title="Zero Result Rate"
          :value="zeroResultRateDisplay"
          subtitle="Searches with no results"
          color="orange"
        />

        <!-- Average execution time cards (one per type) -->
        <MetricsCard
          v-for="item in avgTimeDisplay"
          :key="item.type"
          :title="`Avg Time (${item.type})`"
          :value="item.time"
          subtitle="Average execution time"
          color="green"
        />
      </div>

      <!-- Search Volume: stacked by type -->
      <div class="mb-8">
        <SearchVolumeChart :data="searchVolumeData" :by-type="searchVolumeByType" />
      </div>

      <!-- Hourly Activity Section -->
      <div class="mb-8">
        <HourlyActivityChart
          :volume-data="hourlyVolumeData"
          :top-queries-data="hourlyTopQueries"
        />
      </div>

      <!-- Popular Queries Table -->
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
                    Type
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
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-indigo-100 text-indigo-800">
                      {{ query.search_type }}
                    </span>
                  </td>
                  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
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
