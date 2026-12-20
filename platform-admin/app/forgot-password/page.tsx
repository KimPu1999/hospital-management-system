'use client';

import Link from 'next/link';
import {FormEvent, useState} from 'react';
import {api, ApiError} from '../../lib/api';

export default function ForgotPassword() {
  const [email, setEmail] = useState(''); const [message, setMessage] = useState(''); const [error, setError] = useState(''); const [loading, setLoading] = useState(false);
  async function submit(event: FormEvent<HTMLFormElement>) { event.preventDefault(); if (loading) return; setLoading(true); setMessage(''); setError(''); try { const result = await api<{message?:string}>('/auth/forgot-password', {method: 'POST', body: JSON.stringify({email: email.trim().toLowerCase()})}); setMessage(result.message ?? 'If the account exists, recovery instructions will be sent.'); } catch (reason) { setError(reason instanceof ApiError ? reason.message : 'Unable to request password recovery.'); } finally { setLoading(false); } }
  return <main className="platform-login"><section className="platform-login-card"><div className="admin-brand"><span className="admin-brand-mark">✚</span><span>MEDICORE</span></div><p className="admin-eyebrow">ACCOUNT RECOVERY</p><h1>Recover your administrator account</h1><p className="muted">Enter your account email. Recovery is available only when a trusted mail service is configured.</p>{message && <div className="admin-login-success" role="status">{message}</div>}{error && <div className="admin-login-error" role="alert">{error}</div>}<form onSubmit={submit}><label>Email address<input type="email" autoComplete="username" value={email} onChange={event => setEmail(event.target.value)} required /></label><button className="admin-login-button" disabled={loading}>{loading ? 'Requesting…' : 'Request recovery'}</button></form><Link className="platform-forgot-link" href="/login">Back to sign in</Link></section></main>;
}
