import { describe, it, expect } from 'vitest';
import { formatDuration } from './formatDuration';

describe('formatDuration', () => {
  it('returns "< 1ms" for sub-millisecond values', () => {
    expect(formatDuration(0.4)).toBe('< 1ms');
    expect(formatDuration(0)).toBe('< 1ms');
  });

  it('returns rounded milliseconds for values under 1 second', () => {
    expect(formatDuration(42)).toBe('42ms');
    expect(formatDuration(1)).toBe('1ms');
    expect(formatDuration(999)).toBe('999ms');
  });

  it('returns seconds with one decimal for values between 1s and 60s', () => {
    expect(formatDuration(1234)).toBe('1.2s');
    expect(formatDuration(1000)).toBe('1.0s');
    expect(formatDuration(59900)).toBe('59.9s');
  });

  it('returns minutes and seconds for values >= 60s', () => {
    expect(formatDuration(60000)).toBe('1m 0s');
    expect(formatDuration(75000)).toBe('1m 15s');
    expect(formatDuration(125000)).toBe('2m 5s');
  });
});
