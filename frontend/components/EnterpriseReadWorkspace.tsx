'use client';

import {useEffect,useMemo,useState} from 'react';
import Shell from './Shell';
import {api,ApiError} from '../lib/api';
import {Badge,Card,EmptyState} from './ui';

type Domain='revenue'|'finance'|'hr'|'assets';
type ApiPayload={data:Record<string,unknown>[];meta?:{pagination?:{total?:number}}};
type Screen={title:string;eyebrow:string;description:string;resource:string;endpoint:string|null};

const screens:Record<Domain,Record<string,Screen>>={
  revenue:{
    billing:{title:'Hospital Billing',eyebrow:'REVENUE CYCLE',description:'Service pricing, charge capture, billing accounts, estimates, packages, invoices and financial assistance.',resource:'billing records',endpoint:null},
    services:{title:'Service Catalog',eyebrow:'REVENUE CYCLE',description:'Tenant-scoped billing services and governed service identity.',resource:'billing services',endpoint:'/billing/services'},
    'price-lists':{title:'Price Lists',eyebrow:'REVENUE CYCLE',description:'Approved price-list records and effective-date boundaries.',resource:'price lists',endpoint:'/billing/price-lists'},
    accounts:{title:'Billing Accounts',eyebrow:'REVENUE CYCLE',description:'Tenant-scoped patient billing account records.',resource:'billing accounts',endpoint:'/billing/accounts'},
    invoices:{title:'Invoices',eyebrow:'REVENUE CYCLE',description:'Invoice records are read-only until financial approval and posting services are configured.',resource:'invoices',endpoint:'/billing/invoices'},
    payments:{title:'Payments',eyebrow:'CASHIER OPERATIONS',description:'Payment transaction records without initiating or executing a payment.',resource:'payments',endpoint:'/payments'},
    providers:{title:'Insurance Providers',eyebrow:'INSURANCE SERVICES',description:'Tenant-scoped insurance provider records.',resource:'insurance providers',endpoint:'/insurance/providers'},
    claims:{title:'Insurance Claims',eyebrow:'INSURANCE SERVICES',description:'Claim records without adjudication or settlement decisions.',resource:'insurance claims',endpoint:'/insurance/claims'},
  },
  finance:{
    finance:{title:'Enterprise Finance',eyebrow:'FINANCE CONTROL',description:'Multi-entity accounting, books, journals, ledger and reconciliation boundaries.',resource:'finance records',endpoint:null},
    entities:{title:'Accounting Entities',eyebrow:'FINANCE CONTROL',description:'Tenant-scoped legal accounting entities.',resource:'accounting entities',endpoint:'/finance/entities'},
    books:{title:'Accounting Books',eyebrow:'GENERAL ACCOUNTING',description:'Accounting books attached to authorized entities.',resource:'accounting books',endpoint:'/finance/books'},
    accounts:{title:'Chart of Accounts',eyebrow:'GENERAL ACCOUNTING',description:'Account master records without posting or balance changes.',resource:'accounts',endpoint:'/finance/accounts'},
    periods:{title:'Accounting Periods',eyebrow:'FINANCIAL GOVERNANCE',description:'Period records without open/close actions.',resource:'accounting periods',endpoint:'/finance/periods'},
    journals:{title:'Journal Entries',eyebrow:'GENERAL ACCOUNTING',description:'Journal records without posting, reversal or adjustment.',resource:'journal entries',endpoint:'/finance/journals'},
    'general-ledger':{title:'General Ledger',eyebrow:'GENERAL ACCOUNTING',description:'Ledger rows are shown only from tenant-scoped PostgreSQL records.',resource:'ledger entries',endpoint:'/finance/general-ledger'},
  },
  hr:{
    hr:{title:'Human Resources',eyebrow:'WORKFORCE MANAGEMENT',description:'Employee, attendance, roster, leave and payroll boundaries.',resource:'HR records',endpoint:null},
    employees:{title:'Employee Master',eyebrow:'EMPLOYEE MANAGEMENT',description:'Tenant-scoped employee identity and employment status without salary or banking data.',resource:'employee records',endpoint:'/hr/employees'},
    attendance:{title:'Attendance',eyebrow:'ATTENDANCE',description:'Attendance daily records without device ingestion or correction actions.',resource:'attendance records',endpoint:'/hr/attendance'},
    shifts:{title:'Shift Templates',eyebrow:'WORKFORCE SCHEDULING',description:'Configured shift templates without roster publication.',resource:'shift templates',endpoint:'/hr/shifts'},
    rosters:{title:'Duty Rosters',eyebrow:'WORKFORCE SCHEDULING',description:'Authorized roster records without assignment or publication actions.',resource:'duty rosters',endpoint:'/hr/rosters'},
    'leave/requests':{title:'Leave Requests',eyebrow:'LEAVE MANAGEMENT',description:'Leave request records without approval or balance mutation.',resource:'leave requests',endpoint:'/hr/leave/requests'},
    'payroll/periods':{title:'Payroll Periods',eyebrow:'PAYROLL',description:'Payroll period records without calculation or payment.',resource:'payroll periods',endpoint:'/hr/payroll/periods'},
    'payroll/runs':{title:'Payroll Runs',eyebrow:'PAYROLL',description:'Payroll run records without calculation, approval or posting.',resource:'payroll runs',endpoint:'/hr/payroll/runs'},
    'payroll/payslips':{title:'Payslips',eyebrow:'EMPLOYEE PRIVACY',description:'Payslip records remain protected and are not exposed without authorized employee context.',resource:'payslips',endpoint:'/hr/payroll/payslips'},
  },
  assets:{
    assets:{title:'Asset Management',eyebrow:'ASSET LIFECYCLE',description:'Asset register and lifecycle boundaries without physical or financial mutation.',resource:'asset records',endpoint:'/assets'},
    equipment:{title:'Medical Equipment',eyebrow:'EQUIPMENT SAFETY',description:'Equipment identity without safety clearance or device telemetry decisions.',resource:'medical equipment',endpoint:'/biomedical/equipment'},
    'work-orders':{title:'Maintenance Work Orders',eyebrow:'MAINTENANCE OPERATIONS',description:'Work-order records without completion or physical maintenance evidence.',resource:'work orders',endpoint:'/maintenance/work-orders'},
    buildings:{title:'Facility Buildings',eyebrow:'FACILITIES',description:'Facility building records without inspection or utility decisions.',resource:'facility buildings',endpoint:'/facilities/buildings'},
    fixedAssets:{title:'Fixed Assets',eyebrow:'ASSET FINANCE',description:'Fixed-asset records without capitalization, depreciation or disposal posting.',resource:'fixed assets',endpoint:'/fixed-assets'},
  },
};

function keyFor(domain:Domain,slug?:string[]):string{const raw=slug?.join('/')||'';if(domain==='revenue'){if(raw==='billing')return 'billing';if(raw==='billing/services'||raw==='services')return 'services';if(raw==='billing/price-lists'||raw==='price-lists')return 'price-lists';if(raw.includes('accounts'))return 'accounts';if(raw.includes('invoices'))return 'invoices';if(raw.includes('payments'))return 'payments';if(raw.includes('providers'))return 'providers';if(raw.includes('claims'))return 'claims';return 'billing';}if(domain==='finance'){if(!raw)return 'finance';if(raw.includes('general-ledger'))return 'general-ledger';return raw.split('/').slice(-1)[0] in screens.finance?raw.split('/').slice(-1)[0]:'finance';}if(domain==='hr'){if(!raw)return 'hr';if(raw==='payroll/periods'||raw==='payroll/runs'||raw==='payroll/payslips'||raw==='leave/requests')return raw;if(raw.startsWith('payroll/'))return 'payroll/runs';return raw.split('/')[0] in screens.hr?raw.split('/')[0]:'hr';}if(domain==='assets'){if(!slug?.length)return 'assets';if(raw.includes('equipment'))return 'equipment';if(raw.includes('work-orders'))return 'work-orders';if(raw.includes('buildings'))return 'buildings';if(domain==='assets'&&raw.includes('fixed'))return 'fixedAssets';return 'assets';}return domain;}

export default function EnterpriseReadWorkspace({domain,slug}:{domain:Domain;slug?:string[]}){
  const screen=screens[domain][keyFor(domain,slug)]??screens[domain][domain];
  const [payload,setPayload]=useState<ApiPayload|null>(null); const [error,setError]=useState<string|null>(null); const [loading,setLoading]=useState(Boolean(screen.endpoint));
  const endpoint=useMemo(()=>screen.endpoint,[screen.endpoint]);
  useEffect(()=>{let active=true;if(!endpoint){setLoading(false);return;}setLoading(true);setError(null);api<ApiPayload>(endpoint).then(value=>{if(active)setPayload(value)}).catch(reason=>{if(active)setError(reason instanceof ApiError?`${reason.message}${reason.code?` (${reason.code})`:''}`:'Unable to load enterprise records.')}).finally(()=>{if(active)setLoading(false)});return()=>{active=false}},[endpoint]);
  const rows=payload?.data??[]; const columns=rows.length?Object.keys(rows[0]).slice(0,8):[];
  return <Shell title={screen.title}><div className="page-heading"><div><p className="eyebrow">{screen.eyebrow}</p><h1>{screen.title}</h1><p>{screen.description}</p></div></div><div className="clinical-banner"><div><strong>Enterprise integrity boundary</strong><span>Tenant scope, authorization, approval segregation, immutable financial history and source evidence are required before any enterprise write or decision.</span></div><Badge tone={error?'danger':endpoint?'info':'warning'}>{error?'API unavailable':endpoint?'Connected read API':'Workflow unavailable'}</Badge></div><div className="metric-grid"><Card><span className="metric-label">Records</span><strong className="metric-value">{loading?'Loading…':error?'Unavailable':payload?.meta?.pagination?.total??rows.length}</strong><span className="metric-note">Tenant-scoped PostgreSQL read</span></Card><Card><span className="metric-label">Write status</span><strong className="metric-value">Protected</strong><span className="metric-note">No mutation enabled</span></Card><Card><span className="metric-label">Reconciliation</span><strong className="metric-value">Unverified</strong><span className="metric-note">No financial result inferred</span></Card></div><Card>{loading?<EmptyState title="Loading authorized records…" description="Reading the tenant-scoped Laravel endpoint."/>:error?<EmptyState title="Unable to load enterprise records" description={error}/>:rows.length?<div className="table-wrap"><table><thead><tr>{columns.map(column=><th key={column}>{column.replaceAll('_',' ')}</th>)}</tr></thead><tbody>{rows.map((row,index)=><tr key={String(row.id??index)}>{columns.map(column=><td key={column}>{String(row[column]??'—')}</td>)}</tr>)}</tbody></table></div>:<EmptyState title={`No ${screen.resource} available`} description={endpoint?'The API is connected but returned no records for the authorized tenant.':'This workflow requires the configured enterprise service; no empty dataset is inferred.'} action={<Badge>{endpoint?'Authorized empty state':'Service not configured'}</Badge>}/>}</Card></Shell>;
}
