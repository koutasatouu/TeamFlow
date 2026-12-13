import { useId } from 'react';

export function TeamFlowLogo({ size = 'md' }) {
  const uid = useId().replace(/:/g, '');
  const bgId = `tfLogoBg-${uid}`;
  const sunId = `tfLogoSun-${uid}`;
  const iconSize = size === 'sm' ? 'h-8 w-8' : 'h-9 w-9';
  const textSize = size === 'sm' ? 'text-lg' : 'text-[20px]';

  return (
    <span className="inline-flex items-center gap-2.5 select-none" translate="no">
      <svg
        className={`${iconSize} shrink-0`}
        viewBox="0 0 40 40"
        fill="none"
        aria-hidden="true"
      >
        <defs>
          <radialGradient id={bgId} cx="30%" cy="25%" r="85%">
            <stop offset="0%" stopColor="#9ED8FF" />
            <stop offset="55%" stopColor="#4FA3F7" />
            <stop offset="100%" stopColor="#2563EB" />
          </radialGradient>
          <radialGradient id={sunId} cx="35%" cy="30%" r="75%">
            <stop offset="0%" stopColor="#FFF5C4" />
            <stop offset="100%" stopColor="#FFC94A" />
          </radialGradient>
        </defs>
        <rect width="40" height="40" rx="13" fill={`url(#${bgId})`} />
        {/* Soft playful cloud silhouette with expressive eyes (inspired by reference 3) */}
        <circle cx="28" cy="12" r="5.2" fill={`url(#${sunId})`} />
        <path
          d="M11.5 29.5h17.2c3.5 0 6.3-2.7 6.3-6.1 0-3.1-2.3-5.7-5.4-6-.9-3.4-4-5.9-7.7-5.9-4.1 0-7.5 3-8 7-2.6.5-4.6 2.7-4.6 5.4 0 3.1 2.5 5.6 5.6 5.6h-3.4z"
          fill="#FFFFFF"
          fillOpacity="0.96"
        />
        <ellipse cx="17.8" cy="23.2" rx="2.3" ry="2.7" fill="#111318" />
        <ellipse cx="24.2" cy="23.2" rx="2.3" ry="2.7" fill="#111318" />
        <circle cx="17.1" cy="22.1" r="0.8" fill="#FFFFFF" />
        <circle cx="23.5" cy="22.1" r="0.8" fill="#FFFFFF" />
      </svg>
      <span
        className={`font-display font-extrabold tracking-tight text-[#111318] ${textSize}`}
      >
        TeamFlow
      </span>
    </span>
  );
}
