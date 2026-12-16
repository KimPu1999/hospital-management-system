import ConnectedCareWorkspace from '../../../components/ConnectedCareWorkspace';
export default async function AmbulancePage({params}:{params:Promise<{slug?:string[]}>}){return <ConnectedCareWorkspace kind="ambulance" slug={(await params).slug}/>}
