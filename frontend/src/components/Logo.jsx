export default function Logo({ size = 64, primary = '#ffffff', accent = '#1f5f87' }) {
  return (
    <svg width={size} height={size} viewBox="0 0 64 64" fill="none" aria-hidden="true">
      <circle cx="23" cy="32" r="14" stroke={primary} strokeWidth="5" />
      <circle cx="41" cy="32" r="14" stroke={accent} strokeWidth="5" />
      <path d="M29.57 19.64 A14 14 0 0 1 34.03 23.38" stroke={primary} strokeWidth="5" />
    </svg>
  )
}