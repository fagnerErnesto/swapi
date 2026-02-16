import { describe, it, expect, beforeEach } from 'vitest';
import { mount } from '@vue/test-utils';
import { createStore } from 'vuex';
import SearchResults from '@/components/SearchResults.vue';
import PersonDetail from '@/components/PersonDetail.vue';
import FilmDetail from '@/components/FilmDetail.vue';
import type { SearchState, SearchType } from '@/types';

const createMockStore = (initialState: Partial<SearchState> = {}) => {
  return createStore({
    state: {
      searchType: 'people' as SearchType,
      query: '',
      results: [],
      displayedCount: 10,
      isLoading: false,
      error: null,
      meta: null,
      ...initialState,
    },
    mutations: {},
    actions: {
      loadMore: () => {},
      appendResults: () => {},
      setError: () => {},
    },
    getters: {
      displayedResults: (state) => state.results.slice(0, state.displayedCount),
      resultCount: (state) => state.results.length,
      hasMoreResults: (state) => state.displayedCount < state.results.length,
    },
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
      error: 'No people found matching "NonexistentCharacter"',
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
      error: 'No films found matching "NonexistentFilm"',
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
  it('displays person results with SEE DETAILS button', () => {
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
      displayedCount: 10,
      meta: { total: 1, per_page: 10, current_page: 1, last_page: 1 },
    });
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
      },
    });
    
    expect(wrapper.text()).toContain('Search Results');
    expect(wrapper.text()).toContain('Showing 1 of 1 result');
    expect(wrapper.text()).toContain('Luke Skywalker');
    expect(wrapper.text()).toContain('SEE DETAILS');
    
    // Should not show detailed info in list
    expect(wrapper.text()).not.toContain('Gender');
    expect(wrapper.text()).not.toContain('Birth Year');
  });

  it('displays multiple person results with simplified list view', () => {
    const store = createMockStore({
      searchType: 'people',
      results: [
        { uid: '1', name: 'Luke Skywalker', url: 'test', gender: 'male' },
        { uid: '2', name: 'Han Solo', url: 'test', gender: 'male' },
        { uid: '3', name: 'Leia Organa', url: 'test', gender: 'female' },
      ],
      displayedCount: 10,
      meta: { total: 3, per_page: 10, current_page: 1, last_page: 1 },
    });
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
      },
    });
    
    expect(wrapper.text()).toContain('Showing 3 of 3 results');
    expect(wrapper.text()).toContain('Luke Skywalker');
    expect(wrapper.text()).toContain('Han Solo');
    expect(wrapper.text()).toContain('Leia Organa');
    
    // Should have three SEE DETAILS buttons
    const detailButtons = wrapper.findAll('button').filter(btn => btn.text() === 'SEE DETAILS');
    expect(detailButtons).toHaveLength(3);
  });
});

describe('SearchResults.vue - Films Results Display', () => {
  it('displays film results with SEE DETAILS button', () => {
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
      displayedCount: 10,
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
    expect(wrapper.text()).toContain('SEE DETAILS');
    
    // Should not show detailed info in list
    expect(wrapper.text()).not.toContain('Director');
    expect(wrapper.text()).not.toContain('George Lucas');
  });

  it('does not display opening crawl in list view', () => {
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
      displayedCount: 10,
      meta: { total: 1, per_page: 10, current_page: 1, last_page: 1 },
    });
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
      },
    });
    
    // Opening crawl should only appear in detail modal, not in list
    expect(wrapper.text()).not.toContain('It is a period of civil war...');
  });
});

describe('SearchResults.vue - Pagination Info', () => {
  it('displays pagination info when multiple pages exist', () => {
    const store = createMockStore({
      results: [{ uid: '1', name: 'Luke', url: 'test' }],
      displayedCount: 10,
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
      displayedCount: 10,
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

describe('SearchResults.vue - Person Detail Modal', () => {
  it('opens PersonDetail modal when SEE DETAILS button is clicked', async () => {
    const store = createMockStore({
      searchType: 'people',
      results: [
        {
          uid: '1',
          name: 'Luke Skywalker',
          gender: 'male',
          url: 'https://swapi.tech/api/people/1',
        },
      ],
      displayedCount: 10,
      meta: { total: 1, per_page: 10, current_page: 1, last_page: 1 },
    });
    
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
        stubs: {
          Teleport: true,
        },
      },
      attachTo: document.body,
    });
    
    const detailButton = wrapper.findAll('button').find(btn => btn.text() === 'SEE DETAILS');
    expect(detailButton).toBeDefined();
    
    await detailButton!.trigger('click');
    
    // PersonDetail component should be rendered
    const personDetail = wrapper.findComponent(PersonDetail);
    expect(personDetail.exists()).toBe(true);
    expect(personDetail.props('isOpen')).toBe(true);
    expect(personDetail.props('person').name).toBe('Luke Skywalker');
    
    wrapper.unmount();
  });

  it('closes PersonDetail modal when close event is emitted', async () => {
    const store = createMockStore({
      searchType: 'people',
      results: [
        {
          uid: '1',
          name: 'Luke Skywalker',
          url: 'https://swapi.tech/api/people/1',
        },
      ],
      displayedCount: 10,
    });
    
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
        stubs: {
          Teleport: true,
        },
      },
      attachTo: document.body,
    });
    
    const detailButton = wrapper.findAll('button').find(btn => btn.text() === 'SEE DETAILS');
    await detailButton!.trigger('click');
    
    let personDetail = wrapper.findComponent(PersonDetail);
    expect(personDetail.props('isOpen')).toBe(true);
    
    // Emit close event
    await personDetail.vm.$emit('close');
    await wrapper.vm.$nextTick();
    
    personDetail = wrapper.findComponent(PersonDetail);
    expect(personDetail.props('isOpen')).toBe(false);
    
    wrapper.unmount();
  });

  it('displays correct person data in modal', async () => {
    const testPerson = {
      uid: '1',
      name: 'Darth Vader',
      gender: 'male',
      birth_year: '41.9BBY',
      height: '202',
      url: 'https://swapi.tech/api/people/1',
    };
    
    const store = createMockStore({
      searchType: 'people',
      results: [testPerson],
      displayedCount: 10,
    });
    
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
        stubs: {
          Teleport: true,
        },
      },
      attachTo: document.body,
    });
    
    const detailButton = wrapper.findAll('button').find(btn => btn.text() === 'SEE DETAILS');
    await detailButton!.trigger('click');
    
    const personDetail = wrapper.findComponent(PersonDetail);
    expect(personDetail.props('person')).toEqual(testPerson);
    
    wrapper.unmount();
  });
});

describe('SearchResults.vue - Film Detail Modal', () => {
  it('opens FilmDetail modal when SEE DETAILS button is clicked', async () => {
    const store = createMockStore({
      searchType: 'films',
      results: [
        {
          uid: '1',
          title: 'The Empire Strikes Back',
          episode_id: 5,
          url: 'https://swapi.tech/api/films/1',
        },
      ],
      displayedCount: 10,
      meta: { total: 1, per_page: 10, current_page: 1, last_page: 1 },
    });
    
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
        stubs: {
          Teleport: true,
        },
      },
      attachTo: document.body,
    });
    
    const detailButton = wrapper.findAll('button').find(btn => btn.text() === 'SEE DETAILS');
    expect(detailButton).toBeDefined();
    
    await detailButton!.trigger('click');
    
    // FilmDetail component should be rendered
    const filmDetail = wrapper.findComponent(FilmDetail);
    expect(filmDetail.exists()).toBe(true);
    expect(filmDetail.props('isOpen')).toBe(true);
    expect(filmDetail.props('film').title).toBe('The Empire Strikes Back');
    
    wrapper.unmount();
  });

  it('closes FilmDetail modal when close event is emitted', async () => {
    const store = createMockStore({
      searchType: 'films',
      results: [
        {
          uid: '1',
          title: 'Return of the Jedi',
          url: 'https://swapi.tech/api/films/1',
        },
      ],
      displayedCount: 10,
    });
    
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
        stubs: {
          Teleport: true,
        },
      },
      attachTo: document.body,
    });
    
    const detailButton = wrapper.findAll('button').find(btn => btn.text() === 'SEE DETAILS');
    await detailButton!.trigger('click');
    
    let filmDetail = wrapper.findComponent(FilmDetail);
    expect(filmDetail.props('isOpen')).toBe(true);
    
    // Emit close event
    await filmDetail.vm.$emit('close');
    await wrapper.vm.$nextTick();
    
    filmDetail = wrapper.findComponent(FilmDetail);
    expect(filmDetail.props('isOpen')).toBe(false);
    
    wrapper.unmount();
  });

  it('displays correct film data in modal', async () => {
    const testFilm = {
      uid: '1',
      title: 'A New Hope',
      episode_id: 4,
      director: 'George Lucas',
      opening_crawl: 'It is a period of civil war...',
      url: 'https://swapi.tech/api/films/1',
    };
    
    const store = createMockStore({
      searchType: 'films',
      results: [testFilm],
      displayedCount: 10,
    });
    
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
        stubs: {
          Teleport: true,
        },
      },
      attachTo: document.body,
    });
    
    const detailButton = wrapper.findAll('button').find(btn => btn.text() === 'SEE DETAILS');
    await detailButton!.trigger('click');
    
    const filmDetail = wrapper.findComponent(FilmDetail);
    expect(filmDetail.props('film')).toEqual(testFilm);
    
    wrapper.unmount();
  });
});

describe('SearchResults.vue - SEE DETAILS Button Styling', () => {
  it('has green background on SEE DETAILS button', () => {
    const store = createMockStore({
      searchType: 'people',
      results: [
        { uid: '1', name: 'Luke', url: 'test' },
      ],
      displayedCount: 10,
    });
    
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
      },
    });
    
    const detailButton = wrapper.findAll('button').find(btn => btn.text() === 'SEE DETAILS');
    expect(detailButton!.classes()).toContain('bg-green-600');
  });

  it('has correct button text', () => {
    const store = createMockStore({
      searchType: 'films',
      results: [
        { uid: '1', title: 'Star Wars', url: 'test' },
      ],
      displayedCount: 10,
    });
    
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
      },
    });
    
    const detailButton = wrapper.findAll('button').find(btn => btn.text() === 'SEE DETAILS');
    expect(detailButton!.text()).toBe('SEE DETAILS');
  });
});

describe('SearchResults.vue - Film Navigation from Person Details', () => {
  it('should handle openFilm event from PersonDetail', async () => {
    const store = createMockStore({
      searchType: 'people',
      results: [
        {
          uid: '1',
          name: 'Luke Skywalker',
          url: 'https://swapi.tech/api/people/1',
        },
      ],
      displayedCount: 10,
    });
    
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
        stubs: {
          Teleport: true,
        },
      },
      attachTo: document.body,
    });
    
    const detailButton = wrapper.findAll('button').find(btn => btn.text() === 'SEE DETAILS');
    await detailButton!.trigger('click');
    
    // PersonDetail should be open
    let personDetail = wrapper.findComponent(PersonDetail);
    expect(personDetail.props('isOpen')).toBe(true);
    
    // Emit openFilm event
    const mockFilm = {
      uid: '1',
      title: 'A New Hope',
      episode_id: 4,
      url: 'https://swapi.tech/api/films/1',
    };
    
    await personDetail.vm.$emit('openFilm', mockFilm);
    await wrapper.vm.$nextTick();
    
    // PersonDetail should be closed
    personDetail = wrapper.findComponent(PersonDetail);
    expect(personDetail.props('isOpen')).toBe(false);
    
    wrapper.unmount();
  });

  it('should open FilmDetail modal after PersonDetail closes when film is clicked', async () => {
    const store = createMockStore({
      searchType: 'people',
      results: [
        {
          uid: '1',
          name: 'Luke Skywalker',
          url: 'https://swapi.tech/api/people/1',
        },
      ],
      displayedCount: 10,
    });
    
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
        stubs: {
          Teleport: true,
        },
      },
      attachTo: document.body,
    });
    
    const detailButton = wrapper.findAll('button').find(btn => btn.text() === 'SEE DETAILS');
    await detailButton!.trigger('click');
    
    const mockFilm = {
      uid: '1',
      title: 'A New Hope',
      episode_id: 4,
      url: 'https://swapi.tech/api/films/1',
    };
    
    const personDetail = wrapper.findComponent(PersonDetail);
    await personDetail.vm.$emit('openFilm', mockFilm);
    await wrapper.vm.$nextTick();
    
    // Wait for the transition delay (300ms)
    await new Promise(resolve => setTimeout(resolve, 350));
    await wrapper.vm.$nextTick();
    
    // FilmDetail should be open with correct film
    const filmDetail = wrapper.findComponent(FilmDetail);
    expect(filmDetail.props('isOpen')).toBe(true);
    expect(filmDetail.props('film')).toEqual(mockFilm);
    
    wrapper.unmount();
  });

  it('should pass correct film data to FilmDetail modal', async () => {
    const store = createMockStore({
      searchType: 'people',
      results: [
        {
          uid: '1',
          name: 'Darth Vader',
          url: 'https://swapi.tech/api/people/1',
        },
      ],
      displayedCount: 10,
    });
    
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
        stubs: {
          Teleport: true,
        },
      },
      attachTo: document.body,
    });
    
    const detailButton = wrapper.findAll('button').find(btn => btn.text() === 'SEE DETAILS');
    await detailButton!.trigger('click');
    
    const testFilm = {
      uid: '5',
      title: 'The Empire Strikes Back',
      episode_id: 5,
      director: 'Irvin Kershner',
      opening_crawl: 'It is a dark time for the Rebellion...',
      url: 'https://swapi.tech/api/films/5',
    };
    
    const personDetail = wrapper.findComponent(PersonDetail);
    await personDetail.vm.$emit('openFilm', testFilm);
    await wrapper.vm.$nextTick();
    
    // Wait for the transition
    await new Promise(resolve => setTimeout(resolve, 350));
    await wrapper.vm.$nextTick();
    
    const filmDetail = wrapper.findComponent(FilmDetail);
    expect(filmDetail.props('film')).toEqual(testFilm);
    expect(filmDetail.props('film').title).toBe('The Empire Strikes Back');
    expect(filmDetail.props('film').episode_id).toBe(5);
    
    wrapper.unmount();
  });

  it('should properly transition between PersonDetail and FilmDetail modals', async () => {
    const store = createMockStore({
      searchType: 'people',
      results: [
        {
          uid: '1',
          name: 'Obi-Wan Kenobi',
          url: 'https://swapi.tech/api/people/1',
        },
      ],
      displayedCount: 10,
    });
    
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
        stubs: {
          Teleport: true,
        },
      },
      attachTo: document.body,
    });
    
    // Open PersonDetail
    const detailButton = wrapper.findAll('button').find(btn => btn.text() === 'SEE DETAILS');
    await detailButton!.trigger('click');
    
    let personDetail = wrapper.findComponent(PersonDetail);
    let filmDetail = wrapper.findComponent(FilmDetail);
    
    // PersonDetail should be open, FilmDetail not rendered yet (no film selected)
    expect(personDetail.props('isOpen')).toBe(true);
    expect(filmDetail.exists()).toBe(false);
    
    // Trigger film opening
    const mockFilm = {
      uid: '3',
      title: 'Return of the Jedi',
      episode_id: 6,
      url: 'https://swapi.tech/api/films/3',
    };
    
    await personDetail.vm.$emit('openFilm', mockFilm);
    await wrapper.vm.$nextTick();
    
    // PersonDetail should be closed immediately
    personDetail = wrapper.findComponent(PersonDetail);
    expect(personDetail.props('isOpen')).toBe(false);
    
    // Wait for transition delay
    await new Promise(resolve => setTimeout(resolve, 350));
    await wrapper.vm.$nextTick();
    
    // FilmDetail should be open
    filmDetail = wrapper.findComponent(FilmDetail);
    expect(filmDetail.props('isOpen')).toBe(true);
    
    wrapper.unmount();
  });

  it('should not interfere with direct film detail opening', async () => {
    const store = createMockStore({
      searchType: 'films',
      results: [
        {
          uid: '1',
          title: 'A New Hope',
          episode_id: 4,
          url: 'https://swapi.tech/api/films/1',
        },
      ],
      displayedCount: 10,
    });
    
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
        stubs: {
          Teleport: true,
        },
      },
      attachTo: document.body,
    });
    
    // Open FilmDetail directly from film search
    const detailButton = wrapper.findAll('button').find(btn => btn.text() === 'SEE DETAILS');
    await detailButton!.trigger('click');
    
    const filmDetail = wrapper.findComponent(FilmDetail);
    const personDetail = wrapper.findComponent(PersonDetail);
    
    // FilmDetail should be open, PersonDetail closed
    expect(filmDetail.props('isOpen')).toBe(true);
    // PersonDetail may not exist if no person has been selected
    if (personDetail.exists()) {
      expect(personDetail.props('isOpen')).toBe(false);
    }
    
    wrapper.unmount();
  });
});

describe('SearchResults.vue - Person Navigation from Film Details', () => {
  it('should handle openPerson event from FilmDetail', async () => {
    const store = createMockStore({
      searchType: 'films',
      results: [
        {
          uid: '1',
          title: 'A New Hope',
          url: 'https://swapi.tech/api/films/1',
        },
      ],
      displayedCount: 10,
    });
    
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
        stubs: {
          Teleport: true,
        },
      },
      attachTo: document.body,
    });
    
    const detailButton = wrapper.findAll('button').find(btn => btn.text() === 'SEE DETAILS');
    await detailButton!.trigger('click');
    
    // FilmDetail should be open
    let filmDetail = wrapper.findComponent(FilmDetail);
    expect(filmDetail.props('isOpen')).toBe(true);
    
    // Emit openPerson event
    const mockPerson = {
      uid: '1',
      name: 'Luke Skywalker',
      gender: 'male',
      url: 'https://swapi.tech/api/people/1',
    };
    
    await filmDetail.vm.$emit('openPerson', mockPerson);
    await wrapper.vm.$nextTick();
    
    // FilmDetail should be closed
    filmDetail = wrapper.findComponent(FilmDetail);
    expect(filmDetail.props('isOpen')).toBe(false);
    
    wrapper.unmount();
  });

  it('should open PersonDetail modal after FilmDetail closes when character is clicked', async () => {
    const store = createMockStore({
      searchType: 'films',
      results: [
        {
          uid: '1',
          title: 'A New Hope',
          url: 'https://swapi.tech/api/films/1',
        },
      ],
      displayedCount: 10,
    });
    
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
        stubs: {
          Teleport: true,
        },
      },
      attachTo: document.body,
    });
    
    const detailButton = wrapper.findAll('button').find(btn => btn.text() === 'SEE DETAILS');
    await detailButton!.trigger('click');
    
    const mockPerson = {
      uid: '1',
      name: 'Luke Skywalker',
      gender: 'male',
      url: 'https://swapi.tech/api/people/1',
    };
    
    const filmDetail = wrapper.findComponent(FilmDetail);
    await filmDetail.vm.$emit('openPerson', mockPerson);
    await wrapper.vm.$nextTick();
    
    // Wait for the transition delay (300ms)
    await new Promise(resolve => setTimeout(resolve, 350));
    await wrapper.vm.$nextTick();
    
    // PersonDetail should be open with correct person
    const personDetail = wrapper.findComponent(PersonDetail);
    expect(personDetail.props('isOpen')).toBe(true);
    expect(personDetail.props('person')).toEqual(mockPerson);
    
    wrapper.unmount();
  });

  it('should pass correct person data to PersonDetail modal', async () => {
    const store = createMockStore({
      searchType: 'films',
      results: [
        {
          uid: '1',
          title: 'The Empire Strikes Back',
          url: 'https://swapi.tech/api/films/1',
        },
      ],
      displayedCount: 10,
    });
    
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
        stubs: {
          Teleport: true,
        },
      },
      attachTo: document.body,
    });
    
    const detailButton = wrapper.findAll('button').find(btn => btn.text() === 'SEE DETAILS');
    await detailButton!.trigger('click');
    
    const testPerson = {
      uid: '4',
      name: 'Darth Vader',
      gender: 'male',
      birth_year: '41.9BBY',
      height: '202',
      mass: '136',
      url: 'https://swapi.tech/api/people/4',
    };
    
    const filmDetail = wrapper.findComponent(FilmDetail);
    await filmDetail.vm.$emit('openPerson', testPerson);
    await wrapper.vm.$nextTick();
    
    // Wait for the transition
    await new Promise(resolve => setTimeout(resolve, 350));
    await wrapper.vm.$nextTick();
    
    const personDetail = wrapper.findComponent(PersonDetail);
    expect(personDetail.props('person')).toEqual(testPerson);
    expect(personDetail.props('person').name).toBe('Darth Vader');
    expect(personDetail.props('person').birth_year).toBe('41.9BBY');
    
    wrapper.unmount();
  });

  it('should properly transition between FilmDetail and PersonDetail modals', async () => {
    const store = createMockStore({
      searchType: 'films',
      results: [
        {
          uid: '1',
          title: 'Return of the Jedi',
          url: 'https://swapi.tech/api/films/1',
        },
      ],
      displayedCount: 10,
    });
    
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
        stubs: {
          Teleport: true,
        },
      },
      attachTo: document.body,
    });
    
    // Open FilmDetail
    const detailButton = wrapper.findAll('button').find(btn => btn.text() === 'SEE DETAILS');
    await detailButton!.trigger('click');
    
    let filmDetail = wrapper.findComponent(FilmDetail);
    let personDetail = wrapper.findComponent(PersonDetail);
    
    // FilmDetail should be open, PersonDetail not rendered yet (no person selected)
    expect(filmDetail.props('isOpen')).toBe(true);
    expect(personDetail.exists()).toBe(false);
    
    // Trigger person opening
    const mockPerson = {
      uid: '2',
      name: 'Han Solo',
      gender: 'male',
      url: 'https://swapi.tech/api/people/2',
    };
    
    await filmDetail.vm.$emit('openPerson', mockPerson);
    await wrapper.vm.$nextTick();
    
    // FilmDetail should be closed immediately
    filmDetail = wrapper.findComponent(FilmDetail);
    expect(filmDetail.props('isOpen')).toBe(false);
    
    // Wait for transition delay
    await new Promise(resolve => setTimeout(resolve, 350));
    await wrapper.vm.$nextTick();
    
    // PersonDetail should be open
    personDetail = wrapper.findComponent(PersonDetail);
    expect(personDetail.props('isOpen')).toBe(true);
    
    wrapper.unmount();
  });

  it('should not interfere with direct person detail opening', async () => {
    const store = createMockStore({
      searchType: 'people',
      results: [
        {
          uid: '1',
          name: 'Luke Skywalker',
          gender: 'male',
          url: 'https://swapi.tech/api/people/1',
        },
      ],
      displayedCount: 10,
    });
    
    const wrapper = mount(SearchResults, {
      global: {
        plugins: [store],
        stubs: {
          Teleport: true,
        },
      },
      attachTo: document.body,
    });
    
    // Open PersonDetail directly from people search
    const detailButton = wrapper.findAll('button').find(btn => btn.text() === 'SEE DETAILS');
    await detailButton!.trigger('click');
    
    const personDetail = wrapper.findComponent(PersonDetail);
    const filmDetail = wrapper.findComponent(FilmDetail);
    
    // PersonDetail should be open, FilmDetail closed
    expect(personDetail.props('isOpen')).toBe(true);
    // FilmDetail may not exist if no film has been selected
    if (filmDetail.exists()) {
      expect(filmDetail.props('isOpen')).toBe(false);
    }
    
    wrapper.unmount();
  });
});
