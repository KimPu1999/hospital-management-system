import Shell from './Shell';
import {Badge,Button,Card,EmptyState} from './ui';

const screens: Record<string,{title:string;description:string;resource:string;action?:string}>={
  '':{title:'Laboratory',description:'Laboratory administration, orders, specimens, results, quality, and reporting.',resource:'laboratory dashboard'},
  dashboard:{title:'Laboratory Dashboard',description:'Metrics will appear only from connected, scoped laboratory services.',resource:'dashboard'},
  departments:{title:'Laboratories',description:'Tenant-scoped laboratory departments and operating status.',resource:'laboratories',action:'Create laboratory'},
  sections:{title:'Laboratory Sections',description:'Configurable sections and approved service scope.',resource:'laboratory sections',action:'Create section'},
  workstations:{title:'Workstations',description:'Authorized workstations, instruments, capacity, and QC status.',resource:'workstations'},
  tests:{title:'Laboratory Test Catalog',description:'Versioned tests, components, specimen requirements, and terminology mappings.',resource:'laboratory tests',action:'Create test'},
  panels:{title:'Test Panels',description:'Versioned panel composition with preserved historical definitions.',resource:'test panels',action:'Create panel'},
  orders:{title:'Laboratory Orders',description:'Signed order lifecycle with patient, encounter, accession, and provenance boundaries.',resource:'laboratory orders',action:'Create order'},
  accessions:{title:'Accessions',description:'Immutable accession identifiers and specimen relationships.',resource:'accessions'},
  specimens:{title:'Specimens',description:'Collection, receiving, acceptance, rejection, transport, storage, and custody.',resource:'specimens'},
  'collection-queue':{title:'Collection Queue',description:'Privacy-preserving collection workflow with independent identity verification.',resource:'collection queue'},
  receiving:{title:'Specimen Receiving',description:'Barcode recognition is not acceptance; authorized review is required.',resource:'receiving queue'},
  worklists:{title:'Laboratory Worklists',description:'Section, workstation, priority, QC, and assignment-aware testing worklists.',resource:'worklists'},
  results:{title:'Laboratory Results',description:'Original observations, versions, technical verification, approval, and release.',resource:'results'},
  verification:{title:'Technical Verification',description:'Result verification requires patient/specimen, method, QC, calibration, and rule context.',resource:'verification queue'},
  'critical-results':{title:'Critical Results',description:'Critical policies and notifications require approved laboratory governance.',resource:'critical events'},
  'quality-control':{title:'Quality Control',description:'QC runs, holds, calibration, nonconformities, and corrective action boundaries.',resource:'quality control'},
  reagents:{title:'Reagent Inventory',description:'Lot-aware reagent stock reuses the enterprise inventory boundary.',resource:'reagent products',action:'Create reagent'},
  equipment:{title:'Laboratory Equipment',description:'Instrument identity, maintenance, calibration, and downtime references.',resource:'equipment'},
  'diagnostic-reports':{title:'Diagnostic Reports',description:'Preliminary, final, corrected, signed, and released report versions.',resource:'diagnostic reports'},
  'pending-results':{title:'Pending Results',description:'Outstanding collection, testing, verification, approval, release, and acknowledgment tasks.',resource:'pending result tasks'},
  'turnaround-time':{title:'Turnaround Time',description:'Operational intervals require actual timestamps and documented denominators.',resource:'turnaround metrics'},
  reports:{title:'Laboratory Reports',description:'Authorized reports are generated from actual laboratory records only.',resource:'reports'},
};

function normalize(slug?:string[]){
  if(!slug?.length)return '';
  const first=slug[0];
  if(first==='tests'||first==='test-categories'||first==='terminology'||first==='catalog-imports'||first==='pricing')return 'tests';
  if(first==='orders')return 'orders';
  if(first==='specimens'||first==='specimen-types'||first==='containers'||first==='rejections'||first==='recollections'||first==='transports'||first==='specimen-storage')return 'specimens';
  if(first==='receiving')return 'receiving';
  if(first==='worklists'||first==='hematology'||first==='clinical-chemistry'||first==='microbiology'||first==='immunology'||first==='serology'||first==='urinalysis'||first==='histopathology'||first==='external-referrals')return 'worklists';
  if(first==='results'||first==='result-entry'||first==='clinical-approval'||first==='reference-intervals'||first==='delta-checks'||first==='repeat-testing')return first==='results'?'results':'verification';
  if(first==='critical-policies'||first==='critical-results')return 'critical-results';
  if(first==='quality-control'||first==='qc-runs'||first==='qc-charts'||first==='quality-holds'||first==='calibrations'||first==='nonconformities'||first==='corrective-actions')return 'quality-control';
  if(first==='reagents'||first==='reagent-lots'||first==='inventory'||first==='stock-ledger')return 'reagents';
  if(first==='equipment'||first==='equipment-maintenance'||first==='equipment-downtime')return 'equipment';
  if(first==='diagnostic-reports'||first==='report-release'||first==='result-corrections')return 'diagnostic-reports';
  return screens[first]?first:'';
}

export default function LaboratoryWorkspace({slug}:{slug?:string[]}){const screen=screens[normalize(slug)];return <Shell title={screen.title}><div className="page-heading"><div><p className="eyebrow">LABORATORY OPERATIONS</p><h1>{screen.title}</h1><p>{screen.description}</p></div><div className="heading-actions"><Button variant="secondary">Export</Button>{screen.action&&<Button>{screen.action} →</Button>}</div></div><div className="clinical-banner"><div><strong>Laboratory safety boundary</strong><span>Results, reference intervals, critical policies, and release status require validated laboratory services and authorized review.</span></div><Badge tone="warning">Clinical rules unavailable</Badge></div><div className="metric-grid"><Card><span className="metric-label">Live records</span><strong className="metric-value">—</strong><span className="metric-note">Not connected</span></Card><Card><span className="metric-label">Result status</span><strong className="metric-value">Unavailable</strong><span className="metric-note">No result presented</span></Card><Card><span className="metric-label">Integration</span><strong className="metric-value">Unverified</strong><span className="metric-note">Analyzer hardware not connected</span></Card></div><Card><div className="table-toolbar"><input placeholder={`Search ${screen.resource}…`} aria-label={`Search ${screen.resource}`}/><select aria-label="Status filter"><option>All statuses</option><option>Pending review</option><option>Active</option><option>Rejected</option><option>On hold</option></select><select aria-label="Page size"><option>25 per page</option><option>50 per page</option><option>100 per page</option></select></div><EmptyState title={`No ${screen.resource} records available`} description="The Phase 10 API boundary is defined, but no live laboratory, specimen, result, quality, equipment, reagent, or billing records are connected in this environment." action={<Badge>Tenant-scoped API required</Badge>}/></Card></Shell>}
