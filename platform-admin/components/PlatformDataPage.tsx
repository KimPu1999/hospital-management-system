'use client';
import {useEffect,useState} from 'react';
import {api,ApiError} from '../lib/api';

type Row=Record<string,unknown>;
export default function PlatformDataPage({resource,title,description}:{resource:string;title:string;description:string}){
  const [rows,setRows]=useState<Row[]>([]); const [loading,setLoading]=useState(true); const [error,setError]=useState(''); const [query,setQuery]=useState('');
  useEffect(()=>{let live=true; api<{data:Row[]}>(`/platform/${resource}?per_page=50`).then(result=>{if(live)setRows(result.data??[])}).catch(reason=>{if(live)setError(reason instanceof ApiError?reason.message:'Unable to load platform data.')}).finally(()=>{if(live)setLoading(false)}); return()=>{live=false}},[resource]);
  const filtered=rows.filter(row=>JSON.stringify(row).toLowerCase().includes(query.toLowerCase())); const columns=filtered.length?Object.keys(filtered[0]).filter(key=>!['password','remember_token'].includes(key)).slice(0,8):[];
  return <main className="admin-content"><div className="page-heading"><p className="admin-eyebrow">PLATFORM CONTROL PLANE</p><h1>{title}</h1><p className="muted">{description}</p></div><div className="admin-card" style={{marginTop:24}}><div className="admin-toolbar"><input aria-label={`Search ${title}`} placeholder={`Search ${title.toLowerCase()}…`} value={query} onChange={event=>setQuery(event.target.value)}/><span className="pill">{loading?'Loading…':error?'Unavailable':`${filtered.length} records`}</span></div>{error?<p className="error-text">{error}</p>:loading?<p className="muted">Loading authorized platform records…</p>:filtered.length?<div className="admin-table-wrap"><table><thead><tr>{columns.map(column=><th key={column}>{column.replaceAll('_',' ')}</th>)}</tr></thead><tbody>{filtered.map((row,index)=><tr key={String(row.id??index)}>{columns.map(column=><td key={column}>{String(row[column]??'—')}</td>)}</tr>)}</tbody></table></div>:<p className="muted">No records are available in the authorized platform scope.</p>}</div></main>;
}
