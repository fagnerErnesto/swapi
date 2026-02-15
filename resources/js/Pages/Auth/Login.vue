<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import App from '@/Pages/App.vue';

// T043: Form data structure using Inertia's useForm
const form = useForm({
  email: '',
  password: '',
});

// Focus email input on mount
const emailInput = ref<HTMLInputElement | null>(null);

onMounted(() => {
  emailInput.value?.focus();
});

// T044: Submit handler with Inertia POST
const submit = () => {
  form.post('/login', {
    preserveScroll: true,
    onSuccess: () => {
      // Redirect handled by backend (goes to home)
    },
    onError: () => {
      // Errors automatically populated in form.errors
      // Password field cleared for security
      form.password = '';
    },
  });
};
</script>

<template>
  <App>
    <!-- T042: Form structure with Tailwind styling -->
    <div class="flex items-center justify-center px-4 py-12" style="min-height: calc(100vh - 72px);">
      <div class="max-w-md w-full space-y-8 bg-white p-8 rounded-lg shadow-md">
      <!-- Header -->
        
      <div class="text-center">
        <h1 class="text-3xl font-bold text-gray-900">
          Welcome back
        </h1>
        <!-- T046: Link to Register page -->
        <p class="mt-2 text-sm text-gray-600">
          Or
          <Link href="/register" class="text-blue-600 hover:text-blue-500">
            create a new account
          </Link>
        </p>
      </div>
      
      <!-- Login Form -->
      <form @submit.prevent="submit" class="mt-8 space-y-6">
        <!-- Email Field -->
        <div>
          <label for="email" class="block text-sm font-medium text-gray-700 mb-1">
            Email Address
          </label>
          <input
            ref="emailInput"
            id="email"
            v-model="form.email"
            type="email"
            name="email"
            autocomplete="email"
            maxlength="255"
            required
            class="appearance-none block w-full px-3 py-2 border rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
            :class="form.errors.email ? 'border-red-500' : 'border-gray-300'"
            placeholder="john@example.com"
          />
          <!-- T045: Validation error display -->
          <div v-if="form.errors.email" class="text-red-600 text-sm mt-1" role="alert">
            {{ form.errors.email }}
          </div>
        </div>

        <!-- Password Field -->
        <div>
          <label for="password" class="block text-sm font-medium text-gray-700 mb-1">
            Password
          </label>
          <input
            id="password"
            v-model="form.password"
            type="password"
            name="password"
            autocomplete="current-password"
            required
            class="appearance-none block w-full px-3 py-2 border rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm"
            :class="form.errors.password ? 'border-red-500' : 'border-gray-300'"
            placeholder="••••••••"
          />
          <!-- T045: Validation error display -->
          <div v-if="form.errors.password" class="text-red-600 text-sm mt-1" role="alert">
            {{ form.errors.password }}
          </div>
        </div>

        <!-- Submit Button -->
        <div>
          <button
            type="submit"
            :disabled="form.processing"
            class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed"
          >
            <span v-if="!form.processing">Login</span>
            <span v-else>Logging in...</span>
          </button>
        </div>
      </form>
    </div>
  </div>
  </App>
</template>
