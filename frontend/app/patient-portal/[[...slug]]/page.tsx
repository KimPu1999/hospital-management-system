import PatientPortalWorkspace from '../../../components/PatientPortalWorkspace';
export default async function Page({params}:{params:Promise<{slug?:string[]}>}){return <PatientPortalWorkspace slug={(await params).slug}/>}
