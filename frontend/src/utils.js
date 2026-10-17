// يحول تاريخ مثل 2026-10-15 إلى: ١٥ أكتوبر
export function formatDate(value) {
  if (!value) return ''

  const text = String(value)
  const date = new Date(text.length === 10 ? `${text}T00:00:00` : text.replace(' ', 'T'))

  if (Number.isNaN(date.getTime())) return text

  return date.toLocaleDateString('ar-SA-u-ca-gregory', {
    day: 'numeric',
    month: 'long',
  })
}

// يحول 09:00:00 إلى 09:00
export function formatTime(value) {
  if (!value) return ''
  return String(value).slice(0, 5)
}// يحول 2026-10-17 14:55:48 إلى وقت مثل: ٢:٥٥ م
export function formatMessageTime(value) {
  if (!value) return ''

  const date = new Date(String(value).replace(' ', 'T'))
  if (Number.isNaN(date.getTime())) return ''

  return date.toLocaleTimeString('ar-SA-u-ca-gregory', {
    hour: 'numeric',
    minute: '2-digit',
  })
}