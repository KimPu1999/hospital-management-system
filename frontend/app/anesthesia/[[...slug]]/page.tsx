import PerioperativeWorkspace from '../../../components/PerioperativeWorkspace';
export default async function AnesthesiaPage({params}:{params:Promise<{slug?:string[]}>}){return <PerioperativeWorkspace kind="anesthesia" slug={(await params).slug}/>}
