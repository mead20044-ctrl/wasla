const TOKEN_KEY = 'wasla_token'
const USER_KEY = 'wasla_user'

// حفظ بيانات الدخول بالمتصفح
export function saveSession(token, user) {
  localStorage.setItem(TOKEN_KEY, token)
  localStorage.setItem(USER_KEY, JSON.stringify(user))
}

export function getToken() {
  return localStorage.getItem(TOKEN_KEY)
}

export function getUser() {
  try {
    const raw = localStorage.getItem(USER_KEY)
    return raw ? JSON.parse(raw) : null
  } catch {
    return null
  }
}

export function clearSession() {
  localStorage.removeItem(TOKEN_KEY)
  localStorage.removeItem(USER_KEY)
}

// إرسال طلب تسجيل الدخول
export async function login(email, password) {
  let response

  try {
    response = await fetch('/api/login.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email, password }),
    })
  } catch {
    throw new Error('تعذر الاتصال بالخادم، حاول مرة ثانية')
  }

  let data = {}
  try {
    data = await response.json()
  } catch {
    // الرد مو بصيغة JSON
  }

  if (!response.ok) {
    throw new Error(data.message || 'حدث خطأ غير متوقع، حاول مرة ثانية')
  }

  return data
}