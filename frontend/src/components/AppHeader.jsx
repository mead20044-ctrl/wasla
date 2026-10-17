import { NavLink } from 'react-router-dom'
import Logo from './Logo'
import './AppHeader.css'

function linkClass({ isActive }) {
  return isActive ? 'app-link app-link-active' : 'app-link'
}

export default function AppHeader({ onLogout }) {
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
          <NavLink to="/chats" className={linkClass}>
            المحادثات
          </NavLink>
        </nav>

        <button className="app-logout" onClick={onLogout}>
          تسجيل الخروج
        </button>
      </div>
    </header>
  )
}