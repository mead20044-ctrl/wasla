import Logo from '../components/Logo'
import './Home.css'

const ROLE_LABELS = {
  admin: 'الإدارة',
  teacher: 'معلمة',
  parent: 'ولي أمر',
}

export default function Home({ user, onLogout }) {
  return (
    <div className="home-page">
      <header className="home-header">
        <div className="home-brand">
          <Logo size={36} primary="#12305a" accent="#c9a24b" />
          <span>وصلة</span>
        </div>
        <button className="home-logout" onClick={onLogout}>
          تسجيل الخروج
        </button>
      </header>

      <main className="home-main">
        <h1>أهلًا {user.full_name}</h1>
        <p>دورك في النظام: {ROLE_LABELS[user.role] ?? user.role}</p>
        <p className="home-note">
          هذي صفحة مؤقتة، وبنبني فيها شاشات كل دور بالخطوات الجاية.
        </p>
      </main>
    </div>
  )
}