import { useState } from 'react'
import { apiPost } from '../api'
import './AckButton.css'

export default function AckButton({
  announcementId,
  acknowledged,
  onAcknowledged,
}) {
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')

  async function handleClick() {
    setSaving(true)
    setError('')

    try {
      await apiPost('announcement_reads.php', {
        announcement_id: Number(announcementId),
      })

      onAcknowledged(Number(announcementId))
    } catch (err) {
      setError(err.message)
    } finally {
      setSaving(false)
    }
  }

  if (acknowledged) {
    return <span className="ack-done">تم الاطلاع ✓</span>
  }

  return (
    <div className="ack-box">
      <button
        type="button"
        className="ack-btn"
        onClick={handleClick}
        disabled={saving}
      >
        {saving ? '...' : 'تم الاطلاع'}
      </button>

      {error ? (
        <span className="ack-error" role="alert">
          {error}
        </span>
      ) : null}
    </div>
  )
}