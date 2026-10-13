import { useState } from 'react'
import Login from './pages/Login'
import Home from './pages/Home'
import ParentHome from './pages/ParentHome'
import { getUser, clearSession } from './api'

function App() {
  const [user, setUser] = useState(getUser)

  function handleLogout() {
    clearSession()
    setUser(null)
  }

  if (!user) {
    return <Login onLogin={setUser} />
  }

  if (user.role === 'parent') {
    return <ParentHome user={user} onLogout={handleLogout} />
  }

  return <Home user={user} onLogout={handleLogout} />
}

export default App