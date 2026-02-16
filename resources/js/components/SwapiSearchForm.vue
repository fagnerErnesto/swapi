<script setup lang="ts">
import { ref, computed } from 'vue';
import { useStore } from 'vuex';
import axios from 'axios';
import type { SearchType, SearchState, SwapiPaginatedResponse, SwapiPerson, SwapiFilm } from '@/types';

const store = useStore();

// Local state for input
const searchQuery = ref('');

// Computed properties from Vuex store
const searchType = computed(() => store.state.searchType);
const isLoading = computed(() => store.state.isLoading);
const canSearch = computed(() => searchQuery.value.trim() !== '' && !isLoading.value);

// Sample placeholders for Star Wars characters and films
const peoplePlaceholders = [
  'Luke Skywalker',
  'Darth Vader',
  'Leia Organa',
  'Han Solo',
  'Obi-Wan Kenobi',
  'Yoda',
  'Anakin Skywalker',
  'Chewbacca',
];

const filmPlaceholders = [
  'A New Hope',
  'The Empire Strikes Back',
  'Return of the Jedi',
  'The Phantom Menace',
  'Attack of the Clones',
  'Revenge of the Sith',
];

// Get random placeholder based on search type
const placeholder = computed(() => {
  if (searchType.value === 'people') {
    const randomIndex = Math.floor(Math.random() * peoplePlaceholders.length);
    return `e.g., ${peoplePlaceholders[randomIndex]}`;
  } else {
    const randomIndex = Math.floor(Math.random() * filmPlaceholders.length);
    return `e.g., ${filmPlaceholders[randomIndex]}`;
  }
});

// Handle search type change
const handleSearchTypeChange = (type: SearchType) => {
  store.dispatch('setSearchType', type);
  searchQuery.value = '';
};

// Perform search
const handleSearch = async () => {
  const query = searchQuery.value.trim();
  
  store.dispatch('setLoading', true);
  store.dispatch('setError', null);
  store.dispatch('setQuery', query);

  try {
    const endpoint = searchType.value === 'people' 
      ? '/api/v1/swapi/people' 
      : '/api/v1/swapi/films';
    
    const params: any = {
      limit: 10,
      page: 1,
    };
    
    // Add search parameter only if query exists
    if (query) {
      const paramName = searchType.value === 'people' ? 'name' : 'title';
      params[paramName] = query;
    }
    
    const response = await axios.get<SwapiPaginatedResponse<SwapiPerson | SwapiFilm>>(endpoint, {
      params,
    });

    if (response.data) {
      store.dispatch('setResults', {
        results: response.data.data || [],
        meta: response.data.meta || null,
      });
      
      if ((response.data.data || []).length === 0) {
        const message = query 
          ? `No ${searchType.value} found matching "${query}"`
          : `No ${searchType.value} found`;
        store.dispatch('setError', message);
      }
    }
  } catch (error: any) {
    console.error('Search error:', error);
    
    if (error.response?.status === 401) {
      store.dispatch('setError', 'You must be logged in to search');
    } else if (error.response?.data?.message) {
      store.dispatch('setError', error.response.data.message);
    } else {
      store.dispatch('setError', 'An error occurred while searching. Please try again.');
    }
  } finally {
    store.dispatch('setLoading', false);
  }
};

// Browse all without search query
const handleBrowseAll = () => {
  searchQuery.value = '';
  handleSearch();
};

// Handle Enter key press
const handleKeyPress = (event: KeyboardEvent) => {
  if (event.key === 'Enter') {
    handleSearch();
  }
};
</script>

<template>
  <div class="swapi-search-form w-full max-w-2xl mx-auto p-6 bg-white rounded-lg shadow-md">
    <!-- Title -->
    <h2 class="text-2xl font-bold text-gray-800 mb-6">What are you searching for?</h2>
    
    <!-- Radio buttons for search type -->
    <div class="flex gap-8 mb-6">
      <label class="flex items-center gap-2 cursor-pointer">
        <input
          type="radio"
          value="people"
          :checked="searchType === 'people'"
          @change="handleSearchTypeChange('people')"
          class="w-4 h-4 text-blue-600 focus:ring-blue-500 focus:ring-2"
        />
        <span class="text-gray-700 font-medium">People</span>
      </label>
      
      <label class="flex items-center gap-2 cursor-pointer">
        <input
          type="radio"
          value="films"
          :checked="searchType === 'films'"
          @change="handleSearchTypeChange('films')"
          class="w-4 h-4 text-blue-600 focus:ring-blue-500 focus:ring-2"
        />
        <span class="text-gray-700 font-medium">Films</span>
      </label>
    </div>
    
    <!-- Search input and button -->
    <div class="flex flex-col gap-3">
      <div class="flex gap-3">
        <input
          type="text"
          v-model="searchQuery"
          :placeholder="placeholder"
          @keypress="handleKeyPress"
          :disabled="isLoading"
          class="flex-1 px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent disabled:bg-gray-100 disabled:cursor-not-allowed"
        />
      </div>
      
      <button
          @click="handleSearch"
          :disabled="isLoading || !canSearch"
          class="px-6 py-2 bg-blue-600 text-white font-medium rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
        >
          {{ isLoading ? 'Searching...' : 'Search' }}
        </button>
    </div>
  </div>
</template>
