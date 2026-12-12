import { forwardRef, useId } from 'react';
import { AlertCircle } from 'lucide-react';

export const AuthInput = forwardRef(function AuthInput(
  {
    label,
    name,
    type = 'text',
    value,
    onChange,
    onFocus,
    onBlur,
    placeholder,
    autoComplete,
    spellCheck,
    inputMode,
    icon: Icon,
    rightSlot,
    error,
    helperText,
    required,
    disabled,
  },
  ref
) {
  const generatedId = useId();
  const inputId = `${name}-${generatedId}`;
  const errorId = `${inputId}-error`;
  const helperId = `${inputId}-helper`;

  const describedBy = error
    ? errorId
    : helperText
      ? helperId
      : undefined;

  return (
    <div className="space-y-1.5">
      <label
        htmlFor={inputId}
        className="block text-[13px] font-medium text-[#374151] pl-1 cursor-pointer"
      >
        {label}
      </label>

      <div className="relative flex items-center">
        {Icon && (
          <span
            className={`pointer-events-none absolute left-4 flex items-center justify-center transition-colors duration-150 ${
              error ? 'text-[#dc2626]' : 'text-[#8c95a6]'
            }`}
            aria-hidden="true"
          >
            <Icon className="h-[18px] w-[18px]" strokeWidth={1.85} />
          </span>
        )}

        <input
          ref={ref}
          id={inputId}
          name={name}
          type={type}
          value={value}
          onChange={onChange}
          onFocus={onFocus}
          onBlur={onBlur}
          placeholder={placeholder}
          autoComplete={autoComplete}
          spellCheck={spellCheck}
          inputMode={inputMode}
          required={required}
          disabled={disabled}
          aria-invalid={Boolean(error)}
          aria-describedby={describedBy}
          className={`w-full min-h-[48px] rounded-2xl border bg-white text-[15px] text-[#111318] placeholder:text-[#9ca3af] transition-[border-color,box-shadow,background-color] duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-0 disabled:cursor-not-allowed disabled:bg-[#f9fafb] disabled:text-[#9ca3af] ${
            Icon ? 'pl-11' : 'pl-4'
          } ${rightSlot ? 'pr-13' : 'pr-4'} ${
            error
              ? 'border-[#dc2626] focus-visible:border-[#dc2626] focus-visible:ring-[#dc2626]/20'
              : 'border-[#e5e7eb] hover:border-[#cbd5e1] focus-visible:border-[#2563eb] focus-visible:ring-[#2563eb]/15'
          }`}
        />

        {rightSlot && (
          <div className="absolute right-1 flex items-center">{rightSlot}</div>
        )}
      </div>

      {error ? (
        <p
          id={errorId}
          role="alert"
          aria-live="polite"
          className="flex items-start gap-1.5 pl-1 text-[13px] leading-snug text-[#dc2626]"
        >
          <AlertCircle className="mt-0.5 h-3.5 w-3.5 shrink-0" aria-hidden="true" />
          <span>{error}</span>
        </p>
      ) : helperText ? (
        <p id={helperId} className="pl-1 text-[12.5px] leading-snug text-[#64748b]">
          {helperText}
        </p>
      ) : null}
    </div>
  );
});
