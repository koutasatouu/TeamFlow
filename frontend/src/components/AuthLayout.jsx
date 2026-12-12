import { Link } from 'react-router-dom';
import { TeamFlowLogo } from './TeamFlowLogo';
import { TeamMascotCanvas } from './TeamMascotCanvas';

/**
 * Layout Auth Responsif TeamFlow:
 * - Desktop (lg+): Split-screen putih bersih (seperti referensi Qanun),
 *   panel kiri rounded soft sky-blue berisi maskot lucu + info ringkas,
 *   panel kanan putih murni berisi form.
 * - Mobile (<lg): Ilustrasi soft sky-blue di atas yang menyatu dengan
 *   white bottom-sheet melengkung di bawah (seperti referensi mobile).
 */
export function AuthLayout({
  title,
  subtitle,
  bubbleText = 'Hello~',
  mascotMood = 'idle',
  panelHeadline = 'Tugas kelompok rapi, kontribusi semua terlihat.',
  panelDescription = 'Susun papan kanban, atur urutan dependensi task, dan pantau progres setiap anggota tim di satu tempat.',
  children,
}) {
  return (
    <div className="min-h-dvh w-full bg-white text-[#111318] flex flex-col lg:flex-row">
      {/* Skip link for keyboard accessibility */}
      <a
        href="#auth-main-form"
        className="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:rounded-full focus:bg-[#111318] focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white"
      >
        Lompat ke formulir
      </a>

      {/* MOBILE HERO (visible below lg, mirrors reference 1) */}
      <header className="lg:hidden relative w-full tf-sky-canvas overflow-hidden pt-[max(1rem,env(safe-area-inset-top))] pb-11 px-4">
        <div className="flex items-center justify-between px-1 mb-1">
          <Link
            to="/login"
            className="inline-flex items-center rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563eb]"
            aria-label="Beranda TeamFlow"
          >
            <TeamFlowLogo size="sm" />
          </Link>
        </div>

        <div className="mt-1">
          <TeamMascotCanvas bubbleText={bubbleText} mood={mascotMood} compact />
        </div>
      </header>

      {/* DESKTOP LEFT VISUAL PANEL (visible lg+, mirrors reference 2 with playful mascots) */}
      <aside className="hidden lg:flex lg:w-[49%] xl:w-[48%] p-4 xl:p-5 bg-white shrink-0">
        <div className="relative w-full h-full min-h-[calc(100dvh-2.5rem)] rounded-[28px] tf-sky-canvas overflow-hidden flex flex-col justify-between p-8 xl:p-10">
          {/* Top Brand */}
          <div className="relative z-10 flex items-center justify-between">
            <Link
              to="/login"
              className="inline-flex items-center rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#2563eb]"
              aria-label="Beranda TeamFlow"
            >
              <TeamFlowLogo size="md" />
            </Link>
          </div>

          {/* Centerpiece Playful Mascot Illustration */}
          <div className="relative z-10 my-auto py-4">
            <TeamMascotCanvas bubbleText={bubbleText} mood={mascotMood} />
          </div>

          {/* Grounded TeamFlow Copy (Bottom of visual panel) */}
          <div className="relative z-10 max-w-[440px] space-y-4">
            <div className="space-y-1.5">
              <p className="font-display text-[22px] xl:text-[24px] font-extrabold leading-snug tracking-tight text-[#111318]">
                {panelHeadline}
              </p>
              <p className="text-[14px] leading-relaxed text-[#475569]">
                {panelDescription}
              </p>
            </div>

            {/* Subtle frosted team badge */}
            <div className="flex items-center gap-3.5 rounded-2xl border border-white/80 bg-white/55 px-4 py-3 backdrop-blur-md">
              <div className="flex -space-x-2 shrink-0" aria-hidden="true">
                <span className="inline-flex h-8 w-8 items-center justify-center rounded-full border-2 border-white bg-[#A9EE8B] text-[11px] font-bold text-[#14532d]">
                  PM
                </span>
                <span className="inline-flex h-8 w-8 items-center justify-center rounded-full border-2 border-white bg-[#79C2FF] text-[11px] font-bold text-[#0c4a6e]">
                  FE
                </span>
                <span className="inline-flex h-8 w-8 items-center justify-center rounded-full border-2 border-white bg-[#FFD66E] text-[11px] font-bold text-[#713f12]">
                  BE
                </span>
              </div>
              <div className="min-w-0">
                <p className="text-[13px] font-semibold text-[#111318] truncate">
                  Dibuat untuk kerja tim yang transparan
                </p>
                <p className="text-[12px] text-[#525b6d] truncate">
                  Papan kanban, dependensi task, dan rekap kontribusi
                </p>
              </div>
            </div>
          </div>
        </div>
      </aside>

      {/* FORM PANEL: Pure white mobile bottom-sheet & pure white desktop right side */}
      <main
        id="auth-main-form"
        className="relative z-10 flex-1 bg-white -mt-7 rounded-t-[32px] px-6 pt-8 pb-[max(2.25rem,env(safe-area-inset-bottom))] shadow-[0_-10px_30px_rgba(17,19,24,0.05)] lg:mt-0 lg:rounded-none lg:shadow-none lg:flex lg:items-center lg:justify-center lg:px-10 lg:py-12"
      >
        <div className="w-full max-w-[396px] mx-auto tf-enter">
          {/* Desktop compact top emblem above heading (like reference 2) */}
          <div className="hidden lg:flex justify-center mb-4" aria-hidden="true">
            <span className="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-[#f3f8ff] border border-[#e3f0ff]">
              <svg className="h-7 w-7" viewBox="0 0 40 40" fill="none">
                <defs>
                  <radialGradient id="tfMiniCloud" cx="35%" cy="30%" r="80%">
                    <stop offset="0%" stopColor="#A6DCFF" />
                    <stop offset="100%" stopColor="#3B93EC" />
                  </radialGradient>
                </defs>
                <path
                  d="M9.5 29h21c4.1 0 7.5-3.2 7.5-7.2 0-3.7-2.8-6.7-6.4-7.1-1.1-4-4.7-6.9-9.1-6.9-4.9 0-8.9 3.6-9.5 8.3-3 .6-5.3 3.2-5.3 6.3 0 3.6 3 6.6 6.6 6.6h-4.8z"
                  fill="url(#tfMiniCloud)"
                />
                <ellipse cx="17.2" cy="21.5" rx="2.6" ry="3.1" fill="#FFFFFF" />
                <ellipse cx="24.2" cy="21.5" rx="2.6" ry="3.1" fill="#FFFFFF" />
                <circle cx="17.6" cy="21.8" r="1.4" fill="#111318" />
                <circle cx="24.6" cy="21.8" r="1.4" fill="#111318" />
              </svg>
            </span>
          </div>

          <div className="text-center mb-7 space-y-1.5">
            <h1 className="font-display text-[28px] sm:text-[30px] font-extrabold tracking-tight text-[#111318] leading-tight">
              {title}
            </h1>
            <p className="text-[14.5px] text-[#64748b] leading-relaxed">
              {subtitle}
            </p>
          </div>

          {children}
        </div>
      </main>
    </div>
  );
}
