import { useCallback, useEffect, useState } from 'react';

/**
 * Mengambil data async saat komponen tampil.
 * fetcher(signal) -> Promise. `deps` hanya berisi nilai primitif (mis. id).
 * Kembalian: { data, error, loading, reload, setData }.
 */
export function useFetch(fetcher, deps = []) {
  const [state, setState] = useState({ data: null, error: null, loading: true });
  const [attempt, setAttempt] = useState(0);

  useEffect(() => {
    const controller = new AbortController();
    fetcher(controller.signal).then(
      (data) => setState({ data, error: null, loading: false }),
      (error) => {
        if (controller.signal.aborted) return;
        setState((s) => ({ data: s.data, error, loading: false }));
      }
    );
    return () => controller.abort();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [attempt, ...deps]);

  /** Muat ulang. `silent` mempertahankan data lama di layar (tanpa skeleton). */
  const reload = useCallback(({ silent = false } = {}) => {
    if (!silent) setState((s) => ({ ...s, error: null, loading: true }));
    setAttempt((n) => n + 1);
  }, []);

  const setData = useCallback((updater) => {
    setState((s) => ({ ...s, data: typeof updater === 'function' ? updater(s.data) : updater }));
  }, []);

  return { ...state, reload, setData };
}
