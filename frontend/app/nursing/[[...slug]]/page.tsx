import NursingWorkspace from '../../../components/NursingWorkspace';
export default async function NursingPage({params}:{params:Promise<{slug?:string[]}>}){return <NursingWorkspace slug={(await params).slug}/>}
