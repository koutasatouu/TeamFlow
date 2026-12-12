import { useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import { AlertCircle, ArrowLeft, CheckCircle2, Loader2, Mail } from 'lucide-react';
import { AuthLayout } from '../components/AuthLayout';
import { AuthInput } from '../components/AuthInput';
import { authService } from '../services/authService';

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

export function ForgotPasswordPage() {
  const [email, setEmail] = useState('');
  const [error, setError] = useState('');
  const [networkError, setNetworkError] = useState('');
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [isSent, setIsSent] = useState(false);
  const [mascotMood, setMascotMood] = useState('idle');

  const emailRef = useRef(null);

  const handleSubmit = async (event) => {
    event.preventDefault();
    setNetworkError('');

    if (!email.trim()) {
      setError('Masukkan alamat email akun kamu.');
      emailRef.current?.focus();
      return;
    }

    if (!EMAIL_PATTERN.test(email.trim())) {
      setError('Format email belum valid. Contoh: nama@kampus.ac.id.');
      emailRef.current?.focus();
      return;
    }

    setError('');
    setIsSubmitting(true);

    try {
      await authService.forgotPassword({ email: email.trim() });
      setIsSent(true);
      setMascotMood('happy');
    } catch (err) {
      if (err.code === 'ERR_NETWORK') {
        setNetworkError(
          'Server API belum terhubung. Pastikan backend Laravel berjalan lalu coba lagi.'
        );
      } else {
        setNetworkError(
          err.response?.data?.message ||
            'Gagal mengirim tautan atur ulang. Periksa email lalu coba lagi.'
        );
      }
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <AuthLayout
      title={isSent ? 'Periksa kotak masukmu' : 'Lupa kata sandi?'}
      subtitle={
        isSent
          ? `Tautan atur ulang kata sandi telah dikirim ke ${email.trim()}`
          : 'Masukkan email terdaftar dan kami akan kirimkan tautan pemulihan'
      }
      bubbleText={isSent ? 'Sent~' : 'Got you~'}
      mascotMood={mascotMood}
      panelHeadline="Tenang, akses akunmu mudah dipulihkan."
      panelDescription="Cukup verifikasi lewat email terdaftar, lalu kembali lanjutkan papan tugas kelompok bersama tim."
    >
      {isSent ? (
        <div className="space-y-5">
          <div
            role="status"
            aria-live="polite"
            className="flex items-start gap-3 rounded-2xl border border-[#bbf7d0] bg-[#f0fdf4] p-4 text-[14px] leading-relaxed text-[#15803d]"
          >
            <CheckCircle2 className="mt-0.5 h-5 w-5 shrink-0" aria-hidden="true" />
            <p>
              Jika email terdaftar di TeamFlow, tautan atur ulang akan tiba dalam beberapa menit.
              Cek juga folder spam bila belum terlihat.
            </p>
          </div>

          <button
            type="button"
            onClick={() => {
              setIsSent(false);
              setMascotMood('idle');
            }}
            className="inline-flex w-full min-h-[48px] items-center justify-center rounded-full border border-[#e5e7eb] bg-white px-6 text-[14.5px] font-semibold text-[#111318] transition-[background-color,border-color] duration-150 hover:border-[#cbd5e1] hover:bg-[#f9fafb] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563eb] cursor-pointer"
          >
            Gunakan email lain
          </button>

          <div className="pt-1 text-center">
            <Link
              to="/login"
              className="inline-flex items-center gap-1.5 rounded-md px-1 py-1 text-[14px] font-semibold text-[#2563eb] transition-colors duration-150 hover:text-[#1d4ed8] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563eb]"
            >
              <ArrowLeft className="h-4 w-4" aria-hidden="true" />
              <span>Kembali ke halaman masuk</span>
            </Link>
          </div>
        </div>
      ) : (
        <form onSubmit={handleSubmit} noValidate className="space-y-4">
          {networkError && (
            <div
              role="alert"
              aria-live="polite"
              className="flex items-start gap-2.5 rounded-2xl border border-[#fecaca] bg-[#fef2f2] px-4 py-3 text-[13.5px] leading-snug text-[#b91c1c]"
            >
              <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
              <span>{networkError}</span>
            </div>
          )}

          <AuthInput
            ref={emailRef}
            label="Email terdaftar"
            name="email"
            type="email"
            inputMode="email"
            autoComplete="email"
            spellCheck={false}
            placeholder="nama@kampus.ac.id…"
            icon={Mail}
            value={email}
            onChange={(event) => {
              setEmail(event.target.value);
              if (error) setError('');
              if (networkError) setNetworkError('');
            }}
            onFocus={() => setMascotMood('focus')}
            onBlur={() => setMascotMood('idle')}
            error={error}
            required
            disabled={isSubmitting}
          />

          <button
            type="submit"
            disabled={isSubmitting}
            className="mt-2 inline-flex w-full min-h-[50px] items-center justify-center gap-2 rounded-full bg-[#111318] px-6 text-[15px] font-semibold text-white shadow-[0_6px_18px_rgba(17,19,24,0.14)] transition-[background-color,transform,box-shadow] duration-150 hover:bg-[#232732] active:scale-[0.99] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563eb] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70 cursor-pointer"
          >
            {isSubmitting ? (
              <>
                <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" />
                <span>Mengirim tautan…</span>
              </>
            ) : (
              <span>Kirim Tautan Reset</span>
            )}
          </button>

          <div className="pt-3 text-center">
            <Link
              to="/login"
              className="inline-flex items-center gap-1.5 rounded-md px-1 py-1 text-[14px] font-medium text-[#64748b] transition-colors duration-150 hover:text-[#111318] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563eb]"
            >
              <ArrowLeft className="h-4 w-4" aria-hidden="true" />
              <span>Kembali ke halaman masuk</span>
            </Link>
          </div>
        </form>
      )}
    </AuthLayout>
  );
}
