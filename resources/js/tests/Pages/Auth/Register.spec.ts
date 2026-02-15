import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount } from '@vue/test-utils';
import Register from '@/Pages/Auth/Register.vue';

// Mock Inertia
const mockPost = vi.fn();
const mockUsePage = vi.fn();
const mockUseForm = vi.fn();

vi.mock('@inertiajs/vue3', () => ({
  usePage: () => mockUsePage(),
  useForm: (data: any) => mockUseForm(data),
  Link: {
    name: 'Link',
    template: '<a><slot /></a>',
  },
}));

describe('Register.vue - T017: Component Rendering Tests', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    
    // Default page props
    mockUsePage.mockReturnValue({
      props: {
        auth: { user: null },
        appName: 'Lawn Starter',
        errors: {},
      },
    });

    // Default form mock
    mockUseForm.mockReturnValue({
      name: '',
      email: '',
      password: '',
      password_confirmation: '',
      processing: false,
      errors: {},
      post: mockPost,
    });
  });

  it('renders registration form with all required fields', () => {
    const wrapper = mount(Register);

    // Check for name input
    const nameInput = wrapper.find('input[name="name"]');
    expect(nameInput.exists()).toBe(true);
    expect(nameInput.attributes('type')).toBe('text');
    expect(nameInput.attributes('required')).toBeDefined();

    // Check for email input
    const emailInput = wrapper.find('input[name="email"]');
    expect(emailInput.exists()).toBe(true);
    expect(emailInput.attributes('type')).toBe('email');
    expect(emailInput.attributes('required')).toBeDefined();

    // Check for password input
    const passwordInput = wrapper.find('input[name="password"]');
    expect(passwordInput.exists()).toBe(true);
    expect(passwordInput.attributes('type')).toBe('password');
    expect(passwordInput.attributes('required')).toBeDefined();

    // Check for password confirmation input
    const confirmInput = wrapper.find('input[name="password_confirmation"]');
    expect(confirmInput.exists()).toBe(true);
    expect(confirmInput.attributes('type')).toBe('password');
    expect(confirmInput.attributes('required')).toBeDefined();
  });

  it('renders submit button with correct text', () => {
    const wrapper = mount(Register);

    const submitButton = wrapper.find('button[type="submit"]');
    expect(submitButton.exists()).toBe(true);
    expect(submitButton.text()).toContain('Create Account');
  });

  it('renders link to login page', () => {
    const wrapper = mount(Register);

    const loginLink = wrapper.findComponent({ name: 'Link' });
    expect(loginLink.exists()).toBe(true);
  });

  it('displays page title or heading', () => {
    const wrapper = mount(Register);

    const heading = wrapper.find('h1, h2');
    expect(heading.exists()).toBe(true);
    expect(heading.text().toLowerCase()).toMatch(/register|sign up|create (your )?account/);
  });

  it('sets correct autocomplete attributes', () => {
    const wrapper = mount(Register);

    expect(wrapper.find('input[name="name"]').attributes('autocomplete')).toBe('name');
    expect(wrapper.find('input[name="email"]').attributes('autocomplete')).toBe('email');
    expect(wrapper.find('input[name="password"]').attributes('autocomplete')).toBe('new-password');
    expect(wrapper.find('input[name="password_confirmation"]').attributes('autocomplete')).toBe('new-password');
  });
});

describe('Register.vue - T018: Form Submission Tests', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    
    mockUsePage.mockReturnValue({
      props: {
        auth: { user: null },
        appName: 'Lawn Starter',
        errors: {},
      },
    });
  });

  it('submits form with correct data when submit button is clicked', async () => {
    const formData = {
      name: 'John Doe',
      email: 'john@example.com',
      password: 'password123',
      password_confirmation: 'password123',
    };

    mockUseForm.mockReturnValue({
      ...formData,
      processing: false,
      errors: {},
      post: mockPost,
    });

    const wrapper = mount(Register);

    // Find and click submit button
    const form = wrapper.find('form');
    await form.trigger('submit.prevent');

    // Verify post was called with correct endpoint
    expect(mockPost).toHaveBeenCalledWith('/register', expect.any(Object));
  });

  it('calls post with preserveScroll option', async () => {
    mockUseForm.mockReturnValue({
      name: '',
      email: '',
      password: '',
      password_confirmation: '',
      processing: false,
      errors: {},
      post: mockPost,
    });

    const wrapper = mount(Register);

    const form = wrapper.find('form');
    await form.trigger('submit.prevent');

    // Check that post was called with options including preserveScroll
    expect(mockPost).toHaveBeenCalledWith(
      '/register',
      expect.objectContaining({
        preserveScroll: true,
      })
    );
  });

  it('disables submit button while form is processing', () => {
    mockUseForm.mockReturnValue({
      name: '',
      email: '',
      password: '',
      password_confirmation: '',
      processing: true,
      errors: {},
      post: mockPost,
    });

    const wrapper = mount(Register);

    const submitButton = wrapper.find('button[type="submit"]');
    expect(submitButton.attributes('disabled')).toBeDefined();
  });

  it('shows loading state text while form is processing', () => {
    mockUseForm.mockReturnValue({
      name: '',
      email: '',
      password: '',
      password_confirmation: '',
      processing: true,
      errors: {},
      post: mockPost,
    });

    const wrapper = mount(Register);

    const submitButton = wrapper.find('button[type="submit"]');
    expect(submitButton.text().toLowerCase()).toMatch(/creating|loading|processing/);
  });
});

describe('Register.vue - T019: Validation Error Display Tests', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    
    mockUsePage.mockReturnValue({
      props: {
        auth: { user: null },
        appName: 'Lawn Starter',
        errors: {},
      },
    });
  });

  it('displays name field error when present', () => {
    mockUseForm.mockReturnValue({
      name: '',
      email: '',
      password: '',
      password_confirmation: '',
      processing: false,
      errors: {
        name: 'The name field is required.',
      },
      post: mockPost,
    });

    const wrapper = mount(Register);

    expect(wrapper.text()).toContain('The name field is required.');
  });

  it('displays email field error when present', () => {
    mockUseForm.mockReturnValue({
      name: 'John Doe',
      email: 'invalid',
      password: '',
      password_confirmation: '',
      processing: false,
      errors: {
        email: 'The email must be a valid email address.',
      },
      post: mockPost,
    });

    const wrapper = mount(Register);

    expect(wrapper.text()).toContain('The email must be a valid email address.');
  });

  it('displays password field error when present', () => {
    mockUseForm.mockReturnValue({
      name: 'John Doe',
      email: 'john@example.com',
      password: 'short',
      password_confirmation: 'short',
      processing: false,
      errors: {
        password: 'The password must be at least 8 characters.',
      },
      post: mockPost,
    });

    const wrapper = mount(Register);

    expect(wrapper.text()).toContain('The password must be at least 8 characters.');
  });

  it('displays multiple errors simultaneously', () => {
    mockUseForm.mockReturnValue({
      name: '',
      email: 'invalid',
      password: 'short',
      password_confirmation: 'different',
      processing: false,
      errors: {
        name: 'The name field is required.',
        email: 'The email must be a valid email address.',
        password: 'The password must be at least 8 characters.',
      },
      post: mockPost,
    });

    const wrapper = mount(Register);

    expect(wrapper.text()).toContain('The name field is required.');
    expect(wrapper.text()).toContain('The email must be a valid email address.');
    expect(wrapper.text()).toContain('The password must be at least 8 characters.');
  });

  it('hides error messages when no errors present', () => {
    mockUseForm.mockReturnValue({
      name: 'John Doe',
      email: 'john@example.com',
      password: 'password123',
      password_confirmation: 'password123',
      processing: false,
      errors: {},
      post: mockPost,
    });

    const wrapper = mount(Register);

    // Should not contain any error class text
    expect(wrapper.find('.text-red-600').exists()).toBe(false);
  });

  it('displays error in red color', () => {
    mockUseForm.mockReturnValue({
      name: '',
      email: '',
      password: '',
      password_confirmation: '',
      processing: false,
      errors: {
        name: 'The name field is required.',
      },
      post: mockPost,
    });

    const wrapper = mount(Register);

    const errorDiv = wrapper.find('.text-red-600');
    expect(errorDiv.exists()).toBe(true);
  });
});
