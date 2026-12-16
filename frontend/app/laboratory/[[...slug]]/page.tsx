import LaboratoryWorkspace from '../../../components/LaboratoryWorkspace';
export default async function LaboratoryPage({params}:{params:Promise<{slug?:string[]}>}){const resolved=await params;return <LaboratoryWorkspace slug={resolved.slug}/>}
