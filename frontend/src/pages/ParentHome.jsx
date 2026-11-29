import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import AppHeader from '../components/AppHeader'
import WelcomeCard from '../components/WelcomeCard'
import AckButton from '../components/AckButton'
import { apiGet } from '../api'
import { formatDate, formatTime } from '../utils'
import './ParentHome.css'

function Section({ title, isEmpty, emptyText, children }) {
  return (
    <section className="parent-section">
      <h2 className="parent-section-title">{title}</h2>

      {isEmpty ? (
        <p className="parent-status">{emptyText}</p>
      ) : (
        <div className="item-list">{children}</div>
      )}
    </section>
  )
}

export default function ParentHome({ user, onLogout }) {
  const [students, setStudents] = useState([])
  const [exams, setExams] = useState([])
  const [assignments, setAssignments] = useState([])
  const [announcements, setAnnouncements] = useState([])
  const [readIds, setReadIds] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    async function loadData() {
      try {
        const [
          studentsData,
          examsData,
          assignmentsData,
          announcementsData,
          readsData,
        ] = await Promise.all([
          apiGet('students.php'),
          apiGet('exams.php'),
          apiGet('assignments.php'),
          apiGet('announcements.php'),
          // حالة «تم الاطلاع» إضافية: لو فشلت نكمل بدونها
          apiGet('announcement_reads.php').catch(() => ({ read_ids: [] })),
        ])

        setStudents(studentsData.students ?? [])
        setExams(examsData.exams ?? [])
        setAssignments(assignmentsData.assignments ?? [])
        setAnnouncements(announcementsData.announcements ?? [])
        setReadIds(readsData.read_ids ?? [])
      } catch (err) {
        setError(err.message)
      } finally {
        setLoading(false)
      }
    }

    loadData()
  }, [])

  function markAcknowledged(announcementId) {
    setReadIds((current) =>
      current.includes(announcementId) ? current : [...current, announcementId],
    )
  }

  return (
    <div className="parent-page">
      <AppHeader onLogout={onLogout} />

      <main className="parent-main">
        <h1>أهلًا {user.full_name}</h1>

        <p className="parent-sub">
          هنا تتابع أبناءك ومستجدات المدرسة
        </p>

        <WelcomeCard userId={user.id} />

        {loading && (
          <p className="parent-status">جاري التحميل...</p>
        )}

        {error && (
          <div className="parent-error" role="alert">
            {error}
          </div>
        )}

        {!loading && !error && (
          <>
            <Section
              title="أبناؤك"
              isEmpty={students.length === 0}
              emptyText="لا يوجد أبناء مرتبطون بحسابك حتى الآن."
            >
              <div className="children-list">
                {students.map((student) => (
                  <Link
                    to={`/students/${student.id}`}
                    key={student.id}
                    style={{
                      display: 'block',
                      color: 'inherit',
                      textDecoration: 'none',
                    }}
                  >
                    <div className="child-card">
                      <div className="child-avatar">
                        {student.full_name?.charAt(0)}
                      </div>

                      <div>
                        <div className="child-name">
                          {student.full_name}
                        </div>

                        <div className="child-class">
                          الصف <bdi>{student.class_name}</bdi>
                        </div>

                        <div
                          style={{
                            marginTop: 4,
                            fontSize: 12,
                            color: 'var(--navy-600, #1b4079)',
                          }}
                        >
                          عرض التفاصيل
                        </div>
                      </div>
                    </div>
                  </Link>
                ))}
              </div>
            </Section>

            <Section
              title="الاختبارات القادمة"
              isEmpty={exams.length === 0}
              emptyText="لا توجد اختبارات حاليًا."
            >
              {exams.map((exam) => (
                <div
                  className="item-card"
                  key={`${exam.id}-${exam.student_name}`}
                >
                  <span className="item-dot item-dot-exam" />

                  <div className="item-body">
                    <div className="item-title">
                      {exam.title}
                    </div>

                    <div className="item-meta">
                      {exam.subject_name} · {exam.student_name}
                    </div>

                    <div className="item-meta">
                      {formatDate(exam.exam_date)}
                      {exam.exam_time
                        ? ` — ${formatTime(exam.exam_time)}`
                        : ''}
                    </div>

                    {exam.scope ? (
                      <div className="item-note">
                        {exam.scope}
                      </div>
                    ) : null}
                  </div>
                </div>
              ))}
            </Section>

            <Section
              title="الواجبات"
              isEmpty={assignments.length === 0}
              emptyText="لا توجد واجبات حاليًا."
            >
              {assignments.map((item) => (
                <div
                  className="item-card"
                  key={`${item.id}-${item.student_name}`}
                >
                  <span className="item-dot item-dot-homework" />

                  <div className="item-body">
                    <div className="item-title">
                      {item.title}
                    </div>

                    <div className="item-meta">
                      {item.subject_name} · {item.student_name}
                    </div>

                    {item.due_date ? (
                      <div className="item-meta">
                        موعد التسليم: {formatDate(item.due_date)}
                      </div>
                    ) : null}

                    {item.description ? (
                      <div className="item-note">
                        {item.description}
                      </div>
                    ) : null}
                  </div>
                </div>
              ))}
            </Section>

            <Section
              title="آخر الإعلانات"
              isEmpty={announcements.length === 0}
              emptyText="لا توجد إعلانات حاليًا."
            >
              {announcements.map((item) => (
                <div
                  className="item-card"
                  key={`${item.id}-${item.student_name}`}
                >
                  <span className="item-dot item-dot-news" />

                  <div className="item-body">
                    <div className="item-title">
                      {item.title}

                      {Number(item.is_urgent) === 1 ? (
                        <span className="badge-urgent">
                          عاجل
                        </span>
                      ) : null}
                    </div>

                    <div className="item-meta">
                      {item.created_by_name} · {item.student_name} ·{' '}
                      {formatDate(item.created_at)}
                    </div>

                    {item.content ? (
                      <div className="item-note">
                        {item.content}
                      </div>
                    ) : null}

                    {Number(item.is_urgent) === 1 ? (
                      <div style={{ marginTop: 10 }}>
                        <AckButton
                          announcementId={item.id}
                          acknowledged={readIds.includes(Number(item.id))}
                          onAcknowledged={markAcknowledged}
                        />
                      </div>
                    ) : null}
                  </div>
                </div>
              ))}
            </Section>
          </>
        )}
      </main>
    </div>
  )
}