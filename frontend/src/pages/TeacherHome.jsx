import { useEffect, useState } from 'react'
import Logo from '../components/Logo'
import { apiGet, apiPost } from '../api'
import './TeacherHome.css'

const emptyForm = {
  class_id: '',
  subject_id: '',
  title: '',
  content: '',
  is_urgent: false,
}

export default function TeacherHome({ user, onLogout }) {
  const [classes, setClasses] = useState([])
  const [subjects, setSubjects] = useState([])
  const [form, setForm] = useState(emptyForm)
  const [loading, setLoading] = useState(true)
  const [loadError, setLoadError] = useState('')
  const [sending, setSending] = useState(false)
  const [message, setMessage] = useState({ type: '', text: '' })

  useEffect(() => {
    async function loadData() {
      try {
        const [classesData, subjectsData] = await Promise.all([
          apiGet('classes.php'),
          apiGet('subjects.php'),
        ])

        setClasses(classesData.classes ?? [])
        setSubjects(subjectsData.subjects ?? [])
      } catch (err) {
        setLoadError(err.message)
      } finally {
        setLoading(false)
      }
    }

    loadData()
  }, [])

  function updateField(name, value) {
    setForm((current) => ({ ...current, [name]: value }))
  }

  async function handleSubmit(e) {
    e.preventDefault()

    if (!form.class_id || !form.title.trim()) {
      setMessage({
        type: 'error',
        text: 'الرجاء اختيار الفصل وكتابة عنوان الإعلان',
      })
      return
    }

    setSending(true)
    setMessage({ type: '', text: '' })

    try {
      await apiPost('announcements.php', {
        class_id: Number(form.class_id),
        subject_id: form.subject_id ? Number(form.subject_id) : null,
        title: form.title.trim(),
        content: form.content.trim(),
        is_urgent: form.is_urgent,
      })

      setMessage({
        type: 'success',
        text: 'تم نشر الإعلان وإرسال إشعار لأولياء أمور الفصل',
      })
      setForm((current) => ({ ...emptyForm, class_id: current.class_id }))
    } catch (err) {
      setMessage({ type: 'error', text: err.message })
    } finally {
      setSending(false)
    }
  }

  return (
    <div className="teacher-page">
      <header className="teacher-header">
        <div className="teacher-brand">
          <Logo size={34} primary="#12305a" />
          <span>وصلة</span>
        </div>
        <button className="teacher-logout" onClick={onLogout}>
          تسجيل الخروج
        </button>
      </header>

      <main className="teacher-main">
        <h1>أهلًا {user.full_name}</h1>
        <p className="teacher-sub">نشر إعلان لأولياء أمور الفصل</p>

        {loading && <p className="teacher-status">جاري التحميل...</p>}

        {loadError && (
          <div className="teacher-alert teacher-alert-error" role="alert">
            {loadError}
          </div>
        )}

        {!loading && !loadError && (
          <form className="teacher-form" onSubmit={handleSubmit}>
            <label htmlFor="class_id">الفصل</label>
            <select
              id="class_id"
              value={form.class_id}
              onChange={(e) => updateField('class_id', e.target.value)}
            >
              <option value="">اختيار الفصل</option>
              {classes.map((item) => (
                <option key={item.id} value={item.id}>
                  {item.name}
                </option>
              ))}
            </select>

            <label htmlFor="subject_id">المادة (اختياري)</label>
            <select
              id="subject_id"
              value={form.subject_id}
              onChange={(e) => updateField('subject_id', e.target.value)}
            >
              <option value="">بدون مادة (إعلان عام)</option>
              {subjects.map((item) => (
                <option key={item.id} value={item.id}>
                  {item.name}
                </option>
              ))}
            </select>

            <label htmlFor="title">عنوان الإعلان</label>
            <input
              id="title"
              type="text"
              placeholder="مثال: اجتماع أولياء الأمور"
              value={form.title}
              onChange={(e) => updateField('title', e.target.value)}
            />

            <label htmlFor="content">التفاصيل</label>
            <textarea
              id="content"
              rows="5"
              placeholder="اكتب تفاصيل الإعلان هنا"
              value={form.content}
              onChange={(e) => updateField('content', e.target.value)}
            />

            <label className="teacher-check">
              <input
                type="checkbox"
                checked={form.is_urgent}
                onChange={(e) => updateField('is_urgent', e.target.checked)}
              />
              <span>إعلان عاجل</span>
            </label>

            {message.text && (
              <div
                className={`teacher-alert teacher-alert-${message.type}`}
                role="alert"
              >
                {message.text}
              </div>
            )}

            <button type="submit" className="teacher-submit" disabled={sending}>
              {sending ? 'جاري النشر...' : 'نشر الإعلان'}
            </button>
          </form>
        )}
      </main>
    </div>
  )
}