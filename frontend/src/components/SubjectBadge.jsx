import './SubjectBadge.css'

// ألوان هادئة تناسب الهوية الرسمية
const COLORS = [
  { bg: '#e8eef9', fg: '#1b4079' },
  { bg: '#e6f4ef', fg: '#0f6b4f' },
  { bg: '#fdf0e3', fg: '#9a5410' },
  { bg: '#f1eafb', fg: '#5b2f9a' },
  { bg: '#fdeaea', fg: '#a12b2b' },
  { bg: '#e5f4f7', fg: '#176579' },
]

// نفس الاسم يعطي نفس اللون دائمًا
function pickColor(name) {
  let hash = 0

  for (const char of name) {
    hash = (hash * 31 + char.codePointAt(0)) % 100000
  }

  return COLORS[hash % COLORS.length]
}

// أول حرف مميز: نتخطى «ال» التعريف (اللغة العربية ← ل)
function firstLetter(name) {
  const trimmed = name.trim()
  const base =
    trimmed.startsWith('ال') && trimmed.length > 2 ? trimmed.slice(2) : trimmed

  return Array.from(base)[0] ?? '?'
}

export default function SubjectBadge({ name }) {
  if (!name) {
    return null
  }

  const color = pickColor(name)

  return (
    <span
      className="subject-badge"
      style={{ background: color.bg, color: color.fg }}
      title={name}
    >
      <span className="subject-badge-icon" aria-hidden="true">
        {firstLetter(name)}
      </span>
      <span className="subject-badge-name">{name}</span>
    </span>
  )
}