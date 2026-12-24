const UNITS = ['B', 'KB', 'MB', 'GB'];

export function formatFileSize(bytes) {
  let size = Number(bytes ?? 0);
  if (!Number.isFinite(size) || size <= 0) return '0 B';

  let unit = 0;
  while (size >= 1024 && unit < UNITS.length - 1) {
    size /= 1024;
    unit += 1;
  }

  return `${size.toFixed(unit === 0 ? 0 : 1)} ${UNITS[unit]}`;
}
