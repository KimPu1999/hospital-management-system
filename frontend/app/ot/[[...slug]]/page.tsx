import PerioperativeWorkspace from '../../../components/PerioperativeWorkspace';
export default async function OtPage({params}:{params:Promise<{slug?:string[]}>}){return <PerioperativeWorkspace kind="ot" slug={(await params).slug}/>}
