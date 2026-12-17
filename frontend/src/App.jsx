import { useEffect, useState } from 'react'
import AuthScreen from './components/AuthScreen'
import Dashboard from './components/Dashboard'
import LandingPage from './components/LandingPage'
import ThemeToggle from './components/ThemeToggle'
import { api } from './lib/api'
import './App.css'
import './theme.css'

function App() {
  const [publicPath, setPublicPath] = useState(() => ['/login', '/register'].includes(window.location.pathname) ? window.location.pathname : '/')
  const [theme, setTheme] = useState(() => document.documentElement.dataset.theme || 'light')
  const [user, setUser] = useState(null)
  const [isLoading, setIsLoading] = useState(true)
  const [backendUnavailable, setBackendUnavailable] = useState(false)
  const [isLoggingOut, setIsLoggingOut] = useState(false)
  const [logoutError, setLogoutError] = useState('')

  useEffect(() => {
    function onLocationChange() { setPublicPath(['/login', '/register'].includes(window.location.pathname) ? window.location.pathname : '/') }
    window.addEventListener('popstate', onLocationChange)
    return () => window.removeEventListener('popstate', onLocationChange)
  }, [])

  useEffect(() => {
    document.title = user ? 'Dashboard · TradeDaybook' : publicPath === '/login' ? 'Sign in · TradeDaybook' : publicPath === '/register' ? 'Create account · TradeDaybook' : 'TradeDaybook · Plan, journal, improve'
  }, [publicPath, user])

  function navigate(path, replace = false) {
    if (window.location.pathname !== path) window.history[replace ? 'replaceState' : 'pushState']({}, '', path)
    setPublicPath(path)
    window.scrollTo(0, 0)
  }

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
          if (window.location.pathname === '/login' || window.location.pathname === '/register') {
            window.history.replaceState({}, '', '/')
            setPublicPath('/')
          }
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
      navigate('/')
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
    if (publicPath === '/') return <LandingPage theme={theme} onToggleTheme={toggleTheme} onNavigate={navigate} />
    return <AuthScreen initialMode={publicPath === '/register' ? 'register' : 'login'} onModeChange={(mode) => navigate('/' + mode)} onBackHome={() => navigate('/')} onAuthenticated={(account) => { setUser(account); navigate('/') }} backendUnavailable={backendUnavailable} theme={theme} onToggleTheme={toggleTheme} />
  }

  return <Dashboard user={user} onLogout={handleLogout} isLoggingOut={isLoggingOut} logoutError={logoutError} theme={theme} onToggleTheme={toggleTheme} />
}

export default App

