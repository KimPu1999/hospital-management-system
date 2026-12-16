import PharmacyWorkspace from '../../../components/PharmacyWorkspace';
export default async function PharmacyPage({params}:{params:Promise<{slug?:string[]}>}){const resolved=await params;return <PharmacyWorkspace slug={resolved.slug}/>}
