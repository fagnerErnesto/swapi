export interface User {
  id: number;
  name: string;
  email: string;
}

export interface SharedProps {
  auth: {
    user: User | null;
  };
  appName: string;
}

declare module '@inertiajs/core' {
  interface PageProps extends SharedProps {}
}
