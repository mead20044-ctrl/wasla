// طلبات الملفات: رفع وتحميل.
// الطلبات العادية بـ api.js ترسل JSON فقط، والملفات تحتاج طريقة ثانية.

const API_BASE = '/api/'

function authHeaders() {
  const token = localStorage.getItem('wasla_token')

  return token ? { Authorization: `Bearer ${token}` } : {}
}

function handleUnauthorized() {
  localStorage.removeItem('wasla_token')
  localStorage.removeItem('wasla_user')
  window.location.reload()
}

async function readError(response) {
  try {
    const data = await response.json()

    return data.message || 'حدث خطأ غير متوقع'
  } catch {
    return 'وصل رد غير متوقع من الخادم'
  }
}

// رفع ملف (FormData)
export async function apiUpload(path, formData) {
  const response = await fetch(API_BASE + path, {
    method: 'POST',
    headers: authHeaders(),
    body: formData,
  })

  if (response.status === 401) {
    handleUnauthorized()
    throw new Error('انتهت الجلسة، الرجاء تسجيل الدخول')
  }

  if (!response.ok) {
    throw new Error(await readError(response))
  }

  return response.json()
}

// تحميل ملف: السيرفر يفحص الصلاحيات ثم يرسله
export async function downloadFile(id, fileName) {
  const response = await fetch(`${API_BASE}file_download.php?id=${id}`, {
    headers: authHeaders(),
  })

  if (response.status === 401) {
    handleUnauthorized()
    throw new Error('انتهت الجلسة، الرجاء تسجيل الدخول')
  }

  if (!response.ok) {
    throw new Error(await readError(response))
  }

  const blob = await response.blob()
  const url = URL.createObjectURL(blob)

  const link = document.createElement('a')
  link.href = url
  link.download = fileName
  document.body.appendChild(link)
  link.click()
  link.remove()

  URL.revokeObjectURL(url)
}