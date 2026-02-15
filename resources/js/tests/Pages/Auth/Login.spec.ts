import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount } from '@vue/test-utils';
import Login from '@/Pages/Auth/Login.vue';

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

/**
 * T036: Login.vue Component Rendering Tests
 */
describe('Login.vue - T036: Component Rendering Tests', () => {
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
      email: '',
      password: '',
      processing: false,
      errors: {},
      post: mockPost,
    });
  });

  it('renders login form with all required fields', () => {
    const wrapper = mount(Login);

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
  });

  it('renders submit button with correct text', () => {
    const wrapper = mount(Login);

    const submitButton = wrapper.find('button[type="submit"]');
    expect(submitButton.exists()).toBe(true);
    expect(submitButton.text()).toMatch(/login|sign in/i);
  });

  it('renders link to register page', () => {
    const wrapper = mount(Login);

    const registerLink = wrapper.findComponent({ name: 'Link' });
    expect(registerLink.exists()).toBe(true);
  });

  it('displays page title or heading', () => {
    const wrapper = mount(Login);

    const heading = wrapper.find('h1, h2');
    expect(heading.exists()).toBe(true);
    expect(heading.text().toLowerCase()).toMatch(/login|sign in|welcome back/);
  });

  it('sets correct autocomplete attributes', () => {
    const wrapper = mount(Login);

    expect(wrapper.find('input[name="email"]').attributes('autocomplete')).toBe('email');
    expect(wrapper.find('input[name="password"]').attributes('autocomplete')).toBe('current-password');
  });

  it('has accessible form labels', () => {
    const wrapper = mount(Login);

    const emailLabel = wrapper.find('label[for="email"]');
    expect(emailLabel.exists()).toBe(true);

    const passwordLabel = wrapper.find('label[for="password"]');
    expect(passwordLabel.exists()).toBe(true);
  });
});

/**
 * T037: Login.vue Form Submission Tests
 */
describe('Login.vue - T037: Form Submission Tests', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    
    mockUsePage.mockReturnValue({
      props: {
        auth: { user: null },
        appName: 'Lawn Starter',
        errors: {},
      },
    });

    mockUseForm.mockReturnValue({
      email: '',
      password: '',
      processing: false,
      errors: {},
      post: mockPost,
    });
  });

  it('calls form.post with correct endpoint on submit', async () => {
    const wrapper = mount(Login);
    const form = wrapper.find('form');

    await form.trigger('submit');

    expect(mockPost).toHaveBeenCalledWith('/login', expect.any(Object));
  });

  it('passes preserveScroll option to form.post', async () => {
    const wrapper = mount(Login);
    const form = wrapper.find('form');

    await form.trigger('submit');

    expect(mockPost).toHaveBeenCalledWith('/login', 
      expect.objectContaining({
        preserveScroll: true,
      })
    );
  });

  it('disables submit button while processing', () => {
    mockUseForm.mockReturnValue({
      email: 'test@example.com',
      password: 'password123',
      processing: true,
      errors: {},
      post: mockPost,
    });

    const wrapper = mount(Login);
    const submitButton = wrapper.find('button[type="submit"]');

    expect(submitButton.attributes('disabled')).toBeDefined();
  });

  it('shows loading state while processing', () => {
    mockUseForm.mockReturnValue({
      email: 'test@example.com',
      password: 'password123',
      processing: true,
      errors: {},
      post: mockPost,
    });

    const wrapper = mount(Login);
    
    // Button should be disabled
    const submitButton = wrapper.find('button[type="submit"]');
    expect(submitButton.attributes('disabled')).toBeDefined();
  });

  it('binds form data to inputs with v-model', async () => {
    const formData = {
      email: 'test@example.com',
      password: 'password123',
      processing: false,
      errors: {},
      post: mockPost,
    };

    mockUseForm.mockReturnValue(formData);

    const wrapper = mount(Login);

    const emailInput = wrapper.find('input[name="email"]');
    const passwordInput = wrapper.find('input[name="password"]');

    // Check that inputs reflect model values
    expect(emailInput.element.value).toBe(formData.email);
    expect(passwordInput.element.value).toBe(formData.password);
  });
});

/**
 * T038: Login.vue Validation Error Display Tests
 */
describe('Login.vue - T038: Validation Error Display Tests', () => {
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

  it('displays email validation error when present', () => {
    mockUseForm.mockReturnValue({
      email: 'invalid-email',
      password: '',
      processing: false,
      errors: {
        email: 'The email field is required.',
      },
      post: mockPost,
    });

    const wrapper = mount(Login);
    
    // Look for error message
    const errorText = wrapper.text();
    expect(errorText).toContain('The email field is required.');
  });

  it('displays password validation error when present', () => {
    mockUseForm.mockReturnValue({
      email: 'test@example.com',
      password: '',
      processing: false,
      errors: {
        password: 'The password field is required.',
      },
      post: mockPost,
    });

    const wrapper = mount(Login);
    
    const errorText = wrapper.text();
    expect(errorText).toContain('The password field is required.');
  });

  it('displays multiple validation errors simultaneously', () => {
    mockUseForm.mockReturnValue({
      email: '',
      password: '',
      processing: false,
      errors: {
        email: 'The email field is required.',
        password: 'The password field is required.',
      },
      post: mockPost,
    });

    const wrapper = mount(Login);
    
    const errorText = wrapper.text();
    expect(errorText).toContain('The email field is required.');
    expect(errorText).toContain('The password field is required.');
  });

  it('displays authentication error (invalid credentials)', () => {
    mockUseForm.mockReturnValue({
      email: 'test@example.com',
      password: 'wrongpassword',
      processing: false,
      errors: {
        email: 'These credentials do not match our records.',
      },
      post: mockPost,
    });

    const wrapper = mount(Login);
    
    const errorText = wrapper.text();
    expect(errorText).toContain('These credentials do not match our records.');
  });

  it('does not display errors when none exist', () => {
    mockUseForm.mockReturnValue({
      email: 'test@example.com',
      password: 'password123',
      processing: false,
      errors: {},
      post: mockPost,
    });

    const wrapper = mount(Login);
    
    // Check that common error classes/elements don't exist
    const errorElements = wrapper.findAll('.text-red-600, .text-red-500, .error-message, [role="alert"]');
    
    // If no errors exist, the error container should either not exist or be empty
    if (errorElements.length > 0) {
      errorElements.forEach(el => {
        expect(el.text()).toBe('');
      });
    }
  });

  it('applies error styling to inputs with validation errors', () => {
    mockUseForm.mockReturnValue({
      email: 'invalid',
      password: '',
      processing: false,
      errors: {
        email: 'Invalid email format.',
      },
      post: mockPost,
    });

    const wrapper = mount(Login);
    
    // Email input should have error styling (common patterns)
    const emailInput = wrapper.find('input[name="email"]');
    const emailClasses = emailInput.classes().join(' ');
    
    // Check for common error class patterns
    const hasErrorClass = emailClasses.includes('border-red') || 
                         emailClasses.includes('ring-red') ||
                         emailClasses.includes('error');
    
    expect(hasErrorClass).toBe(true);
  });
});
