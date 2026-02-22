import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import PopularQueriesTable from './PopularQueriesTable.vue';

/**
 * T073: Component test for PopularQueriesTable.vue
 * Tests table component rendering with query data
 */
describe('SearchMetrics/PopularQueriesTable.vue', () => {
  const sampleQueries = [
    { query_string: 'lawn mowing', search_count: 25, avg_execution_time: 0.15 },
    { query_string: 'tree trimming', search_count: 18, avg_execution_time: 0.22 },
    { query_string: 'gardening', search_count: 12, avg_execution_time: 0.18 },
  ];

  it('renders the table component', () => {
    const wrapper = mount(PopularQueriesTable, {
      props: {
        queries: sampleQueries,
      },
    });

    expect(wrapper.exists()).toBe(true);
  });

  it('displays table title', () => {
    const wrapper = mount(PopularQueriesTable, {
      props: {
        queries: sampleQueries,
      },
    });

    expect(wrapper.text()).toContain('Popular Queries');
  });

  it('renders table headers', () => {
    const wrapper = mount(PopularQueriesTable, {
      props: {
        queries: sampleQueries,
      },
    });

    const text = wrapper.text();
    expect(text).toContain('Query');
    expect(text).toContain('Search Count');
  });

  it('renders all query rows', () => {
    const wrapper = mount(PopularQueriesTable, {
      props: {
        queries: sampleQueries,
      },
    });

    const text = wrapper.text();
    expect(text).toContain('lawn mowing');
    expect(text).toContain('tree trimming');
    expect(text).toContain('gardening');
  });

  it('displays search counts', () => {
    const wrapper = mount(PopularQueriesTable, {
      props: {
        queries: sampleQueries,
      },
    });

    const text = wrapper.text();
    expect(text).toContain('25');
    expect(text).toContain('18');
    expect(text).toContain('12');
  });

  it('renders with empty queries array', () => {
    const wrapper = mount(PopularQueriesTable, {
      props: {
        queries: [],
      },
    });

    expect(wrapper.exists()).toBe(true);
    expect(wrapper.text()).toContain('No popular queries');
  });

  it('limits display to top queries', () => {
    const manyQueries = Array.from({ length: 15 }, (_, i) => ({
      query_string: `query ${i}`,
      search_count: 15 - i,
      avg_execution_time: 0.1,
    }));

    const wrapper = mount(PopularQueriesTable, {
      props: {
        queries: manyQueries,
      },
    });

    expect(wrapper.exists()).toBe(true);
    // Should show top 10 or all if less
    const rows = wrapper.findAll('tbody tr');
    expect(rows.length).toBeLessThanOrEqual(10);
  });
});
