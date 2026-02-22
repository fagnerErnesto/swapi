<script setup lang="ts">
import { computed } from 'vue';

interface ChartData {
  date: string;
  count: number;
}

interface Props {
  data: ChartData[];
  byType?: Record<string, ChartData[]>;
  title?: string;
}

const props = defineProps<Props>();

const TYPE_COLORS = [
  { bg: 'bg-indigo-500', hex: '#6366f1' },
  { bg: 'bg-emerald-500', hex: '#10b981' },
  { bg: 'bg-amber-400',  hex: '#fbbf24' },
  { bg: 'bg-rose-500',   hex: '#f43f5e' },
];

// Format date for display (e.g., "Feb 15")
const formatDate = (dateString: string): string => {
  const date = new Date(dateString + 'T00:00:00');
  return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
};

// ── Stacked mode ──────────────────────────────────────────────────────────────
const types = computed(() => Object.keys(props.byType ?? {}));

// Merge all dates across types into a sorted unique list
const allDates = computed(() => {
  if (!props.byType) return [];
  const set = new Set<string>();
  Object.values(props.byType).forEach(arr => arr.forEach(d => set.add(d.date)));
  return [...set].sort();
});

// Build per-date stacked data: [{date, segments: [{type, count, color}], total}]
const stackedBars = computed(() => {
  if (!props.byType) return [];
  return allDates.value.map(date => {
    const segments = types.value.map((type, i) => {
      const entry = props.byType![type].find(d => d.date === date);
      return { type, count: entry?.count ?? 0, color: TYPE_COLORS[i % TYPE_COLORS.length] };
    });
    const total = segments.reduce((s, seg) => s + seg.count, 0);
    return { date, segments, total };
  });
});

const maxTotal = computed(() =>
  stackedBars.value.reduce((m, b) => Math.max(m, b.total), 1)
);

const getSegmentHeight = (count: number): string =>
  `${(count / maxTotal.value) * 100}%`;

// ── Simple mode (fallback) ────────────────────────────────────────────────────
const maxCount = computed(() =>
  props.data.length ? Math.max(...props.data.map(d => d.count), 1) : 1
);

const getBarHeight = (count: number): string =>
  `${(count / maxCount.value) * 100}%`;

const isStacked = computed(() => !!props.byType && types.value.length > 0);
</script>

<template>
  <div class="bg-white rounded-lg shadow p-6">
    <h2 class="text-xl font-bold text-gray-900 mb-6">{{ title ?? 'Search Volume' }}</h2>

    <!-- Empty state -->
    <div
      v-if="isStacked ? stackedBars.length === 0 : data.length === 0"
      class="text-center py-12 text-gray-500"
    >
      No data available
    </div>

    <template v-else>
      <!-- ── Stacked bar chart ── -->
      <div v-if="isStacked">
        <div class="flex gap-1 h-48">
          <div
            v-for="bar in stackedBars"
            :key="bar.date"
            class="flex-1 flex flex-col justify-end"
            :title="`${formatDate(bar.date)}: ${bar.total} searches`"
          >
            <div
              v-for="seg in [...bar.segments].reverse()"
              :key="seg.type"
              class="w-full transition-opacity hover:opacity-80"
              :class="[seg.color.bg, seg === bar.segments[0] ? 'rounded-t' : '']"
              :style="{ height: getSegmentHeight(seg.count) }"
              :title="`${seg.type}: ${seg.count}`"
            />
          </div>
        </div>

        <!-- X-axis -->
        <div class="flex gap-1 mt-1">
          <div
            v-for="bar in stackedBars"
            :key="bar.date"
            class="flex-1 text-center text-xs text-gray-400 truncate"
          >
            {{ formatDate(bar.date) }}
          </div>
        </div>

        <!-- Legend -->
        <div class="flex flex-wrap gap-4 mt-4">
          <div
            v-for="(type, i) in types"
            :key="type"
            class="flex items-center gap-1.5 text-sm text-gray-600"
          >
            <span
              class="inline-block w-3 h-3 rounded-sm"
              :class="TYPE_COLORS[i % TYPE_COLORS.length].bg"
            />
            {{ type }}
          </div>
        </div>
      </div>

      <!-- ── Simple bar chart (fallback) ── -->
      <div v-else>
        <div class="flex gap-2 h-48">
          <div
            v-for="(item, index) in data"
            :key="index"
            class="flex-1 flex flex-col justify-end"
          >
            <div
              class="w-full bg-indigo-500 hover:bg-indigo-600 transition-colors rounded-t"
              :style="{ height: getBarHeight(item.count) }"
              :title="`${formatDate(item.date)}: ${item.count} searches`"
            >
              <div class="text-xs font-semibold text-white text-center pt-1">
                {{ item.count }}
              </div>
            </div>
            <div class="text-xs text-gray-600 text-center mt-1">
              {{ formatDate(item.date) }}
            </div>
          </div>
        </div>
      </div>

      <div class="mt-2 text-xs text-gray-400 text-center">
        Last {{ isStacked ? allDates.length : data.length }} days
      </div>
    </template>
  </div>
</template>
