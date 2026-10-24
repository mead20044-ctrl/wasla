import { useEffect, useState } from 'react'
import AppHeader from '../components/AppHeader'
import GuardianLinker from '../components/GuardianLinker'
import { apiGet, apiPost, apiDelete } from '../api'
import './AdminStudents.css'

const RELATIONSHIPS = ['أب', 'أم', 'ولي أمر آخر']

const emptyForm = {
  full_name: '',
  class_id: '',
  parent1: '',
  relation1: '',
  parent2: '',
  relation2: '',
}

export default function AdminStudents({ onLogout }) {
  const [students, setStudents] = useState([])
  const [classes, setClasses] = useState([])
  const [parents, setParents] = useState([])
  const [form, setForm] = useState(emptyForm)
  const [loading, setLoading] = useState(true)
  const [loadError, setLoadError] = useState('')
  const [saving, setSaving] = useState(false)
  const [formError, setFormError] = useState('')
  const [listError, setListError] = useState('')
  const [success, setSuccess] = useState('')
  const [reload, setReload] = useState(0)

  useEffect(() => {
    let active = true

    async function loadData() {
      try {
        const [studentsData, classesData, parentsData] = await Promise.all([
          apiGet('students.php'),
          apiGet('classes.php'),
          apiGet('users.php?role=parent'),
        ])

        if (active) {
          setStudents(studentsData.students ?? [])
          setClasses(classesData.classes ?? [])
          setParents(parentsData.users ?? [])
          setLoadError('')
        }
      } catch (err) {
        if (active) setLoadError(err.message)
      } finally {
        if (active) setLoading(false)
      }
    }

    loadData()

    return () => {
      active = false
    }
  }, [reload])

  function updateField(name, value) {
    setForm((prev) => ({ ...prev, [name]: value }))
  }

  async function handleSubmit(e) {
    e.preventDefault()
    setSuccess('')

    if (!form.full_name.trim() || !form.class_id) {
      setFormError('الرجاء كتابة اسم الطالب واختيار الفصل')
      return
    }

    if (form.parent1 && !form.relation1) {
      setFormError('الرجاء اختيار صلة ولي الأمر الأول')
      return
    }

    if (form.parent2 && !form.relation2) {
      setFormError('الرجاء اختيار صلة ولي الأمر الثاني')
      return
    }

    if (form.parent1 && form.parent1 === form.parent2) {
      setFormError('الرجاء اختيار ولي أمر مختلف لكل خانة')
      return
    }

    const chosen = []

    if (form.parent1) {
      chosen.push({
        parent_id: Number(form.parent1),
        relationship: form.relation1,
      })
    }

    if (form.parent2) {
      chosen.push({
        parent_id: Number(form.parent2),
        relationship: form.relation2,
      })
    }

    const guardians = chosen.map((item, index) => ({
      ...item,
      is_primary_contact: index === 0,
    }))

    setSaving(true)
    setFormError('')

    try {
      await apiPost('students.php', {
        full_name: form.full_name.trim(),
        class_id: Number(form.class_id),
        guardians,
      })

      setSuccess('تمت إضافة الطالب بنجاح')
      setForm((prev) => ({ ...emptyForm, class_id: prev.class_id }))
      setReload((count) => count + 1)
    } catch (err) {
      setFormError(err.message)
    } finally {
      setSaving(false)
    }
  }

  async function handleUnlink(student, guardian) {
    const confirmed = window.confirm(
      `إزالة ${guardian.full_name} من أولياء أمر ${student.full_name}؟`,
    )

    if (!confirmed) return

    setListError('')

    try {
      await apiDelete(
        `student_guardians.php?student_id=${student.id}&parent_id=${guardian.parent_id}`,
      )
      setReload((count) => count + 1)
    } catch (err) {
      setListError(err.message)
    }
  }

  return (
    <div className="students-page">
      <AppHeader onLogout={onLogout} />

      <main className="students-main">
        <h1>الطلاب</h1>
        <p className="students-sub">إضافة الطلاب وربطهم بأولياء أمورهم</p>

        {loading && <p className="students-status">جاري التحميل...</p>}

        {loadError && (
          <div className="students-alert students-alert-error" role="alert">
            {loadError}
          </div>
        )}

        {!loading && !loadError && (
          <>
            <form className="students-form" onSubmit={handleSubmit}>
              <div className="students-row">
                <div>
                  <label htmlFor="full_name">اسم الطالب</label>
                  <input
                    id="full_name"
                    type="text"
                    value={form.full_name}
                    onChange={(e) => updateField('full_name', e.target.value)}
                  />
                </div>

                <div>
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
                </div>
              </div>

              <div className="students-row students-row-guardian">
                <div>
                  <label htmlFor="parent1">ولي الأمر الأول</label>
                  <select
                    id="parent1"
                    value={form.parent1}
                    onChange={(e) => updateField('parent1', e.target.value)}
                  >
                    <option value="">بدون ربط الآن</option>
                    {parents.map((item) => (
                      <option key={item.id} value={item.id}>
                        {item.full_name}
                      </option>
                    ))}
                  </select>
                </div>

                <div>
                  <label htmlFor="relation1">الصلة</label>
                  <select
                    id="relation1"
                    value={form.relation1}
                    onChange={(e) => updateField('relation1', e.target.value)}
                  >
                    <option value="">اختيار الصلة</option>
                    {RELATIONSHIPS.map((item) => (
                      <option key={item} value={item}>
                        {item}
                      </option>
                    ))}
                  </select>
                </div>
              </div>

              <div className="students-row students-row-guardian">
                <div>
                  <label htmlFor="parent2">ولي الأمر الثاني (اختياري)</label>
                  <select
                    id="parent2"
                    value={form.parent2}
                    onChange={(e) => updateField('parent2', e.target.value)}
                  >
                    <option value="">بدون</option>
                    {parents.map((item) => (
                      <option key={item.id} value={item.id}>
                        {item.full_name}
                      </option>
                    ))}
                  </select>
                </div>

                <div>
                  <label htmlFor="relation2">الصلة</label>
                  <select
                    id="relation2"
                    value={form.relation2}
                    onChange={(e) => updateField('relation2', e.target.value)}
                  >
                    <option value="">اختيار الصلة</option>
                    {RELATIONSHIPS.map((item) => (
                      <option key={item} value={item}>
                        {item}
                      </option>
                    ))}
                  </select>
                </div>
              </div>

              {formError && (
                <div className="students-alert students-alert-error" role="alert">
                  {formError}
                </div>
              )}

              {success && (
                <div className="students-alert students-alert-success" role="status">
                  {success}
                </div>
              )}

              <button type="submit" className="students-submit" disabled={saving}>
                {saving ? 'جاري الإضافة...' : 'إضافة الطالب'}
              </button>
            </form>

            <section>
              <h2 className="students-title">
                الطلاب
                <span className="students-count">{students.length}</span>
              </h2>

              {listError && (
                <div className="students-alert students-alert-error" role="alert">
                  {listError}
                </div>
              )}

              {students.length === 0 && (
                <p className="students-status">لا يوجد طلاب بعد.</p>
              )}

              <div className="students-list">
                {students.map((student) => (
                  <div className="student-card" key={student.id}>
                    <div className="student-head">
                      <div className="student-avatar">
                        {student.full_name.charAt(0)}
                      </div>
                      <div>
                        <div className="student-name">{student.full_name}</div>
                        <div className="student-class">
                          {student.class_name ? (
                            <>
                              الصف <bdi>{student.class_name}</bdi>
                            </>
                          ) : (
                            'بدون فصل'
                          )}
                        </div>
                      </div>
                    </div>

                    <div className="student-guardians">
                      {student.guardians.length === 0 ? (
                        <span className="student-none">لا يوجد ولي أمر مرتبط</span>
                      ) : (
                        student.guardians.map((item) => (
                          <span className="guardian-chip" key={item.parent_id}>
                            {item.full_name} · {item.relationship}
                            <button
                              type="button"
                              className="chip-remove"
                              aria-label={`إزالة ${item.full_name}`}
                              onClick={() => handleUnlink(student, item)}
                            >
                              ×
                            </button>
                          </span>
                        ))
                      )}
                    </div>

                    <GuardianLinker
                      student={student}
                      parents={parents}
                      onLinked={() => setReload((count) => count + 1)}
                    />
                  </div>
                ))}
              </div>
            </section>
          </>
        )}
      </main>
    </div>
  )
}