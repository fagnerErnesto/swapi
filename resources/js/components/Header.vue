<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import type { SharedProps } from '@/types';

const page = usePage<SharedProps>();
const user = computed(() => page.props.auth.user);
const appName = computed(() => page.props.appName || 'App');
</script>

<template>
  <header class="bg-white shadow">
    <div class="container mx-auto px-4 py-3">
      <div class="flex items-center justify-between">
        <!-- Left: App Name -->
        <div class="app-brand">
          <Link
            href="/"
            class="text-xl font-bold text-gray-900 hover:text-gray-700"
          >
            {{ appName }}
          </Link>
        </div>

        <!-- Right: Auth-dependent Navigation (to be implemented in US2-US4) -->
        <nav class="auth-nav">
          <!-- Placeholder for future user stories -->
        </nav>
      </div>
    </div>
  </header>
</template>
