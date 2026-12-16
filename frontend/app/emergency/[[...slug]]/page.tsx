import CriticalCareWorkspace from '../../../components/CriticalCareWorkspace';
export default async function EmergencyPage({params}:{params:Promise<{slug?:string[]}>}){return <CriticalCareWorkspace kind="emergency" slug={(await params).slug}/>}
