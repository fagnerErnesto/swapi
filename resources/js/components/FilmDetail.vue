<script setup lang="ts">
import { ref, watch } from 'vue';
import axios from 'axios';
import type { SwapiFilm, SwapiPerson } from '@/types';

interface Props {
  film: SwapiFilm;
  isOpen: boolean;
}

interface Emits {
  (e: 'close'): void;
  (e: 'openPerson', person: SwapiPerson): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();

const extendedFilm = ref<SwapiFilm | null>(null);
const characters = ref<SwapiPerson[]>([]);
const isLoadingCharacters = ref(false);
const charactersError = ref<string | null>(null);

const closeModal = () => {
  emit('close');
};

const openPersonDetail = (person: SwapiPerson) => {
  emit('openPerson', person);
};

const fetchExtendedFilmData = async () => {
  if (!props.film?.uid || !props.isOpen) return;
  
  isLoadingCharacters.value = true;
  charactersError.value = null;
  
  try {
    const response = await axios.get(`/api/v1/swapi/films/${props.film.uid}`, {
      params: { extended: true }
    });
    
    extendedFilm.value = response.data.data;
    
    // Fetch character details if character URLs are available
    if (extendedFilm.value?.characters && extendedFilm.value.characters.length > 0) {
      await fetchCharactersDetails(extendedFilm.value.characters);
    } else {
      characters.value = [];
    }
  } catch (error: any) {
    console.error('Error fetching extended film data:', error);
    charactersError.value = 'Failed to load characters data';
  } finally {
    isLoadingCharacters.value = false;
  }
};

const fetchCharactersDetails = async (characterUrls: string[]) => {
  try {
    // Extract character IDs from URLs (e.g., "https://www.swapi.tech/api/people/1" -> "1")
    const characterIds = characterUrls.map(url => {
      const match = url.match(/\/people\/(\d+)/);
      return match ? match[1] : null;
    }).filter(id => id !== null);
    
    // Fetch each character's details
    const characterPromises = characterIds.map(id => 
      axios.get(`/api/v1/swapi/people/${id}`)
    );
    
    const characterResponses = await Promise.all(characterPromises);
    characters.value = characterResponses.map(response => response.data.data);
  } catch (error: any) {
    console.error('Error fetching characters details:', error);
    charactersError.value = 'Failed to load some character details';
    characters.value = [];
  }
};

// Watch for modal opening to fetch extended data
watch(() => props.isOpen, (isOpen) => {
  if (isOpen) {
    fetchExtendedFilmData();
  }
}, { immediate: true });
</script>

<template>
  <Teleport to="body">
    <Transition name="modal">
      <div
        v-if="isOpen"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 p-4"
        @click.self="closeModal"
      >
        <div class="bg-white rounded-lg shadow-xl max-w-3xl w-full max-h-[90vh] overflow-y-auto">
          <!-- Header -->
          <div class="sticky top-0 bg-white border-b border-gray-200 px-6 py-4 flex justify-between items-center">
            <h3 class="text-2xl font-bold text-gray-900">{{ film.title }}</h3>
            <button
              @click="closeModal"
              class="text-gray-400 hover:text-gray-600 transition-colors"
              aria-label="Close"
            >
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <!-- Content -->
          <div class="px-6 py-6">
            <!-- Opening Crawl -->
            <div v-if="film.opening_crawl" class="mb-6">
              <h4 class="text-lg font-semibold text-gray-900 border-b pb-2 mb-4">Opening Crawl</h4>
              <p class="text-gray-700 leading-relaxed">{{ film.opening_crawl }}</p>
            </div>

            <!-- Film Details Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <!-- Production Information -->
              <div class="space-y-4">
                <h4 class="text-lg font-semibold text-gray-900 border-b pb-2">Production</h4>
                
                <div v-if="film.director" class="flex flex-col">
                  <span class="text-xs font-medium text-gray-500 uppercase">Director</span>
                  <span class="text-gray-900 mt-1 font-medium">{{ film.director }}</span>
                </div>
                
                <div v-if="film.producer" class="flex flex-col">
                  <span class="text-xs font-medium text-gray-500 uppercase">Producer</span>
                  <span class="text-gray-900 mt-1">{{ film.producer }}</span>
                </div>
                
                <div v-if="film.release_date" class="flex flex-col">
                  <span class="text-xs font-medium text-gray-500 uppercase">Release Date</span>
                  <span class="text-gray-900 mt-1">{{ film.release_date }}</span>
                </div>
              </div>

              <!-- Technical Details -->
              <div class="space-y-4">
                <h4 class="text-lg font-semibold text-gray-900 border-b pb-2">Details</h4>
                
                <div v-if="film.episode_id" class="flex flex-col">
                  <span class="text-xs font-medium text-gray-500 uppercase">Episode Number</span>
                  <span class="text-gray-900 mt-1">{{ film.episode_id }}</span>
                </div>
              </div>
            </div>

            <!-- Characters Section -->
            <div class="space-y-4 my-6">
              <h4 class="text-lg font-semibold text-gray-900 border-b pb-2">Characters</h4>
              
              <!-- Loading state -->
              <div v-if="isLoadingCharacters" class="flex items-center justify-center py-4">
                <div class="inline-block animate-spin rounded-full h-6 w-6 border-2 border-blue-500 border-t-transparent"></div>
                <span class="ml-2 text-gray-600 text-sm">Loading characters...</span>
              </div>
              
              <!-- Error state -->
              <div v-else-if="charactersError" class="text-red-600 text-sm py-2">
                {{ charactersError }}
              </div>
              
              <!-- Characters list -->
              <div v-else-if="characters.length > 0" class="space-y-2">
                <div
                  v-for="character in characters"
                  :key="character.uid"
                  class="flex items-center justify-between p-3 bg-gray-50 hover:bg-gray-100 rounded-lg transition-colors cursor-pointer"
                  @click="openPersonDetail(character)"
                >
                  <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <div>
                      <span class="text-gray-900 font-medium">{{ character.name }}</span>
                    </div>
                  </div>
                  <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                  </svg>
                </div>
              </div>
              
              <!-- No characters message -->
              <div v-else class="text-gray-500 text-sm py-2">
                No characters found for this film.
              </div>
            </div>
          </div>

          <!-- Footer -->
          <div class="sticky bottom-0 bg-gray-50 border-t border-gray-200 px-6 py-4 flex justify-end">
            <button
              @click="closeModal"
              class="px-6 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors font-medium"
            >
              Close
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.modal-enter-active,
.modal-leave-active {
  transition: opacity 0.3s ease;
}

.modal-enter-from,
.modal-leave-to {
  opacity: 0;
}

.modal-enter-active .bg-white,
.modal-leave-active .bg-white {
  transition: transform 0.3s ease;
}

.modal-enter-from .bg-white {
  transform: scale(0.9);
}

.modal-leave-to .bg-white {
  transform: scale(0.9);
}
</style>
