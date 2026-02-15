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

declare module '@inertiajs/core' {
  interface PageProps extends SharedProps {}
}
