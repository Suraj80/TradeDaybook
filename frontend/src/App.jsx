import { useEffect, useState } from 'react'
import AuthScreen from './components/AuthScreen'
import Dashboard from './components/Dashboard'
import { api } from './lib/api'
import './App.css'

function App() {
  const [user, setUser] = useState(null)
  const [isLoading, setIsLoading] = useState(true)
  const [backendUnavailable, setBackendUnavailable] = useState(false)
  const [isLoggingOut, setIsLoggingOut] = useState(false)
  const [logoutError, setLogoutError] = useState('')

  useEffect(() => {
    let isMounted = true

    api.get('/api/user')
      .then((response) => {
        if (isMounted) {
          setUser(response.data.data)
        }
      })
      .catch((error) => {
        if (isMounted && error.response?.status !== 401) {
          setBackendUnavailable(true)
        }
      })
      .finally(() => {
        if (isMounted) {
          setIsLoading(false)
        }
      })

    return () => {
      isMounted = false
    }
  }, [])

  async function handleLogout() {
    setIsLoggingOut(true)
    setLogoutError('')

    try {
      await api.post('/api/logout')
      setUser(null)
      setBackendUnavailable(false)
    } catch {
      setLogoutError('Could not sign out. Check your connection and try again.')
    } finally {
      setIsLoggingOut(false)
    }
  }

  if (isLoading) {
    return <main className="loading-screen"><span className="loading-mark">T</span><span>Opening your journal…</span></main>
  }

  if (!user) {
    return <AuthScreen onAuthenticated={setUser} backendUnavailable={backendUnavailable} />
  }

  return <Dashboard user={user} onLogout={handleLogout} isLoggingOut={isLoggingOut} logoutError={logoutError} />
}

export default App

