import { useState } from 'react'
import { Routes, Route, Navigate, useNavigate } from 'react-router-dom'
import Login from './pages/Login'
import Home from './pages/Home'
import AdminHome from './pages/AdminHome'
import AdminUsers from './pages/AdminUsers'
import AdminStudents from './pages/AdminStudents'
import AdminTeaching from './pages/AdminTeaching'
import ParentHome from './pages/ParentHome'
import TeacherHome from './pages/TeacherHome'
import StudentPage from './pages/StudentPage'
import FilesPage from './pages/FilesPage'
import AnnouncementsPage from './pages/AnnouncementsPage'
import Chats from './pages/Chats'
import NewChat from './pages/NewChat'
import Conversation from './pages/Conversation'
import Notifications from './pages/Notifications'
import Account from './pages/Account'
import { getUser, clearSession } from './api'
import './mobile.css'

const HOME_BY_ROLE = {
  admin: AdminHome,
  parent: ParentHome,
  teacher: TeacherHome,
}

function App() {
  const [user, setUser] = useState(getUser)
  const navigate = useNavigate()

  function handleLogin(loggedInUser) {
    setUser(loggedInUser)
    navigate('/', { replace: true })
  }

  function handleLogout() {
    clearSession()
    setUser(null)
    navigate('/', { replace: true })
  }

  if (!user) {
    return <Login onLogin={handleLogin} />
  }

  const HomePage = HOME_BY_ROLE[user.role] ?? Home
  const isStaff = user.role === 'admin' || user.role === 'teacher'

  return (
    <Routes>
      <Route path="/" element={<HomePage user={user} onLogout={handleLogout} />} />
      <Route
        path="/students/:id"
        element={<StudentPage user={user} onLogout={handleLogout} />}
      />
      <Route path="/chats" element={<Chats user={user} onLogout={handleLogout} />} />
      <Route
        path="/chats/new"
        element={<NewChat user={user} onLogout={handleLogout} />}
      />
      <Route
        path="/chats/:id"
        element={<Conversation user={user} onLogout={handleLogout} />}
      />
      <Route
        path="/notifications"
        element={<Notifications onLogout={handleLogout} />}
      />
      <Route
        path="/account"
        element={<Account user={user} onLogout={handleLogout} />}
      />
      {isStaff ? (
        <Route
          path="/files"
          element={<FilesPage user={user} onLogout={handleLogout} />}
        />
      ) : null}
      {isStaff ? (
        <Route
          path="/announcements"
          element={<AnnouncementsPage user={user} onLogout={handleLogout} />}
        />
      ) : null}
      {user.role === 'admin' ? (
        <Route
          path="/admin/users"
          element={<AdminUsers onLogout={handleLogout} />}
        />
      ) : null}
      {user.role === 'admin' ? (
        <Route
          path="/admin/students"
          element={<AdminStudents onLogout={handleLogout} />}
        />
      ) : null}
      {user.role === 'admin' ? (
        <Route
          path="/admin/teaching"
          element={<AdminTeaching onLogout={handleLogout} />}
        />
      ) : null}
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}

export default App