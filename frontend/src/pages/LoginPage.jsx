import { useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import { AlertCircle, CheckCircle2, Eye, EyeOff, Loader2, Lock, Mail } from 'lucide-react';
import { AuthLayout } from '../components/AuthLayout';
import { AuthInput } from '../components/AuthInput';
import { authService } from '../services/authService';

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

export function LoginPage() {
  const [form, setForm] = useState({ email: '', password: '' });
  const [errors, setErrors] = useState({});
  const [statusMessage, setStatusMessage] = useState(null);
  const [showPassword, setShowPassword] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [mascotMood, setMascotMood] = useState('idle');

  const emailRef = useRef(null);
  const passwordRef = useRef(null);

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

  const togglePasswordVisibility = () => {
    setShowPassword((prev) => {
      const next = !prev;
      setMascotMood(next ? 'peek' : 'shy');
      return next;
    });
  };

  const validate = () => {
    const nextErrors = {};

    if (!form.email.trim()) {
      nextErrors.email = 'Masukkan alamat email terlebih dahulu.';
    } else if (!EMAIL_PATTERN.test(form.email.trim())) {
      nextErrors.email = 'Format email belum valid. Contoh: nama@kampus.ac.id.';
    }

    if (!form.password) {
      nextErrors.password = 'Masukkan kata sandi akun kamu.';
    } else if (form.password.length < 6) {
      nextErrors.password = 'Kata sandi minimal terdiri dari 6 karakter.';
    }

    return nextErrors;
  };

  const handleSubmit = async (event) => {
    event.preventDefault();
    setStatusMessage(null);

    const nextErrors = validate();
    if (Object.keys(nextErrors).length > 0) {
      setErrors(nextErrors);
      if (nextErrors.email) {
        emailRef.current?.focus();
      } else if (nextErrors.password) {
        passwordRef.current?.focus();
      }
      return;
    }

    setIsSubmitting(true);
    try {
      await authService.login({
        email: form.email.trim(),
        password: form.password,
      });
      setMascotMood('happy');
      setStatusMessage({
        type: 'success',
        text: 'Berhasil masuk. Mengarahkan ke ruang kerja TeamFlow…',
      });
    } catch (error) {
      const apiErrors = error.response?.data?.errors;
      if (apiErrors) {
        setErrors({
          email: apiErrors.email?.[0] || '',
          password: apiErrors.password?.[0] || '',
        });
        if (apiErrors.email) {
          emailRef.current?.focus();
        } else if (apiErrors.password) {
          passwordRef.current?.focus();
        }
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
            'Email atau kata sandi belum sesuai. Periksa kembali lalu coba lagi.',
        });
      }
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <AuthLayout
      title="Selamat datang kembali"
      subtitle="Masuk untuk melanjutkan tugas tim kamu"
      bubbleText="Hello~"
      mascotMood={mascotMood}
    >
      <form onSubmit={handleSubmit} noValidate className="space-y-4">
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

        <AuthInput
          ref={passwordRef}
          label="Kata sandi"
          name="password"
          type={showPassword ? 'text' : 'password'}
          autoComplete="current-password"
          placeholder="Masukkan kata sandi…"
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
              onClick={togglePasswordVisibility}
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

        <div className="flex justify-end pt-0.5">
          <Link
            to="/forgot-password"
            className="rounded-md px-1 py-0.5 text-[13.5px] font-medium text-[#2563eb] transition-colors duration-150 hover:text-[#1d4ed8] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563eb]"
          >
            Lupa kata sandi?
          </Link>
        </div>

        <button
          type="submit"
          disabled={isSubmitting}
          className="mt-2 inline-flex w-full min-h-[50px] items-center justify-center gap-2 rounded-full bg-[#111318] px-6 text-[15px] font-semibold text-white shadow-[0_6px_18px_rgba(17,19,24,0.14)] transition-[background-color,transform,box-shadow] duration-150 hover:bg-[#232732] active:scale-[0.99] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563eb] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70 cursor-pointer"
        >
          {isSubmitting ? (
            <>
              <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />
              <span>Memproses masuk…</span>
            </>
          ) : (
            <span>Masuk</span>
          )}
        </button>

        <p className="pt-4 text-center text-[14px] text-[#64748b]">
          Belum punya akun?{' '}
          <Link
            to="/register"
            className="rounded-md px-0.5 font-semibold text-[#2563eb] transition-colors duration-150 hover:text-[#1d4ed8] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563eb]"
          >
            Daftar sekarang
          </Link>
        </p>
      </form>
    </AuthLayout>
  );
}
