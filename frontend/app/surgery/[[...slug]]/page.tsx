import PerioperativeWorkspace from '../../../components/PerioperativeWorkspace';
export default async function SurgeryPage({params}:{params:Promise<{slug?:string[]}>}){return <PerioperativeWorkspace kind="surgery" slug={(await params).slug}/>}
