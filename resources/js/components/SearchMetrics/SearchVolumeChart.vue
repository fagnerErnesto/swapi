<script setup lang="ts">
import { computed } from 'vue';

// T083: SearchVolumeChart component using CSS bar chart
interface ChartData {
  date: string;
  count: number;
}

interface Props {
  data: ChartData[];
}

const props = defineProps<Props>();

// Calculate maximum count for scaling
const maxCount = computed(() => {
  if (props.data.length === 0) return 0;
  return Math.max(...props.data.map(d => d.count));
});

// Format date for display (e.g., "Feb 15")
const formatDate = (dateString: string): string => {
  const date = new Date(dateString);
  return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
};

// Calculate bar height as percentage
const getBarHeight = (count: number): number => {
  if (maxCount.value === 0) return 0;
  return (count / maxCount.value) * 100;
};
</script>

<template>
  <div class="bg-white rounded-lg shadow p-6">
    <h2 class="text-xl font-bold text-gray-900 mb-6">Search Volume</h2>
    
    <!-- T087: Chart display -->
    <div v-if="data.length === 0" class="text-center py-12 text-gray-500">
      No data available
    </div>

    <div v-else class="flex items-end justify-between h-64 gap-2">
      <div
        v-for="(item, index) in data"
        :key="index"
        class="flex-1 flex flex-col items-center"
      >
        <!-- Bar -->
        <div class="w-full flex items-end justify-center mb-2" style="height: 200px;">
          <div
            class="chart-bar w-full bg-blue-500 hover:bg-blue-600 transition-colors rounded-t"
            :style="{ height: `${getBarHeight(item.count)}%` }"
            :title="`${formatDate(item.date)}: ${item.count} searches`"
          >
            <!-- Count label on top of bar -->
            <div class="text-xs font-semibold text-white text-center pt-1">
              {{ item.count }}
            </div>
          </div>
        </div>
        
        <!-- Date label -->
        <div class="text-xs text-gray-600 text-center mt-2">
          {{ formatDate(item.date) }}
        </div>
      </div>
    </div>

    <!-- Legend -->
    <div class="mt-4 text-sm text-gray-500 text-center">
      Last {{ data.length }} days
    </div>
  </div>
</template>
