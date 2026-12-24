import { computed } from 'vue';

/**
 * Pagination state helper for Laravel paginator payloads.
 *
 * @param {() => {currentPage?: number, lastPage?: number, total?: number}|null} source
 */
export function usePagination(source, onChange) {
  const currentPage = computed(() => source()?.currentPage ?? 1);
  const lastPage    = computed(() => source()?.lastPage ?? 1);
  const total       = computed(() => source()?.total ?? 0);
  const canPrev     = computed(() => currentPage.value > 1);
  const canNext     = computed(() => currentPage.value < lastPage.value);

  function paramsFor(page) {
    return (callback) => onChange?.(page, callback);
  }

  function prev() { if (canPrev.value)  onChange?.(currentPage.value - 1); }
  function next() { if (canNext.value) onChange?.(currentPage.value + 1); }

  return { currentPage, lastPage, total, canPrev, canNext, prev, next };
}
