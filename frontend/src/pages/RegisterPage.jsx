import { useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import { AlertCircle, CheckCircle2, Eye, EyeOff, Loader2, Lock, Mail, User } from 'lucide-react';
import { AuthLayout } from '../components/AuthLayout';
import { AuthInput } from '../components/AuthInput';
import { authService } from '../services/authService';

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

function getPasswordStrength(password) {
  if (!password) return { level: 0, label: '', colorClass: '' };
  let score = 0;
  if (password.length >= 8) score += 1;
  if (/[A-Z]/.test(password) && /[a-z]/.test(password)) score += 1;
  if (/\d/.test(password)) score += 1;
  if (/[^A-Za-z0-9]/.test(password)) score += 1;

  if (score <= 1) {
    return { level: 1, label: 'Lemah', colorClass: 'bg-[#f87171]' };
  }
  if (score === 2) {
    return { level: 2, label: 'Cukup', colorClass: 'bg-[#fbbf24]' };
  }
  if (score === 3) {
    return { level: 3, label: 'Bagus', colorClass: 'bg-[#60a5fa]' };
  }
  return { level: 4, label: 'Kuat', colorClass: 'bg-[#34d399]' };
}

export function RegisterPage() {
  const [form, setForm] = useState({
    name: '',
    email: '',
    password: '',
    passwordConfirmation: '',
  });
  const [errors, setErrors] = useState({});
  const [statusMessage, setStatusMessage] = useState(null);
  const [showPassword, setShowPassword] = useState(false);
  const [showConfirm, setShowConfirm] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [mascotMood, setMascotMood] = useState('idle');

  const nameRef = useRef(null);
  const emailRef = useRef(null);
  const passwordRef = useRef(null);
  const confirmRef = useRef(null);

  const strength = getPasswordStrength(form.password);

  const handleChange = (event) => {
    const { name, value } = event.target;
    setForm((prev) => ({ ...prev, [name]: value }));
    if (errors[name]) {
      setErrors((prev) => ({ ...prev, [name]: '' }));
    }
    if (statusMessage) {
      setStatusMessage(null);
    }
  };

  const validate = () => {
    const nextErrors = {};

    if (!form.name.trim()) {
      nextErrors.name = 'Masukkan nama lengkap kamu.';
    } else if (form.name.trim().length < 2) {
      nextErrors.name = 'Nama minimal terdiri dari 2 karakter.';
    }

    if (!form.email.trim()) {
      nextErrors.email = 'Masukkan alamat email aktif.';
    } else if (!EMAIL_PATTERN.test(form.email.trim())) {
      nextErrors.email = 'Format email belum valid. Contoh: nama@kampus.ac.id.';
    }

    if (!form.password) {
      nextErrors.password = 'Buat kata sandi minimal 8 karakter.';
    } else if (form.password.length < 8) {
      nextErrors.password = 'Kata sandi terlalu pendek. Gunakan minimal 8 karakter.';
    }

    if (!form.passwordConfirmation) {
      nextErrors.passwordConfirmation = 'Ulangi kata sandi untuk konfirmasi.';
    } else if (form.password !== form.passwordConfirmation) {
      nextErrors.passwordConfirmation = 'Konfirmasi kata sandi belum sama. Periksa kembali.';
    }

    return nextErrors;
  };

  const handleSubmit = async (event) => {
    event.preventDefault();
    setStatusMessage(null);

    const nextErrors = validate();
    if (Object.keys(nextErrors).length > 0) {
      setErrors(nextErrors);
      if (nextErrors.name) nameRef.current?.focus();
      else if (nextErrors.email) emailRef.current?.focus();
      else if (nextErrors.password) passwordRef.current?.focus();
      else if (nextErrors.passwordConfirmation) confirmRef.current?.focus();
      return;
    }

    setIsSubmitting(true);
    try {
      await authService.register({
        name: form.name.trim(),
        email: form.email.trim(),
        password: form.password,
        password_confirmation: form.passwordConfirmation,
      });
      setMascotMood('happy');
      setStatusMessage({
        type: 'success',
        text: 'Akun berhasil dibuat. Selamat bergabung di TeamFlow.',
      });
    } catch (error) {
      const apiErrors = error.response?.data?.errors;
      if (apiErrors) {
        setErrors({
          name: apiErrors.name?.[0] || '',
          email: apiErrors.email?.[0] || '',
          password: apiErrors.password?.[0] || '',
          passwordConfirmation: apiErrors.password_confirmation?.[0] || '',
        });
        if (apiErrors.name) nameRef.current?.focus();
        else if (apiErrors.email) emailRef.current?.focus();
        else if (apiErrors.password) passwordRef.current?.focus();
      } else if (error.code === 'ERR_NETWORK') {
        setStatusMessage({
          type: 'error',
          text: 'Server API belum terhubung. Pastikan backend Laravel berjalan lalu coba lagi.',
        });
      } else {
        setStatusMessage({
          type: 'error',
          text:
            error.response?.data?.message ||
            'Pendaftaran belum berhasil. Periksa data kamu lalu coba lagi.',
        });
      }
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <AuthLayout
      title="Buat akun TeamFlow"
      subtitle="Daftar gratis dan mulai atur proyek kelompokmu"
      bubbleText="Join in~"
      mascotMood={mascotMood}
      panelHeadline="Mulai kerja kelompok tanpa drama."
      panelDescription="Buat proyek, undang anggota sebagai owner, member, atau viewer, dan lihat siapa mengerjakan apa secara adil."
    >
      <form onSubmit={handleSubmit} noValidate className="space-y-3.5">
        {statusMessage && (
          <div
            role={statusMessage.type === 'error' ? 'alert' : 'status'}
            aria-live="polite"
            className={`flex items-start gap-2.5 rounded-2xl border px-4 py-3 text-[13.5px] leading-snug ${
              statusMessage.type === 'success'
                ? 'border-[#bbf7d0] bg-[#f0fdf4] text-[#15803d]'
                : 'border-[#fecaca] bg-[#fef2f2] text-[#b91c1c]'
            }`}
          >
            {statusMessage.type === 'success' ? (
              <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
            ) : (
              <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
            )}
            <span>{statusMessage.text}</span>
          </div>
        )}

        <AuthInput
          ref={nameRef}
          label="Nama lengkap"
          name="name"
          type="text"
          autoComplete="name"
          placeholder="Contoh: Raka Pratama…"
          icon={User}
          value={form.name}
          onChange={handleChange}
          onFocus={() => setMascotMood('focus')}
          onBlur={() => setMascotMood('idle')}
          error={errors.name}
          required
          disabled={isSubmitting}
        />

        <AuthInput
          ref={emailRef}
          label="Email"
          name="email"
          type="email"
          inputMode="email"
          autoComplete="email"
          spellCheck={false}
          placeholder="nama@kampus.ac.id…"
          icon={Mail}
          value={form.email}
          onChange={handleChange}
          onFocus={() => setMascotMood('focus')}
          onBlur={() => setMascotMood('idle')}
          error={errors.email}
          required
          disabled={isSubmitting}
        />

        <div className="space-y-2">
          <AuthInput
            ref={passwordRef}
            label="Kata sandi"
            name="password"
            type={showPassword ? 'text' : 'password'}
            autoComplete="new-password"
            placeholder="Minimal 8 karakter…"
            icon={Lock}
            value={form.password}
            onChange={handleChange}
            onFocus={() => setMascotMood(showPassword ? 'peek' : 'shy')}
            onBlur={() => setMascotMood('idle')}
            error={errors.password}
            required
            disabled={isSubmitting}
            rightSlot={
              <button
                type="button"
                onClick={() => {
                  setShowPassword((prev) => {
                    const next = !prev;
                    setMascotMood(next ? 'peek' : 'shy');
                    return next;
                  });
                }}
                aria-label={showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                aria-pressed={showPassword}
                className="inline-flex h-11 w-11 items-center justify-center rounded-xl text-[#64748b] transition-colors duration-150 hover:bg-[#f3f4f6] hover:text-[#111318] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563eb] cursor-pointer"
              >
                {showPassword ? (
                  <EyeOff className="h-[18px] w-[18px]" strokeWidth={1.85} aria-hidden="true" />
                ) : (
                  <Eye className="h-[18px] w-[18px]" strokeWidth={1.85} aria-hidden="true" />
                )}
              </button>
            }
          />

          {form.password.length > 0 && (
            <div className="flex items-center gap-2 px-1" aria-live="polite">
              <div className="grid flex-1 grid-cols-4 gap-1.5" aria-hidden="true">
                {[1, 2, 3, 4].map((step) => (
                  <span
                    key={step}
                    className={`h-1.5 rounded-full transition-colors duration-200 ${
                      step <= strength.level ? strength.colorClass : 'bg-[#e5e7eb]'
                    }`}
                  />
                ))}
              </div>
              <span className="text-[12px] font-medium text-[#64748b] tabular-nums">
                {strength.label}
              </span>
            </div>
          )}
        </div>

        <AuthInput
          ref={confirmRef}
          label="Konfirmasi kata sandi"
          name="passwordConfirmation"
          type={showConfirm ? 'text' : 'password'}
          autoComplete="new-password"
          placeholder="Ulangi kata sandi…"
          icon={Lock}
          value={form.passwordConfirmation}
          onChange={handleChange}
          onFocus={() => setMascotMood(showConfirm ? 'peek' : 'shy')}
          onBlur={() => setMascotMood('idle')}
          error={errors.passwordConfirmation}
          required
          disabled={isSubmitting}
          rightSlot={
            <button
              type="button"
              onClick={() => {
                setShowConfirm((prev) => {
                  const next = !prev;
                  setMascotMood(next ? 'peek' : 'shy');
                  return next;
                });
              }}
              aria-label={
                showConfirm
                  ? 'Sembunyikan konfirmasi kata sandi'
                  : 'Tampilkan konfirmasi kata sandi'
              }
              aria-pressed={showConfirm}
              className="inline-flex h-11 w-11 items-center justify-center rounded-xl text-[#64748b] transition-colors duration-150 hover:bg-[#f3f4f6] hover:text-[#111318] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563eb] cursor-pointer"
            >
              {showConfirm ? (
                <EyeOff className="h-[18px] w-[18px]" strokeWidth={1.85} aria-hidden="true" />
              ) : (
                <Eye className="h-[18px] w-[18px]" strokeWidth={1.85} aria-hidden="true" />
              )}
            </button>
          }
        />

        <button
          type="submit"
          disabled={isSubmitting}
          className="mt-3 inline-flex w-full min-h-[50px] items-center justify-center gap-2 rounded-full bg-[#111318] px-6 text-[15px] font-semibold text-white shadow-[0_6px_18px_rgba(17,19,24,0.14)] transition-[background-color,transform,box-shadow] duration-150 hover:bg-[#232732] active:scale-[0.99] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563eb] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70 cursor-pointer"
        >
          {isSubmitting ? (
            <>
              <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />
              <span>Membuat akun…</span>
            </>
          ) : (
            <span>Buat Akun</span>
          )}
        </button>

        <p className="pt-3 text-center text-[14px] text-[#64748b]">
          Sudah punya akun?{' '}
          <Link
            to="/login"
            className="rounded-md px-0.5 font-semibold text-[#2563eb] transition-colors duration-150 hover:text-[#1d4ed8] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563eb]"
          >
            Masuk
          </Link>
        </p>
      </form>
    </AuthLayout>
  );
}
