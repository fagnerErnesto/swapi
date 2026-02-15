import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount } from '@vue/test-utils';
import Header from '@/components/Header.vue';

// Mock Inertia's usePage
const mockUsePage = vi.fn();
vi.mock('@inertiajs/vue3', () => ({
  usePage: () => mockUsePage(),
  Link: {
    name: 'Link',
    template: '<a><slot /></a>',
  },
}));

describe('Header.vue - User Story 1: Application Branding', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('displays app name from Inertia props', () => {
    mockUsePage.mockReturnValue({
      props: {
        auth: { user: null },
        appName: 'Lawn Starter',
      },
    });

    const wrapper = mount(Header);

    expect(wrapper.text()).toContain('Lawn Starter');
  });

  it('displays app name for authenticated users', () => {
    mockUsePage.mockReturnValue({
      props: {
        auth: {
          user: {
            id: 1,
            name: 'John Doe',
            email: 'john@example.com',
          },
        },
        appName: 'Lawn Starter',
      },
    });

    const wrapper = mount(Header);

    expect(wrapper.text()).toContain('Lawn Starter');
  });

  it('displays app name on the left side', () => {
    mockUsePage.mockReturnValue({
      props: {
        auth: { user: null },
        appName: 'Test App',
      },
    });

    const wrapper = mount(Header);

    const header = wrapper.find('header');
    expect(header.exists()).toBe(true);
    
    const appName = wrapper.find('.app-brand');
    expect(appName.exists()).toBe(true);
    expect(appName.text()).toBe('Test App');
  });
});
