import CriticalCareWorkspace from '../../../components/CriticalCareWorkspace';
export default async function IcuPage({params}:{params:Promise<{slug?:string[]}>}){return <CriticalCareWorkspace kind="icu" slug={(await params).slug}/>}
