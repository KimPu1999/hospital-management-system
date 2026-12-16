import Shell from './Shell';
import {Badge,Button,Card,EmptyState} from './ui';

const screens: Record<string,{title:string;description:string;resource:string;action?:string}> = {
  '': {title:'Pharmacy',description:'Medication, prescription, dispensing, and inventory operations.',resource:'pharmacy dashboard'},
  dashboard:{title:'Pharmacy Dashboard',description:'API-backed operational metrics will appear when the pharmacy service is connected.',resource:'dashboard'},
  medications:{title:'Medication Catalog',description:'Governed medication products and terminology references.',resource:'medication products',action:'Create medication'},
  formularies:{title:'Hospital Formularies',description:'Hospital-specific formulary versions, restrictions, and review status.',resource:'formularies',action:'Create formulary'},
  prescriptions:{title:'Prescriptions',description:'Signed prescription lifecycle and medication history references.',resource:'prescriptions',action:'Create prescription'},
  'review-queue':{title:'Pharmacist Review Queue',description:'Prescriptions awaiting qualified pharmacist review or clarification.',resource:'review queue'},
  'dispensing-queue':{title:'Dispensing Queue',description:'Authorized prescriptions awaiting preparation, verification, or handover.',resource:'dispensing queue'},
  inventory:{title:'Pharmacy Inventory',description:'Batch-aware stock balances, reservations, and ledger references.',resource:'inventory'},
  batches:{title:'Medication Batches',description:'Manufacturer batch identity, expiry, quality, recall, and provenance.',resource:'batches'},
  recalls:{title:'Medication Recalls',description:'Verified recall notices and internal quality holds.',resource:'recalls',action:'Create recall'},
  quarantine:{title:'Medication Quarantine',description:'Held stock requires authorized quality review before any release decision.',resource:'quarantines'},
  'stock-ledger':{title:'Stock Ledger',description:'Append-oriented physical movement and availability-state references.',resource:'stock ledger'},
  reports:{title:'Pharmacy Reports',description:'Authorized reports are generated from actual prescription, dispensing, stock, and billing data.',resource:'reports'},
  'medication-safety':{title:'Medication Safety',description:'Safety assessment status, alerts, and knowledge-source provenance.',resource:'safety assessments'},
  'knowledge-sources':{title:'Medication Knowledge Sources',description:'Approved and versioned sources required for safe assessment.',resource:'knowledge sources'},
};

function normalize(slug?:string[]){
  if(!slug?.length)return '';
  if(slug[0]==='medications')return 'medications';
  if(slug[0]==='formularies')return 'formularies';
  if(slug[0]==='prescriptions')return 'prescriptions';
  if(slug[0]==='dispensing-queue')return 'dispensing-queue';
  if(slug[0]==='inventory'||slug[0]==='stock-receipts'||slug[0]==='stock-transfers'||slug[0]==='stock-adjustments')return 'inventory';
  if(slug[0]==='batches')return 'batches';
  if(slug[0]==='recalls')return 'recalls';
  if(slug[0]==='quarantine')return 'quarantine';
  if(slug[0]==='stock-ledger')return 'stock-ledger';
  if(slug[0]==='reports')return 'reports';
  if(slug[0]==='safety-rules'||slug[0]==='medication-safety')return 'medication-safety';
  if(slug[0]==='knowledge-sources')return 'knowledge-sources';
  return screens[slug[0]] ? slug[0] : '';
}

export default function PharmacyWorkspace({slug}:{slug?:string[]}){
  const screen=screens[normalize(slug)];
  return <Shell title={screen.title}><div className="page-heading"><div><p className="eyebrow">PHARMACY OPERATIONS</p><h1>{screen.title}</h1><p>{screen.description}</p></div><div className="heading-actions"><Button variant="secondary">Export</Button>{screen.action&&<Button>{screen.action} →</Button>}</div></div><div className="clinical-banner"><div><strong>Medication safety boundary</strong><span>Knowledge sources and live clinical authorization are required for any safety decision.</span></div><Badge tone="warning">Assessment unavailable</Badge></div><div className="metric-grid"><Card><span className="metric-label">Live records</span><strong className="metric-value">—</strong><span className="metric-note">Not connected</span></Card><Card><span className="metric-label">Safety status</span><strong className="metric-value">Unavailable</strong><span className="metric-note">No all-clear shown</span></Card><Card><span className="metric-label">Stock source</span><strong className="metric-value">PostgreSQL</strong><span className="metric-note">Authoritative ledger required</span></Card></div><Card><div className="table-toolbar"><input placeholder={`Search ${screen.resource}…`} aria-label={`Search ${screen.resource}`}/><select aria-label="Status filter"><option>All statuses</option><option>Pending review</option><option>Active</option><option>Quarantined</option></select><select aria-label="Page size"><option>25 per page</option><option>50 per page</option><option>100 per page</option></select></div><EmptyState title={`No ${screen.resource} records available`} description="The Phase 09 API boundary is defined, but no live medication, safety, dispensing, inventory, or billing records are connected in this environment." action={<Badge>Tenant-scoped API required</Badge>}/></Card></Shell>;
}
