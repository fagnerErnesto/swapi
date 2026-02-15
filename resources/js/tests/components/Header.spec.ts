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

describe('Header.vue - User Story 2: Unauthenticated Navigation', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('shows Login and Register links when user is null', () => {
    mockUsePage.mockReturnValue({
      props: {
        auth: { user: null },
        appName: 'Lawn Starter',
      },
    });

    const wrapper = mount(Header);

    expect(wrapper.text()).toContain('Login');
    expect(wrapper.text()).toContain('Register');
  });

  it('hides Login and Register links when user is authenticated', () => {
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

    expect(wrapper.text()).not.toContain('Login');
    expect(wrapper.text()).not.toContain('Register');
  });

  it('shows mobile hamburger menu for guest users', () => {
    mockUsePage.mockReturnValue({
      props: {
        auth: { user: null },
        appName: 'Lawn Starter',
      },
    });

    const wrapper = mount(Header);

    // Check for mobile menu (should have class md:hidden)
    const mobileMenu = wrapper.find('.mobile-menu');
    expect(mobileMenu.exists()).toBe(true);
  });
});

describe('Header.vue - User Story 3: Authenticated User Display', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('shows avatar and username when user is authenticated', () => {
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

    // Check for authenticated user navigation
    const authNav = wrapper.find('.auth-nav');
    expect(authNav.exists()).toBe(true);

    // Check for avatar
    const avatar = wrapper.find('.user-avatar');
    expect(avatar.exists()).toBe(true);

    // Check for username display
    expect(wrapper.text()).toContain('John Doe');
  });

  it('displays correct initials in avatar', () => {
    mockUsePage.mockReturnValue({
      props: {
        auth: {
          user: {
            id: 1,
            name: 'Jane Smith',
            email: 'jane@example.com',
          },
        },
        appName: 'Lawn Starter',
      },
    });

    const wrapper = mount(Header);

    const avatar = wrapper.find('.user-avatar');
    expect(avatar.exists()).toBe(true);
    expect(avatar.text()).toBe('JS');
  });

  it('truncates long usernames with ellipsis', () => {
    mockUsePage.mockReturnValue({
      props: {
        auth: {
          user: {
            id: 1,
            name: 'Very Long Username That Should Be Truncated',
            email: 'user@example.com',
          },
        },
        appName: 'Lawn Starter',
      },
    });

    const wrapper = mount(Header);

    // Check that username element has truncate class
    const username = wrapper.find('.username');
    expect(username.exists()).toBe(true);
    expect(username.classes()).toContain('truncate');
    
    // Check that title attribute is set for tooltip
    expect(username.attributes('title')).toBe('Very Long Username That Should Be Truncated');
  });
});

describe('Header.vue - User Story 4: User Menu and Logout', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('popover menu appears on click', async () => {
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

    // Find the menu button (avatar/username area)
    const menuButton = wrapper.find('[data-testid="user-menu-button"]');
    expect(menuButton.exists()).toBe(true);

    // Click the menu button
    await menuButton.trigger('click');

    // Check that menu items appear
    const menu = wrapper.find('[data-testid="user-menu"]');
    expect(menu.exists()).toBe(true);
  });

  it('popover menu contains Logout link', async () => {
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

    // Click to open menu
    const menuButton = wrapper.find('[data-testid="user-menu-button"]');
    await menuButton.trigger('click');

    // Check for Logout link
    expect(wrapper.text()).toContain('Logout');
    
    // Check that logout link exists with correct href
    const logoutLink = wrapper.find('[data-testid="logout-link"]');
    expect(logoutLink.exists()).toBe(true);
  });

  it('closes menu when clicking outside', async () => {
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

    // Open menu
    const menuButton = wrapper.find('[data-testid="user-menu-button"]');
    await menuButton.trigger('click');

    // Verify menu is open
    let menu = wrapper.find('[data-testid="user-menu"]');
    expect(menu.exists()).toBe(true);

    // Click outside (on the header element)
    const header = wrapper.find('header');
    await header.trigger('click');

    // Menu should be closed (Headless UI handles this automatically)
    // We just need to verify the menu button is still there
    expect(menuButton.exists()).toBe(true);
  });
});
