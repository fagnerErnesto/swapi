import { describe, it, expect, beforeEach } from 'vitest';
import { mount } from '@vue/test-utils';
import { createStore } from 'vuex';
import SearchResults from '@/components/SearchResults.vue';
import type { SearchState, SearchType } from '@/types';

const createMockStore = (initialState: Partial<SearchState> = {}) => {
  return createStore({
    state: {
      searchType: 'people' as SearchType,
      query: '',
      results: [],
      isLoading: false,
      error: null,
      meta: null,
      ...initialState,
    },
    mutations: {},
    actions: {},
    getters: {},
  });
};

describe('SearchResults.vue - Initial State', () => {
  it('renders without crashing', () => {
    const store = createMockStore();
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
      },
    });
    
    expect(wrapper.exists()).toBe(true);
  });

  it('shows nothing when no results and not loading', () => {
    const store = createMockStore();
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
      },
    });
    
    expect(wrapper.text()).not.toContain('Search Results');
    expect(wrapper.text()).not.toContain('Searching the galaxy');
  });
});

describe('SearchResults.vue - Loading State', () => {
  it('displays loading spinner when searching', () => {
    const store = createMockStore({ isLoading: true });
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
      },
    });
    
    expect(wrapper.text()).toContain('Searching the galaxy');
  });

  it('hides loading spinner when not searching', () => {
    const store = createMockStore({ isLoading: false });
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
      },
    });
    
    expect(wrapper.text()).not.toContain('Searching the galaxy');
  });
});

describe('SearchResults.vue - Error Display', () => {
  it('displays error message when error exists', () => {
    const store = createMockStore({ error: 'Failed to fetch data' });
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
      },
    });
    
    expect(wrapper.text()).toContain('Failed to fetch data');
  });

  it('hides error message when no error', () => {
    const store = createMockStore({ error: null });
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
      },
    });
    
    expect(wrapper.find('.bg-red-50').exists()).toBe(false);
  });
});

describe('SearchResults.vue - No Results Message', () => {
  it('shows no results message when query exists but no results', () => {
    const store = createMockStore({
      query: 'NonexistentCharacter',
      results: [],
      isLoading: false,
      error: null,
    });
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
      },
    });
    
    expect(wrapper.text()).toContain('No people found matching "NonexistentCharacter"');
  });

  it('shows correct search type in no results message', () => {
    const store = createMockStore({
      searchType: 'films',
      query: 'NonexistentFilm',
      results: [],
      isLoading: false,
      error: null,
    });
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
      },
    });
    
    expect(wrapper.text()).toContain('No films found matching "NonexistentFilm"');
  });
});

describe('SearchResults.vue - People Results Display', () => {
  it('displays person results correctly', () => {
    const store = createMockStore({
      searchType: 'people',
      results: [
        {
          uid: '1',
          name: 'Luke Skywalker',
          gender: 'male',
          birth_year: '19BBY',
          height: '172',
          mass: '77',
          hair_color: 'blond',
          eye_color: 'blue',
          url: 'https://swapi.tech/api/people/1',
        },
      ],
      meta: { total: 1, per_page: 10, current_page: 1, last_page: 1 },
    });
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
      },
    });
    
    expect(wrapper.text()).toContain('Search Results');
    expect(wrapper.text()).toContain('1 result');
    expect(wrapper.text()).toContain('Luke Skywalker');
    expect(wrapper.text()).toContain('Gender');
    expect(wrapper.text()).toContain('male');
    expect(wrapper.text()).toContain('Birth Year');
    expect(wrapper.text()).toContain('19BBY');
  });

  it('displays multiple person results', () => {
    const store = createMockStore({
      searchType: 'people',
      results: [
        { uid: '1', name: 'Luke Skywalker', url: 'test', gender: 'male' },
        { uid: '2', name: 'Han Solo', url: 'test', gender: 'male' },
        { uid: '3', name: 'Leia Organa', url: 'test', gender: 'female' },
      ],
      meta: { total: 3, per_page: 10, current_page: 1, last_page: 1 },
    });
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
      },
    });
    
    expect(wrapper.text()).toContain('3 results');
    expect(wrapper.text()).toContain('Luke Skywalker');
    expect(wrapper.text()).toContain('Han Solo');
    expect(wrapper.text()).toContain('Leia Organa');
  });
});

describe('SearchResults.vue - Films Results Display', () => {
  it('displays film results correctly', () => {
    const store = createMockStore({
      searchType: 'films',
      results: [
        {
          uid: '1',
          title: 'A New Hope',
          episode_id: 4,
          director: 'George Lucas',
          producer: 'Gary Kurtz, Rick McCallum',
          release_date: '1977-05-25',
          url: 'https://swapi.tech/api/films/1',
        },
      ],
      meta: { total: 1, per_page: 10, current_page: 1, last_page: 1 },
    });
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
      },
    });
    
    expect(wrapper.text()).toContain('Search Results');
    expect(wrapper.text()).toContain('A New Hope');
    expect(wrapper.text()).toContain('Episode 4');
    expect(wrapper.text()).toContain('George Lucas');
  });

  it('displays opening crawl when available', () => {
    const store = createMockStore({
      searchType: 'films',
      results: [
        {
          uid: '1',
          title: 'A New Hope',
          opening_crawl: 'It is a period of civil war...',
          url: 'https://swapi.tech/api/films/1',
        },
      ],
      meta: { total: 1, per_page: 10, current_page: 1, last_page: 1 },
    });
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
      },
    });
    
    expect(wrapper.text()).toContain('It is a period of civil war...');
  });
});

describe('SearchResults.vue - Pagination Info', () => {
  it('displays pagination info when multiple pages exist', () => {
    const store = createMockStore({
      results: [{ uid: '1', name: 'Luke', url: 'test' }],
      meta: { total: 25, per_page: 10, current_page: 2, last_page: 3 },
    });
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
      },
    });
    
    expect(wrapper.text()).toContain('Page 2 of 3');
  });

  it('hides pagination info when only one page', () => {
    const store = createMockStore({
      results: [{ uid: '1', name: 'Luke', url: 'test' }],
      meta: { total: 5, per_page: 10, current_page: 1, last_page: 1 },
    });
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
      },
    });
    
    expect(wrapper.text()).not.toContain('Page 1 of 1');
  });
});
