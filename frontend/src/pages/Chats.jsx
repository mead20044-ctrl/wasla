import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import AppHeader from '../components/AppHeader'
import { apiGet } from '../api'
import { formatDate } from '../utils'
import './Chats.css'

const ROLE_LABELS = {
  admin: 'الإدارة',
  teacher: 'معلم',
  parent: 'ولي أمر',
}

export default function Chats({ onLogout }) {
  const [conversations, setConversations] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    async function loadData() {
      try {
        const data = await apiGet('conversations.php')
        setConversations(data.conversations ?? [])
      } catch (err) {
        setError(err.message)
      } finally {
        setLoading(false)
      }
    }

    loadData()
  }, [])

  return (
    <div className="chats-page">
      <AppHeader onLogout={onLogout} />

      <main className="chats-main">
        <div className="chats-head">
          <div>
            <h1>المحادثات</h1>
            <p className="chats-sub">تواصل منظم لكل طالب</p>
          </div>
          <Link className="chats-new" to="/chats/new">
            محادثة جديدة
          </Link>
        </div>
        {loading && <p className="chats-status">جاري التحميل...</p>}

        {error && (
          <div className="chats-error" role="alert">
            {error}
          </div>
        )}

        {!loading && !error && conversations.length === 0 && (
          <p className="chats-status">لا توجد محادثات حتى الآن.</p>
        )}

        <div className="chat-list">
          {conversations.map((item) => (
            <Link className="chat-item" to={`/chats/${item.id}`} key={item.id}>
              <div className="chat-avatar">{item.other_user_name.charAt(0)}</div>

              <div className="chat-body">
                <div className="chat-top">
                  <span className="chat-name">{item.other_user_name}</span>
                  {item.last_message_at ? (
                    <span className="chat-date">{formatDate(item.last_message_at)}</span>
                  ) : null}
                </div>

                <div className="chat-student">
                  {ROLE_LABELS[item.other_user_role] ?? item.other_user_role} ·{' '}
                  <bdi>{item.student_name}</bdi>
                </div>

                <div className="chat-bottom">
                  <span className="chat-last">
                    {item.last_message ?? 'لا توجد رسائل بعد'}
                  </span>
                  {Number(item.unread_count) > 0 ? (
                    <span className="chat-unread">{item.unread_count}</span>
                  ) : null}
                </div>
              </div>
            </Link>
          ))}
        </div>
      </main>
    </div>
  )
}