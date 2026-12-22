'use client';

import Link from 'next/link';
import {useEffect, useMemo, useState} from 'react';
import Shell from './Shell';
import {api} from '../lib/api';
import {Badge, Button, Card, EmptyState, Skeleton} from './ui';

type RecordValue = Record<string, unknown>;
type Props = {kind:'workspace'|'patients'|'appointments'|'opd'|'notifications'|'analytics';};

const config:Record<Props['kind'],{title:string;eyebrow:string;description:string;endpoint:string;actionLabel:string;actionHref?:string}> = {
  workspace:{title:'My Workspace', eyebrow:'PERSONAL WORKSPACE', description:'Your authorized work context, assigned work and system activity.', endpoint:'/staff/context', actionLabel:'Open staff context'},
  patients:{title:'Patients', eyebrow:'PATIENT DIRECTORY', description:'Search and review tenant-scoped patient records without exposing unauthorized identifiers.', endpoint:'/patients', actionLabel:'Register patient', actionHref:'/patients/register'},
  appointments:{title:'Appointments', eyebrow:'SCHEDULING', description:'Review authorized appointments and scheduling work with server-side conflict validation.', endpoint:'/appointments', actionLabel:'Create appointment', actionHref:'/appointments/create'},
  opd:{title:'OPD', eyebrow:'OUTPATIENT OPERATIONS', description:'Queue and encounter operations with identity verification and clinical safety boundaries.', endpoint:'/encounters', actionLabel:'Open OPD registration', actionHref:'/opd/register'},
  notifications:{title:'Notifications', eyebrow:'NOTIFICATION CENTER', description:'Review notifications delivered to this authenticated workplace, with minimum-necessary content.', endpoint:'/notifications', actionLabel:'Notification preferences', actionHref:'/settings/preferences'},
  analytics:{title:'Hospital Analytics', eyebrow:'GOVERNED ANALYTICS', description:'Review authorized, derived operational metrics with explicit freshness and data-quality state.', endpoint:'/analytics/overview', actionLabel:'Analytics settings', actionHref:'/settings/preferences'},
} as const;

function rowsFrom(payload:unknown):RecordValue[]{
  if(Array.isArray(payload)) return payload.filter((row):row is RecordValue=>!!row&&typeof row==='object');
  if(payload&&typeof payload==='object'){
    const value=payload as RecordValue;
    for(const key of ['data','items','records','results']) if(Array.isArray(value[key])) return rowsFrom(value[key]);
  }
  return [];
}

function label(row:RecordValue, keys:string[]){for(const key of keys){const value=row[key];if(typeof value==='string'&&value.trim())return value;}return 'Record available';}

export default function LiveWorkspace({kind}:Props){
  const area=config[kind];
  const [rows,setRows]=useState<RecordValue[]>([]);
  const [query,setQuery]=useState('');
  const [status,setStatus]=useState<'loading'|'ready'|'unavailable'>('loading');
  const [message,setMessage]=useState('');
  const [refreshToken,setRefreshToken]=useState(0);
  useEffect(()=>{let active=true;setStatus('loading');setMessage('');api<unknown>(`${area.endpoint}?per_page=25`).then(value=>{if(!active)return;setRows(rowsFrom(value));setStatus('ready')}).catch(error=>{if(!active)return;setMessage(error instanceof Error?error.message:'The service could not be reached.');setStatus('unavailable')});return()=>{active=false}},[area.endpoint,refreshToken]);
  const filtered=useMemo(()=>rows.filter(row=>JSON.stringify(row).toLowerCase().includes(query.toLowerCase())),[rows,query]);
  return <Shell title={area.title}>
    <div className="page-heading"><div><p className="eyebrow">{area.eyebrow}</p><h1>{area.title}</h1><p>{area.description}</p></div><div className="heading-actions">{area.actionHref&&<Link className="btn btn-primary" href={area.actionHref}>{area.actionLabel} →</Link>}<Badge tone={status==='ready'?'success':'warning'}>{status==='loading'?'Loading':status==='ready'?'Connected':'Unavailable'}</Badge></div></div>
    {kind==='opd'&&<div className="clinical-banner"><div><strong>Clinical safety boundary</strong><span>Patient identity, encounter ownership, consent and clinical privilege must be verified by the backend before any record is displayed or changed.</span></div><Badge tone="warning">Verify identity</Badge></div>}
    {kind==='notifications'&&<div className="notice"><strong>Privacy protected.</strong> Notification content is shown only after authenticated tenant and workplace authorization.</div>}
    <div className="metric-grid"><Card><span className="metric-label">Live records</span><strong className="metric-value">{status==='ready'?rows.length:'—'}</strong><span className="metric-note">{status==='ready'?'Current API response':'Not verified'}</span></Card><Card><span className="metric-label">Scope</span><strong className="metric-value">Authorized</strong><span className="metric-note">Server-side policy required</span></Card><Card><span className="metric-label">Data state</span><strong className="metric-value">{status==='ready'?'Current':'Unavailable'}</strong><span className="metric-note">No fabricated values</span></Card></div>
    <Card><div className="table-toolbar"><input value={query} onChange={event=>setQuery(event.target.value)} placeholder={`Search ${area.title.toLowerCase()}…`} aria-label={`Search ${area.title}`}/><select aria-label="Status filter"><option>All statuses</option><option>Active</option><option>Pending</option><option>Completed</option></select>{kind==='notifications'&&<select aria-label="Notification filter"><option>All notifications</option><option>Unread</option><option>Operational</option><option>Clinical</option></select>}<Button variant="secondary" onClick={()=>setRefreshToken(token=>token+1)}>Refresh</Button></div>
      {status==='loading'&&<><Skeleton className="skeleton-row"/><Skeleton className="skeleton-row"/></>}
      {status==='unavailable'&&<EmptyState title="Live service unavailable" description={`${message||'The authenticated API did not return a usable response.'} No records are shown until the service and authorization context are available.`} action={<Badge tone="warning">Nothing was invented</Badge>}/>} 
      {status==='ready'&&!filtered.length&&<EmptyState title={`No ${area.title.toLowerCase()} records`} description="The API returned no records for the current authorized scope and filters." action={<Badge>No live records</Badge>}/>} 
      {status==='ready'&&filtered.length>0&&<div className="resource-list">{filtered.map((row,index)=><div className="resource-row" key={String(row.id??row.uuid??index)}><div><strong>{label(row,kind==='patients'?['name','full_name','display_name']:kind==='notifications'?['title','subject','message']:['reference','name','status'])}</strong><small>{label(row,['status','type','department','created_at'])}</small></div><Badge>{String(row.status??'Authorized')}</Badge></div>)}</div>}
    </Card>
  </Shell>;
}
