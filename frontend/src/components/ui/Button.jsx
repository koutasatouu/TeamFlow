import { Loader2 } from 'lucide-react';

const VARIANTS = {
  primary: 'btn-primary',
  dark: 'btn-neutral',
  outline: 'btn-outline',
  ghost: 'btn-ghost',
  danger: 'btn-error',
  success: 'btn-success',
};

const SIZES = { xs: 'btn-xs', sm: 'btn-sm', md: '', lg: 'btn-lg' };

/** Tombol dengan status loading. Saat loading tombol nonaktif dan menampilkan spinner. */
export function Button({
  variant = 'primary',
  size = 'md',
  loading = false,
  icon: Icon,
  type = 'button',
  className = '',
  disabled,
  children,
  ...rest
}) {
  return (
    <button
      type={type}
      disabled={disabled || loading}
      aria-busy={loading || undefined}
      className={`btn rounded-full ${VARIANTS[variant]} ${SIZES[size]} ${className}`}
      {...rest}
    >
      {loading ? (
        <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />
      ) : (
        Icon && <Icon className="h-4 w-4" aria-hidden="true" />
      )}
      {children}
    </button>
  );
}
