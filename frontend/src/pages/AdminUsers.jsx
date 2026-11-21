import { useEffect, useState } from 'react'
import AppHeader from '../components/AppHeader'
import { apiGet, apiPost } from '../api'
import './AdminUsers.css'

const ROLES = {
  teacher: {
    tab: 'المعلمون',
    add: 'إضافة معلم',
    empty: 'لا يوجد معلمون بعد.',
  },
  parent: {
    tab: 'أولياء الأمور',
    add: 'إضافة ولي أمر',
    empty: 'لا يوجد أولياء أمور بعد.',
  },
}

const emptyForm = { full_name: '', email: '', phone: '', password: '' }

// إعادة تعيين كلمة مرور مستخدم (للإدارة)
function ResetPassword({ user }) {
  const [open, setOpen] = useState(false)
  const [password, setPassword] = useState('')
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [done, setDone] = useState(false)

  function openBox() {
    setDone(false)
    setOpen(true)
  }

  function closeBox() {
    setOpen(false)
    setPassword('')
    setError('')
  }

  async function handleSave() {
    if (password.length < 8) {
      setError('كلمة المرور يجب أن تكون 8 أحرف على الأقل')
      return
    }

    setSaving(true)
    setError('')

    try {
      await apiPost('password.php', {
        user_id: Number(user.id),
        new_password: password,
      })

      setDone(true)
      closeBox()
    } catch (err) {
      setError(err.message)
    } finally {
      setSaving(false)
    }
  }

  if (!open) {
    return (
      <div className="reset-box">
        <button type="button" className="reset-link" onClick={openBox}>
          إعادة تعيين كلمة المرور
        </button>
        {done ? <span className="reset-done">تمت إعادة التعيين</span> : null}
      </div>
    )
  }

  return (
    <div className="reset-box">
      <div className="reset-row">
        <input
          type="text"
          dir="ltr"
          placeholder="كلمة مرور جديدة (8 أحرف)"
          value={password}
          onChange={(e) => setPassword(e.target.value)}
        />
        <button
          type="button"
          className="reset-save"
          onClick={handleSave}
          disabled={saving}
        >
          {saving ? '...' : 'حفظ'}
        </button>
        <button type="button" className="reset-cancel" onClick={closeBox}>
          إلغاء
        </button>
      </div>

      {error ? (
        <div className="reset-error" role="alert">
          {error}
        </div>
      ) : null}
    </div>
  )
}

export default function AdminUsers({ onLogout }) {
  const [role, setRole] = useState('teacher')
  const [users, setUsers] = useState([])
  const [form, setForm] = useState(emptyForm)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')
  const [reload, setReload] = useState(0)

  useEffect(() => {
    let active = true

    async function loadUsers() {
      try {
        const data = await apiGet(`users.php?role=${role}`)

        if (active) {
          setUsers(data.users ?? [])
          setError('')
        }
      } catch (err) {
        if (active) setError(err.message)
      } finally {
        if (active) setLoading(false)
      }
    }

    loadUsers()

    return () => {
      active = false
    }
  }, [role, reload])

  function updateField(name, value) {
    setForm((prev) => ({ ...prev, [name]: value }))
  }

  function changeRole(newRole) {
    if (newRole === role) return

    setRole(newRole)
    setLoading(true)
    setError('')
    setSuccess('')
    setForm(emptyForm)
  }

  async function handleSubmit(e) {
    e.preventDefault()
    setSuccess('')

    const payload = {
      full_name: form.full_name.trim(),
      email: form.email.trim(),
      phone: form.phone.trim() || null,
      password: form.password,
      role,
    }

    if (!payload.full_name || !payload.email || !payload.password) {
      setError('الرجاء تعبئة الاسم والبريد الإلكتروني وكلمة المرور')
      return
    }

    if (payload.password.length < 8) {
      setError('كلمة المرور يجب أن تكون 8 أحرف على الأقل')
      return
    }

    setSaving(true)
    setError('')

    try {
      await apiPost('users.php', payload)
      setSuccess('تمت إضافة الحساب بنجاح')
      setForm(emptyForm)
      setReload((count) => count + 1)
    } catch (err) {
      setError(err.message)
    } finally {
      setSaving(false)
    }
  }

  return (
    <div className="users-page">
      <AppHeader onLogout={onLogout} />

      <main className="users-main">
        <h1>المستخدمون</h1>
        <p className="users-sub">إنشاء حسابات المعلمين وأولياء الأمور</p>

        <div className="users-tabs">
          {Object.entries(ROLES).map(([key, item]) => (
            <button
              key={key}
              type="button"
              className={key === role ? 'users-tab users-tab-active' : 'users-tab'}
              onClick={() => changeRole(key)}
            >
              {item.tab}
            </button>
          ))}
        </div>

        <form className="users-form" onSubmit={handleSubmit}>
          <div className="users-row">
            <div>
              <label htmlFor="full_name">الاسم الكامل</label>
              <input
                id="full_name"
                type="text"
                value={form.full_name}
                onChange={(e) => updateField('full_name', e.target.value)}
              />
            </div>
            <div>
              <label htmlFor="phone">رقم الجوال (اختياري)</label>
              <input
                id="phone"
                type="text"
                dir="ltr"
                value={form.phone}
                onChange={(e) => updateField('phone', e.target.value)}
              />
            </div>
          </div>

          <div className="users-row">
            <div>
              <label htmlFor="email">البريد الإلكتروني</label>
              <input
                id="email"
                type="email"
                dir="ltr"
                value={form.email}
                onChange={(e) => updateField('email', e.target.value)}
              />
            </div>
            <div>
              <label htmlFor="password">كلمة مرور مؤقتة</label>
              <input
                id="password"
                type="text"
                dir="ltr"
                value={form.password}
                onChange={(e) => updateField('password', e.target.value)}
              />
            </div>
          </div>

          {error && (
            <div className="users-alert users-alert-error" role="alert">
              {error}
            </div>
          )}

          {success && (
            <div className="users-alert users-alert-success" role="status">
              {success}
            </div>
          )}

          <button type="submit" className="users-submit" disabled={saving}>
            {saving ? 'جاري الإضافة...' : ROLES[role].add}
          </button>
        </form>

        <section className="users-list-wrap">
          <h2>
            {ROLES[role].tab}
            <span className="users-count">{users.length}</span>
          </h2>

          {loading && <p className="users-status">جاري التحميل...</p>}

          {!loading && users.length === 0 && (
            <p className="users-status">{ROLES[role].empty}</p>
          )}

          <div className="users-list">
            {users.map((item) => (
              <div className="user-card" key={item.id}>
                <div className="user-head">
                  <div className="user-avatar">{item.full_name.charAt(0)}</div>
                  <div>
                    <div className="user-name">{item.full_name}</div>
                    <div className="user-meta">
                      <bdi dir="ltr">{item.email}</bdi>
                    </div>
                    {item.phone ? (
                      <div className="user-meta">
                        <bdi dir="ltr">{item.phone}</bdi>
                      </div>
                    ) : null}
                  </div>
                </div>

                <ResetPassword user={item} />
              </div>
            ))}
          </div>
        </section>
      </main>
    </div>
  )
}