import AppHeader from '../components/AppHeader'
import NameManager from '../components/NameManager'
import './AdminHome.css'

export default function AdminHome({ user, onLogout }) {
  return (
    <div className="admin-page">
      <AppHeader onLogout={onLogout} />

      <main className="admin-main">
        <h1>أهلًا {user.full_name}</h1>
        <p className="admin-sub">إدارة البيانات الأساسية للمدرسة</p>

        <div className="admin-grid">
          <NameManager
            title="المواد الدراسية"
            endpoint="subjects.php"
            listKey="subjects"
            label="اسم المادة"
            placeholder="مثال: علوم"
          />

          <NameManager
            title="الفصول"
            endpoint="classes.php"
            listKey="classes"
            label="اسم الفصل"
            placeholder="مثال: 5/ب"
          />
        </div>
      </main>
    </div>
  )
}