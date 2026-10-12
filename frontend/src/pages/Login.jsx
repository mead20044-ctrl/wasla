import { useState } from 'react'
import Logo from '../components/Logo'
import { login, saveSession } from '../api'
import './Login.css'

export default function Login({ onLogin }) {
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [showPassword, setShowPassword] = useState(false)
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(false)

  async function handleSubmit(e) {
    e.preventDefault()

    if (!email || !password) {
      setError('الرجاء إدخال البريد الإلكتروني وكلمة المرور')
      return
    }

    setError('')
    setLoading(true)

    try {
      const data = await login(email.trim(), password)
      saveSession(data.token, data.user)
      onLogin(data.user)
    } catch (err) {
      setError(err.message)
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="auth-layout">
      <aside className="auth-brand">
        <div className="brand-inner">
          <Logo size={96} />
          <h1>وصـلـة</h1>
          

          <ul className="brand-points">
            
          </ul>
        </div>
      </aside>

      <main className="auth-form-wrap">
        <form className="auth-form" onSubmit={handleSubmit}>
          <h2>أهلًا بك</h2>
          <p className="auth-form-sub">سجّل دخولك لمتابعة أبنائك</p>

          <label htmlFor="email">البريد الإلكتروني</label>
          <input
            id="email"
            type="email"
            placeholder="name@example.com"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
          />

          <label htmlFor="password">كلمة المرور</label>
          <div className="password-field">
            <input
              id="password"
              type={showPassword ? 'text' : 'password'}
              placeholder="••••••••"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
            />
            <button
              type="button"
              className="toggle-password"
              onClick={() => setShowPassword(!showPassword)}
            >
              {showPassword ? 'إخفاء' : 'إظهار'}
            </button>
          </div>

          {error && (
            <div className="auth-error" role="alert">
              {error}
            </div>
          )}

          <button type="submit" className="auth-submit" disabled={loading}>
            {loading ? 'جاري تسجيل الدخول...' : 'تسجيل الدخول'}
          </button>

          <p className="auth-help">حساب جديد؟ تواصل مع إدارة مدرستك</p>
        </form>
      </main>
    </div>
  )
}