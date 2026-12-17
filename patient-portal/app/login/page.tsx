'use client';

import Link from 'next/link';
import { FormEvent, useState } from 'react';
import { useRouter } from 'next/navigation';
import { api, ApiError } from '../../lib/api';

type AuthResponse = { data?: { user?: { name?: string } } };

export default function Login() {
  const router = useRouter();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [remember, setRemember] = useState(true);
  const [message, setMessage] = useState('');
  const [loading, setLoading] = useState(false);

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setMessage('');
    if (loading) return;
    const normalizedEmail = email.trim().toLowerCase();
    if (!normalizedEmail || !password) {
      setMessage('Enter your email and password to continue.');
      return;
    }
    setLoading(true);
    try {
      await api<AuthResponse>('/patient/auth/login', { method: 'POST', body: JSON.stringify({ email: normalizedEmail, password }) });
      if (remember) window.sessionStorage.setItem('medicore_patient_remember', 'true');
      router.push('/dashboard');
    } catch (reason) {
      const error = reason instanceof ApiError ? reason : null;
      setMessage(error?.status === 419 ? 'Your secure session expired. Refresh the page and try again.' : error?.status === 503 ? 'The patient identity service is temporarily unavailable.' : error?.message ?? 'Unable to sign in.');
    } finally {
      setLoading(false);
    }
  }

  return <main className="auth-page">
    <section className="auth-visual" aria-label="MEDICORE patient portal">
      <div className="brand"><span className="brand-mark" aria-hidden="true">✚</span><div>MEDICORE<small>PATIENT PORTAL</small></div></div>
      <div className="visual-copy"><div className="eyebrow">YOUR CARE, CONNECTED</div><h1>Health information that moves with you.</h1><p>Manage appointments, review released results, and stay connected with your care team through one secure patient workspace.</p></div>
      <div className="care-illustration"><span className="care-icon" aria-hidden="true">♡</span><div><strong>Privacy-first healthcare</strong><span>Your records are shown only after verified identity and authorization.</span></div></div>
    </section>
    <section className="auth-panel"><div className="auth-card">
      <h2>Welcome back</h2><p className="subhead">Sign in to your secure patient account.</p>
      {message && <div className="alert" role="alert">{message}</div>}
      <form onSubmit={submit} noValidate>
        <label className="field"><span>Email address</span><div className="input-wrap"><span className="input-icon" aria-hidden="true">＠</span><input aria-label="Email address" autoComplete="username" type="email" value={email} onChange={event => setEmail(event.target.value)} placeholder="you@example.com" required /></div></label>
        <label className="field"><span>Password</span><div className="input-wrap"><span className="input-icon" aria-hidden="true">●</span><input aria-label="Password" autoComplete="current-password" type={showPassword ? 'text' : 'password'} value={password} onChange={event => setPassword(event.target.value)} placeholder="Enter your password" required /><button className="password-toggle" type="button" onClick={() => setShowPassword(value => !value)} aria-label={showPassword ? 'Hide password' : 'Show password'}>{showPassword ? 'Hide' : 'Show'}</button></div></label>
        <div className="form-row"><label className="check"><input type="checkbox" checked={remember} onChange={event => setRemember(event.target.checked)} /> Keep me signed in</label><Link className="text-link" href="/forgot-password">Forgot password?</Link></div>
        <button className="primary-button" type="submit" disabled={loading}>{loading && <span className="spinner" aria-hidden="true" />}{loading ? 'Signing in…' : 'Sign in securely'}</button>
      </form>
      <p className="auth-foot">New to MEDICORE? <Link className="text-link" href="/register">Create a patient account</Link></p>
      <p className="legal">By continuing, you agree to our <Link className="text-link" href="/terms">Terms of Service</Link> and <Link className="text-link" href="/privacy">Privacy Policy</Link>.<br />Need help? <a className="text-link" href="mailto:patient-support@medicore.local">Contact patient support</a></p>
    </div></section>
  </main>;
}
