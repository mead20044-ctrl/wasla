import { useEffect, useState } from 'react'
import AppHeader from '../components/AppHeader'
import { apiGet, apiPost } from '../api'
import './TeacherHome.css'

const TYPES = {
  announcement: {
    label: 'إعلان',
    endpoint: 'announcements.php',
    titleLabel: 'عنوان الإعلان',
    detailsLabel: 'التفاصيل',
    button: 'نشر الإعلان',
    success: 'تم نشر الإعلان وإرسال إشعار لأولياء أمور الفصل',
  },
  assignment: {
    label: 'واجب',
    endpoint: 'assignments.php',
    titleLabel: 'عنوان الواجب',
    detailsLabel: 'وصف الواجب',
    button: 'إضافة الواجب',
    success: 'تمت إضافة الواجب وإرسال إشعار لأولياء أمور الفصل',
  },
  exam: {
    label: 'اختبار',
    endpoint: 'exams.php',
    titleLabel: 'عنوان الاختبار',
    detailsLabel: 'الدروس المطلوبة',
    button: 'إضافة الاختبار',
    success: 'تمت إضافة الاختبار وإرسال إشعار لأولياء أمور الفصل',
  },
}

const emptyForm = {
  class_id: '',
  subject_id: '',
  title: '',
  details: '',
  is_urgent: false,
  due_date: '',
  exam_date: '',
  exam_time: '',
}

// يجهز البيانات بالشكل اللي يتوقعه كل API
function buildPayload(type, form) {
  const base = {
    class_id: Number(form.class_id),
    subject_id: form.subject_id ? Number(form.subject_id) : null,
    title: form.title.trim(),
  }

  if (type === 'announcement') {
    return {
      ...base,
      content: form.details.trim(),
      is_urgent: form.is_urgent,
    }
  }

  if (type === 'assignment') {
    return {
      ...base,
      description: form.details.trim(),
      due_date: form.due_date || null,
    }
  }

  return {
    ...base,
    scope: form.details.trim(),
    exam_date: form.exam_date || null,
    exam_time: form.exam_time || null,
  }
}

export default function TeacherHome({ user, onLogout }) {
  const [teaching, setTeaching] = useState([])
  const [type, setType] = useState('announcement')
  const [form, setForm] = useState(emptyForm)
  const [loading, setLoading] = useState(true)
  const [loadError, setLoadError] = useState('')
  const [sending, setSending] = useState(false)
  const [message, setMessage] = useState({ kind: '', text: '' })

  const current = TYPES[type]
  const subjectRequired = type !== 'announcement'

  // الفصول المسندة للمعلم (بدون تكرار)
  const classes = []

  teaching.forEach((row) => {
    const exists = classes.some((item) => Number(item.id) === Number(row.class_id))

    if (!exists) {
      classes.push({ id: row.class_id, name: row.class_name })
    }
  })

  // مواده بالفصل المختار فقط
  const subjects = teaching.filter(
    (row) => Number(row.class_id) === Number(form.class_id),
  )

  useEffect(() => {
    async function loadData() {
      try {
        const data = await apiGet('teacher_assignments.php')
        setTeaching(data.teaching ?? [])
      } catch (err) {
        setLoadError(err.message)
      } finally {
        setLoading(false)
      }
    }

    loadData()
  }, [])

  function updateField(name, value) {
    setForm((prev) => ({ ...prev, [name]: value }))
  }

  // لما يتغير الفصل، نفرّغ المادة لأن مواد الفصل الجديد مختلفة
  function handleClassChange(value) {
    setForm((prev) => ({ ...prev, class_id: value, subject_id: '' }))
  }

  function changeType(newType) {
    setType(newType)
    setMessage({ kind: '', text: '' })
  }

  async function handleSubmit(e) {
    e.preventDefault()

    const missing =
      !form.class_id ||
      !form.title.trim() ||
      (subjectRequired && !form.subject_id)

    if (missing) {
      setMessage({
        kind: 'error',
        text: subjectRequired
          ? 'الرجاء اختيار الفصل والمادة وكتابة العنوان'
          : 'الرجاء اختيار الفصل وكتابة العنوان',
      })
      return
    }

    setSending(true)
    setMessage({ kind: '', text: '' })

    try {
      await apiPost(current.endpoint, buildPayload(type, form))

      setMessage({ kind: 'success', text: current.success })
      setForm((prev) => ({
        ...emptyForm,
        class_id: prev.class_id,
        subject_id: prev.subject_id,
      }))
    } catch (err) {
      setMessage({ kind: 'error', text: err.message })
    } finally {
      setSending(false)
    }
  }

  return (
    <div className="teacher-page">
      <AppHeader onLogout={onLogout} />

      <main className="teacher-main">
        <h1>أهلًا {user.full_name}</h1>
        <p className="teacher-sub">
          نشر إعلان أو واجب أو اختبار لأولياء أمور الفصل
        </p>

        {loading && <p className="teacher-status">جاري التحميل...</p>}

        {loadError && (
          <div className="teacher-alert teacher-alert-error" role="alert">
            {loadError}
          </div>
        )}

        {!loading && !loadError && teaching.length === 0 && (
          <div className="teacher-alert teacher-alert-error" role="alert">
            لم يُسند لك أي فصل أو مادة بعد. تواصل مع الإدارة لإسناد فصولك ومواد
            التدريس.
          </div>
        )}

        {!loading && !loadError && teaching.length > 0 && (
          <>
            <div className="teacher-tabs">
              {Object.entries(TYPES).map(([key, item]) => (
                <button
                  key={key}
                  type="button"
                  className={`teacher-tab ${key === type ? 'teacher-tab-active' : ''}`}
                  onClick={() => changeType(key)}
                >
                  {item.label}
                </button>
              ))}
            </div>

            <form className="teacher-form" onSubmit={handleSubmit}>
              <label htmlFor="class_id">الفصل</label>
              <select
                id="class_id"
                value={form.class_id}
                onChange={(e) => handleClassChange(e.target.value)}
              >
                <option value="">اختيار الفصل</option>
                {classes.map((item) => (
                  <option key={item.id} value={item.id}>
                    {item.name}
                  </option>
                ))}
              </select>

              <label htmlFor="subject_id">
                {subjectRequired ? 'المادة' : 'المادة (اختياري)'}
              </label>
              <select
                id="subject_id"
                value={form.subject_id}
                onChange={(e) => updateField('subject_id', e.target.value)}
                disabled={!form.class_id}
              >
                <option value="">
                  {!form.class_id
                    ? 'اختيار الفصل أولًا'
                    : subjectRequired
                      ? 'اختيار المادة'
                      : 'بدون مادة (إعلان عام)'}
                </option>
                {subjects.map((row) => (
                  <option key={row.subject_id} value={row.subject_id}>
                    {row.subject_name}
                  </option>
                ))}
              </select>

              <label htmlFor="title">{current.titleLabel}</label>
              <input
                id="title"
                type="text"
                value={form.title}
                onChange={(e) => updateField('title', e.target.value)}
              />

              {type === 'assignment' && (
                <>
                  <label htmlFor="due_date">موعد التسليم</label>
                  <input
                    id="due_date"
                    type="date"
                    value={form.due_date}
                    onChange={(e) => updateField('due_date', e.target.value)}
                  />
                </>
              )}

              {type === 'exam' && (
                <div className="teacher-row">
                  <div>
                    <label htmlFor="exam_date">تاريخ الاختبار</label>
                    <input
                      id="exam_date"
                      type="date"
                      value={form.exam_date}
                      onChange={(e) => updateField('exam_date', e.target.value)}
                    />
                  </div>
                  <div>
                    <label htmlFor="exam_time">الوقت</label>
                    <input
                      id="exam_time"
                      type="time"
                      value={form.exam_time}
                      onChange={(e) => updateField('exam_time', e.target.value)}
                    />
                  </div>
                </div>
              )}

              <label htmlFor="details">{current.detailsLabel}</label>
              <textarea
                id="details"
                rows="4"
                value={form.details}
                onChange={(e) => updateField('details', e.target.value)}
              />

              {type === 'announcement' && (
                <label className="teacher-check">
                  <input
                    type="checkbox"
                    checked={form.is_urgent}
                    onChange={(e) => updateField('is_urgent', e.target.checked)}
                  />
                  <span>إعلان عاجل</span>
                </label>
              )}

              {message.text && (
                <div
                  className={`teacher-alert teacher-alert-${message.kind}`}
                  role="alert"
                >
                  {message.text}
                </div>
              )}

              <button
                type="submit"
                className="teacher-submit"
                disabled={sending}
              >
                {sending ? 'جاري الإرسال...' : current.button}
              </button>
            </form>
          </>
        )}
      </main>
    </div>
  )
}