import { useState } from 'react'
import AppHeader from '../components/AppHeader'
import { apiPost } from '../api'
import './Account.css'

const ROLE_LABELS = {
  admin: 'الإدارة',
  teacher: 'معلم',
  parent: 'ولي أمر',
}

const emptyForm = { current: '', next: '', confirm: '' }

export default function Account({ user, onLogout }) {
  const [form, setForm] = useState(emptyForm)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')

  function updateField(name, value) {
    setForm((prev) => ({ ...prev, [name]: value }))
  }

  async function handleSubmit(e) {
    e.preventDefault()
    setSuccess('')

    if (!form.current || !form.next || !form.confirm) {
      setError('الرجاء تعبئة جميع الحقول')
      return
    }

    if (form.next.length < 8) {
      setError('كلمة المرور الجديدة يجب أن تكون 8 أحرف على الأقل')
      return
    }

    if (form.next !== form.confirm) {
      setError('تأكيد كلمة المرور غير مطابق')
      return
    }

    if (form.next === form.current) {
      setError('كلمة المرور الجديدة يجب أن تختلف عن الحالية')
      return
    }

    setSaving(true)
    setError('')

    try {
      await apiPost('password.php', {
        current_password: form.current,
        new_password: form.next,
      })

      setSuccess('تم تغيير كلمة المرور بنجاح')
      setForm(emptyForm)
    } catch (err) {
      setError(err.message)
    } finally {
      setSaving(false)
    }
  }

  return (
    <div className="account-page">
      <AppHeader onLogout={onLogout} />

      <main className="account-main">
        <h1>حسابي</h1>
        <p className="account-sub">بيانات حسابك وتغيير كلمة المرور</p>

        <section className="account-card">
          <h2>بيانات الحساب</h2>

          <div className="account-row">
            <span className="account-label">الاسم</span>
            <span>{user.full_name}</span>
          </div>

          <div className="account-row">
            <span className="account-label">البريد الإلكتروني</span>
            <bdi dir="ltr">{user.email}</bdi>
          </div>

          <div className="account-row">
            <span className="account-label">الدور</span>
            <span>{ROLE_LABELS[user.role] ?? user.role}</span>
          </div>
        </section>

        <form className="account-card" onSubmit={handleSubmit}>
          <h2>تغيير كلمة المرور</h2>

          <label htmlFor="current">كلمة المرور الحالية</label>
          <input
            id="current"
            type="password"
            autoComplete="current-password"
            value={form.current}
            onChange={(e) => updateField('current', e.target.value)}
          />

          <label htmlFor="next">كلمة المرور الجديدة (8 أحرف على الأقل)</label>
          <input
            id="next"
            type="password"
            autoComplete="new-password"
            value={form.next}
            onChange={(e) => updateField('next', e.target.value)}
          />

          <label htmlFor="confirm">تأكيد كلمة المرور الجديدة</label>
          <input
            id="confirm"
            type="password"
            autoComplete="new-password"
            value={form.confirm}
            onChange={(e) => updateField('confirm', e.target.value)}
          />

          {error && (
            <div className="account-alert account-alert-error" role="alert">
              {error}
            </div>
          )}

          {success && (
            <div className="account-alert account-alert-success" role="status">
              {success}
            </div>
          )}

          <button type="submit" className="account-submit" disabled={saving}>
            {saving ? 'جاري الحفظ...' : 'حفظ كلمة المرور'}
          </button>
        </form>
      </main>
    </div>
  )
}