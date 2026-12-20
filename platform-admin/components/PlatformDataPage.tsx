'use client';

import {FormEvent, useEffect, useMemo, useState} from 'react';
import {api, ApiError} from '../lib/api';

type Row = Record<string, unknown>;
type Field = {name: string; label: string; required?: boolean; type?: string};

const fields: Record<string, Field[]> = {
  tenants: [{name: 'name', label: 'Tenant name', required: true}, {name: 'slug', label: 'Slug', required: true}, {name: 'status', label: 'Status'}],
  organizations: [{name: 'tenant_id', label: 'Tenant ID', required: true}, {name: 'name', label: 'Organization name', required: true}],
  hospitals: [{name: 'tenant_id', label: 'Tenant ID', required: true}, {name: 'organization_id', label: 'Organization ID'}, {name: 'name', label: 'Hospital name', required: true}, {name: 'code', label: 'Hospital code', required: true}],
};

export default function PlatformDataPage({resource, title, description}:{resource:string;title:string;description:string}) {
  const [rows, setRows] = useState<Row[]>([]); const [loading, setLoading] = useState(true); const [error, setError] = useState(''); const [query, setQuery] = useState('');
  const [form, setForm] = useState<Record<string, string>>({}); const [editing, setEditing] = useState<Row | null>(null); const [saving, setSaving] = useState(false); const [notice, setNotice] = useState('');
  const editableFields = fields[resource] ?? [];

  async function load() { setLoading(true); setError(''); try { const result = await api<{data:Row[]}>(`/platform/${resource}?per_page=50${query ? `&q=${encodeURIComponent(query)}` : ''}`); setRows(result.data ?? []); } catch (reason) { setError(reason instanceof ApiError ? reason.message : 'Unable to load platform data.'); } finally { setLoading(false); } }
  useEffect(() => { void load(); }, [resource]);
  const filtered = useMemo(() => query ? rows.filter(row => JSON.stringify(row).toLowerCase().includes(query.toLowerCase())) : rows, [rows, query]);
  const columns = filtered.length ? Object.keys(filtered[0]).filter(key => !['password', 'remember_token'].includes(key)).slice(0, 8) : [];
  function startEdit(row: Row) { setEditing(row); setNotice(''); setForm({name: String(row.name ?? ''), slug: String(row.slug ?? ''), status: String(row.status ?? ''), code: String(row.code ?? ''), organization_id: String(row.organization_id ?? ''), hospital_id: String(row.hospital_id ?? '')}); }
  async function submit(event: FormEvent<HTMLFormElement>) { event.preventDefault(); if (saving) return; setSaving(true); setError(''); setNotice(''); try { const payload = Object.fromEntries(Object.entries(form).filter(([, value]) => value.trim() !== '')); if (editing) await api(`/platform/${resource}/${String(editing.id)}`, {method: 'PATCH', body: JSON.stringify(payload)}); else await api(`/platform/${resource}`, {method: 'POST', body: JSON.stringify(payload)}); setForm({}); setEditing(null); setNotice(editing ? 'Record updated.' : 'Record created.'); await load(); } catch (reason) { setError(reason instanceof ApiError ? reason.message : 'Unable to save the platform record.'); } finally { setSaving(false); } }
  return <main className="admin-content"><div className="page-heading"><p className="admin-eyebrow">PLATFORM CONTROL PLANE</p><h1>{title}</h1><p className="muted">{description}</p></div>{editableFields.length > 0 && <section className="admin-card admin-form-card" aria-label={`${editing ? 'Edit' : 'Create'} ${title}`}><div className="admin-toolbar"><strong>{editing ? `Edit ${title}` : `Create ${title}`}</strong>{editing && <button className="admin-secondary-button" type="button" onClick={() => {setEditing(null);setForm({});}}>Cancel edit</button>}</div><form className="admin-form" onSubmit={submit}>{editableFields.map(field => <label key={field.name}>{field.label}<input type={field.type ?? 'text'} value={form[field.name] ?? ''} required={field.required && !editing} onChange={event => setForm({...form, [field.name]: event.target.value})} /></label>)}<button className="admin-login-button" disabled={saving}>{saving ? 'Saving…' : editing ? 'Update record' : 'Create record'}</button></form></section>}<section className="admin-card" style={{marginTop:24}}><div className="admin-toolbar"><input aria-label={`Search ${title}`} placeholder={`Search ${title.toLowerCase()}…`} value={query} onChange={event=>setQuery(event.target.value)} onKeyDown={event => {if (event.key === 'Enter') void load();}}/><span className="pill">{loading?'Loading…':error?'Unavailable':`${filtered.length} records`}</span><button className="admin-secondary-button" type="button" onClick={() => void load()}>Refresh</button></div>{notice && <p className="success-text">{notice}</p>}{error?<p className="error-text">{error}</p>:loading?<p className="muted">Loading authorized platform records…</p>:filtered.length?<div className="admin-table-wrap"><table><thead><tr>{columns.map(column=><th key={column}>{column.replaceAll('_',' ')}</th>)}{editableFields.length > 0 && <th>Actions</th>}</tr></thead><tbody>{filtered.map((row,index)=><tr key={String(row.id??index)}>{columns.map(column=><td key={column}>{String(row[column]??'—')}</td>)}{editableFields.length > 0 && <td><button className="admin-table-action" type="button" onClick={() => startEdit(row)}>Edit</button></td>}</tr>)}</tbody></table></div>:<p className="muted">No records are available in the authorized platform scope.</p>}</section></main>;
}
