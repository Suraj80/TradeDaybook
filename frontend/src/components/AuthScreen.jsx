import { useState } from 'react'
import { api, initializeCsrfProtection } from '../lib/api'
import ThemeToggle from './ThemeToggle'

function PasswordVisibilityIcon({ visible }) {
  return (
    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      <path d="M2.1 12s3.6-7 9.9-7 9.9 7 9.9 7-3.6 7-9.9 7-9.9-7-9.9-7Z" />
      {visible ? <circle cx="12" cy="12" r="3" /> : <path d="m3 3 18 18" />}
    </svg>
  )
}

function AuthScreen({ initialMode = 'login', onModeChange, onBackHome, onAuthenticated, backendUnavailable, theme, onToggleTheme }) {
  const mode = initialMode
  const [showPassword, setShowPassword] = useState(false)
  const [showPasswordConfirmation, setShowPasswordConfirmation] = useState(false)
  const [errors, setErrors] = useState({})
  const [message, setMessage] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)

  const isRegistering = mode === 'register'

  function switchMode(nextMode) {
    onModeChange(nextMode)
    setErrors({})
    setMessage('')
    setShowPassword(false)
    setShowPasswordConfirmation(false)
  }

  async function handleSubmit(event) {
    event.preventDefault()
    setErrors({})
    setMessage('')
    setIsSubmitting(true)

    const formData = new FormData(event.currentTarget)
    const payload = {
      email: formData.get('email'),
      password: formData.get('password'),
    }

    if (isRegistering) {
      payload.name = formData.get('name')
      payload.password_confirmation = formData.get('password_confirmation')
    } else {
      payload.remember = formData.get('remember') === 'on'
    }

    try {
      await initializeCsrfProtection()
      const response = await api.post(`/api/${mode}`, payload)
      onAuthenticated(response.data.data)
    } catch (error) {
      const responseData = error.response?.data
      const fieldErrors = responseData?.errors ?? {}
      setErrors(fieldErrors)

      const firstFieldError = Object.values(fieldErrors).flat()[0]
      if (firstFieldError) {
        setMessage(firstFieldError)
      } else if (error.response?.status === 429) {
        setMessage('Too many attempts. Wait a minute, then try again.')
      } else if (error.response?.status === 419) {
        setMessage('Your security session expired. Please try again.')
      } else if (responseData?.message) {
        setMessage(responseData.message)
      } else {
        setMessage('The server could not be reached. Check that Laravel is running.')
      }
    } finally {
      setIsSubmitting(false)
    }
  }

  function fieldError(name) {
    return errors[name]?.[0]
  }

  return (
    <main className={`auth-page ${isRegistering ? 'auth-page--register' : 'auth-page--login'}`}>
      <section className="auth-intro" aria-label="About TradeDaybook">
        <a className="brand brand--light" href="/" onClick={(event) => { event.preventDefault(); onBackHome() }} aria-label="TradeDaybook home">
          <span className="brand-mark">T</span>
          <span>TradeDaybook</span>
        </a>
        <div className="intro-content">
          <span className="intro-kicker"><span /> A calmer way to trade</span>
          <h1>Trade the plan.<br />Learn from the day.</h1>
          <p>Bring your preparation, decisions, and review into one private trading journal.</p>
          <div className="workflow-preview" aria-label="Plan, journal, review">
            <div className="workflow-step"><span>01</span><strong>Plan</strong><small>Set your intention</small></div>
            <div className="workflow-connector" />
            <div className="workflow-step"><span>02</span><strong>Journal</strong><small>Log what happened</small></div>
            <div className="workflow-connector" />
            <div className="workflow-step"><span>03</span><strong>Review</strong><small>Find your next edge</small></div>
          </div>
        </div>
        <div className="intro-footer"><span>Private by design</span><span>Built for deliberate practice</span></div>
        <div className="intro-glow" aria-hidden="true" />
      </section>

      <section className="auth-side" aria-labelledby="auth-title">
        <div className="auth-theme-toolbar"><ThemeToggle theme={theme} onToggle={onToggleTheme} /></div>
        <div className="auth-card">
          <div className="auth-card-heading">
            <p className="auth-eyebrow">Your personal workspace</p>
            <h2 id="auth-title">{isRegistering ? 'Create your account' : 'Welcome back'}</h2>
            <p>{isRegistering ? 'Start building a more thoughtful trading habit.' : 'Sign in to continue to your journal.'}</p>
          </div>

          <div className="auth-tabs" role="tablist" aria-label="Account access">
            <button type="button" role="tab" aria-selected={!isRegistering} className={!isRegistering ? 'is-active' : ''} onClick={() => switchMode('login')}>Sign in</button>
            <button type="button" role="tab" aria-selected={isRegistering} className={isRegistering ? 'is-active' : ''} onClick={() => switchMode('register')}>Create account</button>
          </div>

          {backendUnavailable && (
            <div className="form-alert" role="status">The Laravel API is currently unavailable. Start the backend, then try again.</div>
          )}
          {message && <div className="form-alert" role="alert">{message}</div>}

          <form className="auth-form" onSubmit={handleSubmit} noValidate={false}>
            {isRegistering && (
              <label className="form-field">
                <span>Full name</span>
                <input name="name" type="text" autoComplete="name" placeholder="Your name" required maxLength={255} aria-invalid={Boolean(fieldError('name'))} />
                {fieldError('name') && <small className="field-error">{fieldError('name')}</small>}
              </label>
            )}
            <label className="form-field">
              <span>Email address</span>
              <input name="email" type="email" autoComplete="email" placeholder="you@example.com" required maxLength={255} aria-invalid={Boolean(fieldError('email'))} />
              {fieldError('email') && <small className="field-error">{fieldError('email')}</small>}
            </label>
            <label className="form-field">
              <span>Password</span>
              <span className="auth-password-wrap">
                <input name="password" type={showPassword ? 'text' : 'password'} autoComplete={isRegistering ? 'new-password' : 'current-password'} placeholder={isRegistering ? 'At least 12 characters' : 'Enter your password'} required minLength={isRegistering ? 12 : undefined} aria-invalid={Boolean(fieldError('password'))} />
                <button className="password-visibility-toggle" type="button" aria-label={showPassword ? 'Hide password' : 'Show password'} aria-pressed={showPassword} onClick={() => setShowPassword((visible) => !visible)}>
                  <PasswordVisibilityIcon visible={showPassword} />
                </button>
              </span>
              {fieldError('password') && <small className="field-error">{fieldError('password')}</small>}
            </label>
            {isRegistering ? (
              <label className="form-field">
                <span>Confirm password</span>
                <span className="auth-password-wrap">
                  <input name="password_confirmation" type={showPasswordConfirmation ? 'text' : 'password'} autoComplete="new-password" placeholder="Enter your password again" required minLength={12} aria-invalid={Boolean(fieldError('password_confirmation'))} />
                  <button className="password-visibility-toggle" type="button" aria-label={showPasswordConfirmation ? 'Hide confirm password' : 'Show confirm password'} aria-pressed={showPasswordConfirmation} onClick={() => setShowPasswordConfirmation((visible) => !visible)}>
                    <PasswordVisibilityIcon visible={showPasswordConfirmation} />
                  </button>
                </span>
                {fieldError('password_confirmation') && <small className="field-error">{fieldError('password_confirmation')}</small>}
              </label>
            ) : (
              <label className="remember-row"><input name="remember" type="checkbox" /><span>Keep me signed in</span></label>
            )}
            <button className="submit-button" type="submit" disabled={isSubmitting}>
              {isSubmitting ? 'Please wait…' : isRegistering ? 'Create account' : 'Sign in'}
              <span aria-hidden="true">↗</span>
            </button>
          </form>

          <p className="auth-terms">By continuing, your account and journal data stay in your private workspace.</p>
        </div>
        <footer className="auth-side-footer"><span>TradeDaybook</span><span>Market your process, not your predictions.</span></footer>
      </section>
    </main>
  )
}

export default AuthScreen



