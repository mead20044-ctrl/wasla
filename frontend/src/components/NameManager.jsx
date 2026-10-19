import { useEffect, useState } from 'react'
import { apiGet, apiPost } from '../api'
import './NameManager.css'

export default function NameManager({ title, endpoint, listKey, label, placeholder }) {
  const [items, setItems] = useState([])
  const [name, setName] = useState('')
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [reload, setReload] = useState(0)

  useEffect(() => {
    let active = true

    async function loadItems() {
      try {
        const data = await apiGet(endpoint)

        if (active) {
          setItems(data[listKey] ?? [])
          setError('')
        }
      } catch (err) {
        if (active) setError(err.message)
      } finally {
        if (active) setLoading(false)
      }
    }

    loadItems()

    return () => {
      active = false
    }
  }, [endpoint, listKey, reload])

  async function handleSubmit(e) {
    e.preventDefault()

    const value = name.trim()

    if (!value) {
      setError(`الرجاء كتابة ${label}`)
      return
    }

    if (items.some((item) => item.name === value)) {
      setError('هذا الاسم موجود مسبقًا')
      return
    }

    setSaving(true)
    setError('')

    try {
      await apiPost(endpoint, { name: value })
      setName('')
      setReload((count) => count + 1)
    } catch (err) {
      setError(err.message)
    } finally {
      setSaving(false)
    }
  }

  return (
    <section className="manager-card">
      <h2>
        {title}
        <span className="manager-count">{items.length}</span>
      </h2>

      <form className="manager-form" onSubmit={handleSubmit}>
        <input
          type="text"
          placeholder={placeholder}
          value={name}
          onChange={(e) => setName(e.target.value)}
        />
        <button type="submit" disabled={saving}>
          {saving ? 'جاري الإضافة...' : 'إضافة'}
        </button>
      </form>

      {error && (
        <div className="manager-error" role="alert">
          {error}
        </div>
      )}

      {loading && <p className="manager-status">جاري التحميل...</p>}

      {!loading && !error && items.length === 0 && (
        <p className="manager-status">لا توجد عناصر بعد.</p>
      )}

      <ul className="manager-list">
        {items.map((item) => (
          <li key={item.id}>
            <bdi>{item.name}</bdi>
          </li>
        ))}
      </ul>
    </section>
  )
}