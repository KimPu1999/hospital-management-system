import SpecializedClinicalWorkspace from '../../../components/SpecializedClinicalWorkspace';
export default async function OncologyPage({params}:{params:Promise<{slug?:string[]}>}){return <SpecializedClinicalWorkspace kind="oncology" slug={(await params).slug}/>}
