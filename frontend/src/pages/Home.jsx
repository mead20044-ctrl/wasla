import AppHeader from '../components/AppHeader'
import './Home.css'

const ROLE_LABELS = {
  admin: 'الإدارة',
  teacher: 'معلم',
  parent: 'ولي أمر',
}

export default function Home({ user, onLogout }) {
  return (
    <div className="home-page">
      <AppHeader onLogout={onLogout} />

      <main className="home-main">
        <h1>أهلًا {user.full_name}</h1>
        <p>دورك في النظام: {ROLE_LABELS[user.role] ?? user.role}</p>
        <p className="home-note">
          هذي صفحة مؤقتة، وبنبني فيها لوحة الإدارة بالخطوات الجاية.
        </p>
      </main>
    </div>
  )
}