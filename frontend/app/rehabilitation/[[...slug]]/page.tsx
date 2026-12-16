import ConnectedCareWorkspace from '../../../components/ConnectedCareWorkspace';
export default async function RehabilitationPage({params}:{params:Promise<{slug?:string[]}>}){return <ConnectedCareWorkspace kind="rehabilitation" slug={(await params).slug}/>}
