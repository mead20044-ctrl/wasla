import { useEffect, useState } from 'react'
import AppHeader from '../components/AppHeader'
import { apiGet, apiDelete } from '../api'
import { apiUpload, downloadFile } from '../filesApi'
import { formatDate } from '../utils'
import './FilesPage.css'

const MAX_SIZE = 10 * 1024 * 1024
const ACCEPT = '.pdf,.docx,.xlsx,.pptx,.png,.jpg,.jpeg,.txt'

function getExtension(name) {
  const index = name.lastIndexOf('.')

  return index === -1 ? 'FILE' : name.slice(index + 1).toUpperCase()
}

export default function FilesPage({ user, onLogout }) {
  const isAdmin = user.role === 'admin'

  // خيارات الفصول والمواد
  const [classes, setClasses] = useState([])
  const [subjects, setSubjects] = useState([])
  const [teaching, setTeaching] = useState([])
  const [loadingOptions, setLoadingOptions] = useState(true)
  const [error, setError] = useState('')

  // النموذج
  const [classId, setClassId] = useState('')
  const [subjectId, setSubjectId] = useState('')
  const [file, setFile] = useState(null)
  const [fileKey, setFileKey] = useState(0)
  const [uploading, setUploading] = useState(false)
  const [message, setMessage] = useState({ kind: '', text: '' })

  // قائمة الملفات
  const [files, setFiles] = useState([])
  const [filesLoading, setFilesLoading] = useState(false)
  const [listError, setListError] = useState('')
  const [downloadingId, setDownloadingId] = useState(null)
  const [reload, setReload] = useState(0)

  // المعلم: مواده بالفصل المختار فقط. الإدارة: كل المواد.
  const subjectOptions = isAdmin
    ? subjects
    : teaching
        .filter((row) => Number(row.class_id) === Number(classId))
        .map((row) => ({ id: row.subject_id, name: row.subject_name }))

  useEffect(() => {
    let active = true

    async function loadOptions() {
      try {
        if (isAdmin) {
          const [classesData, subjectsData] = await Promise.all([
            apiGet('classes.php'),
            apiGet('subjects.php'),
          ])

          if (active) {
            setClasses(classesData.classes ?? [])
            setSubjects(subjectsData.subjects ?? [])
          }
        } else {
          const data = await apiGet('teacher_assignments.php')
          const rows = data.teaching ?? []
          const uniqueClasses = []

          rows.forEach((row) => {
            const exists = uniqueClasses.some(
              (item) => Number(item.id) === Number(row.class_id),
            )

            if (!exists) {
              uniqueClasses.push({ id: row.class_id, name: row.class_name })
            }
          })

          if (active) {
            setTeaching(rows)
            setClasses(uniqueClasses)
          }
        }
      } catch (err) {
        if (active) setError(err.message)
      } finally {
        if (active) setLoadingOptions(false)
      }
    }

    loadOptions()

    return () => {
      active = false
    }
  }, [isAdmin])

  useEffect(() => {
    if (!classId) return

    let active = true

    async function loadFiles() {
      try {
        const data = await apiGet(`files.php?class_id=${classId}`)

        if (active) {
          setFiles(data.files ?? [])
          setListError('')
        }
      } catch (err) {
        if (active) setListError(err.message)
      } finally {
        if (active) setFilesLoading(false)
      }
    }

    loadFiles()

    return () => {
      active = false
    }
  }, [classId, reload])

  function handleClassChange(value) {
    setClassId(value)
    setSubjectId('')
    setFiles([])
    setListError('')
    setMessage({ kind: '', text: '' })
    setFilesLoading(Boolean(value))
  }

  async function handleUpload(e) {
    e.preventDefault()
    setMessage({ kind: '', text: '' })

    if (!classId) {
      setMessage({ kind: 'error', text: 'الرجاء اختيار الفصل' })
      return
    }

    if (!file) {
      setMessage({ kind: 'error', text: 'الرجاء اختيار ملف' })
      return
    }

    if (file.size > MAX_SIZE) {
      setMessage({ kind: 'error', text: 'حجم الملف أكبر من 10 ميجابايت' })
      return
    }

    const formData = new FormData()
    formData.append('file', file)
    formData.append('class_id', classId)

    if (subjectId) {
      formData.append('subject_id', subjectId)
    }

    setUploading(true)

    try {
      await apiUpload('files.php', formData)

      setMessage({ kind: 'success', text: 'تم رفع الملف بنجاح' })
      setFile(null)
      setFileKey((count) => count + 1)
      setReload((count) => count + 1)
    } catch (err) {
      setMessage({ kind: 'error', text: err.message })
    } finally {
      setUploading(false)
    }
  }

  async function handleDownload(item) {
    setListError('')
    setDownloadingId(item.id)

    try {
      await downloadFile(item.id, item.file_name)
    } catch (err) {
      setListError(err.message)
    } finally {
      setDownloadingId(null)
    }
  }

  async function handleDelete(item) {
    const confirmed = window.confirm(`حذف الملف «${item.file_name}»؟`)

    if (!confirmed) return

    setListError('')

    try {
      await apiDelete(`files.php?id=${item.id}`)
      setReload((count) => count + 1)
    } catch (err) {
      setListError(err.message)
    }
  }

  const canDelete = (item) =>
    isAdmin || Number(item.uploaded_by) === Number(user.id)

  return (
    <div className="files-page">
      <AppHeader onLogout={onLogout} />

      <main className="files-main">
        <h1>الملفات</h1>
        <p className="files-sub">رفع ملفات ومواد دراسية لأولياء أمور الفصل</p>

        {loadingOptions && <p className="files-status">جاري التحميل...</p>}

        {error && (
          <div className="files-alert files-alert-error" role="alert">
            {error}
          </div>
        )}

        {!loadingOptions && !error && classes.length === 0 && (
          <div className="files-alert files-alert-error" role="alert">
            {isAdmin
              ? 'أضف فصولًا من الصفحة الرئيسية أولًا.'
              : 'لم يُسند لك أي فصل أو مادة بعد. تواصل مع الإدارة.'}
          </div>
        )}

        {!loadingOptions && !error && classes.length > 0 && (
          <>
            <form className="files-form" onSubmit={handleUpload}>
              <div className="files-row">
                <div>
                  <label htmlFor="class_id">الفصل</label>
                  <select
                    id="class_id"
                    value={classId}
                    onChange={(e) => handleClassChange(e.target.value)}
                  >
                    <option value="">اختيار الفصل</option>
                    {classes.map((item) => (
                      <option key={item.id} value={item.id}>
                        {item.name}
                      </option>
                    ))}
                  </select>
                </div>

                <div>
                  <label htmlFor="subject_id">المادة (اختياري)</label>
                  <select
                    id="subject_id"
                    value={subjectId}
                    onChange={(e) => setSubjectId(e.target.value)}
                    disabled={!classId}
                  >
                    <option value="">بدون مادة</option>
                    {subjectOptions.map((item) => (
                      <option key={item.id} value={item.id}>
                        {item.name}
                      </option>
                    ))}
                  </select>
                </div>
              </div>

              <label htmlFor="file">الملف</label>
              <input
                key={fileKey}
                id="file"
                type="file"
                accept={ACCEPT}
                onChange={(e) => setFile(e.target.files[0] ?? null)}
              />
              <p className="files-hint">
                المسموح: PDF وWord وExcel وPowerPoint وصور وملفات نصية، حتى 10
                ميجابايت
              </p>

              {message.text && (
                <div
                  className={`files-alert files-alert-${message.kind}`}
                  role="alert"
                >
                  {message.text}
                </div>
              )}

              <button type="submit" className="files-submit" disabled={uploading}>
                {uploading ? 'جاري الرفع...' : 'رفع الملف'}
              </button>
            </form>

            <section>
              <h2 className="files-title">
                ملفات الفصل
                <span className="files-count">{files.length}</span>
              </h2>

              {listError && (
                <div className="files-alert files-alert-error" role="alert">
                  {listError}
                </div>
              )}

              {!classId && (
                <p className="files-status">اختيار الفصل يعرض ملفاته هنا.</p>
              )}

              {classId && filesLoading && (
                <p className="files-status">جاري التحميل...</p>
              )}

              {classId && !filesLoading && files.length === 0 && (
                <p className="files-status">لا توجد ملفات بهذا الفصل بعد.</p>
              )}

              <div className="files-list">
                {files.map((item) => (
                  <div className="file-card" key={item.id}>
                    <div className="file-ext">{getExtension(item.file_name)}</div>

                    <div className="file-info">
                      <div className="file-name">
                        <bdi>{item.file_name}</bdi>
                      </div>
                      <div className="file-meta">
                        {item.subject_name ?? 'عام'} · {item.uploaded_by_name} ·{' '}
                        {formatDate(item.created_at)}
                      </div>
                    </div>

                    <div className="file-actions">
                      <button
                        type="button"
                        className="file-btn"
                        onClick={() => handleDownload(item)}
                        disabled={downloadingId === item.id}
                      >
                        {downloadingId === item.id ? '...' : 'تحميل'}
                      </button>

                      {canDelete(item) ? (
                        <button
                          type="button"
                          className="file-btn file-btn-danger"
                          onClick={() => handleDelete(item)}
                        >
                          حذف
                        </button>
                      ) : null}
                    </div>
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