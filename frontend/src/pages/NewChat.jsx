import { useEffect, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import AppHeader from '../components/AppHeader'
import { apiGet, apiPost } from '../api'
import './NewChat.css'

const ROLE_LABELS = {
  admin: 'الإدارة',
  teacher: 'معلم',
  parent: 'ولي أمر',
}

export default function NewChat({ user, onLogout }) {
  const navigate = useNavigate()
  const [contacts, setContacts] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [starting, setStarting] = useState(false)

  const isParent = user.role === 'parent'

  useEffect(() => {
    async function loadData() {
      try {
        const data = await apiGet('chat_contacts.php')
        setContacts(data.contacts ?? [])
      } catch (err) {
        setError(err.message)
      } finally {
        setLoading(false)
      }
    }

    loadData()
  }, [])

  // نجمع جهات الاتصال حسب الطالب
  const groups = []
  contacts.forEach((contact) => {
    let group = groups.find((item) => item.student_id === contact.student_id)

    if (!group) {
      group = {
        student_id: contact.student_id,
        student_name: contact.student_name,
        class_name: contact.class_name,
        people: [],
      }
      groups.push(group)
    }

    group.people.push(contact)
  })

  async function startChat(contact) {
    setStarting(true)
    setError('')

    try {
      const data = await apiPost('conversations.php', {
        student_id: Number(contact.student_id),
        other_user_id: Number(contact.user_id),
      })

      navigate(`/chats/${data.conversation.id}`)
    } catch (err) {
      setError(err.message)
      setStarting(false)
    }
  }

  return (
    <div className="newchat-page">
      <AppHeader onLogout={onLogout} />

      <main className="newchat-main">
        <Link className="newchat-back" to="/chats">
          الرجوع للمحادثات
        </Link>

        <h1>محادثة جديدة</h1>
        <p className="newchat-sub">
          {isParent
            ? 'اختر المعلم أو الإدارة بخصوص أحد أبنائك'
            : 'اختر ولي الأمر بخصوص الطالب'}
        </p>

        {loading && <p className="newchat-status">جاري التحميل...</p>}

        {error && (
          <div className="newchat-error" role="alert">
            {error}
          </div>
        )}

        {!loading && !error && groups.length === 0 && (
          <p className="newchat-status">لا توجد جهات اتصال متاحة حاليًا.</p>
        )}

        {groups.map((group) => (
          <section className="newchat-group" key={group.student_id}>
            <h2 className="newchat-student">
              {group.student_name}
              {group.class_name ? (
                <span className="newchat-class">
                  {' '}
                  · الصف <bdi>{group.class_name}</bdi>
                </span>
              ) : null}
            </h2>

            <div className="newchat-people">
              {group.people.map((person) => (
                <button
                  type="button"
                  className="newchat-person"
                  key={`${person.student_id}-${person.user_id}`}
                  onClick={() => startChat(person)}
                  disabled={starting}
                >
                  <span className="newchat-avatar">
                    {person.user_name.charAt(0)}
                  </span>
                  <span className="newchat-info">
                    <span className="newchat-name">{person.user_name}</span>
                    <span className="newchat-role">
                      {person.relationship ?? ROLE_LABELS[person.user_role] ?? person.user_role}
                    </span>
                  </span>
                </button>
              ))}
            </div>
          </section>
        ))}
      </main>
    </div>
  )
}