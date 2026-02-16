<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Header from '@/components/Header.vue';
import SwapiSearchForm from '@/components/SwapiSearchForm.vue';
import SearchResults from '@/components/SearchResults.vue';
import type { SharedProps } from '@/types';

defineProps({
    message: {
        type: String,
        default: 'Welcome to Laravel + Inertia + Vue 3!',
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || null);
</script>

<template>
    <div class="min-h-screen bg-gray-100">
        <Header />
        
        <main>
            <slot>
                <!-- Show search form for authenticated users -->
                <div v-if="user" class="container mx-auto px-4 py-8 h-full">
                    <div class="mb-8 text-center">
                        <h1 class="text-4xl font-bold text-gray-800 mb-2">Welcome, {{ user.name }}!</h1>
                        <p class="text-gray-600">Explore the Star Wars universe</p>
                    </div>
                    <div class="flex lg:flex-row md:flex-col sm:flex-col gap-4 h-full">
                         <div class="lg:w-1/3 md:w-full sm:w-full h-full">
                             <SwapiSearchForm/>
                         </div>
                         <div class="lg:w-2/3 md:w-full sm:w-full h-full">
                             <SearchResults />
                         </div>
                    </div>
                </div>
                
                <!-- Default home page content for guests -->
                <div v-else class="flex items-center justify-center" style="min-height: calc(100vh - 72px);">
                    <div class="text-center">
                        <h1 class="text-4xl font-bold text-gray-800">{{message }}</h1>
                        <p class="mt-4 text-gray-600">Your Inertia.js setup is working.</p>
                    </div>
                </div>
            </slot>
        </main>
    </div>
</template>
