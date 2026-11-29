import { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import AppHeader from '../components/AppHeader'
import { apiGet, apiPatch } from '../api'
import { formatDate, formatMessageTime } from '../utils'
import './Notifications.css'

const TYPE_LABELS = {
  announcement: 'إعلان جديد',
  assignment: 'واجب جديد',
  exam: 'اختبار جديد',
  file: 'ملف جديد',
  message: 'رسالة جديدة',
}

function notifyChanged() {
  window.dispatchEvent(new Event('notifications-changed'))
}

export default function Notifications({ onLogout }) {
  const navigate = useNavigate()
  const [items, setItems] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    async function loadData() {
      try {
        const data = await apiGet('notifications.php')
        setItems(data.notifications ?? [])
      } catch (err) {
        setError(err.message)
      } finally {
        setLoading(false)
      }
    }

    loadData()
  }, [])

  async function openItem(item) {
    try {
      if (Number(item.is_read) === 0) {
        await apiPatch(`notifications.php?id=${item.id}`)
        notifyChanged()
      }
    } catch {
      // لو فشل التحديث نكمل الانتقال
    }

    if (item.content_type === 'message' && item.conversation_id) {
      navigate(`/chats/${item.conversation_id}`)
    } else {
      navigate('/')
    }
  }

  async function markAllRead() {
    try {
      await apiPatch('notifications.php?all=1')
      setItems((current) => current.map((item) => ({ ...item, is_read: 1 })))
      notifyChanged()
    } catch (err) {
      setError(err.message)
    }
  }

  const unreadCount = items.filter((item) => Number(item.is_read) === 0).length

  return (
    <div className="notif-page">
      <AppHeader onLogout={onLogout} />

      <main className="notif-main">
        <div className="notif-head">
          <div>
            <h1>الإشعارات</h1>
            <p className="notif-sub">
              {unreadCount > 0
                ? `لديك ${unreadCount} إشعارات غير مقروءة`
                : 'لا توجد إشعارات جديدة'}
            </p>
          </div>

          {unreadCount > 0 ? (
            <button className="notif-all" onClick={markAllRead}>
              تحديد الكل كمقروء
            </button>
          ) : null}
        </div>

        {loading && <p className="notif-status">جاري التحميل...</p>}

        {error && (
          <div className="notif-error" role="alert">
            {error}
          </div>
        )}

        {!loading && !error && items.length === 0 && (
          <p className="notif-status">لا توجد إشعارات حتى الآن.</p>
        )}

        <div className="notif-list">
          {items.map((item) => {
            const unread = Number(item.is_read) === 0

            return (
              <button
                type="button"
                key={item.id}
                className={unread ? 'notif-item notif-item-unread' : 'notif-item'}
                onClick={() => openItem(item)}
              >
                <span className="notif-dot" />
                <span className="notif-body">
                  <span className="notif-title">
                    {TYPE_LABELS[item.content_type] ?? 'إشعار'}
                  </span>
                  <span className="notif-text">
                    {item.content_type === 'message'
                      ? `من ${item.title ?? ''}`
                      : (item.title ?? 'تم حذف هذا المحتوى')}
                  </span>
                  <span className="notif-time">
                    {formatDate(item.created_at)} · {formatMessageTime(item.created_at)}
                  </span>
                </span>
              </button>
            )
          })}
        </div>
      </main>
    </div>
  )
}