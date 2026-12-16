import ConnectedCareWorkspace from '../../../components/ConnectedCareWorkspace';
export default async function TelemedicinePage({params}:{params:Promise<{slug?:string[]}>}){return <ConnectedCareWorkspace kind="telemedicine" slug={(await params).slug}/>}
