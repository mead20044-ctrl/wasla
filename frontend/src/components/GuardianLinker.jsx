import { useState } from 'react'
import { apiPost } from '../api'
import './GuardianLinker.css'

const RELATIONSHIPS = ['أب', 'أم', 'ولي أمر آخر']

export default function GuardianLinker({ student, parents, onLinked }) {
  const [parentId, setParentId] = useState('')
  const [relationship, setRelationship] = useState('')
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')

  const linkedIds = student.guardians.map((item) => Number(item.parent_id))
  const available = parents.filter((item) => !linkedIds.includes(Number(item.id)))

  async function handleLink() {
    if (!parentId) {
      setError('الرجاء اختيار ولي الأمر')
      return
    }

    if (!relationship) {
      setError('الرجاء اختيار الصلة (أب أو أم أو ولي أمر آخر)')
      return
    }

    setSaving(true)
    setError('')

    try {
      await apiPost('student_guardians.php', {
        student_id: Number(student.id),
        parent_id: Number(parentId),
        relationship,
      })

      setParentId('')
      setRelationship('')
      onLinked()
    } catch (err) {
      setError(err.message)
    } finally {
      setSaving(false)
    }
  }

  if (available.length === 0) {
    return null
  }

  return (
    <div className="linker">
      <div className="linker-row">
        <select value={parentId} onChange={(e) => setParentId(e.target.value)}>
          <option value="">ربط ولي أمر آخر...</option>
          {available.map((item) => (
            <option key={item.id} value={item.id}>
              {item.full_name}
            </option>
          ))}
        </select>

        <select
          value={relationship}
          onChange={(e) => setRelationship(e.target.value)}
        >
          <option value="">اختيار الصلة</option>
          {RELATIONSHIPS.map((item) => (
            <option key={item} value={item}>
              {item}
            </option>
          ))}
        </select>

        <button type="button" onClick={handleLink} disabled={saving}>
          {saving ? '...' : 'ربط'}
        </button>
      </div>

      {error && (
        <div className="linker-error" role="alert">
          {error}
        </div>
      )}
    </div>
  )
}