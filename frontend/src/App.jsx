import { useEffect, useState } from 'react'
import AuthScreen from './components/AuthScreen'
import Dashboard from './components/Dashboard'
import ThemeToggle from './components/ThemeToggle'
import { api } from './lib/api'
import './App.css'
import './theme.css'

function App() {
  const [theme, setTheme] = useState(() => document.documentElement.dataset.theme || 'light')
  const [user, setUser] = useState(null)
  const [isLoading, setIsLoading] = useState(true)
  const [backendUnavailable, setBackendUnavailable] = useState(false)
  const [isLoggingOut, setIsLoggingOut] = useState(false)
  const [logoutError, setLogoutError] = useState('')

  useEffect(() => {
    document.documentElement.dataset.theme = theme
    document.documentElement.style.colorScheme = theme
    document.querySelector('meta[name="theme-color"]').content = theme === 'dark' ? '#101815' : '#f7f8f5'
  }, [theme])

  useEffect(() => {
    const media = window.matchMedia('(prefers-color-scheme: dark)')
    function followSystemTheme(event) {
      try {
        const saved = localStorage.getItem('tradedaybook-theme')
        if (saved === 'light' || saved === 'dark') {
          return
        }
      } catch {}
      setTheme(event.matches ? 'dark' : 'light')
    }
    media.addEventListener('change', followSystemTheme)
    return () => media.removeEventListener('change', followSystemTheme)
  }, [])

  function toggleTheme() {
    const nextTheme = theme === 'dark' ? 'light' : 'dark'
    setTheme(nextTheme)
    try {
      localStorage.setItem('tradedaybook-theme', nextTheme)
    } catch {
      // Keep theme switching available when browser storage is disabled.
    }
  }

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
    return <main className="loading-screen"><div className="loading-theme-toggle"><ThemeToggle theme={theme} onToggle={toggleTheme} /></div><span className="loading-mark">T</span><span>Opening your journal…</span></main>
  }

  if (!user) {
    return <AuthScreen onAuthenticated={setUser} backendUnavailable={backendUnavailable} theme={theme} onToggleTheme={toggleTheme} />
  }

  return <Dashboard user={user} onLogout={handleLogout} isLoggingOut={isLoggingOut} logoutError={logoutError} theme={theme} onToggleTheme={toggleTheme} />
}

export default App

