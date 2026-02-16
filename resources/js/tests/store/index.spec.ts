import { describe, it, expect, beforeEach } from 'vitest';
import { createStore } from 'vuex';
import type { SearchState, SearchType } from '@/types';

// Create a fresh store instance for each test
const createTestStore = () => {
  return createStore({
    state: {
      searchType: 'people' as SearchType,
      query: '',
      results: [],
      isLoading: false,
      error: null,
      meta: null,
    },
    
    mutations: {
      SET_SEARCH_TYPE(state: any, searchType: SearchType) {
        state.searchType = searchType;
      },
      
      SET_QUERY(state: any, query: string) {
        state.query = query;
      },
      
      SET_LOADING(state: any, isLoading: boolean) {
        state.isLoading = isLoading;
      },
      
      SET_RESULTS(state: any, results: any[]) {
        state.results = results;
      },
      
      SET_META(state: any, meta: any) {
        state.meta = meta;
      },
      
      SET_ERROR(state: any, error: string | null) {
        state.error = error;
      },
      
      CLEAR_RESULTS(state: any) {
        state.results = [];
        state.meta = null;
        state.error = null;
      },
    },
    
    actions: {
      setSearchType({ commit, dispatch }: any, searchType: SearchType) {
        commit('SET_SEARCH_TYPE', searchType);
        dispatch('clearResults');
      },
      
      setQuery({ commit }: any, query: string) {
        commit('SET_QUERY', query);
      },
      
      setLoading({ commit }: any, isLoading: boolean) {
        commit('SET_LOADING', isLoading);
      },
      
      setResults({ commit }: any, payload: any) {
        commit('SET_RESULTS', payload.results);
        commit('SET_META', payload.meta);
      },
      
      setError({ commit }: any, error: string | null) {
        commit('SET_ERROR', error);
      },
      
      clearResults({ commit }: any) {
        commit('CLEAR_RESULTS');
        commit('SET_QUERY', '');
      },
    },
    
    getters: {
      hasResults: (state: any) => state.results.length > 0,
      resultCount: (state: any) => state.results.length,
      isSearching: (state: any) => state.isLoading,
      hasError: (state: any) => state.error !== null,
    },
  });
};

describe('Vuex Store - Initial State', () => {
  it('initializes with people search type', () => {
    const store = createTestStore();
    expect(store.state.searchType).toBe('people');
  });

  it('initializes with empty query', () => {
    const store = createTestStore();
    expect(store.state.query).toBe('');
  });

  it('initializes with empty results', () => {
    const store = createTestStore();
    expect(store.state.results).toEqual([]);
  });

  it('initializes with loading false', () => {
    const store = createTestStore();
    expect(store.state.isLoading).toBe(false);
  });

  it('initializes with no error', () => {
    const store = createTestStore();
    expect(store.state.error).toBeNull();
  });

  it('initializes with no meta', () => {
    const store = createTestStore();
    expect(store.state.meta).toBeNull();
  });
});

describe('Vuex Store - Search Type Management', () => {
  it('changes search type to films', () => {
    const store = createTestStore();
    store.dispatch('setSearchType', 'films');
    expect(store.state.searchType).toBe('films');
  });

  it('clears results when changing search type', () => {
    const store = createTestStore();
    store.commit('SET_RESULTS', [{ uid: '1', name: 'Luke' }]);
    store.commit('SET_QUERY', 'Luke');
    
    store.dispatch('setSearchType', 'films');
    
    expect(store.state.results).toEqual([]);
    expect(store.state.query).toBe('');
  });
});

describe('Vuex Store - Query Management', () => {
  it('sets search query', () => {
    const store = createTestStore();
    store.dispatch('setQuery', 'Han Solo');
    expect(store.state.query).toBe('Han Solo');
  });

  it('updates query when changed', () => {
    const store = createTestStore();
    store.dispatch('setQuery', 'Luke');
    store.dispatch('setQuery', 'Vader');
    expect(store.state.query).toBe('Vader');
  });
});

describe('Vuex Store - Loading State', () => {
  it('sets loading to true', () => {
    const store = createTestStore();
    store.dispatch('setLoading', true);
    expect(store.state.isLoading).toBe(true);
  });

  it('sets loading to false', () => {
    const store = createTestStore();
    store.commit('SET_LOADING', true);
    store.dispatch('setLoading', false);
    expect(store.state.isLoading).toBe(false);
  });
});

describe('Vuex Store - Results Management', () => {
  it('sets search results with meta', () => {
    const store = createTestStore();
    const results = [
      { uid: '1', name: 'Luke Skywalker' },
      { uid: '2', name: 'Han Solo' },
    ];
    const meta = { total: 2, per_page: 10, current_page: 1, last_page: 1 };
    
    store.dispatch('setResults', { results, meta });
    
    expect(store.state.results).toEqual(results);
    expect(store.state.meta).toEqual(meta);
  });

  it('clears results', () => {
    const store = createTestStore();
    store.commit('SET_RESULTS', [{ uid: '1', name: 'Luke' }]);
    store.commit('SET_META', { total: 1, per_page: 10, current_page: 1, last_page: 1 });
    store.commit('SET_ERROR', 'Test error');
    
    store.dispatch('clearResults');
    
    expect(store.state.results).toEqual([]);
    expect(store.state.meta).toBeNull();
    expect(store.state.error).toBeNull();
    expect(store.state.query).toBe('');
  });
});

describe('Vuex Store - Error Management', () => {
  it('sets error message', () => {
    const store = createTestStore();
    store.dispatch('setError', 'Search failed');
    expect(store.state.error).toBe('Search failed');
  });

  it('clears error message', () => {
    const store = createTestStore();
    store.commit('SET_ERROR', 'Some error');
    store.dispatch('setError', null);
    expect(store.state.error).toBeNull();
  });
});

describe('Vuex Store - Getters', () => {
  it('hasResults returns false when no results', () => {
    const store = createTestStore();
    expect(store.getters.hasResults).toBe(false);
  });

  it('hasResults returns true when results exist', () => {
    const store = createTestStore();
    store.commit('SET_RESULTS', [{ uid: '1', name: 'Luke' }]);
    expect(store.getters.hasResults).toBe(true);
  });

  it('resultCount returns correct count', () => {
    const store = createTestStore();
    store.commit('SET_RESULTS', [
      { uid: '1', name: 'Luke' },
      { uid: '2', name: 'Han' },
      { uid: '3', name: 'Leia' },
    ]);
    expect(store.getters.resultCount).toBe(3);
  });

  it('isSearching returns loading state', () => {
    const store = createTestStore();
    expect(store.getters.isSearching).toBe(false);
    
    store.commit('SET_LOADING', true);
    expect(store.getters.isSearching).toBe(true);
  });

  it('hasError returns false when no error', () => {
    const store = createTestStore();
    expect(store.getters.hasError).toBe(false);
  });

  it('hasError returns true when error exists', () => {
    const store = createTestStore();
    store.commit('SET_ERROR', 'Some error');
    expect(store.getters.hasError).toBe(true);
  });
});
