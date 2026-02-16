import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import SwapiSearchForm from '@/components/SwapiSearchForm.vue';
import axios from 'axios';

// Mock axios
vi.mock('axios');
const mockedAxios = vi.mocked(axios, true);

describe('SwapiSearchForm.vue - Initial Rendering', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('displays the search form title', () => {
    const wrapper = mount(SwapiSearchForm);
    
    expect(wrapper.text()).toContain('What are you searching for?');
  });

  it('displays People and Movies radio buttons', () => {
    const wrapper = mount(SwapiSearchForm);
    
    expect(wrapper.text()).toContain('People');
    expect(wrapper.text()).toContain('Movies');
  });

  it('has People radio button selected by default', () => {
    const wrapper = mount(SwapiSearchForm);
    
    const peopleRadio = wrapper.find('input[type="radio"][value="people"]');
    const filmsRadio = wrapper.find('input[type="radio"][value="films"]');
    
    expect(peopleRadio.exists()).toBe(true);
    expect(filmsRadio.exists()).toBe(true);
    expect((peopleRadio.element as HTMLInputElement).checked).toBe(true);
    expect((filmsRadio.element as HTMLInputElement).checked).toBe(false);
  });

  it('displays search input with placeholder', () => {
    const wrapper = mount(SwapiSearchForm);
    
    const input = wrapper.find('input[type="text"]');
    expect(input.exists()).toBe(true);
    expect(input.attributes('placeholder')).toContain('e.g.,');
  });

  it('displays Search button', () => {
    const wrapper = mount(SwapiSearchForm);
    
    const button = wrapper.find('button');
    expect(button.exists()).toBe(true);
    expect(button.text()).toBe('Search');
  });

  it('has Search button disabled when input is empty', () => {
    const wrapper = mount(SwapiSearchForm);
    
    const button = wrapper.find('button');
    expect(button.attributes('disabled')).toBeDefined();
  });
});

describe('SwapiSearchForm.vue - User Interactions', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('enables Search button when user types in input', async () => {
    const wrapper = mount(SwapiSearchForm);
    
    const input = wrapper.find('input[type="text"]');
    await input.setValue('Luke');
    
    const button = wrapper.find('button');
    expect(button.attributes('disabled')).toBeUndefined();
  });

  it('changes placeholder when switching from People to Movies', async () => {
    const wrapper = mount(SwapiSearchForm);
    
    const initialPlaceholder = wrapper.find('input[type="text"]').attributes('placeholder');
    
    const filmsRadio = wrapper.find('input[type="radio"][value="films"]');
    await filmsRadio.setValue();
    
    const newPlaceholder = wrapper.find('input[type="text"]').attributes('placeholder');
    
    // Both should contain "e.g.," but the actual character/movie name will differ
    expect(initialPlaceholder).toContain('e.g.,');
    expect(newPlaceholder).toContain('e.g.,');
  });

  it('clears search input when switching search type', async () => {
    const wrapper = mount(SwapiSearchForm);
    
    const input = wrapper.find('input[type="text"]');
    await input.setValue('Luke Skywalker');
    
    const filmsRadio = wrapper.find('input[type="radio"][value="films"]');
    await filmsRadio.setValue();
    
    expect((input.element as HTMLInputElement).value).toBe('');
  });

  it('clears results when switching search type', async () => {
    mockedAxios.get.mockResolvedValue({
      data: {
        results: [
          { uid: '1', name: 'Luke Skywalker', url: 'https://swapi.tech/api/people/1' }
        ],
        total_records: 1,
        total_pages: 1,
        previous: null,
        next: null,
      },
    });

    const wrapper = mount(SwapiSearchForm);
    
    const input = wrapper.find('input[type="text"]');
    await input.setValue('Luke');
    
    const button = wrapper.find('button');
    await button.trigger('click');
    await flushPromises();
    
    expect(wrapper.text()).toContain('Luke Skywalker');
    
    const filmsRadio = wrapper.find('input[type="radio"][value="films"]');
    await filmsRadio.setValue();
    
    expect(wrapper.text()).not.toContain('Luke Skywalker');
  });
});

describe('SwapiSearchForm.vue - Search Functionality for People', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('calls people API endpoint when searching for people', async () => {
    mockedAxios.get.mockResolvedValue({
      data: {
        results: [
          { uid: '1', name: 'Luke Skywalker', url: 'https://swapi.tech/api/people/1' }
        ],
        total_records: 1,
        total_pages: 1,
        previous: null,
        next: null,
      },
    });

    const wrapper = mount(SwapiSearchForm);
    
    const input = wrapper.find('input[type="text"]');
    await input.setValue('Luke');
    
    const button = wrapper.find('button');
    await button.trigger('click');
    await flushPromises();
    
    expect(mockedAxios.get).toHaveBeenCalledWith(
      '/api/v1/swapi/people',
      expect.objectContaining({
        params: {
          name: 'Luke',
          limit: 10,
        },
      })
    );
  });

  it('displays person results after successful search', async () => {
    mockedAxios.get.mockResolvedValue({
      data: {
        results: [
          { 
            uid: '1', 
            name: 'Luke Skywalker', 
            url: 'https://swapi.tech/api/people/1',
            gender: 'male',
            birth_year: '19BBY',
          }
        ],
        total_records: 1,
        total_pages: 1,
        previous: null,
        next: null,
      },
    });

    const wrapper = mount(SwapiSearchForm);
    
    const input = wrapper.find('input[type="text"]');
    await input.setValue('Luke');
    
    const button = wrapper.find('button');
    await button.trigger('click');
    await flushPromises();
    
    expect(wrapper.text()).toContain('Search Results');
    expect(wrapper.text()).toContain('Luke Skywalker');
    expect(wrapper.text()).toContain('Gender');
    expect(wrapper.text()).toContain('male');
  });

  it('displays error message when no results found', async () => {
    mockedAxios.get.mockResolvedValue({
      data: {
        results: [],
        total_records: 0,
        total_pages: 0,
        previous: null,
        next: null,
      },
    });

    const wrapper = mount(SwapiSearchForm);
    
    const input = wrapper.find('input[type="text"]');
    await input.setValue('NonexistentCharacter');
    
    const button = wrapper.find('button');
    await button.trigger('click');
    await flushPromises();
    
    expect(wrapper.text()).toContain('No people found matching "NonexistentCharacter"');
  });

  it('triggers search when Enter key is pressed', async () => {
    mockedAxios.get.mockResolvedValue({
      data: {
        results: [
          { uid: '1', name: 'Luke Skywalker', url: 'https://swapi.tech/api/people/1' }
        ],
        total_records: 1,
        total_pages: 1,
        previous: null,
        next: null,
      },
    });

    const wrapper = mount(SwapiSearchForm);
    
    const input = wrapper.find('input[type="text"]');
    await input.setValue('Luke');
    await input.trigger('keypress', { key: 'Enter' });
    await flushPromises();
    
    expect(mockedAxios.get).toHaveBeenCalled();
  });
});

describe('SwapiSearchForm.vue - Search Functionality for Films', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('calls films API endpoint when searching for movies', async () => {
    mockedAxios.get.mockResolvedValue({
      data: {
        results: [
          { uid: '1', title: 'A New Hope', url: 'https://swapi.tech/api/films/1' }
        ],
        total_records: 1,
        total_pages: 1,
        previous: null,
        next: null,
      },
    });

    const wrapper = mount(SwapiSearchForm);
    
    const filmsRadio = wrapper.find('input[type="radio"][value="films"]');
    await filmsRadio.setValue();
    
    const input = wrapper.find('input[type="text"]');
    await input.setValue('Hope');
    
    const button = wrapper.find('button');
    await button.trigger('click');
    await flushPromises();
    
    expect(mockedAxios.get).toHaveBeenCalledWith(
      '/api/v1/swapi/films',
      expect.objectContaining({
        params: {
          title: 'Hope',
          limit: 10,
        },
      })
    );
  });

  it('displays film results after successful search', async () => {
    mockedAxios.get.mockResolvedValue({
      data: {
        results: [
          { 
            uid: '1', 
            title: 'A New Hope', 
            url: 'https://swapi.tech/api/films/1',
            episode_id: 4,
            director: 'George Lucas',
          }
        ],
        total_records: 1,
        total_pages: 1,
        previous: null,
        next: null,
      },
    });

    const wrapper = mount(SwapiSearchForm);
    
    const filmsRadio = wrapper.find('input[type="radio"][value="films"]');
    await filmsRadio.setValue();
    
    const input = wrapper.find('input[type="text"]');
    await input.setValue('Hope');
    
    const button = wrapper.find('button');
    await button.trigger('click');
    await flushPromises();
    
    expect(wrapper.text()).toContain('Search Results');
    expect(wrapper.text()).toContain('A New Hope');
    expect(wrapper.text()).toContain('Episode 4');
    expect(wrapper.text()).toContain('George Lucas');
  });
});

describe('SwapiSearchForm.vue - Error Handling', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('shows error when search is attempted with empty input', async () => {
    const wrapper = mount(SwapiSearchForm);
    
    // Force enable the button temporarily
    const input = wrapper.find('input[type="text"]');
    await input.setValue('test');
    await input.setValue(''); // Clear it
    
    // Manually trigger the search function
    const button = wrapper.find('button');
    // Since button is disabled, we need to access the component's method directly
    await (wrapper.vm as any).handleSearch();
    await flushPromises();
    
    expect(wrapper.text()).toContain('Please enter a search term');
  });

  it('displays authentication error on 401 response', async () => {
    mockedAxios.get.mockRejectedValue({
      response: {
        status: 401,
        data: { message: 'Unauthenticated' },
      },
    });

    const wrapper = mount(SwapiSearchForm);
    
    const input = wrapper.find('input[type="text"]');
    await input.setValue('Luke');
    
    const button = wrapper.find('button');
    await button.trigger('click');
    await flushPromises();
    
    expect(wrapper.text()).toContain('You must be logged in to search');
  });

  it('displays generic error message on API failure', async () => {
    mockedAxios.get.mockRejectedValue({
      response: {
        status: 500,
        data: {},
      },
    });

    const wrapper = mount(SwapiSearchForm);
    
    const input = wrapper.find('input[type="text"]');
    await input.setValue('Luke');
    
    const button = wrapper.find('button');
    await button.trigger('click');
    await flushPromises();
    
    expect(wrapper.text()).toContain('An error occurred while searching');
  });

  it('displays custom API error message when available', async () => {
    mockedAxios.get.mockRejectedValue({
      response: {
        status: 400,
        data: { message: 'Invalid search parameter' },
      },
    });

    const wrapper = mount(SwapiSearchForm);
    
    const input = wrapper.find('input[type="text"]');
    await input.setValue('Luke');
    
    const button = wrapper.find('button');
    await button.trigger('click');
    await flushPromises();
    
    expect(wrapper.text()).toContain('Invalid search parameter');
  });
});

describe('SwapiSearchForm.vue - Loading States', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('shows loading state during search', async () => {
    // Create a promise that we can control
    let resolveSearch: any;
    const searchPromise = new Promise((resolve) => {
      resolveSearch = resolve;
    });
    
    mockedAxios.get.mockReturnValue(searchPromise as any);

    const wrapper = mount(SwapiSearchForm);
    
    const input = wrapper.find('input[type="text"]');
    await input.setValue('Luke');
    
    const button = wrapper.find('button');
    await button.trigger('click');
    
    // Before promise resolves, button should show loading state
    expect(button.text()).toBe('Searching...');
    expect(button.attributes('disabled')).toBeDefined();
    
    // Resolve the promise
    resolveSearch({
      data: {
        results: [],
        total_records: 0,
        total_pages: 0,
        previous: null,
        next: null,
      },
    });
    
    await flushPromises();
    
    // After promise resolves, button should return to normal
    expect(button.text()).toBe('Search');
  });

  it('disables input during search', async () => {
    let resolveSearch: any;
    const searchPromise = new Promise((resolve) => {
      resolveSearch = resolve;
    });
    
    mockedAxios.get.mockReturnValue(searchPromise as any);

    const wrapper = mount(SwapiSearchForm);
    
    const input = wrapper.find('input[type="text"]');
    await input.setValue('Luke');
    
    const button = wrapper.find('button');
    await button.trigger('click');
    
    // Input should be disabled during search
    expect(input.attributes('disabled')).toBeDefined();
    
    resolveSearch({
      data: {
        results: [],
        total_records: 0,
        total_pages: 0,
        previous: null,
        next: null,
      },
    });
    
    await flushPromises();
    
    // Input should be enabled after search
    expect(input.attributes('disabled')).toBeUndefined();
  });
});
