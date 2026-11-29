import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import AppHeader from '../components/AppHeader'
import SubjectBadge from '../components/SubjectBadge'
import AckButton from '../components/AckButton'
import { apiGet, apiPost } from '../api'
import { downloadFile } from '../filesApi'
import { formatDate } from '../utils'
import './StudentPage.css'

const TABS = [
  { key: 'assignments', label: 'الواجبات' },
  { key: 'exams', label: 'الاختبارات' },
  { key: 'announcements', label: 'الإعلانات' },
  { key: 'files', label: 'الملفات' },
  { key: 'teachers', label: 'المعلمون' },
]

// تاريخ اليوم بصيغة YYYY-MM-DD حسب توقيت الجهاز
function todayString() {
  const now = new Date()
  const month = String(now.getMonth() + 1).padStart(2, '0')
  const day = String(now.getDate()).padStart(2, '0')

  return `${now.getFullYear()}-${month}-${day}`
}

function getExtension(name) {
  const index = name.lastIndexOf('.')

  return index === -1 ? 'FILE' : name.slice(index + 1).toUpperCase()
}

export default function StudentPage({ user, onLogout }) {
  const { id } = useParams()
  const navigate = useNavigate()

  const [data, setData] = useState(null)
  const [readIds, setReadIds] = useState([])
  const [tab, setTab] = useState('assignments')
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [actionError, setActionError] = useState('')
  const [startingId, setStartingId] = useState(null)
  const [downloadingId, setDownloadingId] = useState(null)

  const today = todayString()
  const isParent = user.role === 'parent'

  useEffect(() => {
    let active = true

    async function loadData() {
      try {
        const [result, readsData] = await Promise.all([
          apiGet(`student_overview.php?student_id=${id}`),
          // حالة «تم الاطلاع» لولي الأمر فقط، ولو فشلت نكمل بدونها
          isParent
            ? apiGet('announcement_reads.php').catch(() => ({ read_ids: [] }))
            : Promise.resolve({ read_ids: [] }),
        ])

        if (active) {
          setData(result)
          setReadIds(readsData.read_ids ?? [])
          setError('')
        }
      } catch (err) {
        if (active) setError(err.message)
      } finally {
        if (active) setLoading(false)
      }
    }

    loadData()

    return () => {
      active = false
    }
  }, [id, isParent])

  function changeTab(key) {
    setTab(key)
    setActionError('')
  }

  function markAcknowledged(announcementId) {
    setReadIds((current) =>
      current.includes(announcementId) ? current : [...current, announcementId],
    )
  }

  // ولي الأمر يبدأ محادثة مع معلم بخصوص هذا الطالب
  async function startChat(teacher) {
    setActionError('')
    setStartingId(teacher.id)

    try {
      const result = await apiPost('conversations.php', {
        student_id: Number(id),
        other_user_id: Number(teacher.id),
      })

      navigate(`/chats/${result.conversation.id}`)
    } catch (err) {
      setActionError(err.message)
    } finally {
      setStartingId(null)
    }
  }

  async function handleDownload(item) {
    setActionError('')
    setDownloadingId(item.id)

    try {
      await downloadFile(item.id, item.file_name)
    } catch (err) {
      setActionError(err.message)
    } finally {
      setDownloadingId(null)
    }
  }

  function renderContent() {
    if (tab === 'assignments') {
      if (data.assignments.length === 0) {
        return <p className="sp-empty">لا توجد واجبات حاليًا.</p>
      }

      return data.assignments.map((item) => (
        <article className="sp-card" key={item.id}>
          <div className="sp-card-top">
            <h3>{item.title}</h3>
            <SubjectBadge name={item.subject_name} />
          </div>

          {item.description ? <p className="sp-text">{item.description}</p> : null}

          <div className="sp-meta">
            <span>
              {item.due_date
                ? `التسليم: ${formatDate(item.due_date)}`
                : 'بدون موعد تسليم'}
            </span>
            {item.due_date && item.due_date < today ? (
              <span className="sp-badge sp-badge-muted">انتهى الموعد</span>
            ) : null}
            <span>من: {item.created_by_name}</span>
          </div>
        </article>
      ))
    }

    if (tab === 'exams') {
      if (data.exams.length === 0) {
        return <p className="sp-empty">لا توجد اختبارات حاليًا.</p>
      }

      return data.exams.map((item) => (
        <article className="sp-card" key={item.id}>
          <div className="sp-card-top">
            <h3>{item.title}</h3>
            <SubjectBadge name={item.subject_name} />
          </div>

          {item.scope ? <p className="sp-text">{item.scope}</p> : null}

          <div className="sp-meta">
            <span>
              {item.exam_date ? formatDate(item.exam_date) : 'الموعد غير محدد'}
              {item.exam_time ? ` · ${item.exam_time.slice(0, 5)}` : ''}
            </span>
            {item.exam_date && item.exam_date < today ? (
              <span className="sp-badge sp-badge-muted">انتهى</span>
            ) : null}
            <span>من: {item.created_by_name}</span>
          </div>
        </article>
      ))
    }

    if (tab === 'announcements') {
      if (data.announcements.length === 0) {
        return <p className="sp-empty">لا توجد إعلانات حاليًا.</p>
      }

      return data.announcements.map((item) => (
        <article className="sp-card" key={item.id}>
          <div className="sp-card-top">
            <h3>{item.title}</h3>
            <div className="sp-tags">
              {Number(item.is_urgent) === 1 ? (
                <span className="sp-badge sp-badge-urgent">عاجل</span>
              ) : null}
              <SubjectBadge name={item.subject_name} />
            </div>
          </div>

          {item.content ? <p className="sp-text">{item.content}</p> : null}

          <div className="sp-meta">
            <span>{formatDate(item.created_at)}</span>
            <span>من: {item.created_by_name}</span>
          </div>

          {isParent && Number(item.is_urgent) === 1 ? (
            <div style={{ marginTop: 12 }}>
              <AckButton
                announcementId={item.id}
                acknowledged={readIds.includes(Number(item.id))}
                onAcknowledged={markAcknowledged}
              />
            </div>
          ) : null}
        </article>
      ))
    }

    if (tab === 'files') {
      if (data.files.length === 0) {
        return <p className="sp-empty">لا توجد ملفات حاليًا.</p>
      }

      return (
        <>
          {actionError && (
            <div className="sp-alert" role="alert">
              {actionError}
            </div>
          )}

          {data.files.map((item) => (
            <article className="sp-card sp-teacher" key={item.id}>
              <div className="sp-avatar" style={{ fontSize: 12, borderRadius: 10 }}>
                {getExtension(item.file_name)}
              </div>

              <div className="sp-teacher-info">
                <h3 style={{ overflowWrap: 'anywhere' }}>
                  <bdi>{item.file_name}</bdi>
                </h3>

                <div className="sp-meta" style={{ marginTop: 6 }}>
                  <SubjectBadge name={item.subject_name} />
                  <span>{item.uploaded_by_name}</span>
                  <span>{formatDate(item.created_at)}</span>
                </div>
              </div>

              <button
                type="button"
                className="sp-chat-btn"
                onClick={() => handleDownload(item)}
                disabled={downloadingId === item.id}
              >
                {downloadingId === item.id ? '...' : 'تحميل'}
              </button>
            </article>
          ))}
        </>
      )
    }

    // المعلمون
    if (data.teachers.length === 0) {
      return <p className="sp-empty">لم يُسند أي معلم لهذا الفصل بعد.</p>
    }

    return (
      <>
        {actionError && (
          <div className="sp-alert" role="alert">
            {actionError}
          </div>
        )}

        {data.teachers.map((teacher) => (
          <article className="sp-card sp-teacher" key={teacher.id}>
            <div className="sp-avatar">{teacher.full_name.charAt(0)}</div>

            <div className="sp-teacher-info">
              <h3>{teacher.full_name}</h3>
              <p className="sp-text">{teacher.subjects}</p>
            </div>

            {isParent ? (
              <button
                type="button"
                className="sp-chat-btn"
                onClick={() => startChat(teacher)}
                disabled={startingId === teacher.id}
              >
                {startingId === teacher.id ? '...' : 'مراسلة'}
              </button>
            ) : null}
          </article>
        ))}
      </>
    )
  }

  return (
    <div className="sp-page">
      <AppHeader onLogout={onLogout} />

      <main className="sp-main">
        <Link to="/" className="sp-back">
          الرجوع للرئيسية
        </Link>

        {loading && <p className="sp-empty">جاري التحميل...</p>}

        {error && (
          <div className="sp-alert" role="alert">
            {error}
          </div>
        )}

        {data && (
          <>
            <header className="sp-head">
              <div className="sp-head-avatar">
                {data.student.full_name.charAt(0)}
              </div>
              <div>
                <h1>{data.student.full_name}</h1>
                <p className="sp-class">
                  {data.student.class_name ? (
                    <>
                      الصف <bdi>{data.student.class_name}</bdi>
                    </>
                  ) : (
                    'بدون فصل'
                  )}
                </p>
              </div>
            </header>

            <div className="sp-tabs" role="tablist">
              {TABS.map((item) => (
                <button
                  key={item.key}
                  type="button"
                  role="tab"
                  aria-selected={tab === item.key}
                  className={tab === item.key ? 'sp-tab sp-tab-active' : 'sp-tab'}
                  onClick={() => changeTab(item.key)}
                >
                  {item.label}
                  <span className="sp-count">{data[item.key].length}</span>
                </button>
              ))}
            </div>

            <div className="sp-list">{renderContent()}</div>
          </>
        )}
      </main>
    </div>
  )
}