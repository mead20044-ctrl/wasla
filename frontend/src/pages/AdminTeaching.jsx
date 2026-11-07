import { useEffect, useState } from 'react'
import AppHeader from '../components/AppHeader'
import { apiGet, apiPost, apiDelete } from '../api'
import './AdminTeaching.css'

function TeacherCard({ teacher, rows, classes, subjects, onChanged }) {
  const [classId, setClassId] = useState('')
  const [subjectId, setSubjectId] = useState('')
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')

  // نجمع الارتباطات حسب الفصل
  const groups = []

  rows.forEach((row) => {
    let group = groups.find(
      (item) => Number(item.class_id) === Number(row.class_id),
    )

    if (!group) {
      group = { class_id: row.class_id, class_name: row.class_name, items: [] }
      groups.push(group)
    }

    group.items.push(row)
  })

  async function handleAdd() {
    if (!classId || !subjectId) {
      setError('الرجاء اختيار الفصل والمادة')
      return
    }

    const duplicate = rows.some(
      (row) =>
        Number(row.class_id) === Number(classId) &&
        Number(row.subject_id) === Number(subjectId),
    )

    if (duplicate) {
      setError('هذا الارتباط موجود مسبقًا')
      return
    }

    setSaving(true)
    setError('')

    try {
      await apiPost('teacher_assignments.php', {
        teacher_id: Number(teacher.id),
        class_id: Number(classId),
        subject_id: Number(subjectId),
      })

      setSubjectId('')
      onChanged()
    } catch (err) {
      setError(err.message)
    } finally {
      setSaving(false)
    }
  }

  async function handleRemove(row) {
    const confirmed = window.confirm(
      `إزالة ${row.subject_name} من فصل ${row.class_name} للمعلم ${teacher.full_name}؟`,
    )

    if (!confirmed) return

    setError('')

    try {
      await apiDelete(`teacher_assignments.php?id=${row.id}`)
      onChanged()
    } catch (err) {
      setError(err.message)
    }
  }

  return (
    <div className="teach-card">
      <div className="teach-head">
        <div className="teach-avatar">{teacher.full_name.charAt(0)}</div>
        <div>
          <div className="teach-name">{teacher.full_name}</div>
          <div className="teach-meta">
            <bdi dir="ltr">{teacher.email}</bdi>
          </div>
        </div>
      </div>

      {groups.length === 0 ? (
        <p className="teach-empty">لم يُسند لهذا المعلم أي فصل أو مادة بعد.</p>
      ) : (
        <div className="teach-groups">
          {groups.map((group) => (
            <div className="teach-group" key={group.class_id}>
              <span className="teach-class">
                الصف <bdi>{group.class_name}</bdi>
              </span>

              <div className="teach-chips">
                {group.items.map((row) => (
                  <span className="teach-chip" key={row.id}>
                    {row.subject_name}
                    <button
                      type="button"
                      className="teach-remove"
                      aria-label={`إزالة ${row.subject_name}`}
                      onClick={() => handleRemove(row)}
                    >
                      ×
                    </button>
                  </span>
                ))}
              </div>
            </div>
          ))}
        </div>
      )}

      <div className="teach-add">
        <select value={classId} onChange={(e) => setClassId(e.target.value)}>
          <option value="">اختيار الفصل</option>
          {classes.map((item) => (
            <option key={item.id} value={item.id}>
              {item.name}
            </option>
          ))}
        </select>

        <select value={subjectId} onChange={(e) => setSubjectId(e.target.value)}>
          <option value="">اختيار المادة</option>
          {subjects.map((item) => (
            <option key={item.id} value={item.id}>
              {item.name}
            </option>
          ))}
        </select>

        <button type="button" onClick={handleAdd} disabled={saving}>
          {saving ? '...' : 'إضافة'}
        </button>
      </div>

      {error && (
        <div className="teach-error" role="alert">
          {error}
        </div>
      )}
    </div>
  )
}

export default function AdminTeaching({ onLogout }) {
  const [teachers, setTeachers] = useState([])
  const [classes, setClasses] = useState([])
  const [subjects, setSubjects] = useState([])
  const [rows, setRows] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [reload, setReload] = useState(0)

  useEffect(() => {
    let active = true

    async function loadData() {
      try {
        const [teachersData, classesData, subjectsData, teachingData] =
          await Promise.all([
            apiGet('users.php?role=teacher'),
            apiGet('classes.php'),
            apiGet('subjects.php'),
            apiGet('teacher_assignments.php'),
          ])

        if (active) {
          setTeachers(teachersData.users ?? [])
          setClasses(classesData.classes ?? [])
          setSubjects(subjectsData.subjects ?? [])
          setRows(teachingData.teaching ?? [])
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
  }, [reload])

  return (
    <div className="teaching-page">
      <AppHeader onLogout={onLogout} />

      <main className="teaching-main">
        <h1>التدريس</h1>
        <p className="teaching-sub">
          تحديد الفصول والمواد التي يدرّسها كل معلم
        </p>

        {loading && <p className="teaching-status">جاري التحميل...</p>}

        {error && (
          <div className="teach-error" role="alert">
            {error}
          </div>
        )}

        {!loading && !error && (
          <>
            {(classes.length === 0 || subjects.length === 0) && (
              <div className="teaching-hint">
                أضف فصولًا ومواد من الصفحة الرئيسية أولًا، حتى تظهر هنا للاختيار.
              </div>
            )}

            {teachers.length === 0 ? (
              <p className="teaching-status">
                لا يوجد معلمون بعد. أضف حسابات المعلمين من صفحة المستخدمين.
              </p>
            ) : (
              <div className="teaching-list">
                {teachers.map((teacher) => (
                  <TeacherCard
                    key={teacher.id}
                    teacher={teacher}
                    rows={rows.filter(
                      (row) => Number(row.teacher_id) === Number(teacher.id),
                    )}
                    classes={classes}
                    subjects={subjects}
                    onChanged={() => setReload((count) => count + 1)}
                  />
                ))}
              </div>
            )}
          </>
        )}
      </main>
    </div>
  )
}