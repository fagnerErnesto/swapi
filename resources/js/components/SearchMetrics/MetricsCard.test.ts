import { describe, it, expect } from 'vitest';
import { mount } from '@vue/test-utils';
import MetricsCard from './MetricsCard.vue';

/**
 * T071: Component test for MetricsCard.vue
 * Tests metrics card component rendering with different props
 */
describe('SearchMetrics/MetricsCard.vue', () => {
  it('renders with title and value', () => {
    const wrapper = mount(MetricsCard, {
      props: {
        title: 'Total Searches',
        value: '1,234',
      },
    });

    expect(wrapper.text()).toContain('Total Searches');
    expect(wrapper.text()).toContain('1,234');
  });

  it('renders with subtitle when provided', () => {
    const wrapper = mount(MetricsCard, {
      props: {
        title: 'Average Time',
        value: '0.25s',
        subtitle: 'Last 30 days',
      },
    });

    expect(wrapper.text()).toContain('Last 30 days');
  });

  it('applies color class when provided', () => {
    const wrapper = mount(MetricsCard, {
      props: {
        title: 'Test',
        value: '100',
        color: 'blue',
      },
    });

    expect(wrapper.html()).toContain('blue');
  });

  it('renders without subtitle when not provided', () => {
    const wrapper = mount(MetricsCard, {
      props: {
        title: 'Simple Card',
        value: '42',
      },
    });

    expect(wrapper.exists()).toBe(true);
    // Should only show title and value
    const text = wrapper.text();
    expect(text).toContain('Simple Card');
    expect(text).toContain('42');
  });

  it('accepts numeric values', () => {
    const wrapper = mount(MetricsCard, {
      props: {
        title: 'Count',
        value: 9999,
      },
    });

    expect(wrapper.text()).toContain('9999');
  });

  it('accepts string values', () => {
    const wrapper = mount(MetricsCard, {
      props: {
        title: 'Status',
        value: 'Active',
      },
    });

    expect(wrapper.text()).toContain('Active');
  });
});
