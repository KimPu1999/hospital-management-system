import InteroperabilityWorkspace from '../../../components/InteroperabilityWorkspace';
export default async function Page({params}:{params:Promise<{slug?:string[]}>}){return <InteroperabilityWorkspace slug={['compliance',...((await params).slug||[])]}/>}
