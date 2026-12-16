import ReliabilityWorkspace from '../../../components/ReliabilityWorkspace';
export default async function Page({params}:{params:Promise<{slug?:string[]}>}){return <ReliabilityWorkspace slug={(await params).slug}/>}
