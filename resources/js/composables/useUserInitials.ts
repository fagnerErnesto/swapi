/**
 * Extracts user initials from a full name.
 * 
 * @param name - The user's full name (e.g., "John Doe")
 * @returns The user's initials (e.g., "JD"), or "U" as fallback
 * 
 * @example
 * useUserInitials("John Doe") // Returns "JD"
 * useUserInitials("John") // Returns "J"
 * useUserInitials("José García") // Returns "JG"
 * useUserInitials("") // Returns "U"
 * useUserInitials(null) // Returns "U"
 */
export function useUserInitials(name: string | null | undefined): string {
  // Handle null, undefined, or empty string
  if (!name || name.trim() === '') {
    return 'U';
  }

  // Trim and split by whitespace
  const parts = name.trim().split(/\s+/);

  // Single word name - return first character
  if (parts.length === 1) {
    return parts[0].charAt(0).toUpperCase();
  }

  // Multiple word name - return first character of first and last word
  const firstInitial = parts[0].charAt(0).toUpperCase();
  const lastInitial = parts[parts.length - 1].charAt(0).toUpperCase();

  return firstInitial + lastInitial;
}
