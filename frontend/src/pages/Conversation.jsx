
import { useEffect, useRef, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import AppHeader from '../components/AppHeader'
import { apiGet, apiPost } from '../api'
import { formatMessageTime } from '../utils'
import './Conversation.css'

export default function Conversation({ user, onLogout }) {
  const { id } = useParams()
  const [info, setInfo] = useState(null)
  const [messages, setMessages] = useState([])
  const [text, setText] = useState('')
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [sending, setSending] = useState(false)
  const bottomRef = useRef(null)

  useEffect(() => {
    let active = true

    async function loadInfo() {
      try {
        const data = await apiGet('conversations.php')
        const found = (data.conversations ?? []).find(
          (item) => String(item.id) === String(id),
        )

        if (active) setInfo(found ?? null)
      } catch {
        // معلومات الطرف الثاني إضافية، فلا نعرض لها خطأ
      }
    }

    async function loadMessages() {
      try {
        const data = await apiGet(
          `messages.php?conversation_id=${id}`,
        )

        if (active) {
          setMessages(data.messages ?? [])
          setError('')
        }
      } catch (err) {
        if (active) {
          setError(err.message)
        }
      } finally {
        if (active) {
          setLoading(false)
        }
      }
    }

    loadInfo()

    loadMessages().then(() =>
      window.dispatchEvent(new Event('notifications-changed')),
    )

    // نحدّث الرسائل كل 5 ثواني عشان تظهر الردود الجديدة
    const timer = setInterval(loadMessages, 5000)

    return () => {
      active = false
      clearInterval(timer)
    }
  }, [id])

  // ننزل لآخر رسالة كل ما تتغير الرسائل
  useEffect(() => {
    bottomRef.current?.scrollIntoView({ behavior: 'smooth' })
  }, [messages])

  async function handleSend(e) {
    e.preventDefault()

    const content = text.trim()
    if (!content || sending) return

    setSending(true)

    try {
      await apiPost('messages.php', {
        conversation_id: Number(id),
        content,
      })

      setText('')

      const data = await apiGet(
        `messages.php?conversation_id=${id}`,
      )

      setMessages(data.messages ?? [])
      setError('')

      window.dispatchEvent(new Event('notifications-changed'))
    } catch (err) {
      setError(err.message)
    } finally {
      setSending(false)
    }
  }

  return (
    <div className="conv-page">
      <AppHeader onLogout={onLogout} />

      <main className="conv-main">
        <div className="conv-top">
          <Link className="conv-back" to="/chats">
            الرجوع للمحادثات
          </Link>

          {info ? (
            <div>
              <div className="conv-name">
                {info.other_user_name}
              </div>
              <div className="conv-student">
                {info.student_name}
              </div>
            </div>
          ) : null}
        </div>

        <div className="conv-box">
          <div className="conv-messages">
            {loading && (
              <p className="conv-status">
                جاري التحميل...
              </p>
            )}

            {error && (
              <div className="conv-error" role="alert">
                {error}
              </div>
            )}

            {!loading && !error && messages.length === 0 && (
              <p className="conv-status">
                ابدأ المحادثة بإرسال أول رسالة.
              </p>
            )}

            {messages.map((message) => {
              const mine =
                Number(message.sender_id) === Number(user.id)

              return (
                <div
                  key={message.id}
                  className={
                    mine
                      ? 'bubble-row bubble-row-mine'
                      : 'bubble-row'
                  }
                >
                  <div
                    className={
                      mine
                        ? 'bubble bubble-mine'
                        : 'bubble bubble-theirs'
                    }
                  >
                    <div className="bubble-text">
                      {message.content}
                    </div>

                    <div className="bubble-time">
                      {formatMessageTime(message.created_at)}
                    </div>
                  </div>
                </div>
              )
            })}

            <div ref={bottomRef} />
          </div>

          <form className="conv-form" onSubmit={handleSend}>
            <input
              type="text"
              placeholder="اكتب رسالتك..."
              value={text}
              onChange={(e) => setText(e.target.value)}
            />

            <button
              type="submit"
              disabled={sending || !text.trim()}
            >
              إرسال
            </button>
          </form>
        </div>
      </main>
    </div>
  )
}
