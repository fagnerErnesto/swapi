<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
  Disclosure,
  DisclosureButton,
  DisclosurePanel,
  Menu,
  MenuButton,
  MenuItem,
  MenuItems,
} from '@headlessui/vue';
import type { SharedProps } from '@/types';
import { useUserInitials } from '@/composables/useUserInitials';

const page = usePage<SharedProps>();
const user = computed(() => page.props.auth.user);
const appName = computed(() => page.props.appName || 'App');
const userInitials = computed(() => useUserInitials(user.value?.name));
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

        <!-- Right: Auth-dependent Navigation -->
        <nav class="auth-nav">
          <!-- Guest Navigation -->
          <template v-if="!user">
            <!-- Desktop: Login/Register links -->
            <div class="hidden md:flex gap-4">
              <Link
                href="/login"
                class="text-gray-700 hover:text-gray-900 font-medium"
              >
                Login
              </Link>
              <Link
                href="/register"
                class="text-gray-700 hover:text-gray-900 font-medium"
              >
                Register
              </Link>
            </div>

            <!-- Mobile: Hamburger Menu -->
            <div class="md:hidden mobile-menu">
              <Disclosure v-slot="{ open }">
                <DisclosureButton
                  class="inline-flex items-center justify-center p-2 rounded-md text-gray-700 hover:text-gray-900 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-gray-500"
                >
                  <span class="sr-only">Open main menu</span>
                  <svg
                    class="h-6 w-6"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                  >
                    <path
                      v-if="!open"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M4 6h16M4 12h16M4 18h16"
                    />
                    <path
                      v-else
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M6 18L18 6M6 6l12 12"
                    />
                  </svg>
                </DisclosureButton>

                <DisclosurePanel class="absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 ring-1 ring-black ring-opacity-5">
                  <Link
                    href="/login"
                    class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                  >
                    Login
                  </Link>
                  <Link
                    href="/register"
                    class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                  >
                    Register
                  </Link>
                </DisclosurePanel>
              </Disclosure>
            </div>
          </template>

          <!-- Authenticated Navigation -->
          <template v-else>
            <Menu as="div" class="relative">
              <MenuButton
                data-testid="user-menu-button"
                class="flex items-center gap-3 auth-nav hover:opacity-80 transition-opacity cursor-pointer"
              >
                <!-- Avatar with Initials -->
                <div
                  class="user-avatar w-10 h-10 rounded-full bg-blue-500 text-white flex items-center justify-center font-semibold text-sm"
                >
                  {{ userInitials }}
                </div>

                <!-- Username with truncation -->
                <span
                  class="username text-gray-900 font-medium max-w-[150px] truncate"
                  :title="user?.name"
                >
                  {{ user?.name }}
                </span>

                <!-- Chevron indicator -->
                <svg
                  class="w-4 h-4 text-gray-500 shrink-0"
                  fill="none"
                  viewBox="0 0 24 24"
                  stroke="currentColor"
                  stroke-width="2"
                >
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
              </MenuButton>

              <transition
                enter-active-class="transition ease-out duration-100"
                enter-from-class="transform opacity-0 scale-95"
                enter-to-class="transform opacity-100 scale-100"
                leave-active-class="transition ease-in duration-75"
                leave-from-class="transform opacity-100 scale-100"
                leave-to-class="transform opacity-0 scale-95"
              >
                <MenuItems
                  data-testid="user-menu"
                  class="absolute right-0 mt-2 w-48 origin-top-right rounded-md bg-white py-1 shadow-lg ring-1 ring-black ring-opacity-5 focus:outline-none"
                >
                  <!-- Search Metrics Dashboard link -->
                  <MenuItem v-slot="{ active }">
                    <Link
                      href="/search-metrics"
                      :class="[
                        active ? 'bg-gray-100' : '',
                        'block px-4 py-2 text-sm text-gray-700',
                      ]"
                    >
                      Search Metrics
                    </Link>
                  </MenuItem>

                  <MenuItem v-slot="{ active }">
                    <Link
                      href="/api/documentation"
                      :class="[
                        active ? 'bg-gray-100' : '',
                        'block px-4 py-2 text-sm text-gray-700',
                      ]"
                    >
                      API Documentation
                    </Link>
                  </MenuItem>
                  
                  <MenuItem v-slot="{ active }">
                    <Link
                      href="/logout"
                      method="post"
                      as="button"
                      data-testid="logout-link"
                      :class="[
                        active ? 'bg-gray-100' : '',
                        'block w-full text-left px-4 py-2 text-sm text-gray-700',
                      ]"
                    >
                      Logout
                    </Link>
                  </MenuItem>
                </MenuItems>
              </transition>
            </Menu>
          </template>
        </nav>
      </div>
    </div>
  </header>
</template>
