<script setup lang="ts">
import { computed, ref, onMounted, onUnmounted } from 'vue';
import { useStore } from 'vuex';
import axios from 'axios';
import type { SearchState, SwapiPerson, SwapiFilm, SwapiPaginatedResponse } from '@/types';
import PersonDetail from './PersonDetail.vue';
import FilmDetail from './FilmDetail.vue';

const store = useStore();
const scrollContainer = ref<HTMLElement | null>(null);
const isLoadingMore = ref(false);
const selectedPerson = ref<SwapiPerson | null>(null);
const selectedFilm = ref<SwapiFilm | null>(null);
const isPersonDetailOpen = ref(false);
const isFilmDetailOpen = ref(false);

const searchType = computed(() => store.state.searchType);
const displayedResults = computed(() => store.getters.displayedResults);
const totalResults = computed(() => store.getters.resultCount);
const isLoading = computed(() => store.state.isLoading);
const error = computed(() => store.state.error);
const query = computed(() => store.state.query);
const hasMoreResults = computed(() => store.getters.hasMoreResults);
const meta = computed(() => store.state.meta);

// Type guard functions
const isPerson = (result: SwapiPerson | SwapiFilm): result is SwapiPerson => {
  return 'name' in result;
};

const isFilm = (result: SwapiPerson | SwapiFilm): result is SwapiFilm => {
  return 'title' in result;
};

// Modal handlers
const showPersonDetail = (person: SwapiPerson) => {
  selectedPerson.value = person;
  isPersonDetailOpen.value = true;
};

const showFilmDetail = (film: SwapiFilm) => {
  selectedFilm.value = film;
  isFilmDetailOpen.value = true;
};

const closePersonDetail = () => {
  isPersonDetailOpen.value = false;
  setTimeout(() => {
    selectedPerson.value = null;
  }, 300);
};

const closeFilmDetail = () => {
  isFilmDetailOpen.value = false;
  setTimeout(() => {
    selectedFilm.value = null;
  }, 300);
};

// Handle opening film from person details
const handleOpenFilmFromPerson = (film: SwapiFilm) => {
  // Close person detail modal first
  closePersonDetail();
  // Small delay to allow person modal to close before opening film modal
  setTimeout(() => {
    showFilmDetail(film);
  }, 300);
};

// Handle opening person from film details
const handleOpenPersonFromFilm = (person: SwapiPerson) => {
  // Close film detail modal first
  closeFilmDetail();
  // Small delay to allow film modal to close before opening person modal
  setTimeout(() => {
    showPersonDetail(person);
  }, 300);
};

// Check if we can load more from server
const canLoadMoreFromServer = computed(() => {
  if (!meta.value) return false;
  return meta.value.current_page < meta.value.last_page;
});

// Infinite scroll handler
const handleScroll = () => {
  if (!scrollContainer.value || isLoadingMore.value || isLoading.value) {
    return;
  }

  const container = scrollContainer.value;
  const scrollTop = container.scrollTop;
  const scrollHeight = container.scrollHeight;
  const clientHeight = container.clientHeight;

  // Load more when scrolled to 80% of the content
  const threshold = 0.8;
  if (scrollTop + clientHeight >= scrollHeight * threshold) {
    loadMore();
  }
};

// Load more results
const loadMore = async () => {
  if (isLoadingMore.value || isLoading.value) {
    return;
  }

  // If we have a search query, use client-side pagination (show more from existing results)
  if (query.value && hasMoreResults.value) {
    isLoadingMore.value = true;
    await new Promise(resolve => setTimeout(resolve, 300));
    store.dispatch('loadMore');
    isLoadingMore.value = false;
    return;
  }

  // For list all (no query), fetch next page from server
  if (!query.value && canLoadMoreFromServer.value && meta.value) {
    isLoadingMore.value = true;

    try {
      const endpoint = searchType.value === 'people' 
        ? '/api/v1/swapi/people' 
        : '/api/v1/swapi/films';
      
      const nextPage = meta.value.current_page + 1;
      
      const response = await axios.get<SwapiPaginatedResponse<SwapiPerson | SwapiFilm>>(endpoint, {
        params: {
          page: nextPage,
          limit: 10,
        },
      });

      if (response.data && response.data.data) {
        store.dispatch('appendResults', {
          results: response.data.data,
          meta: response.data.meta,
        });
      }
    } catch (error: any) {
      console.error('Load more error:', error);
      store.dispatch('setError', 'Failed to load more results');
    } finally {
      isLoadingMore.value = false;
    }
  }
};

onMounted(() => {
  if (scrollContainer.value) {
    scrollContainer.value.addEventListener('scroll', handleScroll);
  }
});

onUnmounted(() => {
  if (scrollContainer.value) {
    scrollContainer.value.removeEventListener('scroll', handleScroll);
  }
});
</script>

<template>
  <div 
    ref="scrollContainer"
    class="search-results p-4 bg-white rounded-lg border border-gray-200 shadow-sm hover:shadow-md transition-shadow h-full overflow-y-auto"
    style="max-height: calc(100vh - 200px);"
  >
    <h2 class="text-2xl font-bold text-gray-800 mb-6">Results</h2>
    <hr />
    <!-- Error message -->
    <div v-if="error" class="mb-4 p-4 bg-red-50 border border-red-200 rounded-md">
      <p class="text-red-800 text-sm">{{ error }}</p>
    </div>
    
    <!-- Loading state -->
    <div v-if="isLoading" class="text-center py-8">
      <div class="inline-block animate-spin rounded-full h-12 w-12 border-4 border-blue-500 border-t-transparent"></div>
      <p class="mt-4 text-gray-600">Searching the galaxy...</p>
    </div>
    
    <!-- No results message -->
    <div v-else-if="!isLoading && displayedResults.length === 0 && !error" class="text-center py-8">
      <p class="mt-4 text-gray-600">There are zero matches</p>
      <p class="mt-4 text-gray-600">Use the form search for People or Films</p>
    </div>
    
    <!-- Search results -->
    <div v-else-if="displayedResults.length > 0" class="mt-6">
      <div class="flex justify-between items-center mb-4">
        <h3 class="text-lg font-semibold text-gray-800">
          Search Results
          <span class="text-sm font-normal text-gray-600 ml-2">
            (Showing {{ displayedResults.length }} of {{ totalResults }} {{ totalResults === 1 ? 'result' : 'results' }})
          </span>
        </h3>
      </div>
      
      <div class="space-y-3">
        <!-- People results -->
        <template v-if="searchType === 'people'">
          <div
            v-for="result in displayedResults"
            :key="result.uid"
            class="p-4 border-b border-gray-200 hover:bg-gray-50 rounded-lg transition-colors"
          >
            <template v-if="isPerson(result)">
              <div class="flex justify-between items-center">
                <h4 class="font-semibold text-gray-900 text-lg">{{ result.name }}</h4>
                <button
                  @click="showPersonDetail(result)"
                  class="px-4 py-2 bg-green-600 text-white text-sm font-medium rounded-lg hover:bg-green-700 transition-colors"
                >
                  SEE DETAILS
                </button>
              </div>
            </template>
          </div>
        </template>
        
        <!-- Films results -->
        <template v-else>
          <div
            v-for="result in displayedResults"
            :key="result.uid"
            class="p-4 border-b border-gray-200 hover:bg-gray-50 rounded-lg transition-colors"
          >
            <template v-if="isFilm(result)">
              <div class="flex justify-between items-center">
                <div class="flex items-center gap-3">
                  <h4 class="font-semibold text-gray-900 text-lg">{{ result.title }}</h4>
                  <span v-if="result.episode_id" class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded">
                    Episode {{ result.episode_id }}
                  </span>
                </div>
                <button
                  @click="showFilmDetail(result)"
                  class="px-4 py-2 bg-green-600 text-white text-sm font-medium rounded-lg hover:bg-green-700 transition-colors flex-shrink-0"
                >
                  SEE DETAILS
                </button>
              </div>
            </template>
          </div>
        </template>
      </div>
      
      <!-- Loading more indicator -->
      <div v-if="isLoadingMore" class="text-center py-6">
        <div class="inline-block animate-spin rounded-full h-8 w-8 border-3 border-blue-500 border-t-transparent"></div>
        <p class="mt-2 text-sm text-gray-600">Loading more...</p>
      </div>
      
      <!-- No more results indicator -->
      <div v-else-if="!hasMoreResults && !canLoadMoreFromServer" class="text-center py-6">
        <p class="text-sm text-gray-500">✨ That's all folks! No more results to load.</p>
      </div>
      
      <!-- Pagination info -->
      <div v-if="meta && meta.last_page > 1" class="mt-6 text-center text-sm text-gray-600">
        Page {{ meta.current_page }} of {{ meta.last_page }}
      </div>
    </div>

    <!-- Detail Modals -->
    <PersonDetail
      v-if="selectedPerson"
      :person="selectedPerson"
      :is-open="isPersonDetailOpen"
      @close="closePersonDetail"
      @open-film="handleOpenFilmFromPerson"
    />
    
    <FilmDetail
      v-if="selectedFilm"
      :film="selectedFilm"
      :is-open="isFilmDetailOpen"
      @close="closeFilmDetail"
      @open-person="handleOpenPersonFromFilm"
    />
  </div>
</template>
