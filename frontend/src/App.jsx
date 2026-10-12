import { useState } from 'react'
import Login from './pages/Login'
import Home from './pages/Home'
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

  return <Home user={user} onLogout={handleLogout} />
}

export default App