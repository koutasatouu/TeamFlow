import { useEffect, useId, useState } from 'react';

/**
 * Ilustrasi karakter maskot TeamFlow bergaya Playful Soft Airbrush + Doodle.
 * Responsif terhadap interaksi user (fokus input & toggle password),
 * menghormati prefers-reduced-motion.
 */
export function TeamMascotCanvas({
  bubbleText = 'Hello~',
  mood = 'idle', // 'idle' | 'focus' | 'shy' | 'peek' | 'happy'
  compact = false,
}) {
  const uid = useId().replace(/:/g, '');
  const ids = {
    softGlow: `softGlow-${uid}`,
    bubbleShadow: `bubbleShadow-${uid}`,
    gradMint: `gradMint-${uid}`,
    gradPink: `gradPink-${uid}`,
    gradCoral: `gradCoral-${uid}`,
    gradSkyCloud: `gradSkyCloud-${uid}`,
    gradYellow: `gradYellow-${uid}`,
    gradApricot: `gradApricot-${uid}`,
  };
  const [pointerOffset, setPointerOffset] = useState({ x: 0, y: 0 });
  const [reducedMotion, setReducedMotion] = useState(() =>
    typeof window !== 'undefined'
      ? window.matchMedia('(prefers-reduced-motion: reduce)').matches
      : false
  );

  useEffect(() => {
    const media = window.matchMedia('(prefers-reduced-motion: reduce)');
    const onChange = (event) => setReducedMotion(event.matches);
    media.addEventListener('change', onChange);
    return () => media.removeEventListener('change', onChange);
  }, []);

  useEffect(() => {
    if (reducedMotion || compact) return undefined;

    const handleMove = (event) => {
      const nx = (event.clientX / window.innerWidth - 0.5) * 2;
      const ny = (event.clientY / window.innerHeight - 0.5) * 2;
      setPointerOffset({
        x: Math.max(-1, Math.min(1, nx)) * 3.2,
        y: Math.max(-1, Math.min(1, ny)) * 2.4,
      });
    };

    window.addEventListener('pointermove', handleMove, { passive: true });
    return () => window.removeEventListener('pointermove', handleMove);
  }, [reducedMotion, compact]);

  // Determine pupil shift from current form interaction mood
  let eyeX = pointerOffset.x;
  let eyeY = pointerOffset.y;

  if (mood === 'focus') {
    eyeX = compact ? 0 : 3.2;
    eyeY = compact ? 2.5 : 0.4;
  } else if (mood === 'shy') {
    eyeX = -3.4;
    eyeY = -2.8;
  } else if (mood === 'peek') {
    eyeX = compact ? 1.5 : 3.6;
    eyeY = 1.2;
  } else if (mood === 'happy') {
    eyeX = 0;
    eyeY = -1;
  }

  if (reducedMotion) {
    eyeX = 0;
    eyeY = 0;
  }

  const eyeTransition = reducedMotion
    ? undefined
    : { transition: 'transform 220ms cubic-bezier(0.22, 1, 0.36, 1)' };

  return (
    <div
      className={`relative w-full select-none ${
        compact ? 'max-w-[390px] mx-auto' : 'max-w-[460px] mx-auto'
      }`}
      aria-hidden="true"
    >
      <svg
        viewBox="0 0 440 360"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        className="w-full h-auto overflow-visible tf-enter"
      >
        <defs>
          {/* Soft airbrush glow filters */}
          <filter id={ids.softGlow} x="-20%" y="-20%" width="140%" height="140%">
            <feGaussianBlur stdDeviation="7" result="blur" />
            <feColorMatrix
              in="blur"
              type="matrix"
              values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 0.28 0"
            />
            <feMerge>
              <feMergeNode />
              <feMergeNode in="SourceGraphic" />
            </feMerge>
          </filter>

          <filter id={ids.bubbleShadow} x="-20%" y="-20%" width="140%" height="160%">
            <feDropShadow dx="0" dy="6" stdDeviation="8" floodColor="#111318" floodOpacity="0.16" />
          </filter>

          {/* Mint Lime Buddy */}
          <radialGradient id={ids.gradMint} cx="34%" cy="28%" r="72%">
            <stop offset="0%" stopColor="#ECFFE0" />
            <stop offset="48%" stopColor="#A9EE8B" />
            <stop offset="100%" stopColor="#65C958" />
          </radialGradient>

          {/* Bubblegum Pink Mini Buddy */}
          <radialGradient id={ids.gradPink} cx="35%" cy="30%" r="72%">
            <stop offset="0%" stopColor="#FFE6F4" />
            <stop offset="52%" stopColor="#FF9BD1" />
            <stop offset="100%" stopColor="#EE5EA9" />
          </radialGradient>

          {/* Coral Peach Buddy */}
          <radialGradient id={ids.gradCoral} cx="32%" cy="26%" r="75%">
            <stop offset="0%" stopColor="#FFE0D6" />
            <stop offset="48%" stopColor="#FF8E78" />
            <stop offset="100%" stopColor="#EB5B47" />
          </radialGradient>

          {/* Sky Blue Fluffy Cloud Buddy */}
          <radialGradient id={ids.gradSkyCloud} cx="32%" cy="26%" r="76%">
            <stop offset="0%" stopColor="#F2FAFF" />
            <stop offset="45%" stopColor="#8FD0FF" />
            <stop offset="100%" stopColor="#489AF2" />
          </radialGradient>

          {/* Butter Yellow Buddy */}
          <radialGradient id={ids.gradYellow} cx="34%" cy="26%" r="74%">
            <stop offset="0%" stopColor="#FFF7D4" />
            <stop offset="50%" stopColor="#FFD668" />
            <stop offset="100%" stopColor="#F0AC2B" />
          </radialGradient>

          {/* Apricot Mini Glasses Buddy */}
          <radialGradient id={ids.gradApricot} cx="34%" cy="28%" r="72%">
            <stop offset="0%" stopColor="#FFE8D4" />
            <stop offset="52%" stopColor="#FFA96C" />
            <stop offset="100%" stopColor="#EE7A38" />
          </radialGradient>
        </defs>

        {/* Playful looping ink doodle string connecting top friends */}
        <path
          d="M150 96 C175 72, 206 105, 198 118 C191 129, 179 116, 189 96 C206 63, 275 56, 336 74"
          stroke="#111318"
          strokeWidth="2.4"
          strokeLinecap="round"
          fill="none"
          opacity="0.88"
        />

        {/* 1. MINT LIME BUDDY (Top-Left) */}
        <g className="tf-mascot-group" filter={`url(#${ids.softGlow})`}>
          <circle cx="78" cy="96" r="56" fill={`url(#${ids.gradMint})`} />
          {/* Soft blush */}
          <ellipse cx="52" cy="108" rx="9" ry="5" fill="#52B747" opacity="0.22" />
          <ellipse cx="106" cy="108" rx="9" ry="5" fill="#52B747" opacity="0.22" />
          {/* Expressive doodle hair crown */}
          <path
            d="M36 86 C56 80, 68 62, 74 44 C82 64, 96 74, 114 70"
            stroke="#111318"
            strokeWidth="7.5"
            strokeLinecap="round"
            strokeLinejoin="round"
            fill="none"
          />
          {/* Playful orbital ribbon around chin */}
          <path
            d="M25 122 C65 138, 134 134, 146 116 C152 107, 144 98, 134 95"
            stroke="#111318"
            strokeWidth="2.2"
            strokeLinecap="round"
            fill="none"
          />
          {/* Happy squinting cyclops/cute eye */}
          <path
            d="M72 95 C75 84, 89 84, 92 95"
            stroke="#111318"
            strokeWidth="6.5"
            strokeLinecap="round"
            fill="none"
          />
          {/* Warm smile */}
          <path
            d="M68 113 C77 122, 91 121, 98 112"
            stroke="#111318"
            strokeWidth="6.2"
            strokeLinecap="round"
            fill="none"
          />
        </g>

        {/* 2. BUBBLEGUM PINK MINI BUDDY (Top-Center) */}
        <g className="tf-mascot-group" filter={`url(#${ids.softGlow})`}>
          <circle cx="194" cy="64" r="32" fill={`url(#${ids.gradPink})`} />
          <g
            style={{
              transform: `translate3d(${eyeX * 0.65}px, ${eyeY * 0.65}px, 0)`,
              ...eyeTransition,
            }}
          >
            <rect x="184" y="54" width="6.5" height="15" rx="3.25" fill="#111318" />
            <rect x="197" y="55" width="6.5" height="15" rx="3.25" fill="#111318" />
          </g>
        </g>

        {/* 3. CORAL PEACH BUDDY (Top-Right) */}
        <g className="tf-mascot-group" filter={`url(#${ids.softGlow})`}>
          <circle cx="354" cy="100" r="61" fill={`url(#${ids.gradCoral})`} />
          {/* Iconic curly doodle hair loop */}
          <path
            d="M326 48 C342 54, 368 56, 376 42 C382 32, 370 28, 366 37 C361 48, 384 62, 412 68"
            stroke="#111318"
            strokeWidth="7.5"
            strokeLinecap="round"
            strokeLinejoin="round"
            fill="none"
          />
          {/* Eyes */}
          <ellipse cx="328" cy="88" rx="12" ry="14" fill="#FFFFFF" />
          <ellipse cx="354" cy="91" rx="12" ry="14" fill="#FFFFFF" />
          <g
            style={{
              transform: `translate3d(${eyeX}px, ${eyeY}px, 0)`,
              ...eyeTransition,
            }}
          >
            <circle cx="326" cy="89" r="5.8" fill="#111318" />
            <circle cx="352" cy="92" r="5.8" fill="#111318" />
            <circle cx="324" cy="86.5" r="2" fill="#FFFFFF" />
            <circle cx="350" cy="89.5" r="2" fill="#FFFFFF" />
          </g>
          {/* Cheerful open mouth */}
          {mood === 'shy' ? (
            <path
              d="M328 117 C335 113, 344 113, 350 117"
              stroke="#111318"
              strokeWidth="5.5"
              strokeLinecap="round"
              fill="none"
            />
          ) : (
            <path
              d="M324 111 C326 127, 348 128, 353 114 Z"
              fill="#111318"
              stroke="#111318"
              strokeWidth="3"
              strokeLinejoin="round"
            />
          )}
        </g>

        {/* 4. SKY BLUE FLUFFY CLOUD-BUDDY (Bottom-Left — inspired by Ref 1 + Ref 3) */}
        <g className="tf-mascot-group" filter={`url(#${ids.softGlow})`}>
          {/* Soft fluffy cloud shape */}
          <circle cx="88" cy="242" r="64" fill={`url(#${ids.gradSkyCloud})`} />
          <circle cx="44" cy="252" r="40" fill={`url(#${ids.gradSkyCloud})`} />
          <circle cx="130" cy="256" r="42" fill={`url(#${ids.gradSkyCloud})`} />
          {/* Tilted black doodle brow band */}
          <path
            d="M42 204 C68 188, 96 180, 128 178"
            stroke="#111318"
            strokeWidth="8.5"
            strokeLinecap="round"
            fill="none"
          />
          <path
            d="M72 212 C84 205, 98 202, 110 203"
            stroke="#111318"
            strokeWidth="5.2"
            strokeLinecap="round"
            fill="none"
          />
          {/* Big expressive cloud eyes (like Ref 3!) */}
          <ellipse cx="96" cy="233" rx="14" ry="15.5" fill="#FFFFFF" />
          <ellipse cx="127" cy="228" rx="14" ry="15.5" fill="#FFFFFF" />
          <g
            style={{
              transform: `translate3d(${eyeX}px, ${eyeY}px, 0)`,
              ...eyeTransition,
            }}
          >
            <circle cx="98" cy="234" r="6.8" fill="#111318" />
            <circle cx="129" cy="229" r="6.8" fill="#111318" />
            <circle cx="95.5" cy="231" r="2.2" fill="#FFFFFF" />
            <circle cx="126.5" cy="226" r="2.2" fill="#FFFFFF" />
          </g>
          {/* Confident cute grin */}
          <path
            d="M84 264 C96 277, 118 275, 127 262"
            stroke="#111318"
            strokeWidth="6.8"
            strokeLinecap="round"
            fill="none"
          />
        </g>

        {/* 5. BUTTER YELLOW BUDDY (Bottom-Right) */}
        <g className="tf-mascot-group" filter={`url(#${ids.softGlow})`}>
          <circle cx="348" cy="256" r="72" fill={`url(#${ids.gradYellow})`} />
          {/* Playful swooping hair fringe */}
          <path
            d="M332 178 C338 206, 376 218, 412 222"
            stroke="#111318"
            strokeWidth="8.2"
            strokeLinecap="round"
            fill="none"
          />
          {/* Cute curved eyebrow */}
          <path
            d="M306 208 C314 198, 328 198, 336 208"
            stroke="#111318"
            strokeWidth="5.8"
            strokeLinecap="round"
            fill="none"
          />
          {/* Big bright eyes */}
          <ellipse cx="314" cy="238" rx="13.5" ry="15.5" fill="#FFFFFF" />
          <ellipse cx="344" cy="239" rx="13.5" ry="15.5" fill="#FFFFFF" />
          <g
            style={{
              transform: `translate3d(${eyeX}px, ${eyeY}px, 0)`,
              ...eyeTransition,
            }}
          >
            <circle cx="312" cy="239" r="6.8" fill="#111318" />
            {/* Cute pie-eye glint like classic playful illustration */}
            <path
              d="M343 239 L350 235 A7 7 0 1 0 350 243 Z"
              fill="#111318"
            />
          </g>
          {/* Warm smile & little dimple */}
          <path
            d="M322 269 C334 281, 354 280, 364 268"
            stroke="#111318"
            strokeWidth="6.8"
            strokeLinecap="round"
            fill="none"
          />
          <path
            d="M380 282 C392 276, 398 266, 400 256"
            stroke="#111318"
            strokeWidth="6"
            strokeLinecap="round"
            fill="none"
          />
        </g>

        {/* 6. MINI APRICOT GLASSES BUDDY (Bottom-Center) */}
        <g className="tf-mascot-group" filter={`url(#${ids.softGlow})`}>
          <circle cx="212" cy="304" r="28" fill={`url(#${ids.gradApricot})`} />
          {/* Doodle tuft */}
          <path
            d="M186 293 C194 291, 200 286, 206 280"
            stroke="#111318"
            strokeWidth="4.2"
            strokeLinecap="round"
            fill="none"
          />
          {/* Cute round glasses */}
          <circle cx="215" cy="296" r="8.2" stroke="#111318" strokeWidth="2.6" fill="#FFFFFF" fillOpacity="0.45" />
          <circle cx="229" cy="293" r="7.8" stroke="#111318" strokeWidth="2.6" fill="#FFFFFF" fillOpacity="0.45" />
          <g
            style={{
              transform: `translate3d(${eyeX * 0.5}px, ${eyeY * 0.5}px, 0)`,
              ...eyeTransition,
            }}
          >
            <circle cx="216" cy="296" r="2.6" fill="#111318" />
            <circle cx="229" cy="293" r="2.6" fill="#111318" />
          </g>
          {/* Tiny 'o' mouth */}
          <circle cx="220" cy="312" r="3.4" fill="#111318" />
          {/* Little energetic bounce lines */}
          <path
            d="M196 336 C201 334, 205 337, 209 335 M197 342 C201 340, 205 343, 208 341"
            stroke="#111318"
            strokeWidth="2"
            strokeLinecap="round"
            fill="none"
            opacity="0.72"
          />
          <path
            d="M225 335 C229 337, 233 334, 237 336 M226 341 C230 343, 234 340, 237 342"
            stroke="#111318"
            strokeWidth="2"
            strokeLinecap="round"
            fill="none"
            opacity="0.72"
          />
        </g>

        {/* CENTER SPEECH BUBBLE ("Hello~" / dynamic greeting) */}
        <g
          className="tf-mascot-group"
          transform="translate(226, 188) rotate(-10)"
          filter={`url(#${ids.bubbleShadow})`}
        >
          {/* Cute doodle spark lines */}
          <path
            d="M-36 -38 L-48 -50"
            stroke="#111318"
            strokeWidth="5.5"
            strokeLinecap="round"
          />
          <path
            d="M-20 -44 L-23 -59"
            stroke="#111318"
            strokeWidth="5.5"
            strokeLinecap="round"
          />
          {/* Tiny rosy confetti dot */}
          <circle cx="-55" cy="-57" r="4.5" fill="#FF8E78" />
          <circle cx="-48" cy="-63" r="2.2" fill="#111318" />

          {/* Pill bubble body */}
          <rect x="-54" y="-26" width="108" height="48" rx="24" fill="#111318" />
          {/* Bubble tail */}
          <path d="M12 18 L24 30 L26 14 Z" fill="#111318" />
          <text
            x="0"
            y="5"
            textAnchor="middle"
            fill="#FFFFFF"
            fontFamily="Nunito, system-ui, sans-serif"
            fontWeight="800"
            fontSize="20"
            letterSpacing="0.01em"
          >
            {bubbleText}
          </text>
        </g>
      </svg>
    </div>
  );
}
