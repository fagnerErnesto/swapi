<script setup lang="ts">
// T082: MetricsCard component for displaying individual metrics
interface Props {
  title: string;
  value: string | number;
  subtitle?: string;
  color?: 'blue' | 'green' | 'orange' | 'red' | 'purple';
}

const props = withDefaults(defineProps<Props>(), {
  color: 'blue',
});

// Color mapping for Tailwind classes
const colorClasses = {
  blue: 'border-blue-500 bg-blue-50',
  green: 'border-green-500 bg-green-50',
  orange: 'border-orange-500 bg-orange-50',
  red: 'border-red-500 bg-red-50',
  purple: 'border-purple-500 bg-purple-50',
};

const textColorClasses = {
  blue: 'text-blue-700',
  green: 'text-green-700',
  orange: 'text-orange-700',
  red: 'text-red-700',
  purple: 'text-purple-700',
};
</script>

<template>
  <div 
    class="bg-white rounded-lg shadow p-6 border-l-4"
    :class="colorClasses[color]"
  >
    <div class="flex flex-col">
      <div class="text-sm font-medium text-gray-600 mb-2">
        {{ title }}
      </div>
      <div 
        class="text-3xl font-bold mb-1"
        :class="textColorClasses[color]"
      >
        {{ value }}
      </div>
      <div v-if="subtitle" class="text-xs text-gray-500">
        {{ subtitle }}
      </div>
    </div>
  </div>
</template>
