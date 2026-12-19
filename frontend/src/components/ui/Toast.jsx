import { createContext, useCallback, useContext, useMemo, useState } from 'react';
import { AlertCircle, CheckCircle2, Info } from 'lucide-react';

const ToastContext = createContext(null);

const STYLES = {
  success: { cls: 'alert-success', Icon: CheckCircle2 },
  error: { cls: 'alert-error', Icon: AlertCircle },
  info: { cls: 'alert-info', Icon: Info },
};

let nextId = 1;

export function ToastProvider({ children }) {
  const [items, setItems] = useState([]);

  const dismiss = useCallback((id) => setItems((list) => list.filter((t) => t.id !== id)), []);

  const push = useCallback(
    (type, message) => {
      const id = nextId++;
      setItems((list) => [...list.slice(-3), { id, type, message }]);
      setTimeout(() => dismiss(id), type === 'error' ? 6000 : 3500);
    },
    [dismiss]
  );

  const api = useMemo(
    () => ({
      success: (m) => push('success', m),
      error: (m) => push('error', m),
      info: (m) => push('info', m),
    }),
    [push]
  );

  return (
    <ToastContext.Provider value={api}>
      {children}
      <div className="toast toast-end toast-bottom z-[100]" aria-live="polite">
        {items.map(({ id, type, message }) => {
          const { cls, Icon } = STYLES[type];
          return (
            <div key={id} role={type === 'error' ? 'alert' : 'status'} className={`alert ${cls} shadow-lg`}>
              <Icon className="h-5 w-5" aria-hidden="true" />
              <span>{message}</span>
              <button type="button" className="btn btn-ghost btn-xs" onClick={() => dismiss(id)}>
                Tutup
              </button>
            </div>
          );
        })}
      </div>
    </ToastContext.Provider>
  );
}

// eslint-disable-next-line react-refresh/only-export-components
export function useToast() {
  const ctx = useContext(ToastContext);
  if (!ctx) throw new Error('useToast harus dipakai di dalam ToastProvider');
  return ctx;
}
