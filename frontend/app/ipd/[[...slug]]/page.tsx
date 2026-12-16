import InpatientWorkspace from '../../../components/InpatientWorkspace';
export default async function InpatientPage({params}:{params:Promise<{slug?:string[]}>}){const resolved=await params;return <InpatientWorkspace slug={resolved.slug}/>}
