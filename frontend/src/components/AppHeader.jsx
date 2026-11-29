import { useEffect, useState } from 'react'
import { NavLink } from 'react-router-dom'
import Logo from './Logo'
import { apiGet, getUser } from '../api'
import './AppHeader.css'

function linkClass({ isActive }) {
  return isActive ? 'app-link app-link-active' : 'app-link'
}

export default function AppHeader({ onLogout }) {
  const [unread, setUnread] = useState(0)
  const user = getUser()
  const isStaff = user?.role === 'admin' || user?.role === 'teacher'

  useEffect(() => {
    let active = true

    async function loadCount() {
      try {
        const data = await apiGet('notifications.php')
        const count = (data.notifications ?? []).filter(
          (item) => Number(item.is_read) === 0,
        ).length

        if (active) setUnread(count)
      } catch {
        // العداد إضافي، فلا نعرض له خطأ
      }
    }

    loadCount()
    const timer = setInterval(loadCount, 20000)
    window.addEventListener('notifications-changed', loadCount)

    return () => {
      active = false
      clearInterval(timer)
      window.removeEventListener('notifications-changed', loadCount)
    }
  }, [])

  return (
    <header className="app-header">
      <div className="app-header-inner">
        <div className="app-brand">
          <Logo size={34} primary="#12305a" />
          <span>وصلة</span>
        </div>

        <nav className="app-nav">
          <NavLink to="/" end className={linkClass}>
            الرئيسية
          </NavLink>

          {user?.role === 'admin' ? (
            <NavLink to="/admin/users" className={linkClass}>
              المستخدمون
            </NavLink>
          ) : null}

          {user?.role === 'admin' ? (
            <NavLink to="/admin/students" className={linkClass}>
              الطلاب
            </NavLink>
          ) : null}

          {user?.role === 'admin' ? (
            <NavLink to="/admin/teaching" className={linkClass}>
              التدريس
            </NavLink>
          ) : null}

          {isStaff ? (
            <NavLink to="/announcements" className={linkClass}>
              الإعلانات
            </NavLink>
          ) : null}

          {isStaff ? (
            <NavLink to="/files" className={linkClass}>
              الملفات
            </NavLink>
          ) : null}

          <NavLink to="/chats" className={linkClass}>
            المحادثات
          </NavLink>
          <NavLink to="/notifications" className={linkClass}>
            الإشعارات
            {unread > 0 ? <span className="app-badge">{unread}</span> : null}
          </NavLink>
          <NavLink to="/account" className={linkClass}>
            حسابي
          </NavLink>
        </nav>

        <button className="app-logout" onClick={onLogout}>
          تسجيل الخروج
        </button>
      </div>
    </header>
  )
}