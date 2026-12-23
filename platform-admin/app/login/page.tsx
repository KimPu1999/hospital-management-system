'use client';

import {FormEvent, useEffect, useState} from 'react';
import Link from 'next/link';
import {useRouter} from 'next/navigation';
import {api, ApiError} from '../../lib/api';

export default function PlatformLogin() {
  const router = useRouter();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);
  const [showPassword, setShowPassword] = useState(false);
  const [authorizationMessage, setAuthorizationMessage] = useState('');
  const [clearingSession, setClearingSession] = useState(false);

  useEffect(() => {
    if (new URLSearchParams(window.location.search).get('reason') === 'platform_authorization_required') {
      setAuthorizationMessage('The previous session is not a platform administrator session. Sign in with the configured platform administrator account.');
    }
  }, []);

  async function clearPreviousSession() {
    if (clearingSession) return;
    setClearingSession(true);
    setError('');
    try {
      await api('/auth/logout', {method: 'POST'});
      setAuthorizationMessage('Previous session cleared. Sign in with the configured platform administrator account.');
    } catch (reason) {
      setError(reason instanceof ApiError ? reason.message : 'Unable to clear the previous session securely.');
    } finally {
      setClearingSession(false);
    }
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (loading) return;
    setLoading(true); setError('');
    try {
      await api('/auth/login', {method: 'POST', body: JSON.stringify({email: email.trim().toLowerCase(), password})});
      router.replace('/dashboard');
    } catch (reason) {
      setError(reason instanceof ApiError ? reason.message : 'Unable to sign in securely.');
    } finally { setLoading(false); }
  }

  return <main className="platform-login">
    <section className="platform-login-card" aria-labelledby="platform-login-title">
      <div className="admin-brand"><span className="admin-brand-mark">✚</span><span>MEDICORE</span></div>
      <p className="admin-eyebrow">PLATFORM ADMINISTRATION</p>
      <h1 id="platform-login-title">Sign in to the control plane</h1>
      <p className="muted">Platform administrator access is restricted to authenticated, authorized accounts.</p>
      {authorizationMessage && <div className="admin-login-error" role="status">{authorizationMessage}{authorizationMessage.startsWith('The previous session') && <button className="admin-login-button" type="button" onClick={() => void clearPreviousSession()} disabled={clearingSession}>{clearingSession ? 'Signing out…' : 'Sign out previous session'}</button>}</div>}
      {error && <div className="admin-login-error" role="alert">{error}</div>}
      <form onSubmit={submit}>
        <label>Email address<input type="email" autoComplete="username" value={email} onChange={event => setEmail(event.target.value)} required /></label>
        <label>Password<div className="platform-password-field"><input type={showPassword ? 'text' : 'password'} autoComplete="current-password" value={password} onChange={event => setPassword(event.target.value)} required /><button type="button" onClick={() => setShowPassword(value => !value)}>{showPassword ? 'Hide' : 'Show'}</button></div></label>
        <Link className="platform-forgot-link" href="/forgot-password">Forgot password?</Link>
        <button className="admin-login-button" type="submit" disabled={loading}>{loading ? 'Signing in…' : 'Sign in securely'}</button>
      </form>
    </section>
  </main>;
}
