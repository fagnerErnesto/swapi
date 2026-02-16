<script setup lang="ts">
import { ref, watch } from 'vue';
import axios from 'axios';
import type { SwapiPerson, SwapiFilm } from '@/types';

interface Props {
  person: SwapiPerson;
  isOpen: boolean;
}

interface Emits {
  (e: 'close'): void;
  (e: 'openFilm', film: SwapiFilm): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();

const extendedPerson = ref<SwapiPerson | null>(null);
const films = ref<SwapiFilm[]>([]);
const isLoadingFilms = ref(false);
const filmsError = ref<string | null>(null);

const closeModal = () => {
  emit('close');
};

const openFilmDetail = (film: SwapiFilm) => {
  emit('openFilm', film);
};

const fetchExtendedPersonData = async () => {
  if (!props.person?.uid || !props.isOpen) return;
  
  isLoadingFilms.value = true;
  filmsError.value = null;
  
  try {
    const response = await axios.get(`/api/v1/swapi/people/${props.person.uid}`, {
      params: { extended: true }
    });
    
    extendedPerson.value = response.data.data;
    
    // Fetch film details if films URLs are available
    if (extendedPerson.value?.films && extendedPerson.value.films.length > 0) {
      await fetchFilmsDetails(extendedPerson.value.films);
    } else {
      films.value = [];
    }
  } catch (error: any) {
    console.error('Error fetching extended person data:', error);
    filmsError.value = 'Failed to load films data';
  } finally {
    isLoadingFilms.value = false;
  }
};

const fetchFilmsDetails = async (filmUrls: string[]) => {
  try {
    // Extract film IDs from URLs (e.g., "https://www.swapi.tech/api/films/1" -> "1")
    const filmIds = filmUrls.map(url => {
      const match = url.match(/\/films\/(\d+)/);
      return match ? match[1] : null;
    }).filter(id => id !== null);
    
    // Fetch each film's details
    const filmPromises = filmIds.map(id => 
      axios.get(`/api/v1/swapi/films/${id}`)
    );
    
    const filmResponses = await Promise.all(filmPromises);
    films.value = filmResponses.map(response => response.data.data);
  } catch (error: any) {
    console.error('Error fetching films details:', error);
    filmsError.value = 'Failed to load some film details';
    films.value = [];
  }
};

// Watch for modal opening to fetch extended data
watch(() => props.isOpen, (isOpen) => {
  if (isOpen) {
    fetchExtendedPersonData();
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
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
          <!-- Header -->
          <div class="sticky top-0 bg-white border-b border-gray-200 px-6 py-4 flex justify-between items-center">
            <h3 class="text-2xl font-bold text-gray-900">{{ person.name }}</h3>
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
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <!-- Personal Information -->
              <div class="space-y-4">
                <h4 class="text-lg font-semibold text-gray-900 border-b pb-2">Personal Information</h4>
                
                <div v-if="person.gender" class="flex flex-col">
                  <span class="text-xs font-medium text-gray-500 uppercase">Gender</span>
                  <span class="text-gray-900 mt-1">{{ person.gender }}</span>
                </div>
                
                <div v-if="person.birth_year" class="flex flex-col">
                  <span class="text-xs font-medium text-gray-500 uppercase">Birth Year</span>
                  <span class="text-gray-900 mt-1">{{ person.birth_year }}</span>
                </div>
                
                <div v-if="person.height" class="flex flex-col">
                  <span class="text-xs font-medium text-gray-500 uppercase">Height</span>
                  <span class="text-gray-900 mt-1">{{ person.height }} cm</span>
                </div>
                
                <div v-if="person.mass" class="flex flex-col">
                  <span class="text-xs font-medium text-gray-500 uppercase">Mass</span>
                  <span class="text-gray-900 mt-1">{{ person.mass }} kg</span>
                </div>
              </div>

              <!-- Appearance -->
              <div class="space-y-4">
                <h4 class="text-lg font-semibold text-gray-900 border-b pb-2">Appearance</h4>
                
                <div v-if="person.hair_color" class="flex flex-col">
                  <span class="text-xs font-medium text-gray-500 uppercase">Hair Color</span>
                  <span class="text-gray-900 mt-1">{{ person.hair_color }}</span>
                </div>
                
                <div v-if="person.eye_color" class="flex flex-col">
                  <span class="text-xs font-medium text-gray-500 uppercase">Eye Color</span>
                  <span class="text-gray-900 mt-1">{{ person.eye_color }}</span>
                </div>
                
                <div v-if="person.skin_color" class="flex flex-col">
                  <span class="text-xs font-medium text-gray-500 uppercase">Skin Color</span>
                  <span class="text-gray-900 mt-1">{{ person.skin_color }}</span>
                </div>
              </div>

              <!-- Additional Information -->
              <div v-if="person.homeworld" class="md:col-span-2 space-y-4">
                <h4 class="text-lg font-semibold text-gray-900 border-b pb-2">Additional Information</h4>
                
                <div class="flex flex-col">
                  <span class="text-xs font-medium text-gray-500 uppercase">Homeworld</span>
                  <span class="text-gray-900 mt-1">{{ person.homeworld }}</span>
                </div>
              </div>

              <!-- Films Section -->
              <div class="md:col-span-2 space-y-4 my-6">
                <h4 class="text-lg font-semibold text-gray-900 border-b pb-2">Films</h4>
                
                <!-- Loading state -->
                <div v-if="isLoadingFilms" class="flex items-center justify-center py-4">
                  <div class="inline-block animate-spin rounded-full h-6 w-6 border-2 border-blue-500 border-t-transparent"></div>
                  <span class="ml-2 text-gray-600 text-sm">Loading films...</span>
                </div>
                
                <!-- Error state -->
                <div v-else-if="filmsError" class="text-red-600 text-sm py-2">
                  {{ filmsError }}
                </div>
                
                <!-- Films list -->
                <div v-else-if="films.length > 0" class="space-y-2">
                  <div
                    v-for="film in films"
                    :key="film.uid"
                    class="flex items-center justify-between p-3 bg-gray-50 hover:bg-gray-100 rounded-lg transition-colors cursor-pointer"
                    @click="openFilmDetail(film)"
                  >
                    <div class="flex items-center gap-3">
                      <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 4v16M17 4v16M3 8h4m10 0h4M3 12h18M3 16h4m10 0h4M4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z" />
                      </svg>
                      <div>
                        <span class="text-gray-900 font-medium">{{ film.title }}</span>
                        <span v-if="film.episode_id" class="ml-2 text-xs bg-blue-100 text-blue-800 px-2 py-0.5 rounded">
                          Episode {{ film.episode_id }}
                        </span>
                      </div>
                    </div>
                    <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                  </div>
                </div>
                
                <!-- No films message -->
                <div v-else class="text-gray-500 text-sm py-2">
                  No films found for this character.
                </div>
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
