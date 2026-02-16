import { createStore } from 'vuex';
import type { SearchState, SearchType, SwapiPerson, SwapiFilm } from '@/types';

const store = createStore({
  state: {
    searchType: 'people',
    query: '',
    results: [],
    displayedCount: 10,
    itemsPerPage: 10,
    isLoading: false,
    error: null,
    meta: null,
  },
  
  mutations: {
    SET_SEARCH_TYPE(state, searchType: SearchType) {
      state.searchType = searchType;
    },
    
    SET_QUERY(state, query: string) {
      state.query = query;
    },
    
    SET_LOADING(state, isLoading: boolean) {
      state.isLoading = isLoading;
    },
    
    SET_RESULTS(state, results: Array<SwapiPerson | SwapiFilm>) {
      state.results = results;
      state.displayedCount = Math.min(state.itemsPerPage, results.length);
    },
    
    APPEND_RESULTS(state, results: Array<SwapiPerson | SwapiFilm>) {
      state.results = [...state.results, ...results];
      state.displayedCount = state.results.length;
    },
    
    SET_META(state, meta: SearchState['meta']) {
      state.meta = meta;
    },
    
    SET_ERROR(state, error: string | null) {
      state.error = error;
    },
    
    INCREASE_DISPLAYED_COUNT(state) {
      state.displayedCount = Math.min(
        state.displayedCount + state.itemsPerPage,
        state.results.length
      );
    },
    
    RESET_DISPLAYED_COUNT(state) {
      state.displayedCount = Math.min(state.itemsPerPage, state.results.length);
    },
    
    CLEAR_RESULTS(state) {
      state.results = [];
      state.displayedCount = 0;
      state.meta = null;
      state.error = null;
    },
  },
  
  actions: {
    setSearchType({ commit, dispatch }, searchType: SearchType) {
      commit('SET_SEARCH_TYPE', searchType);
      dispatch('clearResults');
    },
    
    setQuery({ commit }, query: string) {
      commit('SET_QUERY', query);
    },
    
    setLoading({ commit }, isLoading: boolean) {
      commit('SET_LOADING', isLoading);
    },
    
    setResults({ commit }, payload: { results: Array<SwapiPerson | SwapiFilm>; meta: SearchState['meta'] }) {
      commit('SET_RESULTS', payload.results);
      commit('SET_META', payload.meta);
      commit('RESET_DISPLAYED_COUNT');
    },
    
    appendResults({ commit }, payload: { results: Array<SwapiPerson | SwapiFilm>; meta: SearchState['meta'] }) {
      commit('APPEND_RESULTS', payload.results);
      commit('SET_META', payload.meta);
    },
    
    setError({ commit }, error: string | null) {
      commit('SET_ERROR', error);
    },
    
    loadMore({ commit, state }) {
      if (state.displayedCount < state.results.length) {
        commit('INCREASE_DISPLAYED_COUNT');
      }
    },
    
    clearResults({ commit }) {
      commit('CLEAR_RESULTS');
      commit('SET_QUERY', '');
    },
  },
  
  getters: {
    hasResults: (state) => state.results.length > 0,
    
    resultCount: (state) => state.results.length,
    
    displayedResults: (state) => state.results.slice(0, state.displayedCount),
    
    hasMoreResults: (state) => state.displayedCount < state.results.length,
    
    isSearching: (state) => state.isLoading,
    
    hasError: (state) => state.error !== null,
  },
});

export default store;
