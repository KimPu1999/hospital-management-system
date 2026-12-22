'use client';

import Link from 'next/link';
import { FormEvent, useEffect, useMemo, useState } from 'react';
import { api, ApiError } from '../lib/api';

type SettingsData = {
  account?: { status?: string; created_at?: string };
  user?: { display_name?: string; email?: { masked?: string; verified?: boolean } };
  identity?: { patient_link?: Array<{ verification_status?: string; is_active?: boolean }> };
  preferences?: Preferences;
  security?: { mfa?: { enabled?: boolean; method?: string; required?: boolean }; active_sessions?: number; trusted_devices?: number; contact_change?: { email?: string; phone?: string } };
  privacy?: { active_sharing_grants?: number; active_consents?: number; guardian_access?: number };
};
type Preferences = { locale?: 'en' | 'my'; timezone?: string; theme?: 'system' | 'light' | 'dark'; date_format?: string; time_format?: string; text_size?: string; reduced_motion?: boolean; high_contrast?: boolean; comfortable_spacing?: boolean };
type PrivacyData = { sharing_grants?: Array<{ id: string; status?: string; scope?: unknown; starts_at?: string; expires_at?: string; english_full_name?: string; myanmar_full_name?: string; revoked_at?: string }>; consents?: Array<{ id: string; name?: string; decision?: string; effective_at?: string; expires_at?: string; withdrawn_at?: string }>; guardians?: Array<{ id: string; relationship_type?: string; verification_status?: string; access_scope?: unknown }> };

const sections = [
  ['Account', '/settings/account'], ['Preferences', '/settings/preferences'], ['Security', '/settings/security'], ['Privacy Center', '/settings/privacy'],
] as const;

export default function PatientSettingsPage() {
  const [settings, setSettings] = useState<SettingsData | null>(null);
  const [privacy, setPrivacy] = useState<PrivacyData | null>(null);
  const [loading, setLoading] = useState(true);
  const [privacyError, setPrivacyError] = useState('');
  const [preferences, setPreferences] = useState<Preferences>({ locale: 'en', theme: 'system', timezone: 'Asia/Yangon', text_size: 'default', date_format: 'YYYY-MM-DD', time_format: '24h', reduced_motion: false, high_contrast: false, comfortable_spacing: false });
  const [password, setPassword] = useState({ current_password: '', password: '', password_confirmation: '' });
  const [notice, setNotice] = useState(''); const [error, setError] = useState(''); const [saving, setSaving] = useState(false);

  async function load() {
    setLoading(true); setError(''); setPrivacyError('');
    try {
      const [summary, pref, privacySummary] = await Promise.allSettled([
        api<{ data: SettingsData }>('/patient/settings'),
        api<{ data: { preferences: Preferences } }>('/patient/settings/preferences'),
        api<{ data: PrivacyData }>('/patient/privacy/summary'),
      ]);
      if (summary.status === 'rejected' || pref.status === 'rejected') {
        const reason = summary.status === 'rejected' ? summary.reason : pref.status === 'rejected' ? pref.reason : new Error('Required settings response was not returned.');
        throw reason;
      }
      setSettings(summary.value.data); setPreferences(pref.value.data.preferences);
      if (privacySummary.status === 'fulfilled') setPrivacy(privacySummary.value.data);
      else setPrivacyError(privacySummary.reason instanceof ApiError ? privacySummary.reason.message : 'Privacy summary is temporarily unavailable.');
    } catch (reason) { setError(reason instanceof ApiError ? reason.message : 'Unable to load account settings.'); }
    finally { setLoading(false); }
  }
  useEffect(() => { void load(); }, []);

  const path = typeof window === 'undefined' ? '/settings' : window.location.pathname;
  const section = useMemo(() => path.includes('/privacy') ? 'privacy' : path.includes('/security') ? 'security' : path.includes('/preferences') || path.includes('/language') || path.includes('/appearance') || path.includes('/accessibility') || path.includes('/notifications') ? 'preferences' : 'account', [path]);
  async function savePreferences(event?: FormEvent) { event?.preventDefault(); setSaving(true); setError(''); setNotice(''); try { const result = await api<{ data: { preferences: Preferences } }>('/patient/settings/preferences', { method: 'PATCH', body: JSON.stringify(preferences) }); setPreferences(result.data.preferences); localStorage.setItem('medicore-portal-locale', preferences.locale ?? 'en'); localStorage.setItem('medicore-portal-theme', preferences.theme ?? 'system'); document.documentElement.lang = preferences.locale ?? 'en'; document.documentElement.dataset.portalTheme = preferences.theme ?? 'system'; setNotice('Preferences saved.'); } catch (reason) { setError(reason instanceof ApiError ? reason.message : 'Preferences could not be saved.'); } finally { setSaving(false); } }
  async function changePassword(event: FormEvent) { event.preventDefault(); setSaving(true); setError(''); setNotice(''); try { await api('/patient/security/password/change', { method: 'POST', body: JSON.stringify(password) }); setPassword({ current_password: '', password: '', password_confirmation: '' }); setNotice('Password changed. Other active sessions were revoked.'); } catch (reason) { setError(reason instanceof ApiError ? reason.message : 'Password could not be changed.'); } finally { setSaving(false); } }

  return <div>
    <div className="page-heading"><span className="eyebrow">ACCOUNT CONTROL CENTER</span><h2>Account settings</h2><p>Manage your portal account, preferences, security and privacy boundaries.</p></div>
    <nav className="settings-tabs" aria-label="Account settings sections">{sections.map(([label, href]) => <Link className={section === label.toLowerCase().replace(' center', '') ? 'settings-tab active' : 'settings-tab'} href={href} key={href}>{label}</Link>)}</nav>
    {notice ? <p className="settings-notice" role="status">{notice}</p> : null}{error ? <p className="settings-error" role="alert">{error}</p> : null}
    {loading ? <div className="empty-card"><strong>Loading secure settings…</strong>Account information is loaded from the authenticated Laravel session.</div> : error && !settings ? <div className="empty-card"><strong>Secure settings could not be loaded</strong><span>{error}</span><button className="primary-button" type="button" onClick={() => void load()}>Retry</button></div> : !settings ? <div className="empty-card"><strong>Secure settings are unavailable</strong><span>No authenticated account settings were returned.</span><button className="primary-button" type="button" onClick={() => void load()}>Retry</button></div> : <>
      {privacyError ? <p className="settings-error" role="status">{privacyError} Account and preference settings remain available.</p> : null}
      {section === 'account' ? <AccountSection settings={settings} /> : null}
      {section === 'preferences' ? <PreferencesSection preferences={preferences} setPreferences={setPreferences} save={savePreferences} saving={saving} /> : null}
      {section === 'security' ? <SecuritySection settings={settings} password={password} setPassword={setPassword} changePassword={changePassword} saving={saving} /> : null}
      {section === 'privacy' ? <PrivacySection privacy={privacy} /> : null}
    </>}
  </div>;
}

function AccountSection({ settings }: { settings: SettingsData }) {
  const verified = settings.identity?.patient_link?.some((link) => link.verification_status === 'verified' && link.is_active);
  return <div className="settings-grid"><article className="metric-card"><span>Portal account</span><strong>{settings.account?.status ?? 'unknown'}</strong><p className="settings-help">Credentials and portal preferences are separate from patient demographics, MRN and clinical records.</p></article><article className="metric-card"><span>Signed-in account</span><strong>{settings.user?.display_name ?? 'Patient'}</strong><p className="settings-help">{settings.user?.email?.masked ?? 'Email unavailable'} · {settings.user?.email?.verified ? 'verified email' : 'email verification pending'}</p></article><article className="metric-card"><span>Patient identity link</span><strong>{verified ? 'Verified' : 'Review required'}</strong><p className="settings-help">Only verified and active links can expose released patient information.</p></article><article className="empty-card"><strong>Contact changes</strong><p>Changing email or phone requires a purpose-bound verification delivery service. This environment keeps the existing contact active until that workflow is configured.</p></article></div>;
}

function PreferencesSection({ preferences, setPreferences, save, saving }: { preferences: Preferences; setPreferences: (value: Preferences) => void; save: (event?: FormEvent) => void; saving: boolean }) {
  const update = (key: keyof Preferences, value: string | boolean) => setPreferences({ ...preferences, [key]: value });
  return <form onSubmit={save}><div className="settings-grid"><article className="settings-card"><h3>Language & appearance</h3><label className="settings-field">Language<select value={preferences.locale ?? 'en'} onChange={(event) => update('locale', event.target.value)}><option value="en">English</option><option value="my">မြန်မာ</option></select></label><label className="settings-field">Theme<select value={preferences.theme ?? 'system'} onChange={(event) => update('theme', event.target.value)}><option value="system">System</option><option value="light">Light</option><option value="dark">Dark</option></select></label><label className="settings-field">Timezone<input value={preferences.timezone ?? ''} onChange={(event) => update('timezone', event.target.value)} maxLength={64} /></label></article><article className="settings-card"><h3>Accessibility</h3><label className="settings-field">Text size<select value={preferences.text_size ?? 'default'} onChange={(event) => update('text_size', event.target.value)}><option value="default">Default</option><option value="large">Large</option><option value="extra_large">Extra large</option></select></label><label className="check-field"><input type="checkbox" checked={Boolean(preferences.reduced_motion)} onChange={(event) => update('reduced_motion', event.target.checked)} /> Reduce motion</label><label className="check-field"><input type="checkbox" checked={Boolean(preferences.high_contrast)} onChange={(event) => update('high_contrast', event.target.checked)} /> High contrast</label><label className="check-field"><input type="checkbox" checked={Boolean(preferences.comfortable_spacing)} onChange={(event) => update('comfortable_spacing', event.target.checked)} /> Comfortable spacing</label></article><article className="settings-card"><h3>Date & time</h3><label className="settings-field">Date format<select value={preferences.date_format ?? 'YYYY-MM-DD'} onChange={(event) => update('date_format', event.target.value)}><option value="YYYY-MM-DD">YYYY-MM-DD</option><option value="DD-MM-YYYY">DD-MM-YYYY</option><option value="MM/DD/YYYY">MM/DD/YYYY</option></select></label><label className="settings-field">Time format<select value={preferences.time_format ?? '24h'} onChange={(event) => update('time_format', event.target.value)}><option value="24h">24 hour</option><option value="12h">12 hour</option></select></label></article></div><button className="primary-button" disabled={saving}>{saving ? 'Saving…' : 'Save preferences'}</button></form>;
}

function SecuritySection({ settings, password, setPassword, changePassword, saving }: { settings: SettingsData; password: { current_password: string; password: string; password_confirmation: string }; setPassword: (value: { current_password: string; password: string; password_confirmation: string }) => void; changePassword: (event: FormEvent) => void; saving: boolean }) {
  const set = (key: keyof typeof password, value: string) => setPassword({ ...password, [key]: value });
  return <div><div className="settings-grid"><article className="metric-card"><span>Multi-factor authentication</span><strong>{settings.security?.mfa?.enabled ? 'Enabled' : 'Not enabled'}</strong><p className="settings-help">{settings.security?.mfa?.enabled ? `Method: ${settings.security.mfa.method ?? 'configured'}` : 'Authenticator enrollment is unavailable until the approved TOTP/WebAuthn service is configured.'}</p></article><article className="metric-card"><span>Active sessions</span><strong>{settings.security?.active_sessions ?? 0}</strong><p className="settings-help">Actual unexpired server-side session records.</p></article><article className="metric-card"><span>Trusted devices</span><strong>{settings.security?.trusted_devices ?? 0}</strong><p className="settings-help">Only registered device records are shown; browsers are not automatically trusted.</p></article></div><form className="settings-card security-form" onSubmit={changePassword}><h3>Change password</h3><p className="settings-help">Current password verification is required. Other active sessions are revoked after a successful change.</p><label className="settings-field">Current password<input type="password" autoComplete="current-password" required value={password.current_password} onChange={(event) => set('current_password', event.target.value)} /></label><label className="settings-field">New password<input type="password" autoComplete="new-password" minLength={12} required value={password.password} onChange={(event) => set('password', event.target.value)} /></label><label className="settings-field">Confirm new password<input type="password" autoComplete="new-password" required value={password.password_confirmation} onChange={(event) => set('password_confirmation', event.target.value)} /></label><button className="primary-button" disabled={saving}>{saving ? 'Changing…' : 'Change password'}</button></form><div className="empty-card"><strong>Contact, MFA and recovery methods</strong><p>These controls remain visibly unavailable until secure challenge delivery and authenticator verification are configured. No OTP, secret or fake success response is generated.</p></div></div>;
}

function PrivacySection({ privacy }: { privacy: PrivacyData | null }) {
  return <div><div className="settings-grid"><article className="metric-card"><span>Sharing grants</span><strong>{privacy?.sharing_grants?.filter((grant) => !grant.revoked_at).length ?? 0}</strong><p className="settings-help">Review grants and revoke them through the authorized sharing workflow.</p></article><article className="metric-card"><span>Consent history</span><strong>{privacy?.consents?.length ?? 0}</strong><p className="settings-help">Historical consent evidence is preserved; withdrawn or expired records are not relabeled active.</p></article><article className="metric-card"><span>Guardian access</span><strong>{privacy?.guardians?.length ?? 0}</strong><p className="settings-help">Family relationship alone does not create caregiver authority.</p></article></div><article className="settings-card"><h3>Authorized privacy data</h3>{privacy?.sharing_grants?.length ? <ul className="settings-list">{privacy.sharing_grants.map((grant) => <li key={grant.id}><strong>{grant.english_full_name ?? grant.myanmar_full_name ?? 'Authorized care recipient'}</strong><span>{grant.status ?? 'unknown'} · {grant.starts_at ?? 'start not recorded'}{grant.expires_at ? ` · expires ${grant.expires_at}` : ''}</span></li>)}</ul> : <p className="settings-help">No sharing grants are currently available to this account.</p>}<p className="settings-help">Only patient-visible portal access events are shown here. This is not the complete internal security audit log.</p></article><article className="settings-card"><h3>Privacy requests</h3><p className="settings-help">Export, correction, deactivation and deletion requests are reviewed asynchronously. Clinical and financial records remain subject to retention and hospital policy.</p><button className="secondary-button" type="button" disabled>Request center available through the authorized privacy workflow</button></article></div>;
}
