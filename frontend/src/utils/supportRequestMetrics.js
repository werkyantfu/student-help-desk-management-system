export function getInitials(name, fallback = '?') {
  const trimmed = String(name ?? '').trim();
  if (!trimmed) return fallback;
  const parts = trimmed.split(/\s+/);
  return parts.length > 1
    ? `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase()
    : trimmed.slice(0, 2).toUpperCase();
}

export function extractTotal(payload) {
  if (!payload) return 0;
  if (Array.isArray(payload)) return payload.length;
  return Number(payload.meta?.total ?? payload.total ?? (Array.isArray(payload.data) ? payload.data.length : 0));
}

export function computePriorityDistribution(byPriority) {
  const high = Number(byPriority?.high ?? 0);
  const medium = Number(byPriority?.medium ?? 0);
  const low = Number(byPriority?.low ?? 0);
  const total = high + medium + low;

  if (total === 0) {
    return { high: 0, medium: 0, low: 0, counts: { high, medium, low }, total: 0 };
  }

  const highPct = Math.round((high / total) * 100);
  const mediumPct = Math.round((medium / total) * 100);
  const lowPct = Math.max(0, 100 - highPct - mediumPct);

  return {
    high: highPct,
    medium: mediumPct,
    low: lowPct,
    counts: { high, medium, low },
    total,
  };
}

export function computeStatusTotals(byStatus) {
  const s = byStatus ?? {};
  const open = Number(s.open ?? 0) + Number(s.assigned ?? 0);
  const inProgress = Number(s.in_progress ?? 0) + Number(s.pending_user ?? 0);
  const resolved = Number(s.resolved ?? 0) + Number(s.closed ?? 0);
  const reopened = Number(s.reopened ?? 0);
  const total = Object.values(s).reduce((acc, n) => acc + Number(n || 0), 0);
  const resolutionRate = total > 0 ? Math.round((resolved / total) * 100) : 0;

  return { open, inProgress, resolved, reopened, total, resolutionRate };
}

export function extractPagination(data, fallbackLength = 0) {
  if (Array.isArray(data)) return null;
  return {
    currentPage: data?.current_page ?? data?.meta?.current_page ?? 1,
    lastPage: data?.last_page ?? data?.meta?.last_page ?? 1,
    total: data?.total ?? data?.meta?.total ?? fallbackLength,
  };
}
