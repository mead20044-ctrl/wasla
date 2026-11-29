import { useEffect, useState } from 'react'
import AppHeader from '../components/AppHeader'
import SubjectBadge from '../components/SubjectBadge'
import { apiGet } from '../api'
import { formatDate, formatMessageTime } from '../utils'
import './AnnouncementsPage.css'

// من اطلع ومن لم يطّلع على إعلان معين (يُجلب عند الضغط)
function ReadsPanel({ announcementId }) {
  const [open, setOpen] = useState(false)
  const [summary, setSummary] = useState(null)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')

  async function toggle() {
    if (open) {
      setOpen(false)
      return
    }

    setOpen(true)
    setLoading(true)
    setError('')

    try {
      const data = await apiGet(
        `announcement_reads.php?announcement_id=${announcementId}`,
      )
      setSummary(data)
    } catch (err) {
      setError(err.message)
    } finally {
      setLoading(false)
    }
  }

  const percent =
    summary && summary.total > 0
      ? Math.round((summary.read_count / summary.total) * 100)
      : 0

  return (
    <div className="ann-reads">
      <button type="button" className="ann-reads-btn" onClick={toggle}>
        {open ? 'إخفاء' : 'عرض من اطلع'}
      </button>

      {open && loading && <p className="ann-status">جاري التحميل...</p>}

      {open && error && (
        <div className="ann-alert" role="alert">
          {error}
        </div>
      )}

      {open && summary && !loading && (
        <>
          <div className="ann-progress-head">
            <span>
              اطلع {summary.read_count} من {summary.total}
            </span>
            <span>{percent}%</span>
          </div>

          <div className="ann-bar">
            <div className="ann-bar-fill" style={{ width: `${percent}%` }} />
          </div>

          {summary.parents.length === 0 ? (
            <p className="ann-status">لا يوجد أولياء أمور مرتبطون بهذا الفصل.</p>
          ) : (
            <div className="ann-parents">
              {summary.parents.map((parent) => (
                <div className="ann-parent" key={parent.id}>
                  <div>
                    <div className="ann-parent-name">{parent.full_name}</div>
                    {parent.students ? (
                      <div className="ann-parent-students">{parent.students}</div>
                    ) : null}
                  </div>

                  {parent.read_at ? (
                    <span className="ann-state-read">
                      اطلع ✓ {formatDate(parent.read_at)} ·{' '}
                      {formatMessageTime(parent.read_at)}
                    </span>
                  ) : (
                    <span className="ann-state-unread">لم يطّلع</span>
                  )}
                </div>
              ))}
            </div>
          )}
        </>
      )}
    </div>
  )
}

export default function AnnouncementsPage({ user, onLogout }) {
  const isAdmin = user.role === 'admin'

  const [classes, setClasses] = useState([])
  const [loadingOptions, setLoadingOptions] = useState(true)
  const [error, setError] = useState('')

  const [classId, setClassId] = useState('')
  const [items, setItems] = useState([])
  const [listLoading, setListLoading] = useState(false)
  const [listError, setListError] = useState('')
  const [urgentOnly, setUrgentOnly] = useState(false)

  useEffect(() => {
    let active = true

    async function loadClasses() {
      try {
        if (isAdmin) {
          const data = await apiGet('classes.php')

          if (active) setClasses(data.classes ?? [])
        } else {
          const data = await apiGet('teacher_assignments.php')
          const unique = []

          ;(data.teaching ?? []).forEach((row) => {
            const exists = unique.some(
              (item) => Number(item.id) === Number(row.class_id),
            )

            if (!exists) {
              unique.push({ id: row.class_id, name: row.class_name })
            }
          })

          if (active) setClasses(unique)
        }
      } catch (err) {
        if (active) setError(err.message)
      } finally {
        if (active) setLoadingOptions(false)
      }
    }

    loadClasses()

    return () => {
      active = false
    }
  }, [isAdmin])

  useEffect(() => {
    if (!classId) return

    let active = true

    async function loadAnnouncements() {
      try {
        const data = await apiGet(`announcements.php?class_id=${classId}`)

        if (active) {
          setItems(data.announcements ?? [])
          setListError('')
        }
      } catch (err) {
        if (active) setListError(err.message)
      } finally {
        if (active) setListLoading(false)
      }
    }

    loadAnnouncements()

    return () => {
      active = false
    }
  }, [classId])

  function handleClassChange(value) {
    setClassId(value)
    setItems([])
    setListError('')
    setListLoading(Boolean(value))
  }

  const visibleItems = urgentOnly
    ? items.filter((item) => Number(item.is_urgent) === 1)
    : items

  return (
    <div className="ann-page">
      <AppHeader onLogout={onLogout} />

      <main className="ann-main">
        <h1>الإعلانات</h1>
        <p className="ann-sub">
          إعلانات الفصول، ومتابعة من اطلع على الإعلانات العاجلة
        </p>

        {loadingOptions && <p className="ann-status">جاري التحميل...</p>}

        {error && (
          <div className="ann-alert" role="alert">
            {error}
          </div>
        )}

        {!loadingOptions && !error && classes.length === 0 && (
          <div className="ann-alert" role="alert">
            {isAdmin
              ? 'أضف فصولًا من الصفحة الرئيسية أولًا.'
              : 'لم يُسند لك أي فصل بعد. تواصل مع الإدارة.'}
          </div>
        )}

        {!loadingOptions && !error && classes.length > 0 && (
          <>
            <div className="ann-filters">
              <select
                className="ann-select"
                value={classId}
                onChange={(e) => handleClassChange(e.target.value)}
                aria-label="الفصل"
              >
                <option value="">اختيار الفصل</option>
                {classes.map((item) => (
                  <option key={item.id} value={item.id}>
                    {item.name}
                  </option>
                ))}
              </select>

              <label className="ann-check">
                <input
                  type="checkbox"
                  checked={urgentOnly}
                  onChange={(e) => setUrgentOnly(e.target.checked)}
                />
                <span>العاجلة فقط</span>
              </label>
            </div>

            {listError && (
              <div className="ann-alert" role="alert">
                {listError}
              </div>
            )}

            {!classId && (
              <p className="ann-status">اختيار الفصل يعرض إعلاناته هنا.</p>
            )}

            {classId && listLoading && (
              <p className="ann-status">جاري التحميل...</p>
            )}

            {classId && !listLoading && !listError && visibleItems.length === 0 && (
              <p className="ann-status">لا توجد إعلانات.</p>
            )}

            <div className="ann-list">
              {visibleItems.map((item) => {
                const urgent = Number(item.is_urgent) === 1

                return (
                  <article className="ann-card" key={item.id}>
                    <div className="ann-card-top">
                      <h3>{item.title}</h3>

                      <div className="ann-tags">
                        {urgent ? (
                          <span className="ann-badge-urgent">عاجل</span>
                        ) : null}
                        <SubjectBadge name={item.subject_name} />
                      </div>
                    </div>

                    {item.content ? (
                      <p className="ann-text">{item.content}</p>
                    ) : null}

                    <div className="ann-meta">
                      <span>{formatDate(item.created_at)}</span>
                      {item.created_by_name ? (
                        <span>من: {item.created_by_name}</span>
                      ) : null}
                    </div>

                    {urgent ? <ReadsPanel announcementId={item.id} /> : null}
                  </article>
                )
              })}
            </div>
          </>
        )}
      </main>
    </div>
  )
}