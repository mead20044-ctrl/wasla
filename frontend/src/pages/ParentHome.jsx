import { useEffect, useState } from 'react'
import Logo from '../components/Logo'
import { apiGet } from '../api'
import './ParentHome.css'

export default function ParentHome({ user, onLogout }) {
  const [children, setChildren] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    async function loadData() {
      try {
        const data = await apiGet('students.php')
        setChildren(data.students)
      } catch (err) {
        setError(err.message)
      } finally {
        setLoading(false)
      }
    }

    loadData()
  }, [])

  return (
    <div className="parent-page">
      <header className="parent-header">
        <div className="parent-brand">
          <Logo size={34} primary="#12305a" />
          <span>وصلة</span>
        </div>
        <button className="parent-logout" onClick={onLogout}>
          تسجيل الخروج
        </button>
      </header>

      <main className="parent-main">
        <h1>أهلًا {user.full_name}</h1>
        <p className="parent-sub">هنا تتابع أبناءك ومستجدات المدرسة</p>

        <h2 className="parent-section-title">أبناؤك</h2>

        {loading && <p className="parent-status">جاري التحميل...</p>}

        {error && (
          <div className="parent-error" role="alert">
            {error}
          </div>
        )}

        {!loading && !error && children.length === 0 && (
          <p className="parent-status">
            لا يوجد أبناء مرتبطون بحسابك حتى الآن.
          </p>
        )}

        <div className="children-list">
          {children.map((child) => (
            <div className="child-card" key={child.id}>
              <div className="child-avatar">{child.full_name.charAt(0)}</div>
              <div>
                <div className="child-name">{child.full_name}</div>
                <div className="child-class">
                  الصف <bdi>{child.class_name}</bdi>
                </div>
              </div>
            </div>
          ))}
        </div>
      </main>
    </div>
  )
}