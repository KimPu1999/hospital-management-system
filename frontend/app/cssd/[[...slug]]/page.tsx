import PerioperativeWorkspace from '../../../components/PerioperativeWorkspace';
export default async function CssdPage({params}:{params:Promise<{slug?:string[]}>}){return <PerioperativeWorkspace kind="cssd" slug={(await params).slug}/>}
