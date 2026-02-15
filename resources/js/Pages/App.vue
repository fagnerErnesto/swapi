<script setup lang="ts">
import Header from '@/components/Header.vue';

defineProps({
    message: {
        type: String,
        default: 'Welcome to Laravel + Inertia + Vue 3!',
    },
});
</script>

<template>
    <div class="min-h-screen bg-gray-100">
        <Header />
        
        <main>
            <slot>
                <!-- Default home page content if no slot provided -->
                <div class="flex items-center justify-center" style="min-height: calc(100vh - 72px);">
                    <div class="text-center">
                        <h1 class="text-4xl font-bold text-gray-800">{{ message }}</h1>
                        <p class="mt-4 text-gray-600">Your Inertia.js setup is working.</p>
                    </div>
                </div>
            </slot>
        </main>
    </div>
</template>
