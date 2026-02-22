import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import SearchVolumeChart from './SearchVolumeChart.vue';

/**
 * T072: Component test for SearchVolumeChart.vue
 * Tests chart component rendering with data
 */
describe('SearchMetrics/SearchVolumeChart.vue', () => {
  const sampleData = [
    { date: '2025-02-15', count: 10 },
    { date: '2025-02-16', count: 15 },
    { date: '2025-02-17', count: 8 },
  ];

  it('renders the chart component', () => {
    const wrapper = mount(SearchVolumeChart, {
      props: {
        data: sampleData,
      },
    });

    expect(wrapper.exists()).toBe(true);
  });

  it('displays chart title', () => {
    const wrapper = mount(SearchVolumeChart, {
      props: {
        data: sampleData,
      },
    });

    expect(wrapper.text()).toContain('Search Volume');
  });

  it('renders with empty data array', () => {
    const wrapper = mount(SearchVolumeChart, {
      props: {
        data: [],
      },
    });

    expect(wrapper.exists()).toBe(true);
    expect(wrapper.text()).toContain('No data available');
  });

  it('renders bar elements for each data point', () => {
    const wrapper = mount(SearchVolumeChart, {
      props: {
        data: sampleData,
      },
    });

    // Should have bars for each data point
    const bars = wrapper.findAll('.chart-bar');
    expect(bars.length).toBe(3);
  });

  it('displays date labels', () => {
    const wrapper = mount(SearchVolumeChart, {
      props: {
        data: sampleData,
      },
    });

    const text = wrapper.text();
    // Dates are interpreted as UTC and converted to local timezone
    // So '2025-02-15' becomes Feb 14, '2025-02-16' becomes Feb 15, etc.
    expect(text).toContain('Feb 14');
    expect(text).toContain('Feb 15');
    expect(text).toContain('Feb 16');
  });

  it('displays count values', () => {
    const wrapper = mount(SearchVolumeChart, {
      props: {
        data: sampleData,
      },
    });

    const text = wrapper.text();
    expect(text).toContain('10');
    expect(text).toContain('15');
    expect(text).toContain('8');
  });
});
