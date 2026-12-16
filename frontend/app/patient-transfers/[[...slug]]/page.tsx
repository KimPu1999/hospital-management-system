import ConnectedCareWorkspace from '../../../components/ConnectedCareWorkspace';
export default async function PatientTransfersPage({params}:{params:Promise<{slug?:string[]}>}){return <ConnectedCareWorkspace kind="patient-transfers" slug={(await params).slug}/>}
