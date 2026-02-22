<script setup lang="ts">
import { computed, ref } from 'vue';

interface TopQuery {
  query_string: string;
  count: number;
}

interface HourlyVolume {
  hour: number;
  count: number;
}

interface HourlyTopQuery {
  hour: number;
  top_queries: TopQuery[];
}

interface Props {
  volumeData: HourlyVolume[];
  topQueriesData: HourlyTopQuery[];
}

const props = defineProps<Props>();

const selectedHour = ref<number | null>(null);

const maxCount = computed(() => {
  if (props.volumeData.length === 0) return 0;
  return Math.max(...props.volumeData.map(d => d.count), 1);
});

const getBarHeight = (count: number): number => {
  return (count / maxCount.value) * 100;
};

const formatHour = (hour: number): string => {
  if (hour === 0) return '12am';
  if (hour === 12) return '12pm';
  return hour < 12 ? `${hour}am` : `${hour - 12}pm`;
};

const selectedTopQueries = computed<TopQuery[]>(() => {
  if (selectedHour.value === null) return [];
  return props.topQueriesData.find(d => d.hour === selectedHour.value)?.top_queries ?? [];
});

const totalSearches = computed(() =>
  props.volumeData.reduce((sum, d) => sum + d.count, 0)
);

// Show every 3 hours on the x-axis to avoid crowding
const showLabel = (hour: number): boolean => hour % 3 === 0;
</script>

<template>
  <div class="bg-white rounded-lg shadow p-6">
    <div class="flex items-start justify-between mb-6">
      <div>
        <h2 class="text-xl font-bold text-gray-900">Hourly Activity</h2>
        <p class="text-sm text-gray-500 mt-1">Search volume and top queries by hour of day</p>
      </div>
      <span class="text-sm text-gray-400">{{ totalSearches.toLocaleString() }} total</span>
    </div>

    <!-- Empty state -->
    <div v-if="volumeData.length === 0 || maxCount === 0" class="text-center py-12 text-gray-500">
      No data available
    </div>

    <div v-else>
      <!-- Bar chart -->
      <div class="flex gap-px h-40">
        <div
          v-for="item in volumeData"
          :key="item.hour"
          class="flex-1 flex flex-col justify-end cursor-pointer group"
          @click="selectedHour = selectedHour === item.hour ? null : item.hour"
        >
          <div
            class="w-full rounded-t transition-colors duration-150"
            :class="[
              item.count === 0 ? 'bg-gray-100' :
              selectedHour === item.hour ? 'bg-indigo-600' : 'bg-indigo-400 group-hover:bg-indigo-500'
            ]"
            :style="{ height: item.count === 0 ? '4px' : `${getBarHeight(item.count)}%` }"
            :title="`${formatHour(item.hour)}: ${item.count} searches`"
          />
        </div>
      </div>

      <!-- X-axis labels -->
      <div class="flex gap-px mt-1">
        <div
          v-for="item in volumeData"
          :key="item.hour"
          class="flex-1 text-center"
        >
          <span
            v-if="showLabel(item.hour)"
            class="text-xs text-gray-400"
          >{{ formatHour(item.hour) }}</span>
        </div>
      </div>

      <!-- Selected hour detail panel -->
      <transition name="slide-down">
        <div
          v-if="selectedHour !== null"
          class="mt-4 border border-indigo-100 rounded-lg bg-indigo-50 p-4"
        >
          <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-semibold text-indigo-800">
              {{ formatHour(selectedHour) }} —
              {{ volumeData.find(d => d.hour === selectedHour)?.count ?? 0 }} searches
            </h3>
            <button
              class="text-indigo-400 hover:text-indigo-600 text-xs"
              @click="selectedHour = null"
            >✕ close</button>
          </div>

          <div v-if="selectedTopQueries.length === 0" class="text-sm text-indigo-400">
            No searches recorded at this hour.
          </div>

          <ol v-else class="space-y-1">
            <li
              v-for="(query, i) in selectedTopQueries"
              :key="i"
              class="flex items-center justify-between text-sm"
            >
              <span class="flex items-center gap-2">
                <span class="text-xs font-bold text-indigo-300 w-4">{{ i + 1 }}</span>
                <span class="text-gray-700 font-medium truncate max-w-xs">{{ query.query_string }}</span>
              </span>
              <span class="text-xs text-indigo-500 font-semibold ml-4 shrink-0">
                {{ query.count }}×
              </span>
            </li>
          </ol>
        </div>
      </transition>

      <p class="mt-3 text-xs text-gray-400 text-center">
        Click a bar to see the top queries for that hour
      </p>
    </div>
  </div>
</template>

<style scoped>
.slide-down-enter-active,
.slide-down-leave-active {
  transition: all 0.2s ease;
}
.slide-down-enter-from,
.slide-down-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}
</style>
