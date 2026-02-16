export interface User {
  id: number;
  name: string;
  email: string;
}

export interface AuthState {
  user: User | null;
}

export interface SharedProps {
  auth: AuthState;
  appName: string;
}

export interface LoginFormData {
  email: string;
  password: string;
}

export interface RegisterFormData {
  name: string;
  email: string;
  password: string;
  password_confirmation: string;
}

export interface SwapiPerson {
  uid: string;
  name: string;
  url: string;
  height?: string;
  mass?: string;
  hair_color?: string;
  eye_color?: string;
  birth_year?: string;
  gender?: string;
  skin_color?: string;
  homeworld?: string;
  films?: string[];
  species?: string[];
  starships?: string[];
  vehicles?: string[];
}

export interface SwapiFilm {
  uid: string;
  title: string;
  url: string;
  episode_id?: number;
  opening_crawl?: string;
  director?: string;
  producer?: string;
  release_date?: string;
}

export interface SwapiPaginatedResponse<T> {
  data: T[];
  meta: {
    total: number;
    per_page: number;
    current_page: number;
    last_page: number;
  };
  links: {
    first: string | null;
    last: string | null;
    prev: string | null;
    next: string | null;
  };
}

export type SearchType = 'people' | 'films';

export interface SearchState {
  searchType: SearchType;
  query: string;
  results: Array<SwapiPerson | SwapiFilm>;
  displayedCount: number;
  itemsPerPage: number;
  isLoading: boolean;
  error: string | null;
  meta: {
    total: number;
    per_page: number;
    current_page: number;
    last_page: number;
  } | null;
}

declare module '@inertiajs/core' {
  interface PageProps extends SharedProps {}
}
