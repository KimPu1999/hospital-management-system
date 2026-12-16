import PerioperativeWorkspace from '../../../components/PerioperativeWorkspace';
export default async function PacuPage({params}:{params:Promise<{slug?:string[]}>}){return <PerioperativeWorkspace kind="pacu" slug={(await params).slug}/>}
