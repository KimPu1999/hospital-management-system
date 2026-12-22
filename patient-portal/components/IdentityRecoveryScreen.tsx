'use client';

import { useState } from 'react';
import { api, ApiError } from '../lib/api';

type Props = { status: 'unlinked' | 'pending_link' | 'pending_verification'; onSignOut: () => void };

export default function IdentityRecoveryScreen({ status, onSignOut }: Props) {
  const [method, setMethod] = useState('hospital_assisted');
  const [message, setMessage] = useState('');
  const [submitting, setSubmitting] = useState(false);

  async function requestReview() {
    setSubmitting(true); setMessage('');
    try {
      const result = await api<{ message?: string }>('/patient-portal/identity-recovery', { method: 'POST', body: JSON.stringify({ method }) });
      setMessage(result.message ?? 'Your identity review request was submitted for authorized hospital review.');
    } catch (reason) {
      setMessage(reason instanceof ApiError ? reason.message : 'Unable to submit the identity recovery request.');
    } finally { setSubmitting(false); }
  }

  const unlinked = status === 'unlinked';
  return <main className="portal-state identity-recovery-state"><section className="identity-recovery-card"><p className="eyebrow">PATIENT IDENTITY RECOVERY</p><h1>{unlinked ? 'Hospital linking is required' : 'Identity verification is incomplete'}</h1><p>{unlinked ? 'Your sign-in is valid, but this account is not linked to a canonical patient identity. A hospital staff member must verify and link the record before private healthcare data can be shown.' : 'Your account is not currently authorized for a verified patient context. Choose a review method and contact the hospital if you need help.'}</p><div className="identity-recovery-notice"><strong>No automatic verification was performed.</strong><span>Real patient records remain protected and no dashboard data is displayed until the server confirms the relationship.</span></div>{!unlinked ? <><label className="field"><span>Verification method</span><select value={method} onChange={event => setMethod(event.target.value)}><option value="hospital_assisted">Hospital-assisted review</option><option value="document_review">Document review</option><option value="contact_plus_evidence">Contact plus evidence</option></select></label><button className="primary-button" type="button" disabled={submitting} onClick={() => void requestReview()}>{submitting ? 'Submitting…' : 'Request authorized review'}</button></> : <p className="identity-recovery-help">Ask your hospital administrator to link this account to your patient record. This development screen cannot create or approve a medical identity by itself.</p>}{message ? <p className="settings-error" role="status">{message}</p> : null}<button className="secondary-button" type="button" onClick={onSignOut}>Sign out</button></section></main>;
}
