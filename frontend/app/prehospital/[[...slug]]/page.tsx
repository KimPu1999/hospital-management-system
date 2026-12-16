import ConnectedCareWorkspace from '../../../components/ConnectedCareWorkspace';
export default async function PrehospitalPage({params}:{params:Promise<{slug?:string[]}>}){return <ConnectedCareWorkspace kind="prehospital" slug={(await params).slug}/>}
