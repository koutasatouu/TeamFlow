import { Link } from 'react-router-dom';
import { ArrowLeft, Info } from 'lucide-react';
import { AuthLayout } from '../components/AuthLayout';

/**
 * Halaman informasi pemulihan akses akun.
 * Tidak menjanjikan pengiriman email reset karena backend belum menyediakan fitur tersebut.
 */
export function ForgotPasswordPage() {
  return (
    <AuthLayout
      title="Lupa kata sandi?"
      subtitle="Atur ulang kata sandi mandiri belum tersedia di versi ini"
      bubbleText="Info~"
      mascotMood="idle"
      panelHeadline="Butuh bantuan untuk masuk kembali?"
      panelDescription="Saat ini pemulihan akun dilakukan secara manual melalui pengelola proyek atau admin tim."
    >
      <div className="space-y-5">
        <div
          role="status"
          className="flex items-start gap-3 rounded-2xl border border-[#dbeafe] bg-[#eff6ff] p-4 text-[14px] leading-relaxed text-[#1e40af]"
        >
          <Info className="mt-0.5 h-5 w-5 shrink-0" aria-hidden="true" />
          <div className="space-y-1.5">
            <p className="font-semibold">Fitur atur ulang kata sandi belum tersedia</p>
            <p className="text-[#1e3a8a]/90">
              TeamFlow belum menyediakan pengiriman tautan reset otomatis lewat email. Hubungi PM atau admin tim untuk bantuan akses, atau buat akun baru bila belum memiliki proyek aktif.
            </p>
          </div>
        </div>

        <Link
          to="/login"
          className="inline-flex w-full min-h-[50px] items-center justify-center gap-2 rounded-full bg-[#111318] px-6 text-[15px] font-semibold text-white shadow-[0_6px_18px_rgba(17,19,24,0.14)] transition-[background-color,transform,box-shadow] duration-150 hover:bg-[#232732] active:scale-[0.99] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563eb] focus-visible:ring-offset-2"
        >
          <ArrowLeft className="h-4 w-4" aria-hidden="true" />
          <span>Kembali ke halaman masuk</span>
        </Link>

        <p className="pt-1 text-center text-[14px] text-[#64748b]">
          Belum punya akun?{' '}
          <Link
            to="/register"
            className="rounded-md px-0.5 font-semibold text-[#2563eb] transition-colors duration-150 hover:text-[#1d4ed8] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563eb]"
          >
            Daftar sekarang
          </Link>
        </p>
      </div>
    </AuthLayout>
  );
}
