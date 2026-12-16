import CriticalCareWorkspace from '../../../components/CriticalCareWorkspace';
export default async function NicuPage({params}:{params:Promise<{slug?:string[]}>}){return <CriticalCareWorkspace kind="nicu" slug={(await params).slug}/>}
