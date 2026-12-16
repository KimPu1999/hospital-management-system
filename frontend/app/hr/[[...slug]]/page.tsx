import HrWorkspace from '../../../components/HrWorkspace';
export default async function HrPage({params}:{params:Promise<{slug?:string[]}>}){return <HrWorkspace slug={(await params).slug}/>}
