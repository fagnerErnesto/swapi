/**
 * Converts a duration in milliseconds to a human-friendly string.
 *
 * Examples:
 *   0.4   → "< 1ms"
 *   42    → "42ms"
 *   1234  → "1.2s"
 *   75000 → "1m 15s"
 */
export function formatDuration(ms: number): string {
  if (ms < 1) return '< 1ms';
  if (ms < 1000) return `${Math.round(ms)}ms`;

  const seconds = ms / 1000;
  if (seconds < 60) return `${seconds.toFixed(1)}s`;

  const minutes = Math.floor(seconds / 60);
  const remainingSeconds = Math.round(seconds % 60);
  return `${minutes}m ${remainingSeconds}s`;
}
