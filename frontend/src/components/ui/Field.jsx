import { useId } from 'react';

/**
 * Kolom isian dengan label dan pesan error per field (422).
 * `as` dapat 'input' (default), 'textarea', atau 'select' (children = <option>).
 */
export function Field({ label, error, as: Tag = 'input', className = '', children, ...rest }) {
  const id = useId();
  const base = Tag === 'select' ? 'select' : Tag === 'textarea' ? 'textarea' : 'input';
  return (
    <div className="space-y-1">
      <label htmlFor={id} className="block pl-1 text-sm font-medium">
        {label}
      </label>
      <Tag
        id={id}
        aria-invalid={Boolean(error)}
        aria-describedby={error ? `${id}-err` : undefined}
        className={`${base} ${base}-bordered w-full ${error ? `${base}-error` : ''} ${className}`}
        {...rest}
      >
        {children}
      </Tag>
      {error && (
        <p id={`${id}-err`} role="alert" className="pl-1 text-sm text-error">
          {error}
        </p>
      )}
    </div>
  );
}
