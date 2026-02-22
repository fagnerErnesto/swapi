import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount } from '@vue/test-utils';
import Index from './Index.vue';

// Mock Inertia
const mockUsePage = vi.fn();

vi.mock('@inertiajs/vue3', () => ({
  usePage: () => mockUsePage(),
  Head: {
    name: 'Head',
    template: '<div><slot /></div>',
  },
  Link: {
    name: 'Link',
    template: '<a><slot /></a>',
  },
}));

/**
 * T070: Component test for SearchMetricsIndex.vue
 * Tests dashboard page component rendering and props
 */
describe('SearchMetrics/Index.vue', () => {
  const defaultProps = {
    averageExecutionTimeByType: [
      { search_type: 'property', avg_time: 0.25 },
      { search_type: 'service', avg_time: 0.15 },
    ],
    zeroResultRate: 25.5,
    popularQueries: [
      { query_string: 'lawn mowing', search_count: 10 },
      { query_string: 'tree trimming', search_count: 5 },
    ],
    slowQueries: [],
    totalSearches: 100,
    searchVolumeData: [],
  };

  beforeEach(() => {
    vi.clearAllMocks();
    
    // Mock usePage return value
    mockUsePage.mockReturnValue({
      props: {
        auth: { user: null },
        appName: 'Lawn Starter',
      },
    });
  });

  it('renders the dashboard page', () => {
    const wrapper = mount(Index, {
      props: defaultProps,
      global: {
        stubs: {
          App: true,
          MetricsCard: true,
          SearchVolumeChart: true,
          PopularQueriesTable: true,
        },
      },
    });

    expect(wrapper.exists()).toBe(true);
  });

  it('displays the page title', () => {
    const wrapper = mount(Index, {
      props: defaultProps,
      global: {
        stubs: {
          App: {
            template: '<div><slot /></div>',
          },
          MetricsCard: true,
          SearchVolumeChart: true,
          PopularQueriesTable: true,
        },
      },
    });

    expect(wrapper.text()).toContain('Search Metrics Dashboard');
  });

  it('receives metrics data as props', () => {
    const wrapper = mount(Index, {
      props: defaultProps,
      global: {
        stubs: {
          App: true,
          MetricsCard: true,
          SearchVolumeChart: true,
          PopularQueriesTable: true,
        },
      },
    });

    expect(wrapper.props('averageExecutionTimeByType')).toBeDefined();
    expect(wrapper.props('zeroResultRate')).toBe(25.5);
    expect(wrapper.props('totalSearches')).toBe(100);
  });

  it('passes props to child components', () => {
    const wrapper = mount(Index, {
      props: defaultProps,
      global: {
        stubs: {
          App: {
            template: '<div><slot /></div>',
          },
          MetricsCard: {
            template: '<div class="metrics-card"></div>',
          },
          SearchVolumeChart: true,
          PopularQueriesTable: {
            template: '<div class="popular-queries"></div>',
          },
        },
      },
    });

    expect(wrapper.findAll('.metrics-card').length).toBeGreaterThan(0);
  });
});
