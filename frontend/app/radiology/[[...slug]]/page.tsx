import RadiologyWorkspace from '../../../components/RadiologyWorkspace';
export default async function RadiologyPage({params}:{params:Promise<{slug?:string[]}>}){const resolved=await params;return <RadiologyWorkspace slug={resolved.slug}/>}
