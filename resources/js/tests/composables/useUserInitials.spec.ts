import { describe, it, expect } from 'vitest';
import { useUserInitials } from '../../composables/useUserInitials';

describe('useUserInitials', () => {
  it('returns correct initials for two-word name', () => {
    const initials = useUserInitials('John Doe');
    expect(initials).toBe('JD');
  });

  it('returns first letter for single-word name', () => {
    const initials = useUserInitials('John');
    expect(initials).toBe('J');
  });

  it('returns "U" for empty name', () => {
    const initials = useUserInitials('');
    expect(initials).toBe('U');
  });

  it('returns "U" for null name', () => {
    const initials = useUserInitials(null);
    expect(initials).toBe('U');
  });

  it('returns "U" for undefined name', () => {
    const initials = useUserInitials(undefined);
    expect(initials).toBe('U');
  });

  it('handles Unicode characters correctly', () => {
    const initials = useUserInitials('José García');
    expect(initials).toBe('JG');
  });

  it('handles extra whitespace', () => {
    const initials = useUserInitials('  John   Doe  ');
    expect(initials).toBe('JD');
  });

  it('handles three-word names by taking first two initials', () => {
    const initials = useUserInitials('John William Doe');
    expect(initials).toBe('JD');
  });
});
