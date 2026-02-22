<script setup lang="ts">
// PopularQueriesTable component for displaying top queries
import { formatDuration } from '@/utils/formatDuration';
interface QueryData {
  query_string: string;
  search_type: string;
  search_count: number;
  avg_execution_time?: number;
}

interface Props {
  queries: QueryData[];
}

const props = defineProps<Props>();

// Limit to top 10 queries
const displayedQueries = props.queries.slice(0, 10);
</script>

<template>
  <div class="bg-white rounded-lg shadow p-6">
    <h2 class="text-xl font-bold text-gray-900 mb-6">Popular Queries</h2>
    
    <!-- Empty state -->
    <div v-if="queries.length === 0" class="text-center py-12 text-gray-500">
      No popular queries found
    </div>

    <!-- Table display -->
    <div v-else class="overflow-x-auto">
      <table class="min-w-full divide-y divide-gray-200">
        <thead>
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Rank
            </th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Query
            </th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Type
            </th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
              Search Count
            </th>
            <th 
              v-if="queries.some(q => q.avg_execution_time !== undefined)"
              class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
            >
              Avg Time
            </th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr 
            v-for="(query, index) in displayedQueries" 
            :key="index"
            class="hover:bg-gray-50"
          >
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ index + 1 }}
            </td>
            <td class="px-6 py-4 text-sm font-medium text-gray-900">
              {{ query.query_string }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-indigo-100 text-indigo-800">
                {{ query.search_type }}
              </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
              {{ query.search_count }}
            </td>
            <td 
              v-if="query.avg_execution_time !== undefined"
              class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"
            >
              {{ formatDuration(query.avg_execution_time) }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Show count if more than 10 -->
    <div v-if="queries.length > 10" class="mt-4 text-sm text-gray-500 text-center">
      Showing top 10 of {{ queries.length }} queries
    </div>
  </div>
</template>
